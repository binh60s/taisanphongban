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
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Đợt kiểm kê</div><strong>" . plugin_departmentassets_sheet_escape($inventory['name']) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Sheet / Entity</div><strong>" . plugin_departmentassets_sheet_escape($entityName) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Số tài sản</div><strong>" . count($assets) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Snapshot</div><strong>" . plugin_departmentassets_sheet_escape($inventory['snapshot_at'] ?: '—') . "</strong></div>";
echo "</div></div></div>";

echo "<div class='card'><div class='card-header d-flex align-items-center justify-content-between'><strong>Tài sản trong Sheet</strong><span class='text-muted'>" . count($assets) . " bản ghi snapshot</span></div>";
echo "<div class='table-responsive'><table class='table table-hover table-striped mb-0' style='min-width:1250px;'>";
echo "<thead><tr>";
echo "<th>#</th>";
echo "<th data-sort-index='1' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Loại <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='2' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Vị trí <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='3' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Tên tài sản (snapshot) <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='4' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Serial <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='5' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Other serial <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='6' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Entity tài sản <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='7' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Người sử dụng <span class='sheet-sort-indicator'>↕</span></th>";
echo "<th data-sort-index='8' tabindex='0' role='button' style='cursor:pointer;white-space:nowrap;'>Kết quả <span class='sheet-sort-indicator'>↕</span></th>";
echo "</tr></thead><tbody>";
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
        echo "<tr class='sheet-asset-row'>";
        echo "<td class='sheet-row-number'>" . $index . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['itemtype']) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($locationName) . "</td>";
        echo "<td><strong>" . plugin_departmentassets_sheet_escape($asset['snapshot_name']) . "</strong></td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_serial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_otherserial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($assetEntityName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($userName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape(plugin_departmentassets_sheet_status($resultStatus)) . "</td>";
        echo "</tr>";
    }
}
echo "</tbody></table></div></div>";
echo "</div>";

echo <<<'HTML'
<script>
(function () {
    const table = document.querySelector('.table-responsive table');
    if (!table) {
        return;
    }

    const tbody = table.querySelector('tbody');
    const headers = table.querySelectorAll('thead th[data-sort-index]');

    if (!tbody || !headers.length) {
        return;
    }

    const collator = new Intl.Collator('vi', {
        numeric: true,
        sensitivity: 'base'
    });

    function sortTable(header) {
        const columnIndex = Number(header.dataset.sortIndex);
        const currentDirection = header.dataset.sortDirection;
        const direction = currentDirection === 'asc' ? 'desc' : 'asc';

        const rows = Array.from(
            tbody.querySelectorAll('tr.sheet-asset-row')
        );

        rows.sort(function (rowA, rowB) {
            const valueA = rowA.cells[columnIndex].textContent.trim();
            const valueB = rowB.cells[columnIndex].textContent.trim();

            return collator.compare(valueA, valueB) *
                (direction === 'asc' ? 1 : -1);
        });

        rows.forEach(function (row, index) {
            tbody.appendChild(row);
            row.querySelector('.sheet-row-number').textContent = index + 1;
        });

        headers.forEach(function (item) {
            item.dataset.sortDirection = '';
            item.setAttribute('aria-sort', 'none');

            const indicator = item.querySelector('.sheet-sort-indicator');
            if (indicator) {
                indicator.textContent = '↕';
            }
        });

        header.dataset.sortDirection = direction;
        header.setAttribute(
            'aria-sort',
            direction === 'asc' ? 'ascending' : 'descending'
        );

        const indicator = header.querySelector('.sheet-sort-indicator');
        if (indicator) {
            indicator.textContent = direction === 'asc' ? '↑' : '↓';
        }
    }

    headers.forEach(function (header) {
        header.addEventListener('click', function () {
            sortTable(header);
        });

        header.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                sortTable(header);
            }
        });
    });
})();
</script>
HTML;

Html::footer();
