<?php

include('../../../inc/includes.php');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['_glpi_csrf_token'] ?? '';

    Toolbox::logInFile(
        'departmentassets-debug',
        sprintf(
            "EARLY token_present=%d session_match=%d token_count=%d\n",
            (is_string($csrf) && $csrf !== '') ? 1 : 0,
            (is_string($csrf) && $csrf !== ''
                && isset($_SESSION['glpicsrftokens'][$csrf])) ? 1 : 0,
            isset($_SESSION['glpicsrftokens'])
                ? count($_SESSION['glpicsrftokens'])
                : 0
        )
    );
}


Session::checkCentralAccess();

require_once(__DIR__ . '/../inc/asset.class.php');
require_once(__DIR__ . '/../inc/preference.class.php');

global $DB;

function plugin_departmentassets_escape($value)
{
    return htmlspecialchars(
        html_entity_decode(
            (string) $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        ),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function plugin_departmentassets_dropdown($table, $id)
{
    if (!$id) {
        return '';
    }

    return Dropdown::getDropdownName($table, $id);
}

function plugin_departmentassets_username($id)
{
    if (!$id) {
        return '';
    }

    return getUserName($id);
}

function plugin_departmentassets_itemtype_name($itemtype)
{
    $item = getItemForItemtype($itemtype);

    if ($item && method_exists($item, 'getTypeName')) {
        return $item->getTypeName(1);
    }

    return $itemtype;
}

function plugin_departmentassets_cell($column, $asset)
{

    switch ($column) {
        case 'itemtype':
            return plugin_departmentassets_itemtype_name($asset['itemtype']);

        case 'name':
            return $asset['name'];

        case 'serial':
            return $asset['serial'];

        case 'otherserial':
            return $asset['otherserial'];

        case 'locations_id':
            return plugin_departmentassets_dropdown(
                'glpi_locations',
                $asset['locations_id']
            );

        case 'users_id':
            return plugin_departmentassets_username($asset['users_id']);

        case 'user_department':
            return plugin_departmentassets_dropdown(
                'glpi_entities',
                $asset['user_department_id']
            );

        case 'groups_id':
            return plugin_departmentassets_dropdown(
                'glpi_groups',
                $asset['groups_id']
            );

        case 'states_id':
            return plugin_departmentassets_dropdown(
                'glpi_states',
                $asset['states_id']
            );

        default:
            return '';
    }
}

$availableColumns = PluginDepartmentassetsPreference::getAvailableColumns();
$defaultColumns = PluginDepartmentassetsPreference::getDefaults();
$preferenceTable = 'glpi_plugin_departmentassets_preferences';

// Đọc cấu hình cột riêng của tài khoản hiện tại.
$columns = $defaultColumns;

if ($DB->tableExists($preferenceTable)) {
    $columns = PluginDepartmentassetsPreference::getForUser(
        Session::getLoginUserID()
    );
}

$message = '';
/*
 * Lưu cấu hình cột của tài khoản hiện tại.
 */

$csrf = $_POST['_glpi_csrf_token'] ?? '';
$csrfExists = is_string($csrf)
    && $csrf !== ''
    && isset($_SESSION['glpicsrftokens'][$csrf]);

$postedHash = is_string($csrf) && $csrf !== ''
    ? hash('sha256', $csrf)
    : '';

$expectedHash = $_SESSION['departmentassets_form_csrf_hash'] ?? '';

$sameAsForm = (
    $postedHash !== ''
    && $expectedHash !== ''
    && hash_equals($expectedHash, $postedHash)
);

Toolbox::logInFile(
    'departmentassets-debug',
    sprintf(
        "token_present=%d session_match=%d posted_matches_form=%d token_count=%d\n",
        ($csrf !== '' ? 1 : 0),
        ($csrfExists ? 1 : 0),
        ($sameAsForm ? 1 : 0),
        isset($_SESSION['glpicsrftokens'])
            ? count($_SESSION['glpicsrftokens'])
            : 0
    )
);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_columns'])) {

    if (!$DB->tableExists($preferenceTable)) {
        $message = 'Bảng cấu hình chưa được tạo. Hãy cài đặt plugin trước.';
    } else {
        $submitted = $_POST['columns'] ?? [];
        $orderedColumns = [];

        foreach ($availableColumns as $column => $label) {
            if (
                isset($submitted[$column])
                && isset($submitted[$column]['enabled'])
            ) {
                $orderedColumns[] = [
                    'column'   => $column,
                    'order'    => isset($submitted[$column]['order'])
                        ? (int) $submitted[$column]['order']
                        : 999,
                    'position' => count($orderedColumns),
                ];
            }
        }

        usort($orderedColumns, function ($a, $b) {
            if ($a['order'] === $b['order']) {
                return $a['position'] <=> $b['position'];
            }

            return $a['order'] <=> $b['order'];
        });

        $columnsToSave = array_column($orderedColumns, 'column');

        if (empty($columnsToSave)) {
            $message = 'Bạn cần chọn ít nhất một cột.';
        } else {
            $saved = PluginDepartmentassetsPreference::saveForUser(
                Session::getLoginUserID(),
                $columnsToSave
            );

            if ($saved) {
                Html::redirect(
                    $CFG_GLPI['root_doc']
                    . '/plugins/departmentassets/front/myassets.php'
                );
            } else {
                $message = 'Không thể lưu cấu hình. Vui lòng thử lại.';
            }
        }
    }
}


/*
 * Lấy dữ liệu tài sản.
 */
$assets = PluginDepartmentassetsAsset::getAssets();

Html::header('Tài sản phòng ban');

echo "<div class='container-fluid' style='padding-left: 24px;'>";
echo "<div class='page-header mb-3'>";
echo "<h2>Tài sản phòng ban</h2>";
echo "</div>";

if ($message !== '') {
    echo "<div class='alert alert-info'>";
    echo plugin_departmentassets_escape($message);
    echo "</div>";
}

/*
 * Biểu mẫu tùy chỉnh cột.
 */
echo "<div class='card mb-3'>";
echo "<div class='card-header'>";
echo "<button type='button' ";
echo "class='btn btn-link p-0 text-decoration-none text-body' ";
echo "data-bs-toggle='collapse' ";
echo "data-bs-target='#departmentassets-columns' ";
echo "aria-expanded='false' ";
echo "aria-controls='departmentassets-columns'>";
echo "<strong>Tùy chỉnh cột hiển thị</strong>";
echo "</button>";
echo "</div>";

echo "<div class='collapse' id='departmentassets-columns'>";
echo "<div class='card-body' style='padding-left: 24px;'>";
echo "<form method='post' action=''>";

$csrfToken = Session::getNewCSRFToken();
echo Html::hidden('_glpi_csrf_token', ['value' => $csrfToken]);

echo "<div class='table-responsive' style='padding-left: 24px;'>";
echo "<table class='table table-sm table-bordered'>";
echo "<thead><tr>";
echo "<th>Hiển thị</th>";
echo "<th>Tên cột</th>";
echo "<th>Thứ tự</th>";
echo "</tr></thead><tbody>";

foreach ($availableColumns as $column => $label) {
    $checked = in_array($column, $columns, true);
    $order = array_search($column, $columns, true);
    if ($order !== false) {
        $order++;
    }

    if ($order === false) {
        $order = count($columns) + array_search(
            $column,
            array_keys($availableColumns),
            true
        ) + 1;
    }

    echo "<tr>";

    echo "<td>";
    echo "<input type='checkbox' ";
    echo "name='columns[" . plugin_departmentassets_escape($column) . "][enabled]' ";
    echo "value='1' " . ($checked ? "checked" : "") . ">";
    echo "</td>";

    echo "<td>" . plugin_departmentassets_escape($label) . "</td>";

    echo "<td>";
    echo "<input type='number' min='1' max='99' ";
    echo "name='columns[" . plugin_departmentassets_escape($column) . "][order]' ";
    echo "value='" . (int) $order . "' ";
    echo "class='form-control form-control-sm' style='width:90px'>";
    echo "</td>";

    echo "</tr>";
}

echo "</tbody></table>";
echo "</div>";

echo "<button type='submit' name='save_columns' value='1' ";
echo "class='btn btn-primary'>";
echo "Lưu cấu hình cột";
echo "</button>";

echo "</form>";
echo "</div>"; // card-body
echo "</div>"; // collapse
echo "</div>"; // card

echo "</form>";
echo "</div>";
echo "</div>";

/*
 * Danh sách tài sản.
 */
echo "<div class='mb-3' style='padding-left: 24px;'>";
echo "<strong>Tổng số bản ghi: " . count($assets) . "</strong>";
echo "</div>";

echo "<div class='table-responsive' style='padding-left: 24px;'>";
echo "<table class='table table-hover table-striped table-bordered'>";
echo "<thead><tr>";

foreach ($columns as $column) {
    echo "<th>" . plugin_departmentassets_escape(
        $availableColumns[$column]
    ) . "</th>";
}

echo "</tr></thead><tbody>";

if (empty($assets)) {
    echo "<tr><td colspan='" . count($columns) . "'>";
    echo "Chưa có tài sản trong phạm vi phòng ban được phân quyền.";
    echo "</td></tr>";
} else {
    foreach ($assets as $asset) {
        echo "<tr>";

        foreach ($columns as $column) {
            $value = plugin_departmentassets_cell($column, $asset);

            echo "<td>" . plugin_departmentassets_escape($value) . "</td>";
        }

        echo "</tr>";
    }
}

echo "</tbody></table>";
echo "</div>";
echo "</div>";

Html::footer();
