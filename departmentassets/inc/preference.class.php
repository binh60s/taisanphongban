<?php

class PluginDepartmentassetsPreference
{
    public static function getAvailableColumns()
    {
        return [
            'itemtype'          => 'Loại tài sản',
            'name'              => 'Tên tài sản',
            'serial'            => 'Số sê-ri',
            'otherserial'       => 'Mã quản lý',
            'ref'               => 'Mã danh mục',
            'entered_quantity'  => 'Số lượng đã nhập',
            'locations_id'       => 'Vị trí',
            'users_id'          => 'Người sử dụng',
            'groups_id'         => 'Nhóm',
            'states_id'         => 'Tình trạng',
        ];
    }

    public static function getDefaults()
    {
        return [
            'itemtype',
            'name',
            'serial',
            'otherserial',
            'ref',
            'entered_quantity',
            'locations_id',
            'users_id',
            'groups_id',
            'states_id',
        ];
    }

    public static function getForUser($users_id)
    {
        global $DB;

        $defaults = self::getDefaults();

        $iterator = $DB->request([
            'SELECT' => ['columns_order', 'columns_visible'],
            'FROM'   => 'glpi_plugin_departmentassets_preferences',
            'WHERE'  => ['users_id' => (int) $users_id],
            'LIMIT'  => 1,
        ]);

        $row = $iterator->current();

        if (!$row) {
            return $defaults;
        }

        $order = json_decode($row['columns_order'] ?? '', true);
        $visible = json_decode($row['columns_visible'] ?? '', true);

        if (!is_array($order) || !is_array($visible)) {
            return $defaults;
        }

        $available = self::getAvailableColumns();
        $result = [];

        foreach ($order as $column) {
            if (
                is_string($column)
                && isset($available[$column])
                && in_array($column, $visible, true)
                && !in_array($column, $result, true)
            ) {
                $result[] = $column;
            }
        }

        return $result ?: $defaults;
    }

    public static function saveForUser($users_id, $columns)
    {
        global $DB;

        $available = self::getAvailableColumns();
        $clean = [];

        if (is_array($columns)) {
            foreach ($columns as $column) {
                if (
                    is_string($column)
                    && isset($available[$column])
                    && !in_array($column, $clean, true)
                ) {
                    $clean[] = $column;
                }
            }
        }

        if (!$clean) {
            $clean = self::getDefaults();
        }

        $users_id = (int) $users_id;
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);

        $iterator = $DB->request([
            'SELECT' => ['id'],
            'FROM'   => 'glpi_plugin_departmentassets_preferences',
            'WHERE'  => ['users_id' => $users_id],
            'LIMIT'  => 1,
        ]);

        $row = $iterator->current();

        $data = [
            'columns_order'   => $json,
            'columns_visible' => $json,
            'date_mod'        => date('Y-m-d H:i:s'),
        ];

        if ($row) {
            return $DB->update(
                'glpi_plugin_departmentassets_preferences',
                $data,
                ['id' => (int) $row['id']]
            );
        }

        $data['users_id'] = $users_id;

        return $DB->insert(
            'glpi_plugin_departmentassets_preferences',
            $data
        );
    }
}
