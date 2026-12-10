<?php

function plugin_departmentassets_install()
{
    global $DB;

    $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_departmentassets_preferences` (
        `id` int unsigned NOT NULL AUTO_INCREMENT,
        `users_id` int unsigned NOT NULL,
        `columns_order` text,
        `columns_visible` text,
        `date_mod` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `users_id` (`users_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$DB->queryOrDie($query, "Create department assets preferences table")) {
        return false;
    }

    require_once __DIR__ . '/inc/inventory.class.php';
    return PluginDepartmentassetsInventory::installSchema();
}

/**
 * Upgrade schema without uninstalling or deleting existing inventory records.
 */
function plugin_departmentassets_update()
{
    require_once __DIR__ . '/inc/inventory.class.php';
    return PluginDepartmentassetsInventory::installScopeSchema();
}

/**
 * Keep inventory history and user preferences when uninstalling the plugin.
 * Data removal must be an explicit, separately backed-up administrative task.
 */
function plugin_departmentassets_uninstall()
{
    return true;
}
