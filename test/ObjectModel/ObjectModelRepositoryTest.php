<?php

declare(strict_types=1);

/**
 * @package    Zalt
 * @subpackage Model\ObjectModel
 */

namespace Zalt\Model\ObjectModel;

use Zalt\Base\TranslatorInterface;
use Zalt\Loader\ProjectOverloader;
use Zalt\Model\Exception\MetaModelException;
use Zalt\Model\MetaModelInterface;
use Zalt\Model\MetaModelTestTrait;
use Laminas\Db\Adapter\Adapter;
use Zalt\Model\MetaModel;
use Zalt\Model\ObjectModel\Fixture\CallbackItemObject;
use Zalt\Model\ObjectModel\Fixture\CallbackMissingMethodObject;
use Zalt\Model\ObjectModel\Fixture\DependencyObject;
use Zalt\Model\ObjectModel\Fixture\FixtureCallbacks;
use Zalt\Model\ObjectModel\Fixture\FixtureDependency;
use Zalt\Model\ObjectModel\Fixture\FixtureOptions;
use Zalt\Model\ObjectModel\Fixture\MetaObject;
use Zalt\Model\ObjectModel\Fixture\MissingColumnObject;
use Zalt\Model\ObjectModel\Fixture\FixtureTransformer;
use Zalt\Model\ObjectModel\Fixture\GroupAttributeItemObject;
use Zalt\Model\ObjectModel\Fixture\GroupEmptyGroupsObject;
use Zalt\Model\ObjectModel\Fixture\GroupSelfGroupedMemberObject;
use Zalt\Model\ObjectModel\Fixture\GroupUnsupportedMemberObject;
use Zalt\Model\ObjectModel\Fixture\GroupedByFieldsObject;
use Zalt\Model\ObjectModel\Fixture\GroupedInvalidObject;
use Zalt\Model\ObjectModel\Fixture\GroupedItemObject;
use Zalt\Model\ObjectModel\Fixture\ItemObject;
use Zalt\Model\ObjectModel\Fixture\JoinAliasObject;
use Zalt\Model\ObjectModel\Fixture\JoinExplicitNameObject;
use Zalt\Model\ObjectModel\Fixture\JoinExplicitNameTableObject;
use Zalt\Model\ObjectModel\Fixture\JoinPrefixObject;
use Zalt\Model\ObjectModel\Fixture\MissingMethodObject;
use Zalt\Model\ObjectModel\Fixture\NoTableObject;
use Zalt\Model\ObjectModelRepository;
use Zalt\Model\Ra\PhpArrayModel;
use Zalt\Model\Sql\JoinModel;
use Zalt\Model\Sql\Laminas\LaminasRunner;
use Zalt\Model\Sql\SqlRunnerInterface;
use Zalt\Model\Sql\SqliteUseTrait;

/**
 * @package    Zalt
 * @subpackage Model\ObjectModel
 */
class ObjectModelRepositoryTest extends \PHPUnit\Framework\TestCase
{
    use MetaModelTestTrait;
    use SqliteUseTrait;

    private ?Adapter $adapter = null;

    private function getRepository(): ObjectModelRepository
    {
        $adapter = $this->adapter = $this->getAdapter();
        $this->createFillDb($adapter, __DIR__ . '/../data/objectDb');

        $loader = $this->getModelLoader();
        $sm     = $this->getServiceManager();
        $sm->set(FixtureOptions::class, new FixtureOptions());
        $sm->set(FixtureCallbacks::class, new FixtureCallbacks());

        return new ObjectModelRepository(
            $loader,
            new LaminasRunner($adapter),
            $sm,
            $sm->get(TranslatorInterface::class),
            $sm->get(ProjectOverloader::class),
        );
    }

    private function getMetaModel(string $className, array $groups = []): MetaModelInterface
    {
        return $this->getRepository()->createModel($className, $groups)->getMetaModel();
    }

    public function testCreatesJoinModelForTable(): void
    {
        $model = $this->getRepository()->createModel(ItemObject::class);

        $this->assertInstanceOf(JoinModel::class, $model);
    }

    public function testCreatesArrayModelWithoutTable(): void
    {
        $model = $this->getRepository()->createModel(NoTableObject::class);

        $this->assertInstanceOf(PhpArrayModel::class, $model);
        $this->assertEquals('Title', $model->getMetaModel()->get('title', 'label'));
    }

    public function testUnknownClassThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->getRepository()->createModel('Zalt\\Model\\ObjectModel\\Fixture\\DoesNotExist');
    }

    public function testGetModelFromMetaObjectPassesGroups(): void
    {
        $metaModel = $this->getRepository()->getModelFromMetaObject(ItemObject::class, ['browse'])->getMetaModel();

        $this->assertEquals('Name', $metaModel->get('oi_name', 'label'));
    }

    public function testColumnNames(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class);

        // Explicit name with table prefix
        $this->assertEquals('oi_id_item', $metaModel->getAlias('id'));
        // Parameter name with table prefix
        $this->assertEquals('Full name', $metaModel->get('oi_name', 'label'));
        // Column prefix overrides the table prefix
        $this->assertEquals('legacy_code', $metaModel->getAlias('code'));
        $this->assertEquals('Legacy code', $metaModel->get('legacy_code', 'label'));
        // Parameters without #[Column] are not mapped
        $this->assertFalse($metaModel->has('notMapped'));
    }

    public function testNoGroupsAppliesEverything(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class);

        // Grouped variants override the base
        $this->assertEquals('Full name', $metaModel->get('oi_name', 'label'));
        $this->assertFalse($metaModel->get('oi_name', 'readonly'));
        // Grouped-only column and element apply too
        $this->assertEquals('Description', $metaModel->get('oi_description', 'label'));
        $this->assertEquals('oi_description', $metaModel->getAlias('description'));
    }

    public function testEditGroupAppliesVariants(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class, ['edit']);

        $this->assertEquals('Full name', $metaModel->get('oi_name', 'label'));
        // Explicit false from the variant must survive, not be filtered away
        $this->assertFalse($metaModel->get('oi_name', 'readonly'));
        $this->assertEquals('Description', $metaModel->get('oi_description', 'label'));
        $this->assertEquals('textarea', $metaModel->get('oi_description', 'elementClass'));
    }

    public function testOtherGroupUsesBaseOnly(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class, ['browse']);

        $this->assertEquals('Name', $metaModel->get('oi_name', 'label'));
        $this->assertTrue($metaModel->get('oi_name', 'readonly'));

        // Ungrouped attributes still apply
        $this->assertEquals('Active', $metaModel->get('oi_active', 'label'));

        // The edit-only column is still known from the table metadata, but gets no settings or alias
        $this->assertTrue($metaModel->has('oi_description'));
        $this->assertNull($metaModel->get('oi_description', 'label'));
        $this->assertNull($metaModel->getAlias('description'));
    }

    public function testTransResolved(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class, ['browse']);

        // MockTranslator returns the id, but the Trans object itself must be gone
        $this->assertSame('Name', $metaModel->get('oi_name', 'label'));
    }

    public function testCallableRefResolved(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class);

        $this->assertEquals([1 => 'Yes', 0 => 'No'], $metaModel->get('oi_active', 'multiOptions'));
    }

    public function testVariantKeepsBaseMultiOptions(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class, ['edit']);

        $this->assertEquals('Is active', $metaModel->get('oi_active', 'label'));
        $this->assertEquals([1 => 'Yes', 0 => 'No'], $metaModel->get('oi_active', 'multiOptions'));
        $this->assertNull($metaModel->get('oi_active', 'multiOptionSettings'));
    }

    public function testCallableRefMissingMethodThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->getMetaModel(MissingMethodObject::class);
    }

    public function testCustomOptionsApplied(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class);

        $this->assertEquals('custom value', $metaModel->get('oi_active', 'customSetting'));
    }

    public function testGroupsNotStoredAsSetting(): void
    {
        $metaModel = $this->getMetaModel(ItemObject::class, ['edit']);

        $this->assertNull($metaModel->get('oi_name', 'groups'));
        $this->assertNull($metaModel->get('oi_description', 'groups'));
    }

    public function testJoinTableGroups(): void
    {
        $repository = $this->getRepository();

        /** @var JoinModel $all */
        $all = $repository->createModel(ItemObject::class);
        $this->assertCount(1, $all->getJoinStore()->getJoins());
        $this->assertTrue($all->getMetaModel()->has('og_name'));

        /** @var JoinModel $show */
        $show = $repository->createModel(ItemObject::class, ['show']);
        $this->assertCount(1, $show->getJoinStore()->getJoins());

        /** @var JoinModel $browse */
        $browse = $repository->createModel(ItemObject::class, ['browse']);
        $this->assertCount(0, $browse->getJoinStore()->getJoins());
        $this->assertFalse($browse->getMetaModel()->has('og_name'));
    }

    public function testTransformerGroups(): void
    {
        $all = $this->getMetaModel(ItemObject::class)->getTransformers();
        $this->assertCount(1, $all);
        $this->assertInstanceOf(FixtureTransformer::class, reset($all));

        $this->assertCount(1, $this->getMetaModel(ItemObject::class, ['edit'])->getTransformers());
        $this->assertCount(0, $this->getMetaModel(ItemObject::class, ['browse'])->getTransformers());
    }

    public function testLoad(): void
    {
        $model = $this->getRepository()->createModel(ItemObject::class, ['show']);

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertCount(2, $rows);
        $this->assertEquals('Item 1', $rows[0]['oi_name']);
        $this->assertEquals('Group 1', $rows[0]['og_name']);
        $this->assertNull($rows[1]['og_name']);
    }

    public function testJoinColumnUsesJoinTablePrefix(): void
    {
        $model     = $this->getRepository()->createModel(JoinPrefixObject::class);
        $metaModel = $model->getMetaModel();

        // Main table columns keep the Table prefix
        $this->assertEquals('oi_id_item', $metaModel->getAlias('idItem'));
        $this->assertEquals('oi_active', $metaModel->getAlias('active'));
        // Column(table:) on a joined table uses the JoinTable prefix instead
        $this->assertEquals('og_name', $metaModel->getAlias('name'));
        $this->assertEquals('obj_groups', $metaModel->get('og_name', 'table'));

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertCount(2, $rows);
        $this->assertEquals('Group 1', $rows[0]['og_name']);
        $this->assertNull($rows[1]['og_name']);
    }

    public function testJoinColumnExplicitName(): void
    {
        $model     = $this->getRepository()->createModel(JoinExplicitNameObject::class);
        $metaModel = $model->getMetaModel();

        // Explicit name without table: used as is, the main table prefix is not added
        $this->assertEquals('og_name', $metaModel->getAlias('groupName'));
        $this->assertEquals('obj_groups', $metaModel->get('og_name', 'table'));
        $this->assertFalse($metaModel->has('oi_og_name'));

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertEquals('Group 1', $rows[0]['og_name']);
        $this->assertNull($rows[1]['og_name']);
    }

    public function testJoinColumnExplicitNameIsNotPrefixedByJoinTable(): void
    {
        $model     = $this->getRepository()->createModel(JoinExplicitNameTableObject::class);
        $metaModel = $model->getMetaModel();

        // Explicit name with table: the JoinTable prefix is not added again
        $this->assertEquals('og_name', $metaModel->getAlias('groupName'));
        $this->assertEquals('obj_groups', $metaModel->get('og_name', 'table'));
        $this->assertFalse($metaModel->has('og_og_name'));

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertEquals('Group 1', $rows[0]['og_name']);
    }

    public function testJoinColumnByAlias(): void
    {
        /** @var JoinModel $model */
        $model     = $this->getRepository()->createModel(JoinAliasObject::class);
        $metaModel = $model->getMetaModel();

        // Column(table:) referring to the join alias: JoinTable prefix plus "alias."
        $this->assertEquals('grp.og_name', $metaModel->getAlias('name'));
        $this->assertEquals('grp.obj_groups', $metaModel->get('grp.og_name', 'table'));

        // Aliased tables are never saveable, even with readonly: false
        $this->assertEquals(['obj_items' => 'obj_items'], $model->getSaveTables());

        // Select the used fields explicitly, as a bridge does
        $metaModel->trackUsage();
        $metaModel->get('oi_id_item');
        $metaModel->get('grp.og_name');

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertCount(2, $rows);
        $this->assertEquals('Group 1', $rows[0]['grp.og_name']);
        $this->assertNull($rows[1]['grp.og_name']);
    }

    public function testGroupByDefaultsToKeys(): void
    {
        $model = $this->getRepository()->createModel(GroupedItemObject::class);

        $this->assertEquals(['oi_id_item'], $model->getMetaModel()->getMeta(SqlRunnerInterface::GROUP_BY));
        $this->assertFalse($model->hasNew());
    }

    public function testGroupByFieldsAcceptParameterAndFieldNames(): void
    {
        $metaModel = $this->getMetaModel(GroupedByFieldsObject::class);

        $this->assertEquals(['oi_id_item', 'oi_name'], $metaModel->getMeta(SqlRunnerInterface::GROUP_BY));
    }

    public function testGroupByUngroupedFieldThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessage("'name'");
        $this->getMetaModel(GroupedInvalidObject::class);
    }

    public function testGroupByLoad(): void
    {
        $model = $this->getRepository()->createModel(GroupedItemObject::class);

        // Three joined rows, two groups
        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertCount(2, $rows);
        $this->assertEquals([1, 2], array_map('intval', array_column($rows, 'oi_id_item')));
        $this->assertEquals([2, 1], array_map('intval', array_column($rows, 'oi_tag_count')));
        // Only the group fields and the expressions are selected
        $this->assertEqualsCanonicalizing(['oi_id_item', 'oi_tag_count'], array_keys($rows[0]));

        $first = $model->loadFirst(['oi_id_item' => 1]);
        $this->assertEquals(2, (int) $first['oi_tag_count']);
    }

    public function testGroupByCount(): void
    {
        $model = $this->getRepository()->createModel(GroupedItemObject::class);

        $this->assertEquals(2, $model->loadCount());
        $this->assertEquals(1, $model->loadCount(['oi_id_item' => 1]));

        $total = null;
        $rows  = $model->loadPageWithCount($total, 1, 1, null, ['oi_id_item' => SORT_ASC]);
        $this->assertEquals(2, $total);
        $this->assertCount(1, $rows);
    }

    public function testGroupByExplicitFieldsLoad(): void
    {
        $model = $this->getRepository()->createModel(GroupedByFieldsObject::class);

        $rows = $model->load(null, ['oi_id_item' => SORT_ASC]);
        $this->assertCount(2, $rows);
        $this->assertEquals('Item 1', $rows[0]['oi_name']);
        $this->assertEquals('red', $rows[0]['oi_last_tag']);
    }

    public static function groupsProvider(): array
    {
        return [
            'no groups' => [[]],
            'edit'      => [['edit']],
            'browse'    => [['browse']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('groupsProvider')]
    public function testGroupAttributeEquivalentToGroupsArgument(array $groups): void
    {
        $expected = $this->getMetaModel(ItemObject::class, $groups);
        $actual   = $this->getMetaModel(GroupAttributeItemObject::class, $groups);

        foreach (['name', 'description', 'isActive'] as $parameterName) {
            $this->assertSame($expected->getAlias($parameterName), $actual->getAlias($parameterName), "Alias of $parameterName");
        }
        foreach (['oi_name', 'oi_description', 'oi_active'] as $field) {
            $this->assertEquals($expected->get($field), $actual->get($field), "Settings of $field");
        }
    }

    public function testGroupNoGroupsAppliesEverything(): void
    {
        $metaModel = $this->getMetaModel(GroupAttributeItemObject::class);

        $this->assertEquals('Full name', $metaModel->get('oi_name', 'label'));
        $this->assertFalse($metaModel->get('oi_name', 'readonly'));
        $this->assertEquals('Description', $metaModel->get('oi_description', 'label'));
        $this->assertEquals('oi_description', $metaModel->getAlias('description'));
    }

    public function testGroupEditAppliesVariants(): void
    {
        $metaModel = $this->getMetaModel(GroupAttributeItemObject::class, ['edit']);

        $this->assertEquals('Full name', $metaModel->get('oi_name', 'label'));
        $this->assertFalse($metaModel->get('oi_name', 'readonly'));
        $this->assertEquals('textarea', $metaModel->get('oi_description', 'elementClass'));
        // Variant only changes the label, base multiOptions and ungrouped Custom survive
        $this->assertEquals('Is active', $metaModel->get('oi_active', 'label'));
        $this->assertEquals([1 => 'Yes', 0 => 'No'], $metaModel->get('oi_active', 'multiOptions'));
        $this->assertEquals('custom value', $metaModel->get('oi_active', 'customSetting'));
    }

    public function testGroupOtherGroupUsesBaseOnly(): void
    {
        $metaModel = $this->getMetaModel(GroupAttributeItemObject::class, ['browse']);

        $this->assertEquals('Name', $metaModel->get('oi_name', 'label'));
        $this->assertTrue($metaModel->get('oi_name', 'readonly'));
        $this->assertEquals('Active', $metaModel->get('oi_active', 'label'));

        // The Column in the edit Group is not applied
        $this->assertNull($metaModel->get('oi_description', 'label'));
        $this->assertNull($metaModel->getAlias('description'));
    }

    public function testGroupKeyOnlyInMatchingGroups(): void
    {
        $groupedKeys = [MetaModelInterface::REQUEST_ID1 => 'legacy_code'];

        // Group with multiple groups applies to each of them
        $this->assertEquals($groupedKeys, $this->getMetaModel(GroupAttributeItemObject::class, ['browse'])->getKeys());
        $this->assertEquals($groupedKeys, $this->getMetaModel(GroupAttributeItemObject::class, ['show'])->getKeys());

        // Other group: table keys
        $this->assertEquals(
            $this->getMetaModel(ItemObject::class, ['edit'])->getKeys(),
            $this->getMetaModel(GroupAttributeItemObject::class, ['edit'])->getKeys(),
        );
        $this->assertNotContains('legacy_code', $this->getMetaModel(GroupAttributeItemObject::class, ['edit'])->getKeys());
    }

    public function testGroupUnsupportedMemberThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessageMatches('/GroupUnsupportedMemberObject::\$name.*Table/');
        $this->getMetaModel(GroupUnsupportedMemberObject::class);
    }

    public function testGroupMemberWithOwnGroupsThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessageMatches('/GroupSelfGroupedMemberObject::\$name.*own groups/');
        $this->getMetaModel(GroupSelfGroupedMemberObject::class);
    }

    public function testGroupWithoutGroupsThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessageMatches('/GroupEmptyGroupsObject::\$name has no groups/');
        $this->getMetaModel(GroupEmptyGroupsObject::class);
    }

    private function fetchRawValue(string $column, int $id): mixed
    {
        $row = $this->adapter
            ->query("SELECT $column FROM obj_items WHERE oi_id_item = $id", Adapter::QUERY_MODE_EXECUTE)
            ->current();

        return $row[$column];
    }

    public function testTablePrefixStoredAsMeta(): void
    {
        $this->assertEquals('oi', $this->getMetaModel(ItemObject::class)->getMeta('prefix'));
    }

    public function testMissingColumnThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessageMatches("/Column 'oi_does_not_exist' of .*MissingColumnObject::\\\$doesNotExist does not exist/");
        $this->getMetaModel(MissingColumnObject::class);
    }

    public function testMetaGroupedOverridesBase(): void
    {
        $this->assertEquals('base', $this->getMetaModel(MetaObject::class, ['browse'])->getMeta('fixtureSetting'));
        $this->assertEquals('edit', $this->getMetaModel(MetaObject::class, ['edit'])->getMeta('fixtureSetting'));
        // No groups: everything applies, the grouped value wins
        $this->assertEquals('edit', $this->getMetaModel(MetaObject::class)->getMeta('fixtureSetting'));
    }

    public function testMetaValuesResolved(): void
    {
        $metaModel = $this->getMetaModel(MetaObject::class, ['browse']);

        $this->assertEquals([1 => 'Yes', 0 => 'No'], $metaModel->getMeta('fixtureOptions'));
        $this->assertSame('Translated', $metaModel->getMeta('fixtureLabel'));
    }

    public function testMetaOverridesTablePrefix(): void
    {
        $this->assertEquals('oi', $this->getMetaModel(MetaObject::class, ['browse'])->getMeta('prefix'));
        $this->assertEquals('custom', $this->getMetaModel(MetaObject::class, ['override'])->getMeta('prefix'));
    }

    public function testDependencyGroups(): void
    {
        $this->assertCount(2, $this->getMetaModel(DependencyObject::class)->getDependencies('oi_name'));
        $this->assertCount(2, $this->getMetaModel(DependencyObject::class, ['edit'])->getDependencies('oi_name'));

        $browse = $this->getMetaModel(DependencyObject::class, ['browse'])->getDependencies('oi_name');
        $this->assertCount(1, $browse);
        $this->assertInstanceOf(FixtureDependency::class, reset($browse));
    }

    public function testOnLoadRegisteredAsLoadTransformer(): void
    {
        $metaModel = $this->getMetaModel(CallbackItemObject::class, ['browse']);

        $this->assertTrue($metaModel->has('oi_name', MetaModel::LOAD_TRANSFORMER));
        $this->assertFalse($metaModel->has('oi_name', MetaModel::SAVE_TRANSFORMER));
        // setOnLoad() flags the model, without it processAfterLoad() skips all load transformers
        $this->assertTrue((bool) $metaModel->getMeta(MetaModel::LOAD_TRANSFORMER));
    }

    public function testOnSaveRegisteredAsSaveTransformer(): void
    {
        $metaModel = $this->getMetaModel(CallbackItemObject::class, ['browse']);

        $this->assertTrue($metaModel->has('oi_description', MetaModel::SAVE_TRANSFORMER));
        $this->assertFalse($metaModel->has('oi_description', MetaModel::LOAD_TRANSFORMER));
    }

    public function testOnLoadAppliedOnLoad(): void
    {
        $rows = $this->getRepository()->createModel(CallbackItemObject::class, ['browse'])
            ->load(null, ['oi_id_item' => SORT_ASC]);

        $this->assertEquals('ITEM 1', $rows[0]['oi_name']);
        $this->assertEquals('ITEM 2', $rows[1]['oi_name']);
        // The OnSave field is not changed on load
        $this->assertEquals('First item', $rows[0]['oi_description']);
    }

    public function testOnLoadGroupedCallableRef(): void
    {
        foreach ([[], ['edit']] as $groups) {
            $row = $this->getRepository()->createModel(CallbackItemObject::class, $groups)
                ->loadFirst(['oi_id_item' => 1]);

            $this->assertEquals('edit: Item 1', $row['oi_name'], 'Groups: ' . implode(',', $groups));
        }
    }

    public function testOnSaveAppliedOnSave(): void
    {
        $model  = $this->getRepository()->createModel(CallbackItemObject::class, ['browse']);
        $result = $model->save(['oi_id_item' => 1, 'oi_description' => 'Changed']);

        $this->assertEquals('Changed (saved)', $result['oi_description']);
        $this->assertEquals('Changed (saved)', $this->fetchRawValue('oi_description', 1));
    }

    public function testOnSaveInGroupOnlyInGroup(): void
    {
        $this->assertFalse($this->getMetaModel(CallbackItemObject::class, ['browse'])->has('oi_active', MetaModel::SAVE_TRANSFORMER));

        $model = $this->getRepository()->createModel(CallbackItemObject::class, ['edit']);
        $this->assertTrue($model->getMetaModel()->has('oi_active', MetaModel::SAVE_TRANSFORMER));

        // Constant value: always saved as 0
        $model->save(['oi_id_item' => 1, 'oi_active' => 1, 'oi_description' => 'Changed']);
        $this->assertEquals(0, (int) $this->fetchRawValue('oi_active', 1));
    }

    public function testOnLoadCallableRefMissingMethodThrows(): void
    {
        $this->expectException(MetaModelException::class);
        $this->expectExceptionMessage(FixtureCallbacks::class . '::doesNotExist() does not exist');
        $this->getMetaModel(CallbackMissingMethodObject::class);
    }

    public function testJoinColumnByAliasSelectStar(): void
    {
        // Without tracked usage the runner selects *, aliased table columns must be added explicitly
        $rows = $this->getRepository()->createModel(JoinAliasObject::class)
            ->load(null, ['oi_id_item' => SORT_ASC]);

        $this->assertCount(2, $rows);
        $this->assertEquals('Item 1', $rows[0]['oi_name']);
        $this->assertEquals('Group 1', $rows[0]['grp.og_name']);
        $this->assertNull($rows[1]['grp.og_name']);
    }

    public function testUpdateCopyKeysSkipsMissingKeys(): void
    {
        /** @var JoinModel $model */
        $model = $this->getRepository()->createModel(ItemObject::class);
        $updateCopyKeys = new \ReflectionMethod($model, 'updateCopyKeys');

        // Second key is not in the return values: no "Undefined array key" warning, no copy
        $result = $updateCopyKeys->invoke($model, ['key_a', 'key_b'], ['key_a' => 5]);

        $this->assertEquals(5, $result[$model->getKeyCopyName('key_a')]);
        $this->assertArrayNotHasKey($model->getKeyCopyName('key_b'), $result);
    }
}
