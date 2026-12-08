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
        $url = Plugin::getWebDir('departmentassets', false)
            . '/front/myassets.php';

        return [
            'title' => self::getMenuName(),
            'page'  => $url,
            'links' => [
                'search' => $url,
            ],
            'icon'  => 'ti ti-list',
        ];
    }
}
