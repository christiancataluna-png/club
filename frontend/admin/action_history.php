<?php
session_start();
require_once '../../database/db.php';

// Protect admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit();
}

require_once '../includes/admin_header.php';

// Fetch global action history
$stmt = $conn->prepare(
    "SELECT h.history_id, h.action, h.details, h.action_date, u.full_name, o.org_name FROM action_history h
     LEFT JOIN users u ON h.user_id = u.user_id
     LEFT JOIN organizations o ON h.org_id = o.org_id
     ORDER BY h.action_date DESC LIMIT 200"
);
$stmt->execute();
$result = $stmt->get_result();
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
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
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
            <a href="action_history.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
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
            <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">System Action History</h1>
            <p class="text-neutral-600">View all system actions and administrative activities.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100 flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-neutral-800">Recent Actions</h3>
                <div class="flex gap-2">
                    <button id="printHistoryTable" class="px-3 py-2 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 border border-purple-200 font-medium text-sm transition-all flex items-center gap-1">
                        <i class="bi bi-printer"></i>Print
                    </button>
                </div>
            </div>
            <div class="p-6">
                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="flex justify-between items-center gap-4 mb-4">
                        <input id="sysHistorySearch" class="flex-1 max-w-md px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Search actions...">
                        <select id="sysHistorySort" class="px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                            <option value="submitted_desc">Newest</option>
                            <option value="submitted_asc">Oldest</option>
                            <option value="title_asc">Action A→Z</option>
                            <option value="title_desc">Action Z→A</option>
                        </select>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="sysActionHistoryTable">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Action</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Details</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Organization</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr data-action="<?php echo htmlspecialchars(strtolower($row['action'])); ?>" data-org="<?php echo htmlspecialchars(strtolower($row['org_name'] ?? '')); ?>" data-submitted="<?php echo htmlspecialchars($row['action_date']); ?>" class="hover:bg-neutral-50 transition-colors">
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo date("F j, Y, g:i a", strtotime($row['action_date'])); ?></td>
                                        <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($row['action']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['details']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['org_name']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-neutral-400 py-8">No actions recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>

<script src="../../assets/js/table-utils.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#sysActionHistoryTable', search: '#sysHistorySearch', sort: '#sysHistorySort', columns: { titleAttr: 'data-action', dateAttr: 'data-submitted', statusAttr: 'data-org' } });

    // Print entire history table
    document.getElementById('printHistoryTable').addEventListener('click', function() {
        const table = document.getElementById('sysActionHistoryTable');
        const clone = table.cloneNode(true);
        
        // Clean up table for printing
        clone.querySelectorAll('tbody tr').forEach(tr => {
            tr.querySelectorAll('td').forEach(td => {
                td.style.padding = '8px';
                td.style.fontSize = '13px';
            });
        });
        
        const printWindow = window.open('', '_blank');
        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>System Action History Report</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    h1 { color: #1b5e20; margin-bottom: 5px; }
                    .report-info { color: #666; font-size: 12px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
                    table { width: 100%; border-collapse: collapse; }
                    th { background-color: #f0f0f0; padding: 10px; text-align: left; border: 1px solid #ddd; font-weight: bold; font-size: 12px; }
                    td { padding: 8px; border: 1px solid #ddd; font-size: 13px; }
                    tr:nth-child(even) { background-color: #f9f9f9; }
                    @media print { body { margin: 0; padding: 0; } }
                </style>
            </head>
            <body>
                <h1>System Action History Report</h1>
                <div class="report-info">Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</div>
                ${clone.outerHTML}
                <div class="report-info" style="border: none; margin-top: 30px; text-align: center; font-size: 10px; color: #999;">
                    This is an official record of system actions. For inquiries, contact system administration.
                </div>
            </body>
            </html>
        `;
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => { printWindow.print(); }, 500);
    });
});
</script>
