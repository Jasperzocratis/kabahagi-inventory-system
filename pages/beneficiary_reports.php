<?php
/**
 * Beneficiary Reports Page
 * Lists all beneficiaries with export/print options
 */

$page_title = 'Beneficiary Reports - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

// Pagination settings
$items_per_page = 10;
$beneficiary_report_page = isset($_GET['beneficiary_report_page']) ? max(1, (int)$_GET['beneficiary_report_page']) : 1;
$beneficiary_report_offset = ($beneficiary_report_page - 1) * $items_per_page;

// Get total count of beneficiaries
$beneficiary_report_count_query = "SELECT COUNT(*) as total FROM beneficiaries";
$beneficiary_report_count_result = $conn->query($beneficiary_report_count_query);
$beneficiary_report_total = 0;
if ($beneficiary_report_count_result) {
    $beneficiary_report_total = $beneficiary_report_count_result->fetch_assoc()['total'];
}
$beneficiary_report_total_pages = max(1, ceil($beneficiary_report_total / $items_per_page));

// Get paginated beneficiaries
$query = "SELECT * FROM beneficiaries ORDER BY name LIMIT $items_per_page OFFSET $beneficiary_report_offset";
$result = $conn->query($query);
$beneficiaries = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $beneficiaries[] = $row;
    }
}
?>
<style>
    .page-header {
        margin-bottom: 30px;
    }
    
    .page-header-top {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 10px;
    }
    
    .back-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: 2px solid #28a745;
        background: transparent;
        color: #28a745;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 18px;
        text-decoration: none;
        flex-shrink: 0;
    }
    
    .back-button:hover {
        background: #28a745;
        color: #ffffff;
        transform: scale(1.05);
    }
    
    .back-button:active {
        transform: scale(0.95);
    }
    
    .page-title {
        font-size: 28px;
        font-weight: bold;
        color: var(--text-primary);
        margin: 0;
    }

    .page-subtitle {
        color: var(--text-tertiary);
        font-size: 14px;
    }
    
    .filter-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 30px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }

    .search-export-bar {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    .search-input-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 10px 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    }

    .search-input-wrapper svg {
        width: 18px;
        height: 18px;
        color: #28a745;
        flex-shrink: 0;
    }

    .search-input {
        flex: 1;
        border: none;
        background: transparent;
        outline: none;
        color: var(--text-primary);
        font-size: 14px;
    }

    .action-buttons {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        text-decoration: none;
    }

    .action-btn svg {
        width: 16px;
        height: 16px;
    }

    .action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.12);
        text-decoration: none;
    }

    .export-excel {
        background: #e2f6e9;
        color: #0f7c34;
    }

    .export-pdf {
        background: #e7f2ff;
        color: #0d6efd;
    }

    .print-report {
        background: #e8fff4;
        color: #11825c;
    }

    .table-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 30px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .section-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #28a745;
    }

    .table-dark {
        background: transparent;
        color: var(--text-primary);
        width: 100%;
    }
    
    .table-dark thead th {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-tertiary);
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        padding: 15px;
        text-align: left;
    }
    
    .table-dark tbody td {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
        padding: 15px;
    }
    
    .table-dark tbody tr:hover {
        background: var(--table-hover-bg);
    }

    .no-match-row td {
        text-align: center;
        color: #666;
        padding: 16px;
    }
    
    /* Pagination Styles */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding: 15px 20px;
        background: var(--card-bg);
        border-radius: 8px;
        border: 1px solid var(--border-color);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }
    
    .pagination-info {
        color: var(--text-secondary);
        font-size: 14px;
    }
    
    .pagination-controls {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .pagination-btn {
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        color: var(--text-primary);
        border-radius: 5px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s;
        text-decoration: none;
    }
    
    .pagination-btn:hover:not(.disabled):not(.active) {
        background: var(--bg-tertiary);
        border-color: #28a745;
        color: #28a745;
    }
    
    .pagination-btn.active {
        background: #28a745;
        border-color: #28a745;
        color: #ffffff;
        font-weight: 600;
    }
    
    .pagination-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }
    
    .pagination-btn-icon {
        font-size: 16px;
        font-weight: bold;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title">Beneficiary Reports</h1>
    </div>
    <p class="page-subtitle">Overview of all beneficiaries</p>
</div>

<div class="filter-section search-export-bar">
    <div class="search-input-wrapper">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18.5a7.5 7.5 0 006.15-3.85z" />
        </svg>
        <input type="text" id="reportSearch" class="search-input" placeholder="Search beneficiaries..." aria-label="Search beneficiaries">
    </div>
    <div class="action-buttons">
        <button type="button" class="action-btn export-excel" onclick="exportReportToExcel()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h7l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2zM9.35 17L11 14.62 12.65 17h2.1l-2.58-3.73L14.67 9h-2.05l-1.62 2.76L9.38 9H7.35l2.43 4.27L7.11 17h2.24z"/>
            </svg>
            <span>Export Excel</span>
        </button>
        <button type="button" class="action-btn export-pdf" onclick="exportReportToPDF()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M6 2a2 2 0 00-2 2v16c0 1.1.9 2 2 2h7l5-5V4a2 2 0 00-2-2H6zm9 14h3.5L15 19.5V16zM8 7h8v2H8V7zm0 4h8v2H8v-2z"/>
            </svg>
            <span>Export PDF</span>
        </button>
        <button type="button" class="action-btn print-report" onclick="printReport()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M7 17h10v4H7v-4zm10-9V3H7v5h10zM5 8V1h14v7h1c1.1 0 2 .9 2 2v7h-4v5H6v-5H2v-7c0-1.1.9-2 2-2h1zm0 3H4v3h16v-3h-1H5z"/>
            </svg>
            <span>Print Report</span>
        </button>
    </div>
</div>

<div class="table-section">
    <h2 class="section-title">All Beneficiaries</h2>
    <table class="table-dark exportable-table" id="reportTable" data-title="All Beneficiaries">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Contact Information</th>
                <th>Address</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($beneficiaries)): ?>
                <tr class="no-data-row">
                    <td colspan="6" style="text-align: center; color: #666;">No beneficiaries found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($beneficiaries as $ben): ?>
                    <tr>
                        <td><?php echo $ben['id']; ?></td>
                        <td><?php echo htmlspecialchars($ben['name']); ?></td>
                        <td><?php echo htmlspecialchars($ben['contact_info'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($ben['address'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars(formatDateTime($ben['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars(formatDateTime($ben['updated_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Beneficiary Reports Pagination -->
    <?php if ($beneficiary_report_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $beneficiary_report_offset + 1; ?> to <?php echo min($beneficiary_report_offset + $items_per_page, $beneficiary_report_total); ?> of <?php echo $beneficiary_report_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                
                $url_params['beneficiary_report_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_report_page'] = max(1, $beneficiary_report_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_report_page'] = min($beneficiary_report_total_pages, $beneficiary_report_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_report_page'] = $beneficiary_report_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $beneficiary_report_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $beneficiary_report_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                $start_page = max(1, $beneficiary_report_page - 1);
                $end_page = min($beneficiary_report_total_pages, $beneficiary_report_page + 1);
                
                if ($start_page > 1) {
                    $url_params['beneficiary_report_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $url_params['beneficiary_report_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    $active_class = $i == $beneficiary_report_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $beneficiary_report_total_pages) {
                    if ($end_page < $beneficiary_report_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $url_params['beneficiary_report_page'] = $beneficiary_report_total_pages;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $beneficiary_report_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $beneficiary_report_page >= $beneficiary_report_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $beneficiary_report_page >= $beneficiary_report_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    (function() {
        const searchInput = document.getElementById('reportSearch');
        const table = document.getElementById('reportTable');
        const tbody = table ? table.querySelector('tbody') : null;

        function ensureNoMatchRow() {
            if (!tbody || tbody.querySelector('.no-match-row')) {
                return;
            }
            const colCount = table.querySelectorAll('thead th').length || 1;
            const row = document.createElement('tr');
            row.className = 'no-match-row';
            const cell = document.createElement('td');
            cell.colSpan = colCount;
            cell.textContent = 'No beneficiaries match your search.';
            row.appendChild(cell);
            row.style.display = 'none';
            tbody.appendChild(row);
        }

        function filterTable(term) {
            if (!tbody) return;
            ensureNoMatchRow();
            const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => {
                return !row.classList.contains('no-match-row') && !row.classList.contains('no-data-row');
            });
            const noDataRow = tbody.querySelector('.no-data-row');
            const noMatchRow = tbody.querySelector('.no-match-row');

            const value = term.trim().toLowerCase();

            if (!rows.length) {
                if (noDataRow) noDataRow.style.display = '';
                if (noMatchRow) noMatchRow.style.display = 'none';
                return;
            }

            let visibleCount = 0;
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const matches = value === '' || text.includes(value);
                row.style.display = matches ? '' : 'none';
                if (matches) visibleCount++;
            });

            if (noMatchRow) {
                noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
            }
            if (noDataRow) {
                noDataRow.style.display = 'none';
            }
        }

        function getVisibleRows() {
            if (!tbody) return [];
            return Array.from(tbody.querySelectorAll('tr')).filter(row => {
                const hidden = row.style.display === 'none';
                const helperRow = row.classList.contains('no-match-row') || row.classList.contains('no-data-row');
                return !hidden && !helperRow;
            });
        }

        function buildExportHTML() {
            if (!table) return '<p>No data to export.</p>';
            const visibleRows = getVisibleRows();
            if (!visibleRows.length) {
                return '<p>No beneficiaries to export.</p>';
            }
            const title = table.dataset.title || '';
            const header = table.tHead ? table.tHead.outerHTML : '';
            const rowsHTML = visibleRows.map(row => `<tr>${row.innerHTML}</tr>`).join('');
            let html = '';
            html += `<h3 style="margin: 12px 0;">${title}</h3>`;
            html += `<table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">${header}<tbody>${rowsHTML}</tbody></table><br>`;
            return html;
        }

        function exportReportToExcel() {
            const html = buildExportHTML();
            const template = `
                <html>
                    <head><meta charset="UTF-8"></head>
                    <body>${html}</body>
                </html>
            `;
            const blob = new Blob([template], { type: 'application/vnd.ms-excel' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `beneficiary-report-${new Date().toISOString().slice(0, 10)}.xls`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        function openPrintableWindow() {
            const html = buildExportHTML();
            const printWindow = window.open('', '_blank', 'width=1200,height=800');
            const styles = `
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { border: 1px solid #ddd; padding: 8px; font-size: 12px; text-align: left; }
                    th { background: #f3f3f3; }
                    h3 { margin: 12px 0; }
                </style>
            `;
            printWindow.document.write(`<html><head><title>Beneficiary Report</title>${styles}</head><body><h2>Beneficiary Reports</h2>${html}</body></html>`);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        function exportReportToPDF() {
            openPrintableWindow();
        }

        function printReport() {
            openPrintableWindow();
        }

        if (searchInput) {
            searchInput.addEventListener('input', (e) => filterTable(e.target.value));
            filterTable('');
        }

        window.exportReportToExcel = exportReportToExcel;
        window.exportReportToPDF = exportReportToPDF;
        window.printReport = printReport;
    })();
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>





