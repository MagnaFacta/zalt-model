<?php

namespace Zalt\Model;

use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionParameter;
use Zalt\Base\TranslatorInterface;
use Zalt\Loader\ProjectOverloader;
use Zalt\Model\Data\DataReaderInterface;
use Zalt\Model\Data\FullDataInterface;
use Zalt\Model\Exception\MetaModelException;
use Zalt\Model\Mapping\CallableRef;
use Zalt\Model\Mapping\Custom;
use Zalt\Model\Mapping\Database\Column;
use Zalt\Model\Mapping\Database\GroupBy;
use Zalt\Model\Mapping\Database\JoinTable;
use Zalt\Model\Mapping\Database\JoinType;
use Zalt\Model\Mapping\Database\Key;
use Zalt\Model\Mapping\Database\Table;
use Zalt\Model\Mapping\MetaSetterInterface;
use Zalt\Model\Mapping\Naming\NamingStrategy;
use Zalt\Model\Mapping\Naming\NamingStrategyInterface;
use Zalt\Model\Mapping\Naming\SnakeCaseNamingStrategy;
use Zalt\Model\Mapping\Trans;
use Zalt\Model\Mapping\Transformer;
use Zalt\Model\Ra\PhpArrayModel;
use Zalt\Model\Sql\JoinModel;
use Zalt\Model\Sql\SqlRunnerInterface;

class ObjectModelRepository
{
    public const PREFIX_DELIMITER = '_';

    private readonly NamingStrategyInterface $namingStrategy;

    public function __construct(
        private readonly MetaModelLoader $metaModelLoader,
        private readonly SqlRunnerInterface $sqlRunner,
        private readonly ContainerInterface $container,
        private readonly TranslatorInterface $translator,
        private readonly ProjectOverloader $projectOverloader,
        ?NamingStrategyInterface $namingStrategy = null,
    )
    {
        $this->namingStrategy = $namingStrategy ?? new SnakeCaseNamingStrategy();
    }

    public function getModelFromMetaObject(string $className, array $groups = []): DataReaderInterface
    {
        // check Cache first!

        return $this->createModel($className, $groups);
    }

    public function createModel(string $className, array $groups = []): FullDataInterface
    {
        if (!class_exists($className)) {
            throw new MetaModelException("Class $className does not exist");
        }

        $metaModel = new MetaModel($className, $this->metaModelLoader);

        $reflectionClass = new ReflectionClass($className);
        $groupByInfo     = $this->getGroupByInfo($reflectionClass, $groups);

        if ($tableInfo = $this->getTableInfo($reflectionClass)) {
            $model = new JoinModel($metaModel, $this->sqlRunner);

            // Grouped rows do not map to table rows, so they cannot be saved
            $model->startJoin($tableInfo->name, !($tableInfo->readonly || $groupByInfo));

            foreach ($this->getJoinInfos($reflectionClass, $groups) as $joinInfo) {
                $model->addTable($joinInfo->tableName, $joinInfo->joinFields, !($joinInfo->readonly || $groupByInfo), $joinInfo->alias, $joinInfo->joinType === JoinType::INNER);
            }
        } elseif ($groupByInfo) {
            throw new MetaModelException("GroupBy on $className requires a Table attribute");
        } else {
            $model = new PhpArrayModel($metaModel, new \ArrayObject());
        }
        $mappedFields = $this->addMetaInfo($metaModel, $reflectionClass, $groups);

        if ($groupByInfo) {
            $this->addGroupBy($metaModel, $groupByInfo, $mappedFields, $className);
        }

        $this->addTransformers($metaModel, $reflectionClass, $groups);

        return $model;
    }

    /**
     * @param array<string, string> $mappedFields parameter name => field name
     */
    private function addGroupBy(MetaModelInterface $metaModel, GroupBy $groupByInfo, array $mappedFields, string $className): void
    {
        if ($groupByInfo->fields === null) {
            $groupFields = array_values($metaModel->getKeys());
        } else {
            $groupFields = [];
            foreach ($groupByInfo->fields as $field) {
                if (isset($mappedFields[$field])) {
                    $groupFields[] = $mappedFields[$field];
                } elseif ($metaModel->has($field)) {
                    $groupFields[] = $field;
                } else {
                    throw new MetaModelException("GroupBy field '$field' of $className is not a parameter or field of the model");
                }
            }
        }
        if (!$groupFields) {
            throw new MetaModelException("GroupBy of $className has no fields to group by");
        }

        // Only grouped fields and expressions (aggregates) are selected, other mapped fields would stay empty
        foreach ($mappedFields as $parameterName => $field) {
            if (!in_array($field, $groupFields, true) && !$metaModel->has($field, 'column_expression')) {
                throw new MetaModelException("Field '$parameterName' of $className is not in the GroupBy and has no ColumnExpression");
            }
        }

        $metaModel->setMeta(SqlRunnerInterface::GROUP_BY, $groupFields);
    }

    private function getGroupByInfo(ReflectionClass $reflectionClass, array $groups): ?GroupBy
    {
        foreach ($reflectionClass->getAttributes(GroupBy::class) as $attribute) {
            $groupByInfo = $attribute->newInstance();
            if ($this->appliesTo($groupByInfo->groups, $groups)) {
                return $groupByInfo;
            }
        }
        return null;
    }

    /**
     * @return array<string, string> parameter name => field name of the mapped parameters
     */
    private function addMetaInfo(MetaModelInterface $metaModel, ReflectionClass $reflectionClass, array $groups): array
    {
        $tableInfo = $this->getTableInfo($reflectionClass);

        $constructor = $reflectionClass->getConstructor();

        if (!$constructor) {
            return [];
        }
        $joinInfos = $tableInfo ? $this->getJoinInfos($reflectionClass, $groups) : [];
        $namingStrategy = $this->getNamingStrategy($reflectionClass);

        $keys = [];
        $mappedFields = [];
        $parameters = $constructor->getParameters();
        foreach ($parameters as $parameter) {

            $name = $this->getFieldNameFromParameter($parameter, $namingStrategy, $tableInfo, $joinInfos, $groups);
            if ($name === null) {
                continue;
            }
            $mappedFields[$parameter->getName()] = $name;

            $settings = $this->getFieldInfo($parameter, $tableInfo, $groups);

            if ($settings) {
                $metaModel->set($name, $settings);
            }

            if ($parameter->getName() !== $name) {
                $metaModel->setAlias($parameter->getName(), $name);
            }

            $keyInfo = $this->getKeyInfo($parameter, $groups);
            if ($keyInfo !== null) {
                if ($keyInfo->requestId === null) {
                    $keys[] = $name;
                } else {
                    $keys[$keyInfo->requestId] = $name;
                }
            }
        }

        if ($keys) {
            $metaModel->setKeys($keys);
        }

        return $mappedFields;
    }

    private function getKeyInfo(ReflectionParameter $parameter, array $groups): ?Key
    {
        $key = null;
        foreach ($parameter->getAttributes(Key::class) as $keyAttribute) {
            $keyInfo = $keyAttribute->newInstance();
            if (!$this->appliesTo($keyInfo->groups, $groups)) {
                continue;
            }

            if ($key === null || $keyInfo->groups !== null) {
                $key = $keyInfo;
            }
        }

        return $key;
    }

    private function addTransformers(MetaModelInterface $metaModel, ReflectionClass $reflectionClass, array $groups): void
    {
        $transformerAttributes = $reflectionClass->getAttributes(Transformer::class);
        foreach ($transformerAttributes as $transformerAttribute) {
            $attribute = $transformerAttribute->newInstance();
            if (!$this->appliesTo($attribute->groups, $groups)) {
                continue;
            }
            $transformer = $this->metaModelLoader->createTransformer($attribute->class, ...$attribute->options);
            $metaModel->addTransformer($transformer);
        }
    }
    private function getFieldInfo(
        ReflectionParameter $parameter,
        ?Table $mainTableInfo = null,
        array $groups = [],
    ): array
    {
        $base = [];
        $grouped = [];

        $attributes = $parameter->getAttributes(MetaSetterInterface::class, \ReflectionAttribute::IS_INSTANCEOF);
        foreach ($attributes as $reflectionAttribute) {
            $attribute = $reflectionAttribute->newInstance();

            $attributeGroups = $attribute->groups ?? null;
            if (!$this->appliesTo($attributeGroups, $groups)) {
                continue;
            }

            if ($attribute instanceof Custom) {
                $info = $attribute->options;
            } else {
                $info = get_object_vars($attribute);
                unset($info['groups']);
                $info = array_filter($info, function ($value) {
                    return $value !== null;
                });
            }

            if ($attributeGroups === null) {
                $base[] = $info;
            } else {
                $grouped[] = $info;
            }
        }

        $settings = array_merge([], ...$base, ...$grouped);
        return array_map($this->resolveValue(...), $settings);
    }

    private function resolveValue(mixed $value): mixed
    {
        if ($value instanceof Trans) {
            return $this->translator->trans($value->id);
        }

        if ($value instanceof CallableRef) {
            $object = $this->container->get($value->className);
            if (!method_exists($object, $value->methodName)) {
                throw new MetaModelException("Method $value->className::$value->methodName() does not exist");
            }
            return $object->{$value->methodName}();
        }
        return $value;
    }

    private function getFieldNameFromParameter(
        ReflectionParameter $parameter,
        NamingStrategyInterface $namingStrategy,
        ?Table $mainTableInfo = null,
        array $joinInfos = [],
        array $groups = [],
    ): ?string
    {
        $column = null;

        $columnAttributes = $parameter->getAttributes(Column::class);
        foreach($columnAttributes as $columnAttribute) {
            $columnInfo = $columnAttribute->newInstance();
            if (! $this->appliesTo($columnInfo->groups, $groups)) {
                continue;
            }

            if ($column === null || $columnInfo->groups !== null) {
                $column = $columnInfo;
            }
        }

        if ($column === null) {
            return null;
        }

        // Column in a joined table
        $joinInfo = null;
        if ($mainTableInfo && $column->table !== null && $column->table !== $mainTableInfo->name) {
            $joinInfo = $this->findJoinInfo($column->table, $joinInfos, $parameter);
        }

        if ($column->name !== null) {
            // Explicit name: used as is, no naming strategy and no Table or JoinTable prefix.
            // Only an explicit Column prefix is added.
            $name   = $column->name;
            $prefix = $column->prefix;
        } else {
            $name   = $namingStrategy->toColumnName($parameter->getName());
            $prefix = $column->prefix ?? ($joinInfo ? $joinInfo->prefix : $mainTableInfo?->prefix);
        }
        if ($prefix) {
            $name = $prefix . static::PREFIX_DELIMITER . $name;
        }

        if ($joinInfo?->alias) {
            // JoinModel registers aliased table fields as "alias.field"
            $name = $joinInfo->alias . '.' . $name;
        }

        return $name;
    }

    /**
     * @param JoinTable[] $joinInfos
     */
    private function findJoinInfo(string $table, array $joinInfos, ReflectionParameter $parameter): JoinTable
    {
        // An alias match is exact, a table name match can be ambiguous when the table is joined more than once
        foreach ($joinInfos as $joinInfo) {
            if ($joinInfo->alias === $table) {
                return $joinInfo;
            }
        }

        $matches = array_filter($joinInfos, fn (JoinTable $joinInfo) => $joinInfo->tableName === $table);
        if (count($matches) === 1) {
            return reset($matches);
        }

        $location = $parameter->getDeclaringClass()?->getName() . '::$' . $parameter->getName();
        if (count($matches) > 1) {
            throw new MetaModelException("Column table '$table' of $location is joined more than once, use the join alias instead");
        }
        throw new MetaModelException("Column table '$table' of $location is not the main table or a joined table");
    }

    /**
     * @return JoinTable[]
     */
    private function getJoinInfos(ReflectionClass $reflectionClass, array $groups): array
    {
        $output = [];
        foreach ($reflectionClass->getAttributes(JoinTable::class) as $join) {
            $joinInfo = $join->newInstance();
            if ($this->appliesTo($joinInfo->groups, $groups)) {
                $output[] = $joinInfo;
            }
        }
        return $output;
    }

    private function getNamingStrategy(ReflectionClass $reflectionClass): NamingStrategyInterface
    {
        $attributes = $reflectionClass->getAttributes(NamingStrategy::class);
        if (!$attributes) {
            return $this->namingStrategy;
        }

        $strategyClass = $attributes[0]->newInstance()->class;
        if (!is_a($strategyClass, NamingStrategyInterface::class, true)) {
            throw new MetaModelException(sprintf(
                "Naming strategy %s of %s does not implement %s",
                $strategyClass,
                $reflectionClass->getName(),
                NamingStrategyInterface::class,
            ));
        }
        if ($this->container->has($strategyClass)) {
            return $this->container->get($strategyClass);
        }
        return new $strategyClass();
    }

    private function getTableInfo(ReflectionClass $reflectionClass): ?Table
    {
        $tableAttributes = $reflectionClass->getAttributes(Table::class);
        foreach($tableAttributes as $tableAttribute) {
            /** @var Table $instance */
            $instance = $tableAttribute->newInstance();
            return $instance;
        }
        return null;
    }

    private function appliesTo(string|array|null $itemGroups, array $requestGroups): bool
    {
        if ($itemGroups === null || $requestGroups === []) {
            return true;
        }
        return (bool) array_intersect((array) $itemGroups, $requestGroups);
    }
}