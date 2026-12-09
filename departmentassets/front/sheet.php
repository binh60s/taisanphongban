<?php
include('../../../inc/includes.php');
Session::checkCentralAccess();

global $DB, $CFG_GLPI;

function plugin_departmentassets_sheet_escape($value)
{
    $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function plugin_departmentassets_sheet_status($status)
{
    $labels = [
        'pending' => 'Chưa kiểm',
        'checked' => 'Đã kiểm',
        'found' => 'Có',
        'missing' => 'Không',
        'discrepancy' => 'Sai lệch',
    ];
    return $labels[$status] ?? $status;
}

$sheetId = (int) ($_GET['id'] ?? $_POST['sheet_id'] ?? 0);
$sheet = $sheetId > 0 ? $DB->request([
    'SELECT' => ['id', 'inventories_id', 'entities_id', 'name', 'status'],
    'FROM' => 'glpi_plugin_departmentassets_inventory_sheets',
    'WHERE' => ['id' => $sheetId],
    'LIMIT' => 1,
])->current() : null;

if (!$sheet || !Session::haveAccessToEntity((int) $sheet['entities_id'])) {
    Html::displayNotFoundError();
    exit;
}

$sheetId = (int) $sheet['id'];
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

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_asset_result'])) {
    // Re-check both permissions and inventory state on every save request.
    if (!Session::haveAccessToEntity((int) $sheet['entities_id'])) {
        Html::displayErrorAndDie(__('You do not have permission to perform this action.'));
    }

    $currentInventory = $DB->request([
        'SELECT' => ['id', 'status'],
        'FROM' => 'glpi_plugin_departmentassets_inventories',
        'WHERE' => ['id' => $inventoryId],
        'LIMIT' => 1,
    ])->current();

    if (!$currentInventory || $currentInventory['status'] !== 'open') {
        $message = 'Đợt kiểm kê đã khóa hoặc không còn ở trạng thái Đang kiểm kê. Không thể lưu thay đổi.';
        $messageType = 'warning';
    } else {
        $assetId = (int) $_POST['save_asset_result'];
        $asset = $DB->request([
            'SELECT' => ['id'],
            'FROM' => 'glpi_plugin_departmentassets_inventory_assets',
            'WHERE' => [
                'id' => $assetId,
                'inventories_id' => $inventoryId,
                'sheets_id' => $sheetId,
            ],
            'LIMIT' => 1,
        ])->current();

        $postedStatus = (string) ($_POST['result_status'][$assetId] ?? '');
        $allowedStatuses = ['pending', 'found', 'missing'];
        if (!$asset) {
            $message = 'Không tìm thấy tài sản thuộc Sheet này. Không có dữ liệu nào được lưu.';
            $messageType = 'danger';
        } elseif (!in_array($postedStatus, $allowedStatuses, true)) {
            $message = 'Kết quả không hợp lệ. Vui lòng chọn Chưa kiểm, Có hoặc Không.';
            $messageType = 'danger';
        } else {
            $note = trim((string) ($_POST['note'][$assetId] ?? ''));
            $now = date('Y-m-d H:i:s');
            $userId = (int) Session::getLoginUserID();
            $resultRow = $DB->request([
                'SELECT' => ['id'],
                'FROM' => 'glpi_plugin_departmentassets_inventory_results',
                'WHERE' => ['inventory_assets_id' => $assetId],
                'LIMIT' => 1,
            ])->current();

            $values = [
                'result_status' => $postedStatus,
                'note' => $note,
                'checked_by' => $postedStatus === 'pending' ? 0 : $userId,
                'checked_at' => $postedStatus === 'pending' ? null : $now,
                'date_mod' => $now,
            ];

            if ($resultRow) {
                $saved = $DB->update(
                    'glpi_plugin_departmentassets_inventory_results',
                    $values,
                    ['inventory_assets_id' => $assetId]
                );
            } else {
                $values['inventory_assets_id'] = $assetId;
                $saved = $DB->insert('glpi_plugin_departmentassets_inventory_results', $values);
            }

            if ($saved) {
                Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/sheet.php?id=' . $sheetId . '&saved=1');
            }
            $message = 'Không lưu được kết quả. MariaDB error ' . $DB->errno() . ': ' . $DB->error();
            $messageType = 'danger';
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $message = 'Đã lưu kết quả kiểm kê và cập nhật người/thời điểm lưu gần nhất.';
    $messageType = 'success';
}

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
        'SELECT' => ['inventory_assets_id', 'result_status', 'note', 'checked_by', 'checked_at'],
        'FROM' => 'glpi_plugin_departmentassets_inventory_results',
        'WHERE' => ['inventory_assets_id' => array_keys($assets)],
    ]) as $result) {
        $results[(int) $result['inventory_assets_id']] = $result;
    }
}

$baseUrl = $CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/';
$entityName = Dropdown::getDropdownName('glpi_entities', (int) $sheet['entities_id']);
$isEditable = $inventory['status'] === 'open';

Html::header('Danh sách tài sản kiểm kê', $_SERVER['PHP_SELF'], 'tools', 'departmentassets_inventory');

echo "<div class='container-fluid'>";
echo "<div class='d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3'>";
echo "<div><h2>Danh sách tài sản kiểm kê</h2><div class='text-muted'>" . plugin_departmentassets_sheet_escape($inventory['code']) . " · " . plugin_departmentassets_sheet_escape($sheet['name']) . "</div></div>";
echo "<a class='btn btn-secondary' href='" . plugin_departmentassets_sheet_escape($baseUrl . 'inventory.php?id=' . $inventoryId) . "'>Quay lại chi tiết đợt</a></div>";

if ($message !== '') {
    echo "<div class='alert alert-" . plugin_departmentassets_sheet_escape($messageType) . "'>" . plugin_departmentassets_sheet_escape($message) . "</div>";
}

echo "<div class='card mb-3'><div class='card-body'><div style='display:flex;flex-wrap:wrap;gap:1rem;align-items:stretch;'>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Đợt kiểm kê</div><strong>" . plugin_departmentassets_sheet_escape($inventory['name']) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Sheet / Entity</div><strong>" . plugin_departmentassets_sheet_escape($entityName) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Số tài sản</div><strong>" . count($assets) . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Snapshot</div><strong>" . plugin_departmentassets_sheet_escape($inventory['snapshot_at'] ?: '—') . "</strong></div>";
echo "<div style='flex:1 1 220px;min-width:220px;overflow-wrap:anywhere;'><div class='text-muted'>Trạng thái</div><strong>" . ($isEditable ? 'Đang kiểm kê – được phép cập nhật' : 'Đã khóa – chỉ xem') . "</strong></div>";
echo "</div></div></div>";

echo "<div class='card'><div class='card-header d-flex align-items-center justify-content-between'><strong>Tài sản trong Sheet</strong><span class='text-muted'>" . count($assets) . " bản ghi snapshot</span></div>";
if ($isEditable && $assets) {
    echo "<form method='post'>";
    echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]);
    echo Html::hidden('sheet_id', ['value' => $sheetId]);
}
echo "<div class='table-responsive'><table class='table table-hover table-striped mb-0' style='min-width:1900px;'>";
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
echo "<th style='min-width:260px;'>Ghi chú</th>";
echo "<th style='min-width:150px;'>Người cập nhật gần nhất</th>";
echo "<th style='min-width:155px;'>Thời điểm cập nhật gần nhất</th>";
if ($isEditable) {
    echo "<th>Thao tác</th>";
}
echo "</tr></thead><tbody>";

if (!$assets) {
    echo "<tr><td colspan='" . ($isEditable ? 13 : 12) . "' class='text-center text-muted py-4'>Sheet chưa có tài sản snapshot.</td></tr>";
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
        $resultStatus = $result['result_status'] ?? 'pending';
        $note = (string) ($result['note'] ?? '');
        $checkedBy = (int) ($result['checked_by'] ?? 0);
        $checkedByName = $checkedBy > 0 ? getUserName($checkedBy) : '—';
        $checkedAt = $result['checked_at'] ?? '—';

        echo "<tr class='sheet-asset-row'>";
        echo "<td class='sheet-row-number'>" . $index . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['itemtype']) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($locationName) . "</td>";
        echo "<td><strong>" . plugin_departmentassets_sheet_escape($asset['snapshot_name']) . "</strong></td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_serial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($asset['snapshot_otherserial'] ?: '—') . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($assetEntityName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($userName) . "</td>";
        echo "<td data-sort-value='" . plugin_departmentassets_sheet_escape(plugin_departmentassets_sheet_status($resultStatus)) . "'>";
        if ($isEditable) {
            echo "<select class='form-select form-select-sm' name='result_status[" . $assetId . "]' aria-label='Kết quả kiểm kê'>";
            foreach (['pending' => 'Chưa kiểm', 'found' => 'Có', 'missing' => 'Không'] as $value => $label) {
                $selected = $resultStatus === $value ? ' selected' : '';
                echo "<option value='" . $value . "'" . $selected . ">" . $label . "</option>";
            }
            echo "</select>";
        } else {
            echo plugin_departmentassets_sheet_escape(plugin_departmentassets_sheet_status($resultStatus));
        }
        echo "</td>";
        echo "<td>";
        if ($isEditable) {
            echo "<textarea class='form-control form-control-sm' rows='2' name='note[" . $assetId . "]' aria-label='Ghi chú'>" . plugin_departmentassets_sheet_escape($note) . "</textarea>";
        } else {
            echo nl2br(plugin_departmentassets_sheet_escape($note));
            if ($note === '') {
                echo '—';
            }
        }
        echo "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($checkedByName) . "</td>";
        echo "<td>" . plugin_departmentassets_sheet_escape($checkedAt ?: '—') . "</td>";
        if ($isEditable) {
            echo "<td class='text-nowrap'><button class='btn btn-sm btn-primary' type='submit' name='save_asset_result' value='" . $assetId . "'>Lưu dòng</button></td>";
        }
        echo "</tr>";
    }
}
echo "</tbody></table></div>";
if ($isEditable && $assets) {
    echo "</form>";
}
echo "</div></div>";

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
            const cellA = rowA.cells[columnIndex];
            const cellB = rowB.cells[columnIndex];
            const valueA = (cellA.dataset.sortValue || cellA.textContent).trim();
            const valueB = (cellB.dataset.sortValue || cellB.textContent).trim();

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
