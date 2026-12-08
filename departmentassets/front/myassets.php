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

        case 'use_date':
            $useDate = $asset['use_date'] ?? '';

            if (
                !$useDate
                || $useDate === '0000-00-00'
                || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $useDate)
            ) {
                return '';
            }

            $timestamp = strtotime($useDate);

            return $timestamp !== false
                ? date('d/m/Y', $timestamp)
                : '';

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

Html::header(
    'Tài sản phòng ban',
    $_SERVER['PHP_SELF'],
    'tools',
    'plugindepartmentassetsmenu'
);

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
echo "<strong id='departmentassets-count'>Tổng số bản ghi: "
    . count($assets) . "</strong>";
echo "</div>";

echo "<div class='table-responsive' style='padding-left: 24px;'>";
echo "<table id='departmentassets-table' class='table table-hover table-striped table-bordered'>";

// Tiêu đề cột
echo "<thead><tr>";

foreach ($columns as $index => $column) {
    echo "<th data-sort-index='" . (int) $index . "' "
        . "style='cursor:pointer; white-space:nowrap;'>";

    echo plugin_departmentassets_escape($availableColumns[$column]);

    echo " <span class='sort-indicator' style='font-size:11px;'>↕</span>";
    echo "</th>";
}

echo "</tr>";


// Hàng lọc
echo "<tr class='departmentassets-filter-row'>";

foreach ($columns as $index => $column) {
    echo "<th>";

    $filterMode = in_array(
        $column,
        ['itemtype', 'locations_id', 'user_department'],
        true
    ) ? 'select' : 'text';

    echo "<input type='search' "
        . "class='form-control form-control-sm' "
        . "data-filter-index='" . (int) $index . "' "
        . "data-filter-mode='" . $filterMode . "' "
        . "placeholder='Lọc...' "
        . "aria-label='Lọc "
        . plugin_departmentassets_escape($availableColumns[$column])
        . "'>";

    echo "</th>";
}

echo "</tr></thead><tbody>";

if (empty($assets)) {
    echo "<tr><td colspan='" . count($columns) . "'>";
    echo "Chưa có tài sản trong phạm vi phòng ban được phân quyền.";
    echo "</td></tr>";
} else {
    foreach ($assets as $asset) {
        echo "<tr data-asset-row='1'>";

        foreach ($columns as $column) {
            $value = plugin_departmentassets_cell($column, $asset);
            echo "<td>" . plugin_departmentassets_escape($value) . "</td>";
        }

        echo "</tr>";
    }
}

echo "</tbody></table>";
echo "</div>";

// JavaScript sắp xếp và lọc
echo <<<'HTML'
<script>

document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('departmentassets-table');

    if (!table) {
        return;
    }

    const tbody = table.querySelector('tbody');

    const headers = Array.from(
        table.querySelectorAll('thead tr:first-child th')
    );

    const countElement = document.getElementById(
        'departmentassets-count'
    );

    const rows = Array.from(
        tbody.querySelectorAll('tr[data-asset-row="1"]')
    );

    // Chuẩn hóa chữ để so sánh tiếng Việt
    function normalizeText(value) {
        return value
            .trim()
            .toLocaleLowerCase('vi-VN');
    }

    // Tạo dropdown từ các giá trị thực tế trong bảng
    function initializeDropdownFilters() {
        const filterInputs = Array.from(
            table.querySelectorAll('[data-filter-mode="select"]')
        );

        filterInputs.forEach(function (input) {
            const index = Number(input.dataset.filterIndex);

            const values = new Map();

            rows.forEach(function (row) {
                const cell = row.cells[index];

                if (!cell) {
                    return;
                }

                const value = cell.textContent.trim();

                if (value !== '') {
                    const key = normalizeText(value);

                    if (!values.has(key)) {
                        values.set(key, value);
                    }
                }
            });

            const select = document.createElement('select');

            select.className = input.className;
            select.dataset.filterIndex = input.dataset.filterIndex;
            select.dataset.filterMode = 'select';
            select.setAttribute(
                'aria-label',
                input.getAttribute('aria-label') || 'Lọc'
            );

            // Lựa chọn mặc định
            const allOption = document.createElement('option');
            allOption.value = '';
            allOption.textContent = 'Tất cả';

            select.appendChild(allOption);

            // Sắp xếp các giá trị theo tiếng Việt
            const sortedValues = Array.from(values.values()).sort(
                function (a, b) {
                    return a.localeCompare(b, 'vi', {
                        sensitivity: 'base',
                        numeric: true
                    });
                }
            );

            sortedValues.forEach(function (value) {
                const option = document.createElement('option');

                option.value = value;
                option.textContent = value;

                select.appendChild(option);
            });

            // Thay ô nhập chữ bằng dropdown
            input.replaceWith(select);
        });
    }

    // Khởi tạo dropdown trước khi lấy danh sách bộ lọc
    initializeDropdownFilters();

    const filters = Array.from(
        table.querySelectorAll('[data-filter-index]')
    );

    // Lọc dữ liệu theo tất cả các điều kiện
    function applyFilters() {
        let visibleCount = 0;

        rows.forEach(function (row) {
            let matches = true;

            filters.forEach(function (filter) {
                if (!matches) {
                    return;
                }

                const index = Number(filter.dataset.filterIndex);
                const cell = row.cells[index];

                if (!cell) {
                    return;
                }

                const keyword = filter.value.trim();

                // Không có điều kiện lọc
                if (keyword === '') {
                    return;
                }

                const cellText = cell.textContent.trim();

                if (filter.dataset.filterMode === 'select') {
                    // Dropdown: so khớp chính xác
                    if (
                        normalizeText(cellText) !==
                        normalizeText(keyword)
                    ) {
                        matches = false;
                    }
                } else {
                    // Ô nhập chữ: tìm kiếm một phần nội dung
                    if (
                        !normalizeText(cellText).includes(
                            normalizeText(keyword)
                        )
                    ) {
                        matches = false;
                    }
                }
            });

            row.hidden = !matches;

            if (matches) {
                visibleCount++;
            }
        });

        if (countElement) {
            countElement.textContent =
                'Đang hiển thị ' + visibleCount + ' / ' +
                rows.length + ' bản ghi';
        }

        // Hiển thị thông báo khi không có kết quả
        let noResultsRow = tbody.querySelector(
            'tr[data-no-results="1"]'
        );

        if (visibleCount === 0 && rows.length > 0) {
            if (!noResultsRow) {
                noResultsRow = document.createElement('tr');
                noResultsRow.dataset.noResults = '1';

                const cell = document.createElement('td');
                cell.colSpan = headers.length;
                cell.textContent =
                    'Không tìm thấy tài sản phù hợp.';

                noResultsRow.appendChild(cell);
                tbody.appendChild(noResultsRow);
            }
        } else if (noResultsRow) {
            noResultsRow.remove();
        }
    }

    // Gắn sự kiện lọc
    filters.forEach(function (filter) {
        if (filter.tagName === 'SELECT') {
            filter.addEventListener('change', applyFilters);
        } else {
            filter.addEventListener('input', applyFilters);
        }
    });

    // Gắn sự kiện sắp xếp
    headers.forEach(function (header) {
        header.addEventListener('click', function () {
            const index = Number(header.dataset.sortIndex);

            const direction =
                header.dataset.sortDirection === 'asc'
                    ? 'desc'
                    : 'asc';

            headers.forEach(function (item) {
                item.dataset.sortDirection = '';

                const indicator = item.querySelector(
                    '.sort-indicator'
                );

                if (indicator) {
                    indicator.textContent = '↕';
                }
            });

            header.dataset.sortDirection = direction;

            const indicator = header.querySelector(
                '.sort-indicator'
            );

            if (indicator) {
                indicator.textContent =
                    direction === 'asc' ? '↑' : '↓';
            }

            rows.sort(function (a, b) {
                const aText = a.cells[index].textContent.trim();
                const bText = b.cells[index].textContent.trim();

                const result = aText.localeCompare(
                    bText,
                    'vi',
                    {
                        numeric: true,
                        sensitivity: 'base'
                    }
                );

                return direction === 'asc' ? result : -result;
            });

            rows.forEach(function (row) {
                tbody.appendChild(row);
            });

            applyFilters();
        });
    });

    // Cập nhật trạng thái ban đầu
    applyFilters();
});
</script>
HTML;

Html::footer();
