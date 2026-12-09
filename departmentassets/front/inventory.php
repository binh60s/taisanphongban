<?php
include('../../../inc/includes.php');
Session::checkCentralAccess();

global $DB, $CFG_GLPI;

function plugin_departmentassets_detail_escape($value)
{
    // Dropdown::getDropdownName() may already return HTML entities (for example &#62;).
    // Decode once, then escape for safe HTML output to avoid displaying &#62; literally.
    $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function plugin_departmentassets_detail_status($status)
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

$inventoryId = (int) ($_GET['id'] ?? 0);
$inventoryScope = getEntitiesRestrictCriteria('glpi_plugin_departmentassets_inventories');
$inventoryScope['id'] = $inventoryId;
$inventory = $inventoryId > 0 ? $DB->request([
    'SELECT' => ['id', 'name', 'code', 'entities_id', 'status', 'planned_start', 'planned_end', 'snapshot_at', 'date_creation'],
    'FROM' => 'glpi_plugin_departmentassets_inventories',
    'WHERE' => $inventoryScope,
    'LIMIT' => 1,
])->current() : null;

if (!$inventory) {
    Html::displayNotFoundError();
    exit;
}

Html::header('Chi tiết đợt kiểm kê', $_SERVER['PHP_SELF'], 'tools', 'departmentassets_inventory');

$sheetRows = [];
$assetIds = [];
foreach ($DB->request([
    'SELECT' => ['id', 'inventories_id', 'entities_id', 'name', 'status', 'assigned_to', 'confirmed_by', 'confirmed_at'],
    'FROM' => 'glpi_plugin_departmentassets_inventory_sheets',
    'WHERE' => ['inventories_id' => $inventoryId],
    'ORDER' => 'name ASC',
]) as $sheet) {
    // A sheet is visible only when the current profile can access its Entity.
    if (!Session::haveAccessToEntity((int) $sheet['entities_id'])) {
        continue;
    }
    $sheet['assets'] = 0;
    $sheet['pending'] = 0;
    $sheet['checked'] = 0;
    $sheet['exceptions'] = 0;
    $sheetRows[(int) $sheet['id']] = $sheet;
}

if ($sheetRows) {
    foreach ($DB->request([
        'SELECT' => ['id', 'sheets_id'],
        'FROM' => 'glpi_plugin_departmentassets_inventory_assets',
        'WHERE' => [
            'inventories_id' => $inventoryId,
            'sheets_id' => array_keys($sheetRows),
        ],
    ]) as $assetRow) {
        $sheetId = (int) $assetRow['sheets_id'];
        $assetIds[(int) $assetRow['id']] = $sheetId;
        $sheetRows[$sheetId]['assets']++;
    }

    if ($assetIds) {
        foreach ($DB->request([
            'SELECT' => ['inventory_assets_id', 'result_status'],
            'FROM' => 'glpi_plugin_departmentassets_inventory_results',
            'WHERE' => ['inventory_assets_id' => array_keys($assetIds)],
        ]) as $result) {
            $sheetId = $assetIds[(int) $result['inventory_assets_id']] ?? 0;
            if (!$sheetId || !isset($sheetRows[$sheetId])) {
                continue;
            }
            $status = (string) $result['result_status'];
            if ($status === 'pending') {
                $sheetRows[$sheetId]['pending']++;
            } elseif (in_array($status, ['missing', 'discrepancy'], true)) {
                $sheetRows[$sheetId]['exceptions']++;
            } else {
                $sheetRows[$sheetId]['checked']++;
            }
        }
    }
}

$totalAssets = count($assetIds);
$totalPending = 0;
$totalChecked = 0;
$totalExceptions = 0;
foreach ($sheetRows as $sheet) {
    $totalPending += $sheet['pending'];
    $totalChecked += $sheet['checked'];
    $totalExceptions += $sheet['exceptions'];
}

$statusLabels = ['draft' => 'Nháp', 'snapshotting' => 'Đang tạo snapshot', 'open' => 'Đang kiểm kê', 'locked' => 'Đã khóa', 'closed' => 'Đã đóng'];
$entityName = Dropdown::getDropdownName('glpi_entities', (int) $inventory['entities_id']);
$baseUrl = $CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/';

echo "<div class='container-fluid'>";
echo "<div class='d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3'>";
echo "<div><h2>Chi tiết đợt kiểm kê</h2><div class='text-muted'>" . plugin_departmentassets_detail_escape($inventory['code']) . "</div></div>";
echo "<a class='btn btn-secondary' href='inventories.php'>Quay lại danh sách đợt</a></div>";

echo "<div class='card mb-3'><div class='card-body'>";
echo "<h4 class='mb-3'>" . plugin_departmentassets_detail_escape($inventory['name']) . "</h4>";
echo "<div style='display:flex;flex-wrap:wrap;gap:1rem;align-items:stretch;'>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Entity quản lý</div><strong>" . plugin_departmentassets_detail_escape($entityName) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Trạng thái</div><strong>" . plugin_departmentassets_detail_escape($statusLabels[$inventory['status']] ?? $inventory['status']) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Số Sheet hiển thị</div><strong>" . count($sheetRows) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Tổng tài sản</div><strong>" . $totalAssets . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted small'>Thời điểm snapshot</div><strong>" . plugin_departmentassets_detail_escape($inventory['snapshot_at'] ?: '—') . "</strong></div>";
echo "</div></div></div>";

echo "<div style='display:flex;flex-wrap:wrap;gap:1rem;margin-bottom:1rem;'>";
foreach ([
    ['Tổng tài sản', $totalAssets],
    ['Chưa kiểm', $totalPending],
    ['Đã kiểm', $totalChecked],
    ['Sai lệch / không tìm thấy', $totalExceptions],
] as $metric) {
    echo "<div class='card h-100' style='flex:1 1 220px;min-width:220px;'><div class='card-body'><div class='text-muted small'>" . plugin_departmentassets_detail_escape($metric[0]) . "</div><div class='fs-4 fw-semibold'>" . (int) $metric[1] . "</div></div></div>";
}
echo "</div>";

echo "<div class='card'><div class='card-header d-flex align-items-center justify-content-between'><strong>Danh sách Sheet theo Entity</strong><span class='text-muted small'>" . count($sheetRows) . " Sheet</span></div>";
echo "<div class='table-responsive'><table class='table table-hover table-striped mb-0' style='min-width:1050px;'>";
echo "<thead><tr><th>Sheet</th><th>Entity</th><th class='text-end'>Tài sản</th><th class='text-end'>Chưa kiểm</th><th class='text-end'>Đã kiểm</th><th class='text-end'>Sai lệch</th><th>Trạng thái</th><th></th></tr></thead><tbody>";
if (!$sheetRows) {
    echo "<tr><td colspan='8' class='text-center text-muted py-4'>Không có Sheet trong phạm vi Entity được phép truy cập.</td></tr>";
} else {
    foreach ($sheetRows as $sheet) {
        $sheetEntityName = Dropdown::getDropdownName('glpi_entities', (int) $sheet['entities_id']);
        $sheetUrl = $baseUrl . 'sheet.php?id=' . (int) $sheet['id'];
        echo "<tr>";
        echo "<td><a href='" . plugin_departmentassets_detail_escape($sheetUrl) . "'><strong>" . plugin_departmentassets_detail_escape($sheet['name']) . "</strong></a></td>";
        echo "<td>" . plugin_departmentassets_detail_escape($sheetEntityName) . "</td>";
        echo "<td class='text-end'>" . (int) $sheet['assets'] . "</td>";
        echo "<td class='text-end'>" . (int) $sheet['pending'] . "</td>";
        echo "<td class='text-end'>" . (int) $sheet['checked'] . "</td>";
        echo "<td class='text-end'>" . (int) $sheet['exceptions'] . "</td>";
        echo "<td>" . plugin_departmentassets_detail_escape($sheet['status']) . "</td>";
        echo "<td class='text-end'><a class='btn btn-sm btn-outline-primary' href='" . plugin_departmentassets_detail_escape($sheetUrl) . "'>Xem tài sản</a></td>";
        echo "</tr>";
    }
}
echo "</tbody></table></div></div>";
echo "</div>";
Html::footer();
