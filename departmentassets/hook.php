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

    return true;
}

function plugin_departmentassets_uninstall()
{
    global $DB;

    $query = "DROP TABLE IF EXISTS `glpi_plugin_departmentassets_preferences`";

    if (!$DB->queryOrDie($query, "Drop department assets preferences table")) {
        return false;
    }

    return true;
}
