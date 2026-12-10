<?php
/**
 * Inventory data layer for GLPI 10.0.x.
 * Snapshots are immutable after creation.
 */
class PluginDepartmentassetsInventory
{
    public static function installSchema()
    {
        global $DB;
        $queries = [];
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventories` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `code` varchar(64) NOT NULL,
            `entities_id` int unsigned NOT NULL DEFAULT 0,
            `status` varchar(20) NOT NULL DEFAULT 'draft',
            `planned_start` date DEFAULT NULL,
            `planned_end` date DEFAULT NULL,
            `snapshot_at` datetime DEFAULT NULL,
            `locked_at` datetime DEFAULT NULL,
            `closed_by` int unsigned NOT NULL DEFAULT 0,
            `closed_at` datetime DEFAULT NULL,
            `created_by` int unsigned NOT NULL DEFAULT 0,
            `date_creation` datetime DEFAULT NULL,
            `date_mod` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_code` (`code`),
            KEY `entities_id` (`entities_id`), KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_sheets` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `entities_id` int unsigned NOT NULL DEFAULT 0,
            `name` varchar(255) NOT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'open',
            `assigned_to` int unsigned NOT NULL DEFAULT 0,
            `checked_by` int unsigned NOT NULL DEFAULT 0,
            `checked_at` datetime DEFAULT NULL,
            `confirmed_by` int unsigned NOT NULL DEFAULT 0,
            `confirmed_at` datetime DEFAULT NULL,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_inventory_entity` (`inventories_id`, `entities_id`),
            KEY `assigned_to` (`assigned_to`), KEY `entities_id` (`entities_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_assets` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `sheets_id` int unsigned NOT NULL DEFAULT 0,
            `itemtype` varchar(100) NOT NULL,
            `items_id` int unsigned NOT NULL,
            `asset_entities_id` int unsigned NOT NULL DEFAULT 0,
            `users_id` int unsigned NOT NULL DEFAULT 0,
            `locations_id` int unsigned NOT NULL DEFAULT 0,
            `snapshot_name` varchar(255) NOT NULL DEFAULT '',
            `snapshot_serial` varchar(255) NOT NULL DEFAULT '',
            `snapshot_otherserial` varchar(255) NOT NULL DEFAULT '',
            `snapshot_json` longtext,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_inventory_item` (`inventories_id`, `itemtype`, `items_id`),
            KEY `sheets_id` (`sheets_id`), KEY `asset_entities_id` (`asset_entities_id`), KEY `users_id` (`users_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_relations` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `computer_itemtype` varchar(100) NOT NULL DEFAULT 'Computer',
            `computers_id` int unsigned NOT NULL,
            `linked_itemtype` varchar(100) NOT NULL,
            `linked_items_id` int unsigned NOT NULL,
            `relation_type` varchar(40) NOT NULL DEFAULT 'computer_peripheral',
            `snapshot_json` longtext,
            PRIMARY KEY (`id`), KEY `inventory_computer` (`inventories_id`, `computers_id`),
            KEY `linked_item` (`linked_itemtype`, `linked_items_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_results` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventory_assets_id` int unsigned NOT NULL,
            `is_present` tinyint(1) NOT NULL DEFAULT 0,
            `condition_status` varchar(30) NOT NULL DEFAULT '',
            `actual_location` varchar(255) NOT NULL DEFAULT '',
            `actual_user` varchar(255) NOT NULL DEFAULT '',
            `note` text,
            `confirmed_by` int unsigned NOT NULL DEFAULT 0,
            `confirmed_at` datetime DEFAULT NULL,
            `date_mod` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_asset_result` (`inventory_assets_id`),
            KEY `is_present` (`is_present`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_discoveries` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `sheets_id` int unsigned NOT NULL DEFAULT 0,
            `name` varchar(255) NOT NULL,
            `description` text,
            `serial` varchar(255) NOT NULL DEFAULT '',
            `otherserial` varchar(255) NOT NULL DEFAULT '',
            `locations_id` int unsigned NOT NULL DEFAULT 0,
            `reported_by` int unsigned NOT NULL DEFAULT 0,
            `status` varchar(20) NOT NULL DEFAULT 'reported',
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `inventories_id` (`inventories_id`), KEY `sheets_id` (`sheets_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_documents` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `record_type` varchar(30) NOT NULL,
            `record_id` int unsigned NOT NULL,
            `documents_id` int unsigned NOT NULL,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_record_document` (`record_type`, `record_id`, `documents_id`),
            KEY `inventories_id` (`inventories_id`), KEY `documents_id` (`documents_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_approvals` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `sheets_id` int unsigned NOT NULL DEFAULT 0,
            `approval_type` varchar(30) NOT NULL,
            `decision` varchar(20) NOT NULL,
            `note` text,
            `users_id` int unsigned NOT NULL DEFAULT 0,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `inventory_sheet` (`inventories_id`, `sheets_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_actions` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `sheets_id` int unsigned NOT NULL DEFAULT 0,
            `inventory_assets_id` int unsigned NOT NULL DEFAULT 0,
            `action_text` text NOT NULL,
            `assigned_to` int unsigned NOT NULL DEFAULT 0,
            `status` varchar(20) NOT NULL DEFAULT 'open',
            `due_date` date DEFAULT NULL,
            `completed_at` datetime DEFAULT NULL,
            `created_by` int unsigned NOT NULL DEFAULT 0,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `inventories_id` (`inventories_id`), KEY `assigned_to` (`assigned_to`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $queries[] = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_inventory_logs` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `inventories_id` int unsigned NOT NULL,
            `sheets_id` int unsigned NOT NULL DEFAULT 0,
            `users_id` int unsigned NOT NULL DEFAULT 0,
            `action` varchar(60) NOT NULL,
            `details` text,
            `date_creation` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `inventory_date` (`inventories_id`, `date_creation`), KEY `users_id` (`users_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        foreach ($queries as $query) {
            if (!$DB->queryOrDie($query, 'Create departmentassets inventory schema')) {
                return false;
            }
        }

        // Upgrade existing installations without dropping inventory history.
        $sheetTable = 'glpi_plugin_departmentassets_inventory_sheets';
        if (!$DB->fieldExists($sheetTable, 'checked_by')) {
            if (!$DB->queryOrDie(
                "ALTER TABLE `$sheetTable` ADD `checked_by` int unsigned NOT NULL DEFAULT 0 AFTER `assigned_to`",
                'Add sheet-level checker'
            )) {
                return false;
            }
        }
        if (!$DB->fieldExists($sheetTable, 'checked_at')) {
            if (!$DB->queryOrDie(
                "ALTER TABLE `$sheetTable` ADD `checked_at` datetime DEFAULT NULL AFTER `checked_by`",
                'Add sheet-level check time'
            )) {
                return false;
            }
        }

        $inventoryTable = 'glpi_plugin_departmentassets_inventories';
        if (!$DB->fieldExists($inventoryTable, 'closed_by')) {
            if (!$DB->queryOrDie(
                "ALTER TABLE `$inventoryTable` ADD `closed_by` int unsigned NOT NULL DEFAULT 0 AFTER `locked_at`",
                'Add inventory closing user'
            )) {
                return false;
            }
        }
        if (!$DB->fieldExists($inventoryTable, 'closed_at')) {
            if (!$DB->queryOrDie(
                "ALTER TABLE `$inventoryTable` ADD `closed_at` datetime DEFAULT NULL AFTER `closed_by`",
                'Add inventory closing time'
            )) {
                return false;
            }
        }

        $resultTable = 'glpi_plugin_departmentassets_inventory_results';
        if ($DB->fieldExists($resultTable, 'result_status')) {
            if (!$DB->fieldExists($resultTable, 'is_present')) {
                if (!$DB->queryOrDie(
                    "ALTER TABLE `$resultTable` ADD `is_present` tinyint(1) NOT NULL DEFAULT 0 AFTER `inventory_assets_id`",
                    'Add Boolean inventory result'
                )) {
                    return false;
                }
                // Legacy pending/missing/discrepancy values become 0 (Không);
                // found/checked become 1 (Có). The current production dataset
                // was verified to contain only pending rows.
                if (!$DB->queryOrDie(
                    "UPDATE `$resultTable` SET `is_present` = CASE
                        WHEN `result_status` IN ('found', 'checked') THEN 1
                        ELSE 0
                    END",
                    'Migrate legacy inventory results'
                )) {
                    return false;
                }
            }
            if (!$DB->queryOrDie(
                "ALTER TABLE `$resultTable` DROP INDEX `result_status`, DROP COLUMN `result_status`",
                'Remove legacy inventory result status'
            )) {
                return false;
            }
        } elseif (!$DB->fieldExists($resultTable, 'is_present')) {
            if (!$DB->queryOrDie(
                "ALTER TABLE `$resultTable` ADD `is_present` tinyint(1) NOT NULL DEFAULT 0 AFTER `inventory_assets_id`",
                'Add Boolean inventory result'
            )) {
                return false;
            }
        }

        foreach (['checked_by', 'checked_at'] as $legacyField) {
            if ($DB->fieldExists($resultTable, $legacyField)) {
                if (!$DB->queryOrDie(
                    "ALTER TABLE `$resultTable` DROP COLUMN `$legacyField`",
                    'Remove per-asset checker metadata'
                )) {
                    return false;
                }
            }
        }
        return true;
    }

    public static function log($inventoryId, $action, $details = '', $sheetId = 0)
    {
        global $DB;
        return $DB->insert('glpi_plugin_departmentassets_inventory_logs', [
            'inventories_id' => (int) $inventoryId,
            'sheets_id' => (int) $sheetId,
            'users_id' => (int) Session::getLoginUserID(),
            'action' => $action,
            'details' => $details,
            'date_creation' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function createSnapshot($inventoryId)
    {
        global $DB;
        $inventoryId = (int) $inventoryId;
        if (
            $inventoryId <= 0
            || !Session::getLoginUserID()
            || !Session::haveRight('config', UPDATE)
        ) {
            return false;
        }

        $transactionStarted = false;
        try {
            $DB->beginTransaction();
            $transactionStarted = true;

            $inventory = $DB->request([
                'SELECT' => ['id', 'status', 'entities_id'],
                'FROM' => 'glpi_plugin_departmentassets_inventories',
                'WHERE' => ['id' => $inventoryId],
                'LIMIT' => 1,
            ])->current();

            if (
                !$inventory
                || $inventory['status'] !== 'draft'
                || (int) ($_SESSION['glpiactive_entity'] ?? -1) !== (int) $inventory['entities_id']
                || !Session::haveAccessToEntity((int) $inventory['entities_id'])
            ) {
                $DB->rollBack();
                return false;
            }

            // Claim the draft row transactionally to prevent concurrent builds.
            $claimed = $DB->update(
                'glpi_plugin_departmentassets_inventories',
                ['status' => 'snapshotting', 'date_mod' => date('Y-m-d H:i:s')],
                ['id' => $inventoryId, 'status' => 'draft']
            );
            if (!$claimed || (int) $DB->affectedRows() !== 1) {
                $DB->rollBack();
                return false;
            }

            require_once __DIR__ . '/asset.class.php';
            // Never create a partial snapshot when the active profile cannot read every in-scope asset.
            $assets = PluginDepartmentassetsAsset::getAssets(true);
            $now = date('Y-m-d H:i:s');

            $computerEntities = [];
            foreach ($assets as $asset) {
                if ($asset['itemtype'] === 'Computer') {
                    $computerEntities[(int) $asset['id']] = (int) $asset['entities_id'];
                }
            }

            // A device linked to computers in different Entities has no unambiguous
            // department sheet; abort rather than choosing the last parent encountered.
            $links = [];
            $parentEntities = [];
            if ($DB->tableExists('glpi_computers_items')) {
                foreach ($DB->request([
                    'SELECT' => ['computers_id', 'itemtype', 'items_id'],
                    'FROM' => 'glpi_computers_items',
                ]) as $link) {
                    $computerId = (int) $link['computers_id'];
                    if (!isset($computerEntities[$computerId])) {
                        continue;
                    }
                    $linkedType = (string) $link['itemtype'];
                    $linkedId = (int) $link['items_id'];
                    $links[] = [
                        'computers_id' => $computerId,
                        'itemtype' => $linkedType,
                        'items_id' => $linkedId,
                    ];
                    $key = $linkedType . ':' . $linkedId;
                    $parentEntity = $computerEntities[$computerId];
                    if (isset($parentEntities[$key]) && $parentEntities[$key] !== $parentEntity) {
                        throw new RuntimeException('Linked device has parent computers in different Entities.');
                    }
                    $parentEntities[$key] = $parentEntity;
                }
            }

            $sheets = [];
            $snapshotKeys = [];
            foreach ($assets as $asset) {
                $assetEntity = (int) $asset['entities_id'];
                $assetKey = $asset['itemtype'] . ':' . (int) $asset['id'];
                $sheetEntity = $parentEntities[$assetKey] ?? $assetEntity;

                if (!Session::haveAccessToEntity($sheetEntity)) {
                    throw new RuntimeException('Asset sheet Entity is outside the active access scope.');
                }

                if (!isset($sheets[$sheetEntity])) {
                    $sheetInsert = $DB->insert('glpi_plugin_departmentassets_inventory_sheets', [
                        'inventories_id' => $inventoryId,
                        'entities_id' => $sheetEntity,
                        'name' => Dropdown::getDropdownName('glpi_entities', $sheetEntity),
                        'status' => 'open',
                        'date_creation' => $now,
                    ]);
                    if (!$sheetInsert) {
                        throw new RuntimeException(
                            'Cannot create inventory sheet. MariaDB error '
                            . $DB->errno() . ': ' . $DB->error()
                        );
                    }

                    $sheetId = (int) $DB->insertId();
                    if ($sheetId <= 0) {
                        throw new RuntimeException('Cannot retrieve created inventory sheet ID.');
                    }
                    $sheets[$sheetEntity] = $sheetId;
                }

                $snapshot = [
                    'itemtype' => $asset['itemtype'],
                    'items_id' => (int) $asset['id'],
                    'name' => $asset['name'],
                    'serial' => $asset['serial'],
                    'otherserial' => $asset['otherserial'],
                    'entities_id' => $assetEntity,
                    'sheet_entities_id' => $sheetEntity,
                    'locations_id' => (int) $asset['locations_id'],
                    'users_id' => (int) $asset['users_id'],
                    'user_department_id' => (int) ($asset['user_department_id'] ?? 0),
                    'groups_id' => (int) $asset['groups_id'],
                    'states_id' => (int) $asset['states_id'],
                    'use_date' => $asset['use_date'],
                    'date_mod' => $asset['date_mod'],
                    'date_creation' => $asset['date_creation'],
                ];

                $assetInsert = $DB->insert('glpi_plugin_departmentassets_inventory_assets', [
                    'inventories_id' => $inventoryId,
                    'sheets_id' => $sheets[$sheetEntity],
                    'itemtype' => $asset['itemtype'],
                    'items_id' => (int) $asset['id'],
                    'asset_entities_id' => $assetEntity,
                    'users_id' => (int) $asset['users_id'],
                    'locations_id' => (int) $asset['locations_id'],
                    'snapshot_name' => $asset['name'],
                    'snapshot_serial' => $asset['serial'],
                    'snapshot_otherserial' => $asset['otherserial'],
                    'snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    'date_creation' => $now,
                ]);

                if (!$assetInsert) {
                    throw new RuntimeException(
                        'Cannot insert asset snapshot. MariaDB error '
                        . $DB->errno() . ': ' . $DB->error()
                    );
                }

                $assetId = (int) $DB->insertId();

                if ($assetId <= 0) {
                    throw new RuntimeException(
                        'Cannot retrieve inserted asset snapshot ID.'
                    );
                }
                if (!$DB->insert('glpi_plugin_departmentassets_inventory_results', [
                    'inventory_assets_id' => (int) $assetId,
                    'is_present' => 0,
                    'date_mod' => $now,
                ])) {
                    $dbError = sprintf(
                        'MariaDB error %d: %s',
                        $DB->errno(),
                        $DB->error()
                    );

                    error_log(
                        '[departmentassets] Initial result INSERT failed'
                        . ' for inventory ' . (int) $inventoryId
                        . ', inventory asset ' . (int) $assetId
                        . ': ' . $dbError
                    );

                    throw new RuntimeException(
                        'Cannot create initial inventory result. ' . $dbError
                    );
                }
                $snapshotKeys[$assetKey] = true;
            }

            foreach ($links as $link) {
                $linkedKey = $link['itemtype'] . ':' . $link['items_id'];
                if (
                    isset($snapshotKeys['Computer:' . $link['computers_id']])
                    && isset($snapshotKeys[$linkedKey])
                ) {
                    if (!$DB->insert('glpi_plugin_departmentassets_inventory_relations', [
                        'inventories_id' => $inventoryId,
                        'computers_id' => $link['computers_id'],
                        'linked_itemtype' => $link['itemtype'],
                        'linked_items_id' => $link['items_id'],
                        'relation_type' => 'computer_peripheral',
                        'snapshot_json' => json_encode($link, JSON_UNESCAPED_UNICODE),
                    ])) {
                        throw new RuntimeException('Cannot insert computer-device relation.');
                    }
                }
            }

            if (!$DB->update('glpi_plugin_departmentassets_inventories', [
                'status' => 'open',
                'snapshot_at' => $now,
                'date_mod' => $now,
            ], ['id' => $inventoryId, 'status' => 'snapshotting'])) {
                throw new RuntimeException('Cannot finalize inventory snapshot.');
            }
            if (!self::log($inventoryId, 'snapshot_created', 'Đã chốt snapshot tài sản và quan hệ thiết bị.')) {
                throw new RuntimeException('Cannot write inventory audit log.');
            }

            $DB->commit();
            $transactionStarted = false;
            return true;
        } catch (Throwable $e) {
            if ($transactionStarted) {
                try {
                    $DB->rollBack();
                } catch (Throwable $rollbackError) {
                    Toolbox::logInFile('departmentassets', 'Rollback failed: ' . $rollbackError->getMessage() . PHP_EOL);
                }
            }
            Toolbox::logInFile(
                'departmentassets',
                'Snapshot failed for inventory ' . $inventoryId . ': ' . $e->getMessage() . PHP_EOL
            );
            return false;
        }
    }
}
