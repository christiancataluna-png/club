<?php
session_start();
require_once '../../database/db.php';

// Protect the page: check if user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch all organizations from the database (include created_at for sorting)
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
if ($status_filter && in_array($status_filter, ['Pending', 'Approved', 'Rejected', 'Not Accredited'])) {
    $result = $conn->query("SELECT o.org_id, o.org_name, o.org_adviser, o.accreditation_status, o.created_at, c.campus_name FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.accreditation_status = '" . $conn->real_escape_string($status_filter) . "' ORDER BY o.org_name ASC");
} else {
    $result = $conn->query("SELECT o.org_id, o.org_name, o.org_adviser, o.accreditation_status, o.created_at, c.campus_name FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id ORDER BY o.org_name ASC");
}

// Include the header
require_once '../includes/admin_header.php';
?>

<div class="flex min-h-screen bg-gradient-to-br from-neutral-50 via-white to-neutral-50">
    <!-- Sidebar -->
    <aside class="w-64 bg-white/80 backdrop-blur-xl border-r border-neutral-200 min-h-screen p-6 shadow-soft">
        <div class="mb-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 shadow-glow mb-3">
                <i class="bi bi-shield-check text-2xl text-white"></i>
            </div>
            <div class="font-display font-bold text-lg text-neutral-800">OSAS Admin</div>
            <div class="text-xs text-neutral-500 mt-1">Administration Panel</div>
        </div>
        <nav class="space-y-1.5">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-speedometer2 text-lg"></i>
                <span class="font-medium">Dashboard</span>
            </a>
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
                <i class="bi bi-building text-lg"></i>
                <span class="font-medium">Organizations</span>
            </a>
            <a href="manage_campuses.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-geo-alt text-lg"></i>
                <span class="font-medium">Campuses</span>
            </a>
            <a href="view_proposals.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-journal-text text-lg"></i>
                <span class="font-medium">Proposals</span>
            </a>
            <a href="action_history.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-clock-history text-lg"></i>
                <span class="font-medium">History</span>
            </a>
            <div class="pt-4 mt-4 border-t border-neutral-200">
                <a href="add_admin.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 transition-all duration-300">
                    <i class="bi bi-person-plus text-lg"></i>
                    <span class="font-medium">Add Admin</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <div class="mb-8">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Manage Organizations</h1>
                    <p class="text-neutral-600">View and manage all registered organizations<?php echo $status_filter ? ' - Filtered by: <strong>' . htmlspecialchars($status_filter) . '</strong>' : ''; ?></p>
                </div>
                <?php if ($status_filter): ?>
                    <a href="manage_orgs.php" class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 border border-blue-200 font-medium text-sm transition-all flex items-center gap-2">
                        <i class="bi bi-x-circle"></i>Clear Filter
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <?php if ($result && $result->num_rows > 0): ?>
                <!-- Filter Controls -->
                <div class="p-6 border-b border-neutral-100">
                    <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                        <div class="w-full sm:w-80">
                            <input id="orgSearch" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Search organizations...">
                        </div>
                        <div class="flex gap-3 flex-wrap">
                            <select id="orgStatusFilter" class="px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                                <option value="">All statuses</option>
                                <option value="Approved">Approved</option>
                                <option value="Pending">Pending</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                            <select id="orgSort" class="px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                                <option value="title_asc">Name A→Z</option>
                                <option value="title_desc">Name Z→A</option>
                                <option value="submitted_desc">Newest</option>
                                <option value="submitted_asc">Oldest</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full" id="orgsTable">
                        <thead class="bg-neutral-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">#</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Organization Name</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Campus</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Adviser</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-neutral-50 transition-colors" data-name="<?php echo htmlspecialchars(strtolower($row['org_name'])); ?>" data-status="<?php echo htmlspecialchars($row['accreditation_status']); ?>" data-submitted="<?php echo htmlspecialchars($row['created_at'] ?? ''); ?>" data-campus="<?php echo htmlspecialchars(strtolower($row['campus_name'] ?? '')); ?>">
                                    <td class="px-6 py-4 text-sm text-neutral-600"><?php echo $row['org_id']; ?></td>
                                    <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($row['org_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['campus_name'] ?? 'Unassigned'); ?></td>
                                    <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['org_adviser']); ?></td>
                                    <td class="px-6 py-4">
                                        <?php 
                                            $badge_class = 'bg-neutral-200 text-neutral-700';
                                            if ($row['accreditation_status'] === 'Approved') {
                                                $badge_class = 'bg-gradient-to-r from-green-500 to-green-600 text-white';
                                            } elseif ($row['accreditation_status'] === 'Pending') {
                                                $badge_class = 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white';
                                            } elseif ($row['accreditation_status'] === 'Rejected') {
                                                $badge_class = 'bg-gradient-to-r from-red-500 to-red-600 text-white';
                                            }
                                        ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold <?php echo $badge_class; ?> shadow-soft">
                                            <?php echo htmlspecialchars($row['accreditation_status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <a href="view_org.php?id=<?php echo $row['org_id']; ?>" class="px-3 py-1.5 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 text-sm font-medium transition-all duration-300">
                                                View
                                            </a>
                                            <?php if ($row['accreditation_status'] === 'Pending'): ?>
                                                <form action="../../backend/admin_actions.php" method="POST" class="inline">
                                                    <input type="hidden" name="action" value="approve_org">
                                                    <input type="hidden" name="org_id" value="<?php echo $row['org_id']; ?>">
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-green-50 text-green-600 hover:bg-green-100 text-sm font-medium transition-all duration-300">
                                                        Approve
                                                    </button>
                                                </form>
                                                <form action="../../backend/admin_actions.php" method="POST" class="inline">
                                                    <input type="hidden" name="action" value="reject_org">
                                                    <input type="hidden" name="org_id" value="<?php echo $row['org_id']; ?>">
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-sm font-medium transition-all duration-300">
                                                        Reject
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-8 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-neutral-100 mb-4">
                        <i class="bi bi-building text-3xl text-neutral-400"></i>
                    </div>
                    <h3 class="text-lg font-display font-semibold text-neutral-800 mb-2">No Organizations Yet</h3>
                    <p class="text-neutral-600">No organizations have been created yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$conn->close();
// Include the footer
require_once '../includes/footer.php';
?>

<script src="../../assets/js/table-utils.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/docx@8.12.0/build/index.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#orgsTable', search: '#orgSearch', filter: '#orgStatusFilter', sort: '#orgSort', columns: { titleAttr: 'data-name', dateAttr: 'data-submitted', statusAttr: 'data-status' } });

    // Print entire table
    function printTable() {
        const table = document.getElementById('orgsTable');
        const clone = table.cloneNode(true);
        
        // Remove Actions column from clone
        const rows = clone.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('th, td');
            if (cells.length > 0) {
                cells[cells.length - 1].remove();
            }
        });
        
        const printWindow = window.open('', '_blank');
        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Organizations Report</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    h1 { color: #1b5e20; margin-bottom: 10px; }
                    .date { color: #666; font-size: 12px; margin-bottom: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    th { background-color: #f0f0f0; padding: 10px; text-align: left; border: 1px solid #ddd; font-weight: bold; }
                    td { padding: 10px; border: 1px solid #ddd; }
                    tr:nth-child(even) { background-color: #f9f9f9; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <h1>Organizations Report</h1>
                <div class="date">Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</div>
                ${clone.outerHTML}
            </body>
            </html>
        `;
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => { printWindow.print(); }, 500);
    }

    // Export to Excel
    document.getElementById('exportExcel')?.addEventListener('click', function() {
        try {
            const table = document.getElementById('orgsTable');
            const rows = [];
            const headers = ['#', 'Organization Name', 'Campus', 'Adviser', 'Status'];
            rows.push(headers);
            
            const tbody = table.querySelector('tbody');
            tbody.querySelectorAll('tr').forEach(tr => {
                if (tr.style.display !== 'none') {
                    const cells = [];
                    tr.querySelectorAll('td').forEach((td, idx) => {
                        if (idx < 5) {
                            cells.push(td.innerText.trim());
                        }
                    });
                    if (cells.length > 0) rows.push(cells);
                }
            });
            
            const ws = XLSX.utils.aoa_to_sheet(rows);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Organizations");
            ws['!cols'] = [{ wch: 5 }, { wch: 25 }, { wch: 15 }, { wch: 20 }, { wch: 12 }];
            
            const filename = `organizations_${new Date().toISOString().slice(0,10)}.xlsx`;
            XLSX.writeFile(wb, filename);
        } catch(e) {
            console.error('Excel export error:', e);
            alert('Error exporting to Excel: ' + e.message);
        }
    });

    // Export to PDF
    document.getElementById('exportPDF')?.addEventListener('click', function() {
        try {
            const table = document.getElementById('orgsTable');
            const clone = table.cloneNode(true);
            const rows = clone.querySelectorAll('tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('th, td');
                if (cells.length > 0) {
                    cells[cells.length - 1].remove();
                }
            });
            
            const opt = {
                margin: 10,
                filename: `organizations_${new Date().toISOString().slice(0,10)}.pdf`,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { orientation: 'landscape', unit: 'mm', format: 'a4' }
            };
            
            html2pdf().set(opt).from(clone).save();
        } catch(e) {
            console.error('PDF export error:', e);
            alert('Error exporting to PDF: ' + e.message);
        }
    });

    // Export to DOCX
    document.getElementById('exportDocx')?.addEventListener('click', function() {
        try {
            const table = document.getElementById('orgsTable');
            const docxRows = [];
            const headers = ['#', 'Organization Name', 'Campus', 'Adviser', 'Status'];
            
            // Header row
            docxRows.push(new docx.TableRow({
                children: headers.map(h => new docx.TableCell({
                    children: [new docx.Paragraph({ text: h, bold: true })],
                    shading: { fill: 'D3D3D3' }
                }))
            }));
            
            // Data rows
            const tbody = table.querySelector('tbody');
            tbody.querySelectorAll('tr').forEach(tr => {
                if (tr.style.display !== 'none') {
                    const cells = [];
                    tr.querySelectorAll('td').forEach((td, idx) => {
                        if (idx < 5) {
                            cells.push(new docx.TableCell({
                                children: [new docx.Paragraph(td.innerText.trim())]
                            }));
                        }
                    });
                    if (cells.length > 0) {
                        docxRows.push(new docx.TableRow({ children: cells }));
                    }
                }
            });
            
            const doc = new docx.Document({
                sections: [{
                    children: [
                        new docx.Paragraph({
                            text: 'Organizations Report',
                            heading: docx.HeadingLevel.HEADING_1,
                            spacing: { after: 200 }
                        }),
                        new docx.Paragraph({
                            text: `Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}`,
                            spacing: { after: 400 }
                        }),
                        new docx.Table({
                            rows: docxRows,
                            width: { size: 100, type: docx.WidthType.PERCENTAGE }
                        })
                    ]
                }]
            });
            
            docx.Packer.toBlob(doc).then(blob => {
                const url = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `organizations_${new Date().toISOString().slice(0,10)}.docx`;
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                setTimeout(() => window.URL.revokeObjectURL(url), 100);
            }).catch(err => {
                console.error('DOCX generation error:', err);
                alert('Error generating DOCX: ' + err.message);
            });
        } catch(e) {
            console.error('DOCX export error:', e);
            alert('Error exporting to DOCX: ' + e.message);
        }
    });

    // Add print table button to export section
    const exportButtons = document.querySelector('.flex.gap-3.flex-wrap');
    if (exportButtons) {
        const printBtn = document.createElement('button');
        printBtn.innerHTML = '<i class="bi bi-printer"></i>Print Table';
        printBtn.className = 'px-4 py-3 rounded-xl bg-purple-50 text-purple-600 hover:bg-purple-100 border border-purple-200 font-medium text-sm transition-all duration-300 flex items-center gap-2';
        printBtn.onclick = printTable;
        exportButtons.appendChild(printBtn);
    }

    // Print organization row
    window.printOrgRow = function(orgId, orgName) {
        const printWindow = window.open('', '_blank');
        const date = new Date().toLocaleDateString();
        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Organization: ${orgName}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 30px; }
                    h1 { color: #1b5e20; margin-bottom: 20px; }
                    .info { margin: 20px 0; }
                    .label { font-weight: bold; margin-top: 10px; color: #333; }
                    .value { margin: 5px 0 15px 0; }
                    .footer { margin-top: 40px; border-top: 1px solid #ccc; padding-top: 20px; text-align: center; color: #666; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <h1>${orgName}</h1>
                <div class="info">
                    <div class="label">Organization ID:</div>
                    <div class="value">${orgId}</div>
                </div>
                <div class="footer">
                    <p>Printed on ${date} at ${new Date().toLocaleTimeString()}</p>
                </div>
            </body>
            </html>
        `;
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => { printWindow.print(); }, 500);
    };
});
</script>
