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
            `result_status` varchar(30) NOT NULL DEFAULT 'pending',
            `condition_status` varchar(30) NOT NULL DEFAULT '',
            `actual_location` varchar(255) NOT NULL DEFAULT '',
            `actual_user` varchar(255) NOT NULL DEFAULT '',
            `note` text,
            `checked_by` int unsigned NOT NULL DEFAULT 0,
            `checked_at` datetime DEFAULT NULL,
            `confirmed_by` int unsigned NOT NULL DEFAULT 0,
            `confirmed_at` datetime DEFAULT NULL,
            `date_mod` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_asset_result` (`inventory_assets_id`),
            KEY `result_status` (`result_status`)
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
        $inventory = $DB->request([
            'SELECT' => ['id', 'status'],
            'FROM' => 'glpi_plugin_departmentassets_inventories',
            'WHERE' => ['id' => $inventoryId],
            'LIMIT' => 1,
        ])->current();
        if (!$inventory || $inventory['status'] !== 'draft') {
            return false;
        }
        // Snapshot only from the same active Entity used to create the cycle.
        // A company-wide snapshot must be started from Root with recursive access.
        $activeEntity = (int) ($_SESSION['glpiactive_entity'] ?? 0);
        if ($activeEntity !== (int) $inventory['entities_id']) {
            return false;
        }
        require_once __DIR__ . '/asset.class.php';
        $assets = PluginDepartmentassetsAsset::getAssets();
        $sheets = [];
        $now = date('Y-m-d H:i:s');

        // Build a parent-computer map so linked peripherals are placed on the
        // same department sheet as their computer, regardless of User entity.
        $computerEntities = [];
        foreach ($assets as $asset) {
            if ($asset['itemtype'] === 'Computer') {
                $computerEntities[(int) $asset['id']] = (int) $asset['entities_id'];
            }
        }
        $peripheralParentEntity = [];
        if ($DB->tableExists('glpi_computers_items')) {
            foreach ($DB->request([
                'SELECT' => ['computers_id', 'itemtype', 'items_id'],
                'FROM' => 'glpi_computers_items',
            ]) as $link) {
                $computerId = (int) $link['computers_id'];
                if (isset($computerEntities[$computerId])) {
                    $key = (string) $link['itemtype'] . ':' . (int) $link['items_id'];
                    $peripheralParentEntity[$key] = $computerEntities[$computerId];
                }
            }
        }

        foreach ($assets as $asset) {
            $entityId = (int) $asset['entities_id'];
            $sheetEntityId = $peripheralParentEntity[
                $asset['itemtype'] . ':' . (int) $asset['id']
            ] ?? $entityId;
            if (!isset($sheets[$sheetEntityId])) {
                $sheetId = $DB->insert('glpi_plugin_departmentassets_inventory_sheets', [
                    'inventories_id' => $inventoryId,
                    'entities_id' => $sheetEntityId,
                    'name' => Dropdown::getDropdownName('glpi_entities', $sheetEntityId),
                    'status' => 'open',
                    'date_creation' => $now,
                ]);
                if (!$sheetId) {
                    return false;
                }
                $sheets[$sheetEntityId] = (int) $sheetId;
            }
            $snapshot = [
                'itemtype' => $asset['itemtype'],
                'items_id' => (int) $asset['id'],
                'name' => $asset['name'],
                'serial' => $asset['serial'],
                'otherserial' => $asset['otherserial'],
                'entities_id' => $entityId,
                'sheet_entities_id' => $sheetEntityId,
                'locations_id' => (int) $asset['locations_id'],
                'users_id' => (int) $asset['users_id'],
                'groups_id' => (int) $asset['groups_id'],
                'states_id' => (int) $asset['states_id'],
                'use_date' => $asset['use_date'],
                'date_mod' => $asset['date_mod'],
                'date_creation' => $asset['date_creation'],
            ];
            $assetRowId = $DB->insert('glpi_plugin_departmentassets_inventory_assets', [
                'inventories_id' => $inventoryId,
                'sheets_id' => $sheets[$sheetEntityId],
                'itemtype' => $asset['itemtype'],
                'items_id' => (int) $asset['id'],
                'asset_entities_id' => $entityId,
                'users_id' => (int) $asset['users_id'],
                'locations_id' => (int) $asset['locations_id'],
                'snapshot_name' => $asset['name'],
                'snapshot_serial' => $asset['serial'],
                'snapshot_otherserial' => $asset['otherserial'],
                'snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                'date_creation' => $now,
            ]);
            if (!$assetRowId) {
                return false;
            }
            if (!$DB->insert('glpi_plugin_departmentassets_inventory_results', [
                'inventory_assets_id' => (int) $assetRowId,
                'result_status' => 'pending',
                'date_mod' => $now,
            ])) {
                return false;
            }
        }

        // Keep only computer-device relations whose two endpoints are in this snapshot.
        if ($DB->tableExists('glpi_computers_items')) {
            foreach ($DB->request([
                'SELECT' => ['computers_id', 'itemtype', 'items_id'],
                'FROM' => 'glpi_computers_items',
            ]) as $link) {
                $computerId = (int) $link['computers_id'];
                $linkedId = (int) $link['items_id'];
                $linkedType = (string) $link['itemtype'];
                $computerExists = $DB->request([
                    'SELECT' => ['id'],
                    'FROM' => 'glpi_plugin_departmentassets_inventory_assets',
                    'WHERE' => ['inventories_id' => $inventoryId, 'itemtype' => 'Computer', 'items_id' => $computerId],
                    'LIMIT' => 1,
                ])->current();
                $linkedExists = $DB->request([
                    'SELECT' => ['id'],
                    'FROM' => 'glpi_plugin_departmentassets_inventory_assets',
                    'WHERE' => ['inventories_id' => $inventoryId, 'itemtype' => $linkedType, 'items_id' => $linkedId],
                    'LIMIT' => 1,
                ])->current();
                if ($computerExists && $linkedExists) {
                    $DB->insert('glpi_plugin_departmentassets_inventory_relations', [
                        'inventories_id' => $inventoryId,
                        'computers_id' => $computerId,
                        'linked_itemtype' => $linkedType,
                        'linked_items_id' => $linkedId,
                        'relation_type' => 'computer_peripheral',
                        'snapshot_json' => json_encode($link, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        }
        $DB->update('glpi_plugin_departmentassets_inventories', [
            'status' => 'open',
            'snapshot_at' => $now,
            'date_mod' => $now,
        ], ['id' => $inventoryId]);
        self::log($inventoryId, 'snapshot_created', 'Đã chốt snapshot tài sản và quan hệ thiết bị.');
        return true;
    }
}
