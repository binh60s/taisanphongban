<?php
include('../../../inc/includes.php');
Session::checkCentralAccess();
require_once __DIR__ . '/../inc/inventory.class.php';
global $DB;

function plugin_departmentassets_inventory_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Initial safe release: cycle administration is restricted to GLPI config admins.
// Detailed department workflow rights will be connected to GLPI profile rights.
$activeEntity = (int) ($_SESSION['glpiactive_entity'] ?? -1);
$canManage = Session::haveRight('config', UPDATE)
    && $activeEntity >= 0
    && Session::haveAccessToEntity($activeEntity);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        Html::displayErrorAndDie(__('You do not have permission to perform this action.'));
    }

    if (isset($_POST['create_inventory'])) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $start = trim((string) ($_POST['planned_start'] ?? ''));
        $end = trim((string) ($_POST['planned_end'] ?? ''));
        if ($name === '' || !preg_match('/^[A-Z0-9_-]{3,64}$/', $code)) {
            $message = 'Tên đợt và mã đợt là bắt buộc. Mã chỉ gồm A-Z, 0-9, dấu gạch ngang hoặc gạch dưới.';
        } else {
            $now = date('Y-m-d H:i:s');
            $inventoryInsert = $DB->insert('glpi_plugin_departmentassets_inventories', [
                'name' => $name,
                'code' => $code,
                'entities_id' => (int) ($_SESSION['glpiactive_entity'] ?? 0),
                'status' => 'draft',
                'planned_start' => $start !== '' ? $start : null,
                'planned_end' => $end !== '' ? $end : null,
                'created_by' => (int) Session::getLoginUserID(),
                'date_creation' => $now,
                'date_mod' => $now,
            ]);

            if ($inventoryInsert) {
                $id = (int) $DB->insertId();
                if ($id > 0) {
                    PluginDepartmentassetsInventory::log($id, 'created', 'Tạo đợt kiểm kê.');
                    Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/inventories.php');
                }
                $message = 'Đợt đã được tạo nhưng không lấy được ID bản ghi. Kiểm tra nhật ký hệ thống.';
            } else {
                $message = 'Không tạo được đợt. MariaDB error '
                    . $DB->errno() . ': ' . $DB->error();
            }
        }
    }

    if (isset($_POST['create_snapshot'])) {
        $inventoryId = (int) ($_POST['inventory_id'] ?? 0);
        if (PluginDepartmentassetsInventory::createSnapshot($inventoryId)) {
            Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/inventories.php');
        }
        $message = 'Không thể chốt snapshot. Kiểm tra đợt còn ở trạng thái Nháp, Entity đang chọn và quyền đọc các tài sản trong phạm vi kiểm kê.';
    }

    if (isset($_POST['lock_inventory'])) {
        $inventoryId = (int) ($_POST['inventory_id'] ?? 0);
        $inventoryScope = getEntitiesRestrictCriteria('glpi_plugin_departmentassets_inventories');
        $inventoryScope['id'] = $inventoryId;
        $row = $DB->request([
            'SELECT' => ['id', 'status'],
            'FROM' => 'glpi_plugin_departmentassets_inventories',
            'WHERE' => $inventoryScope,
            'LIMIT' => 1,
        ])->current();
        if ($row && $row['status'] === 'open') {
            $now = date('Y-m-d H:i:s');
            $DB->update('glpi_plugin_departmentassets_inventories', [
                'status' => 'locked', 'locked_at' => $now, 'date_mod' => $now,
            ], ['id' => $inventoryId]);
            PluginDepartmentassetsInventory::log($inventoryId, 'locked', 'Khóa kỳ kiểm kê.');
            Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/inventories.php');
        }
        $message = 'Chỉ có thể khóa đợt đang mở.';
    }
}

Html::header('Quản lý kiểm kê', $_SERVER['PHP_SELF'], 'tools', 'plugindepartmentassetsinventorymenu');
echo "<div class='container-fluid'>";
echo "<div class='d-flex align-items-center justify-content-between mb-3'><h2>Quản lý kiểm kê</h2>";
echo "<a class='btn btn-secondary' href='myassets.php'>Danh sách tài sản</a></div>";
if ($message !== '') {
    echo "<div class='alert alert-info'>" . plugin_departmentassets_inventory_escape($message) . "</div>";
}
if ($canManage) {
    echo "<div class='card mb-3'><div class='card-header'><strong>Tạo đợt kiểm kê</strong></div><div class='card-body'>";
    echo "<form method='post'>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]);
    echo "<div class='row g-3'>";
    echo "<div class='col-md-4'><label class='form-label'>Tên đợt</label><input class='form-control' name='name' required maxlength='255'></div>";
    echo "<div class='col-md-2'><label class='form-label'>Mã đợt</label><input class='form-control' name='code' required maxlength='64' placeholder='KK-2027-01'></div>";
    echo "<div class='col-md-2'><label class='form-label'>Ngày bắt đầu</label><input class='form-control' type='date' name='planned_start'></div>";
    echo "<div class='col-md-2'><label class='form-label'>Ngày kết thúc</label><input class='form-control' type='date' name='planned_end'></div>";
    echo "<div class='col-md-2 d-flex align-items-end'><button class='btn btn-primary' name='create_inventory' value='1'>Tạo đợt</button></div>";
    echo "</div></form></div></div>";
}
$inventoryScope = getEntitiesRestrictCriteria('glpi_plugin_departmentassets_inventories');
$iterator = $DB->request([
    'SELECT' => '*',
    'FROM' => 'glpi_plugin_departmentassets_inventories',
    'WHERE' => $inventoryScope,
    'ORDER' => 'id DESC',
]);
echo "<div class='table-responsive'><table class='table table-hover table-striped'>";
echo "<thead><tr><th>Mã</th><th>Đợt kiểm kê</th><th>Entity</th><th>Trạng thái</th><th>Snapshot</th><th>Thao tác</th></tr></thead><tbody>";
$hasRows = false;
foreach ($iterator as $row) {
    $hasRows = true;
    $entityName = Dropdown::getDropdownName('glpi_entities', (int) $row['entities_id']);
    $labels = ['draft' => 'Nháp', 'open' => 'Đang kiểm kê', 'locked' => 'Đã khóa', 'closed' => 'Đã đóng'];
    echo "<tr><td>" . plugin_departmentassets_inventory_escape($row['code']) . "</td>";
    echo "<td><a href='inventory.php?id=" . (int) $row['id'] . "'><strong>" . plugin_departmentassets_inventory_escape($row['name']) . "</strong></a></td>";
    echo "<td>" . plugin_departmentassets_inventory_escape($entityName) . "</td>";
    echo "<td>" . plugin_departmentassets_inventory_escape($labels[$row['status']] ?? $row['status']) . "</td>";
    echo "<td>" . plugin_departmentassets_inventory_escape($row['snapshot_at'] ?: '—') . "</td><td class='text-nowrap'>";
    if ($canManage && $row['status'] === 'draft') {
        echo "<form method='post' class='d-inline'>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]);
        echo Html::hidden('inventory_id', ['value' => (int) $row['id']]);
        echo "<button class='btn btn-sm btn-primary' name='create_snapshot' value='1' onclick=\"return confirm('Chốt snapshot theo phạm vi Entity đang chọn?');\">Chốt danh sách</button></form> ";
    }
    if ($canManage && $row['status'] === 'open') {
        echo "<form method='post' class='d-inline'>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]);
        echo Html::hidden('inventory_id', ['value' => (int) $row['id']]);
        echo "<button class='btn btn-sm btn-warning' name='lock_inventory' value='1' onclick=\"return confirm('Khóa kỳ kiểm kê này?');\">Khóa kỳ</button></form>";
    }
    echo "</td></tr>";
}
if (!$hasRows) {
    echo "<tr><td colspan='6' class='text-center text-muted'>Chưa có đợt kiểm kê.</td></tr>";
}
echo "</tbody></table></div></div>";
Html::footer();
