<?php

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginDepartmentassetsMenu extends CommonGLPI
{
    public static function getTypeName($nb = 0)
    {
        return 'Tài sản phòng ban';
    }

    public static function getMenuName()
    {
        return 'Tài sản phòng ban';
    }

    public static function getMenuContent()
    {
        $assetsUrl = Plugin::getWebDir('departmentassets', false)
            . '/front/myassets.php';
        $inventoryUrl = Plugin::getWebDir('departmentassets', false)
            . '/front/inventories.php';

        return [
            'title' => self::getMenuName(),
            'page'  => $assetsUrl,
            'links' => [
                'search' => $assetsUrl,
            ],
            'options' => [
                'inventory' => [
                    'icon'  => 'ti ti-clipboard-check',
                    'title' => 'Quản lý kiểm kê',
                    'page'  => $inventoryUrl,
                ],
            ],
            'icon' => 'ti ti-list',
        ];
    }
}
