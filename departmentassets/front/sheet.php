<?php
include('../../../inc/includes.php');
Session::checkCentralAccess();

global $DB, $CFG_GLPI;

function plugin_departmentassets_sheet_escape($value)
{
    // Decode pre-escaped GLPI dropdown/entity labels once, then escape safely for HTML.
    $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function plugin_departmentassets_sheet_status($status)
{
    $labels = [
        'pending' => 'Chưa kiểm',
        'checked' => 'Đã kiểm',
        'found' => 'Đã tìm thấy',
        'missing' => 'Không tìm thấy',
        'discrepancy' => 'Sai lệch',
    ];
    return $labels[$status] ?? $status;
}

$sheetId = (int) ($_GET['id'] ?? 0);
$sheet = $sheetId > 0 ? $DB->request([
    'SELECT' => ['id', 'inventories_id', 'entities_id', 'name', 'status', 'assigned_to', 'confirmed_by', 'confirmed_at'],
    'FROM' => 'glpi_plugin_departmentassets_inventory_sheets',
    'WHERE' => ['id' => $sheetId],
    'LIMIT' => 1,
])->current() : null;

if (!$sheet || !Session::haveAccessToEntity((int) $sheet['entities_id'])) {
    Html::displayNotFoundError();
    exit;
}

$inventoryId = (int) $sheet['inventories_id'];
$inventoryScope = getEntitiesRestrictCriteria('glpi_plugin_departmentassets_inventories');
$inventoryScope['id'] = $inventoryId;
$inventory = $DB->request([
    'SELECT' => ['id', 'name', 'code', 'status', 'snapshot_at'],
    'FROM' => 'glpi_plugin_departmentassets_inventories',
    'WHERE' => $inventoryScope,
    'LIMIT' => 1,
])->current();

if (!$inventory) {
    Html::displayNotFoundError();
    exit;
}

Html::header('Danh sách tài sản kiểm kê', $_SERVER['PHP_SELF'], 'tools', 'departmentassets_inventory');

$assets = [];
foreach ($DB->request([
    'SELECT' => ['id', 'itemtype', 'items_id', 'asset_entities_id', 'users_id', 'locations_id', 'snapshot_name', 'snapshot_serial', 'snapshot_otherserial'],
    'FROM' => 'glpi_plugin_departmentassets_inventory_assets',
    'WHERE' => [
        'inventories_id' => $inventoryId,
        'sheets_id' => $sheetId,
    ],
    'ORDER' => 'snapshot_name ASC',
]) as $asset) {
    $assets[(int) $asset['id']] = $asset;
}

$results = [];
if ($assets) {
    foreach ($DB->request([
        'SELECT' => ['inventory_assets_id', 'result_status', 'condition_status', 'actual_location', 'actual_user', 'note'],
        'FROM' => 'glpi_plugin_departmentassets_inventory_results',
        'WHERE' => ['inventory_assets_id' => array_keys($assets)],
    ]) as $result) {
        $results[(int) $result['inventory_assets_id']] = $result;
    }
}

$baseUrl = $CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/';
$entityName = Dropdown::getDropdownName('glpi_entities', (int) $sheet['entities_id']);

echo "<div class='container-fluid'>";
echo "<div class='d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3'>";
echo "<div><h2>Danh sách tài sản kiểm kê</h2><div class='text-muted'>" . plugin_departmentassets_sheet_escape($inventory['code']) . " · " . plugin_departmentassets_sheet_escape($sheet['name']) . "</div></div>";
echo "<a class='btn btn-secondary' href='" . plugin_departmentassets_sheet_escape($baseUrl . 'inventory.php?id=' . $inventoryId) . "'>Quay lại chi tiết đợt</a></div>";

echo "<div class='card mb-3'><div class='card-body'><div style='display:flex;flex-wrap:wrap;gap:1rem;align-items:stretch;'>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Đợt kiểm kê</div><strong>" . plugin_departmentassets_sheet_escape($inventory['name']) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Sheet / Entity</div><strong>" . plugin_departmentassets_sheet_escape($entityName) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Số tài sản</div><strong>" . count($assets) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Snapshot</div><strong>" . plugin_departmentassets_sheet_escape($inventory['snapshot_at'] ?: '—') . "</strong></div>";
echo "</div></div></div>";

echo "<div class='card'><div class='card-header d-flex align-items-center justify-content-between'><strong>Tài sản trong Sheet</strong><span class='text-muted small'>" . count($assets) . " bản ghi snapshot</span></div>";
echo "<div class='table-responsive'><table class='table table-hover table-striped mb-0' style='min-width:1250px;'>";
echo "<thead><tr><th>#</th><th>Loại</th><th>Tên tài sản (snapshot)</th><th>Serial</th><th>Other serial</th><th>Entity tài sản</th><th>Người sử dụng</th><th>Vị trí</th><th>Kết quả</th></tr></thead><tbody>";
if (!$assets) {
    echo "<tr><td colspan='9' class='text-center text-muted py-4'>Sheet chưa có tài sản snapshot.</td></tr>";
} else {
    $index = 0;
    foreach ($assets as $assetId => $asset) {
        $index++;
        $result = $results[$assetId] ?? [];
        $userName = (int) $asset['users_id'] > 0 ? getUserName((int) $asset['users_id']) : '—';
        $locationName = (int) $asset['locations_id'] > 0
            ? Dropdown::getDropdownName('glpi_locations', (int) $asset['locations_id'])
            : '—';
        $assetEntityName = Dropdown::getDropdownName('glpi_entities', (int) $asset['asset_entities_id']);
        $resultStatus = $result['result_status'] ?? 'missing_result';
        echo "<tr>";
        echo "<td>" . $index . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['itemtype']) . "</td>";
        echo "<td><strong>" . plugin_departmentassets_sheet_escape($asset['snapshot_name']) . "</strong></td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_serial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_otherserial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($assetEntityName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($userName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($locationName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape(plugin_departmentassets_sheet_status($resultStatus)) . "</td>";
        echo "</tr>";
    }
}
echo "</tbody></table></div></div>";
echo "</div>";
Html::footer();
