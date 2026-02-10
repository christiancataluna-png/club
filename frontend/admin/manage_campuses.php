<?php
session_start();
require_once '../../database/db.php';

// Protect admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit();
}

// Fetch campuses
$res = $conn->query("SELECT campus_id, campus_name, created_at FROM campuses ORDER BY campus_name ASC");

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
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-building text-lg"></i>
                <span class="font-medium">Organizations</span>
            </a>
            <a href="manage_campuses.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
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
            <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Manage Campuses</h1>
            <p class="text-neutral-600">Add, update, or remove campuses from the system.</p>
        </div>

        <?php if (isset($_SESSION['admin_message'])): $msg = $_SESSION['admin_message']; $err = $_SESSION['is_error'] ?? false; $cls = $err ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700'; ?>
            <div class="<?php echo $cls; ?> border rounded-2xl px-6 py-4 mb-6">
                <?php echo $msg; unset($_SESSION['admin_message'], $_SESSION['is_error']); ?>
            </div>
        <?php endif; ?>

        <!-- Add Campus Card -->
        <div class="bg-white rounded-2xl shadow-soft overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-neutral-100">
                <h3 class="font-display font-bold text-lg text-neutral-800">Add New Campus</h3>
            </div>
            <div class="p-6">
                <form action="../../backend/admin_actions.php" method="POST" class="flex gap-3">
                    <input type="hidden" name="action" value="create_campus">
                    <div class="flex-1">
                        <input type="text" name="campus_name" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Campus name" required>
                    </div>
                    <button class="px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                        <i class="bi bi-plus-circle me-2"></i>Create Campus
                    </button>
                </form>
            </div>
        </div>

        <!-- Campuses List -->
        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100">
                <h3 class="font-display font-bold text-lg text-neutral-800">Existing Campuses</h3>
            </div>
            <div class="p-6">
                <?php if ($res && $res->num_rows > 0): ?>
                    <div class="flex justify-between items-center gap-4 mb-4">
                        <input id="campusSearch" class="flex-1 max-w-md px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Search campuses...">
                        <select id="campusSort" class="px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                            <option value="title_asc">Name A→Z</option>
                            <option value="title_desc">Name Z→A</option>
                            <option value="submitted_desc">Newest</option>
                            <option value="submitted_asc">Oldest</option>
                        </select>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="campusesTable">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Created</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php while ($r = $res->fetch_assoc()): ?>
                                    <tr data-name="<?php echo htmlspecialchars(strtolower($r['campus_name'])); ?>" data-submitted="<?php echo htmlspecialchars($r['created_at']); ?>" class="hover:bg-neutral-50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($r['campus_name']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo date('F j, Y', strtotime($r['created_at'])); ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <form action="../../backend/admin_actions.php" method="POST" class="flex items-center gap-2">
                                                    <input type="hidden" name="action" value="update_campus">
                                                    <input type="hidden" name="campus_id" value="<?php echo $r['campus_id']; ?>">
                                                    <input type="text" name="campus_name" value="<?php echo htmlspecialchars($r['campus_name']); ?>" class="px-3 py-2 rounded-lg border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none text-sm" required>
                                                    <button class="px-4 py-2 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 font-medium text-sm transition-all duration-300">Save</button>
                                                </form>
                                                <form action="../../backend/admin_actions.php" method="POST" onsubmit="return confirm('Delete this campus? Organizations will be unset.');">
                                                    <input type="hidden" name="action" value="delete_campus">
                                                    <input type="hidden" name="campus_id" value="<?php echo $r['campus_id']; ?>">
                                                    <button class="px-4 py-2 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-medium text-sm transition-all duration-300">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-neutral-400 py-8">No campuses defined yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $conn->close(); require_once '../includes/footer.php'; ?>
<script src="../../assets/js/table-utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#campusesTable', search: '#campusSearch', sort: '#campusSort', columns: { titleAttr: 'data-name', dateAttr: 'data-submitted' } });
});
</script>
