CREATE TABLE obj_groups (
    og_id_group INTEGER NOT NULL PRIMARY KEY,
    og_name VARCHAR(20)
);

CREATE TABLE obj_items (
    oi_id_item INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
    oi_name VARCHAR(20),
    oi_description VARCHAR(100),
    oi_id_group INTEGER NULL,
    oi_active INTEGER NOT NULL DEFAULT 1,
    legacy_code VARCHAR(10)
);

CREATE TABLE obj_item_tags (
    oit_id_tag INTEGER NOT NULL PRIMARY KEY,
    oit_id_item INTEGER NOT NULL,
    oit_tag VARCHAR(20)
);
