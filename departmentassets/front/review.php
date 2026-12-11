<?php
include('../../../inc/includes.php');
Session::checkCentralAccess();
require_once __DIR__ . '/../inc/inventory.class.php';
global $DB, $CFG_GLPI;

$isAjaxRequest = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function plugin_departmentassets_review_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function plugin_departmentassets_review_entity_leaf($entityId)
{
    $name = html_entity_decode(
        (string) Dropdown::getDropdownName('glpi_entities', (int) $entityId),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    $parts = explode('>', $name);
    return trim((string) end($parts));
}

$inventoryId = (int) ($_GET['id'] ?? $_POST['inventory_id'] ?? 0);
$preview = PluginDepartmentassetsInventory::getDraftPreview($inventoryId);
if (!$preview) {
    Html::displayNotFoundError();
    exit;
}

$message = '';
$messageType = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['exclude_asset']) || isset($_POST['restore_asset'])) {
        $exclude = isset($_POST['exclude_asset']);
        $ok = PluginDepartmentassetsInventory::updateDraftExclusion(
            $inventoryId,
            'asset',
            (string) ($_POST['itemtype'] ?? ''),
            (int) ($_POST['items_id'] ?? 0),
            0,
            (string) ($_POST['reason'] ?? ''),
            $exclude
        );
        if ($ok) {
            if ($isAjaxRequest) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => true, 'message' => $exclude ? 'Đã loại tài sản khỏi phạm vi.' : 'Đã khôi phục tài sản vào phạm vi.']);
                exit;
            }
            Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/review.php?id=' . $inventoryId);
        }
        $message = 'Không lưu được thay đổi. Hãy kiểm tra đợt vẫn ở trạng thái Nháp, quyền quản lý và lý do loại trừ.';
        $messageType = 'danger';
    } elseif (isset($_POST['exclude_sheet']) || isset($_POST['restore_sheet'])) {
        $exclude = isset($_POST['exclude_sheet']);
        $ok = PluginDepartmentassetsInventory::updateDraftExclusion(
            $inventoryId,
            'sheet',
            '',
            0,
            (int) ($_POST['entities_id'] ?? -1),
            (string) ($_POST['reason'] ?? ''),
            $exclude
        );
        if ($ok) {
            if ($isAjaxRequest) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => true, 'message' => $exclude ? 'Đã loại Sheet khỏi phạm vi.' : 'Đã khôi phục Sheet vào phạm vi.']);
                exit;
            }
            Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/review.php?id=' . $inventoryId);
        }
        $message = 'Không lưu được thay đổi Sheet. Hãy kiểm tra trạng thái Nháp và lý do thao tác.';
        $messageType = 'danger';
    } elseif (isset($_POST['create_snapshot'])) {
        if ((int) $preview['unresolved_denied_count'] > 0 || empty($preview['assets'])) {
            $message = 'Chưa thể tạo Snapshot: cần xử lý quyền đọc tài sản hoặc phạm vi không có tài sản được đưa vào.';
            $messageType = 'danger';
        } else {
            $unresolved = [];
            foreach ($preview['conflicts'] as $conflict) {
                $computerKey = 'Computer:' . (int) $conflict['computer_id'];
                $linkedKey = $conflict['itemtype'] . ':' . (int) $conflict['items_id'];
                $computerExcluded = isset($preview['excluded_assets'][$computerKey])
                    || isset($preview['excluded_sheets'][(int) $conflict['computer_entity']]);
                $linkedExcluded = isset($preview['excluded_assets'][$linkedKey])
                    || isset($preview['excluded_sheets'][(int) $conflict['asset_entity']]);
                if (!$computerExcluded && !$linkedExcluded) {
                    $unresolved[] = $conflict;
                }
            }
            $included = 0;
            foreach ($preview['entities'] as $entity) {
                $sheetExcluded = isset($preview['excluded_sheets'][(int) $entity['entities_id']]);
                if (!$sheetExcluded) $included += (int) $entity['included'];
            }
            if ($unresolved) {
                $message = 'Chưa thể tạo Snapshot: còn ' . count($unresolved) . ' quan hệ máy tính–thiết bị ngoại vi khác Entity chưa được xử lý.';
                $messageType = 'danger';
            } elseif ($included <= 0) {
                $message = 'Chưa thể tạo Snapshot vì không còn tài sản nào trong phạm vi được duyệt.';
                $messageType = 'danger';
            } elseif (PluginDepartmentassetsInventory::createSnapshot($inventoryId, (string) ($_POST['scope_hash'] ?? ''))) {
                Html::redirect($CFG_GLPI['root_doc'] . '/plugins/departmentassets/front/inventory.php?id=' . $inventoryId);
            } else {
                $message = 'Tạo Snapshot thất bại. Dữ liệu Draft vẫn được giữ nguyên; kiểm tra nhật ký GLPI để biết nguyên nhân.';
                $messageType = 'danger';
            }
        }
    }
}

if ($isAjaxRequest && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(400);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => $message !== '' ? $message : 'Không thể cập nhật phạm vi kiểm kê.',
    ]);
    exit;
}

$preview = PluginDepartmentassetsInventory::getDraftPreview($inventoryId);
if (!$preview) {
    Html::displayNotFoundError();
    exit;
}
$unresolvedConflicts = [];
foreach ($preview['conflicts'] as $conflict) {
    $computerKey = 'Computer:' . (int) $conflict['computer_id'];
    $linkedKey = $conflict['itemtype'] . ':' . (int) $conflict['items_id'];
    $computerExcluded = isset($preview['excluded_assets'][$computerKey])
        || isset($preview['excluded_sheets'][(int) $conflict['computer_entity']]);
    $linkedExcluded = isset($preview['excluded_assets'][$linkedKey])
        || isset($preview['excluded_sheets'][(int) $conflict['asset_entity']]);
    if (!$computerExcluded && !$linkedExcluded) $unresolvedConflicts[] = $conflict;
}
$totalAssets = 0;
$totalIncluded = 0;
$totalExcluded = 0;
$totalDenied = 0;
foreach ($preview['entities'] as $entity) {
    $totalAssets += (int) $entity['assets'];
    $totalIncluded += (int) $entity['included'];
    $totalExcluded += (int) $entity['excluded'];
    $totalDenied += (int) $entity['denied'];
}
$canSnapshot = (int) $preview['unresolved_denied_count'] === 0
    && $totalIncluded > 0 && !$unresolvedConflicts;

Html::header('Rà soát phạm vi kiểm kê', $_SERVER['PHP_SELF'], 'tools', 'departmentassets_inventory');
echo "<div class='container-fluid'>";
echo "<div class='d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3'><div><h2>Rà soát phạm vi kiểm kê</h2><div class='text-muted'>" . plugin_departmentassets_review_escape($preview['inventory']['code'] . ' · ' . $preview['inventory']['name']) . "</div></div><a class='btn btn-secondary' href='inventory.php?id=" . $inventoryId . "'>Chi tiết đợt</a></div>";
if ($message !== '') echo "<div class='alert alert-" . plugin_departmentassets_review_escape($messageType) . "'>" . plugin_departmentassets_review_escape($message) . "</div>";
echo "<div id='scope-review-feedback' class='mb-2' role='status' aria-live='polite'></div>";
echo "<div id='scope-review-content'>";
echo "<div class='row g-3 mb-3'>";
foreach ([['Tài sản đọc được', $totalAssets], ['Đưa vào Snapshot', $totalIncluded], ['Loại trừ', $totalExcluded], ['Không đọc được', $totalDenied]] as $metric) {
    echo "<div class='col-md-3'><div class='card'><div class='card-body'><div class='text-muted'>" . plugin_departmentassets_review_escape($metric[0]) . "</div><div class='fs-4 fw-semibold'>" . (int) $metric[1] . "</div></div></div></div>";
}
echo "</div>";
if ((int) $preview['unresolved_denied_count'] > 0) {
    echo "<div class='alert alert-danger'>Còn " . (int) $preview['unresolved_denied_count'] . " tài sản không đọc được trong Entity chưa bị loại trừ. Hãy điều chỉnh quyền GLPI hoặc loại toàn bộ Sheet/Entity có liên quan với lý do trước Snapshot.</div>";
} elseif ($totalDenied > 0) {
    echo "<div class='alert alert-info'>Có " . $totalDenied . " tài sản không đọc được, nhưng chúng thuộc Entity/Sheet đã bị loại trừ nên sẽ không đi vào Snapshot.</div>";
}
if ($unresolvedConflicts) {
    echo "<div class='alert alert-warning'><strong>Quan hệ khác Entity cần xử lý:</strong> " . count($unresolvedConflicts) . " cặp máy tính–thiết bị ngoại vi có Entity khác nhau. Không tự chuyển tài sản sang Sheet của máy tính. Hãy sửa Entity gốc trong GLPI hoặc loại trừ có lý do trước Snapshot.</div>";
}
$assetLabels = [];
foreach ($preview['assets'] as $assetRow) {
    $assetLabels[$assetRow['itemtype'] . ':' . (int) $assetRow['id']] = $assetRow;
}
echo "<div class='card mb-3'><div class='card-header'><button type='button' class='btn btn-link p-0 text-decoration-none text-body fw-semibold w-100 text-start' data-scope-collapse aria-expanded='true' aria-controls='scope-links-body'><strong>Quan hệ máy tính – thiết bị ngoại vi</strong><span class='text-muted ms-2'>" . count($preview['links']) . " liên kết trong phạm vi có thể đọc</span><span class='float-end' aria-hidden='true'>▾</span></button></div><div id='scope-links-body' class='scope-table-scroll' style='max-height:500px;overflow-y:auto;overflow-x:auto'><table class='table table-sm table-striped mb-0 scope-sortable'><thead><tr><th class='text-center' data-sortable-header tabindex='0' role='button'>Máy tính</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Entity máy tính</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Thiết bị liên kết</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Entity thiết bị</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Đánh giá</th></tr></thead><tbody>";
if (!$preview['links']) {
    echo "<tr><td colspan='5' class='text-center text-muted'>Không có liên kết máy tính – thiết bị ngoại vi trong phạm vi này.</td></tr>";
}
foreach ($preview['links'] as $link) {
    $computerKey = 'Computer:' . (int) $link['computers_id'];
    $linkedKey = $link['itemtype'] . ':' . (int) $link['items_id'];
    $computer = $assetLabels[$computerKey] ?? null;
    $linked = $assetLabels[$linkedKey] ?? null;
    if (!$computer || !$linked) continue;
    $differentEntity = (int) $computer['entities_id'] !== (int) $linked['entities_id'];
    $computerExcluded = isset($preview['excluded_assets'][$computerKey])
        || isset($preview['excluded_sheets'][(int) $computer['entities_id']]);
    $linkedExcluded = isset($preview['excluded_assets'][$linkedKey])
        || isset($preview['excluded_sheets'][(int) $linked['entities_id']]);
    $reviewStatus = $differentEntity
        ? (($computerExcluded || $linkedExcluded) ? 'Khác Entity – đã loại trừ ít nhất một phía' : 'Khác Entity – cần xử lý')
        : (($computerExcluded || $linkedExcluded) ? 'Cùng Entity – có tài sản bị loại trừ' : 'Cùng Entity');
    echo "<tr><td>" . plugin_departmentassets_review_escape($computer['name']) . " (#" . (int) $computer['id'] . ")</td>";
    echo "<td>" . plugin_departmentassets_review_escape(plugin_departmentassets_review_entity_leaf($computer['entities_id'])) . "</td>";
    echo "<td>" . plugin_departmentassets_review_escape($link['itemtype']) . " (#" . (int) $linked['id'] . ") - " . plugin_departmentassets_review_escape($linked['name']) . "</td>";
    echo "<td>" . plugin_departmentassets_review_escape(plugin_departmentassets_review_entity_leaf($linked['entities_id'])) . "</td>";
    echo "<td>" . plugin_departmentassets_review_escape($reviewStatus) . "</td></tr>";
}
echo "</tbody></table></div></div>";
echo "<br/><br/>";
echo "<div class='card mb-3'><div class='card-header'><button type='button' class='btn btn-link p-0 text-decoration-none text-body fw-semibold w-100 text-start' data-scope-collapse aria-expanded='true' aria-controls='scope-assets-body'><strong>Chi tiết tài sản và phạm vi dự kiến</strong><span class='float-end' aria-hidden='true'>▾</span></button></div><div id='scope-assets-body' class='scope-table-scroll' style='max-height:500px;overflow-y:auto;overflow-x:auto'><table class='table table-sm table-striped mb-0 scope-sortable' style='min-width:1150px'><thead><tr><th class='text-center' data-sortable-header tabindex='0' role='button'>Entity gốc</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Loại tài sản</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Tên tài sản</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Serial</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Mã tài sản (ezBook)</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Phạm vi</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Lý do / thao tác</th></tr></thead><tbody>";
foreach ($preview['entities'] as $entityId => $entity) {
    foreach ($entity['items'] as $asset) {
        $key = $asset['itemtype'] . ':' . (int) $asset['id'];
        $excluded = $asset['is_excluded'] || isset($preview['excluded_sheets'][(int) $entityId]);
        echo "<tr><td>" . plugin_departmentassets_review_escape(plugin_departmentassets_review_entity_leaf($entityId)) . "</td><td>" . plugin_departmentassets_review_escape($asset['itemtype']) . "</td><td>" . plugin_departmentassets_review_escape($asset['name']) . "</td><td>" . plugin_departmentassets_review_escape($asset['serial'] ?: '—') . "</td><td>" . plugin_departmentassets_review_escape($asset['otherserial'] ?: '—') . "</td><td>" . ($excluded ? "<span class='text-muted'>Loại trừ</span>" : "<strong>Đưa vào</strong>") . "</td><td>";
        if (isset($preview['excluded_sheets'][(int) $entityId])) {
            echo "Sheet đã bị loại. Khôi phục Sheet để thao tác từng tài sản.";
        } elseif (isset($preview['excluded_assets'][$key])) {
            echo "<div class='mb-1'>" . plugin_departmentassets_review_escape($preview['excluded_assets'][$key]['reason']) . "</div><form method='post' data-scope-ajax>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]) . Html::hidden('inventory_id', ['value' => $inventoryId]) . Html::hidden('itemtype', ['value' => $asset['itemtype']]) . Html::hidden('items_id', ['value' => (int) $asset['id']]) . "<input type='hidden' name='reason' value='Khôi phục tài sản vào phạm vi Draft'><button class='btn btn-sm btn-outline-success' name='restore_asset' value='1'>Khôi phục</button></form>";
        } else {
            echo "<form method='post' class='d-flex gap-1' data-scope-ajax>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]) . Html::hidden('inventory_id', ['value' => $inventoryId]) . Html::hidden('itemtype', ['value' => $asset['itemtype']]) . Html::hidden('items_id', ['value' => (int) $asset['id']]) . "<input class='form-control form-control-sm' name='reason' required maxlength='2000' placeholder='Lý do loại tài sản'><button class='btn btn-sm btn-outline-danger text-nowrap' name='exclude_asset' value='1'>Loại</button></form>";
        }
        echo "</td></tr>";
    }
}
echo "</tbody></table></div></div>";

echo "<br/><br/>";
echo "<div class='card mb-3'><div class='card-header'><button type='button' class='btn btn-link p-0 text-decoration-none text-body fw-semibold w-100 text-start' data-scope-collapse aria-expanded='true' aria-controls='scope-summary-body'><strong>Tổng hợp theo Phòng ban</strong><span class='float-end' aria-hidden='true'>▾</span></button></div><div id='scope-summary-body' class='scope-table-scroll' style='overflow-x:auto'><table class='table table-striped mb-0 scope-sortable'><thead><tr><th class='text-center' data-sortable-header tabindex='0' role='button'>Phòng ban / Sheet dự kiến</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Tổng</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Đưa vào</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Loại trừ</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Không đọc được</th><th class='text-center' data-sortable-header tabindex='0' role='button'>Thao tác</th></tr></thead><tbody>";
if (!$preview['entities']) {
    echo "<tr><td colspan='6' class='text-center text-muted'>Không có tài sản đọc được trong phạm vi hiện tại.</td></tr>";
}
foreach ($preview['entities'] as $entityId => $entity) {
    $sheetExcluded = isset($preview['excluded_sheets'][$entityId]);
    $entityName = Dropdown::getDropdownName('glpi_entities', (int) $entityId);
    echo "<tr><td><strong>" . plugin_departmentassets_review_escape(plugin_departmentassets_review_entity_leaf($entityId)) . "</strong>" . ($sheetExcluded ? " <span class='badge bg-secondary'>Đã loại Sheet</span><div class='text-muted'>" . plugin_departmentassets_review_escape($preview['excluded_sheets'][$entityId]['reason']) . "</div>" : "") . "</td><td class='text-end'>" . ((int) $entity['assets'] + (int) $entity['denied']) . "</td><td class='text-end'>" . (int) $entity['included'] . "</td><td class='text-end'>" . (int) $entity['excluded'] . "</td><td class='text-end'>" . (int) $entity['denied'] . "</td><td>";
    if ($sheetExcluded) {
        echo "<form method='post' class='d-inline' data-scope-ajax>" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]) . Html::hidden('inventory_id', ['value' => $inventoryId]) . Html::hidden('entities_id', ['value' => (int) $entityId]) . "<input type='hidden' name='reason' value='Khôi phục Sheet vào phạm vi Draft'><button class='btn btn-sm btn-outline-success' name='restore_sheet' value='1'>Khôi phục Sheet</button></form>";
    } else {
        echo "<form method='post' class='d-inline' data-scope-ajax onsubmit=\"return confirm('Loại toàn bộ Sheet này khỏi đợt kiểm kê? Tài sản GLPI không bị xóa.');\">" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]) . Html::hidden('inventory_id', ['value' => $inventoryId]) . Html::hidden('entities_id', ['value' => (int) $entityId]) . "<input class='form-control form-control-sm d-inline-block' style='max-width:220px' name='reason' required maxlength='2000' placeholder='Lý do loại Sheet'><button class='btn btn-sm btn-outline-danger ms-1' name='exclude_sheet' value='1'>Loại Sheet</button></form>";
    }
    echo "</td></tr>";
}
echo "</tbody></table></div></div>";

echo "<div class='card'><div class='card-body d-flex align-items-center justify-content-between flex-wrap gap-3'><div><strong>Xác nhận phạm vi và tạo Snapshot</strong><div class='text-muted'>Snapshot sẽ khóa danh sách tài sản và tạo Sheet theo Entity gốc. Sau khi tạo, không thể thêm, xóa hoặc chuyển tài sản trong Snapshot.</div></div>";
if ($canSnapshot) {
    echo "<form method='post' onsubmit=\"return confirm('Tôi đã rà soát số lượng, Entity, tài sản loại trừ và các quan hệ liên kết. Tạo Snapshot bất biến theo phạm vi hiện tại?');\">" . Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken(true)]) . Html::hidden('inventory_id', ['value' => $inventoryId]) . Html::hidden('scope_hash', ['value' => $preview['scope_hash']]) . "<button class='btn btn-primary' name='create_snapshot' value='1'>XÁC NHẬN PHẠM VI & TẠO SNAPSHOT</button></form>";
} else {
    echo "<button class='btn btn-secondary' disabled>Chưa đủ điều kiện tạo Snapshot</button>";
}
echo "</div></div></div>";
echo "</div>";
echo <<<'JS'
<script>
(function () {
    var feedback = document.getElementById("scope-review-feedback");

    function showFeedback(message, type) {
        if (!feedback) return;
        feedback.className = "alert alert-" + type + " mb-3";
        feedback.textContent = message;
    }

    function sortTable(table, columnIndex, header) {
        var tbody = table.tBodies[0];
        if (!tbody) return;
        var headers = Array.prototype.slice.call(table.tHead.rows[0].cells);
        var ascending = header.getAttribute("aria-sort") !== "ascending";
        headers.forEach(function (cell) { cell.removeAttribute("aria-sort"); });
        header.setAttribute("aria-sort", ascending ? "ascending" : "descending");

        var rows = Array.prototype.slice.call(tbody.rows).map(function (row, index) {
            return { row: row, index: index, value: (row.cells[columnIndex] ? row.cells[columnIndex].textContent : "").trim() };
        });
        rows.sort(function (a, b) {
            var an = a.value.replace(/[,\s]/g, "");
            var bn = b.value.replace(/[,\s]/g, "");
            var numeric = an !== "" && bn !== "" && !isNaN(Number(an)) && !isNaN(Number(bn));
            var comparison = numeric
                ? Number(an) - Number(bn)
                : a.value.localeCompare(b.value, "vi", { numeric: true, sensitivity: "base" });
            return (ascending ? comparison : -comparison) || (a.index - b.index);
        });
        rows.forEach(function (entry) { tbody.appendChild(entry.row); });
    }

    document.addEventListener("click", function (event) {
        var collapseButton = event.target.closest("button[data-scope-collapse]");
        if (collapseButton) {
            var targetId = collapseButton.getAttribute("aria-controls");
            var target = targetId ? document.getElementById(targetId) : null;
            if (target) {
                target.hidden = !target.hidden;
                collapseButton.setAttribute("aria-expanded", target.hidden ? "false" : "true");
            }
            return;
        }

        var header = event.target.closest("th[data-sortable-header]");
        if (!header) return;
        var table = header.closest("table.scope-sortable");
        if (!table) return;
        sortTable(table, header.cellIndex, header);
    });

    document.addEventListener("keydown", function (event) {
        if (event.key !== "Enter" && event.key !== " ") return;
        var header = event.target.closest("th[data-sortable-header]");
        if (!header) return;
        event.preventDefault();
        header.click();
    });

    document.addEventListener("submit", async function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-scope-ajax")) return;

        event.preventDefault();
        var submitter = event.submitter || null;
        var formData = new FormData(form);
        if (submitter && submitter.name) {
            formData.append(submitter.name, submitter.value);
        }
        var buttons = form.querySelectorAll("button");
        buttons.forEach(function (button) { button.disabled = true; });

        try {
            var response = await fetch(window.location.href, {
                method: "POST",
                body: formData,
                credentials: "same-origin",
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "Accept": "application/json"
                }
            });
            var result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || "Không thể cập nhật phạm vi kiểm kê.");
            }

            var refresh = await fetch(window.location.href, {
                method: "GET",
                credentials: "same-origin",
                headers: { "X-Requested-With": "XMLHttpRequest" }
            });
            if (!refresh.ok) throw new Error("Đã lưu thay đổi nhưng không tải lại được dữ liệu phạm vi.");

            var html = await refresh.text();
            var parsed = new DOMParser().parseFromString(html, "text/html");
            var nextContent = parsed.querySelector("#scope-review-content");
            var currentContent = document.querySelector("#scope-review-content");
            if (!nextContent || !currentContent) {
                throw new Error("Không tìm thấy vùng dữ liệu để cập nhật.");
            }

            // Preserve collapsed/expanded table states and current reading position.
            var collapseStates = {};
            var currentBodies = currentContent.querySelectorAll(".scope-table-scroll[id]");
            currentBodies.forEach(function (body) {
                var button = currentContent.querySelector('button[data-scope-collapse][aria-controls="' + body.id + '"]');
                if (button) collapseStates[body.id] = button.getAttribute("aria-expanded") === "true";
            });
            var scrollPositions = {};
            currentBodies.forEach(function (body) {
                scrollPositions[body.id] = body.scrollTop;
            });
            var pageScrollY = window.scrollY;

            nextContent.querySelectorAll(".scope-table-scroll[id]").forEach(function (body) {
                var expanded = Object.prototype.hasOwnProperty.call(collapseStates, body.id)
                    ? collapseStates[body.id]
                    : true;
                body.hidden = !expanded;
                var button = nextContent.querySelector('button[data-scope-collapse][aria-controls="' + body.id + '"]');
                if (button) button.setAttribute("aria-expanded", expanded ? "true" : "false");
                if (Object.prototype.hasOwnProperty.call(scrollPositions, body.id)) {
                    body.scrollTop = scrollPositions[body.id];
                }
            });

            currentContent.replaceWith(nextContent);
            window.scrollTo(window.scrollX, pageScrollY);
            showFeedback(result.message || "Đã cập nhật phạm vi.", "success");
        } catch (error) {
            showFeedback(error.message || "Có lỗi khi cập nhật phạm vi.", "danger");
        } finally {
            buttons.forEach(function (button) { button.disabled = false; });
        }
    });
})();
</script>
JS;
echo "<br><br><br>";
Html::footer();
