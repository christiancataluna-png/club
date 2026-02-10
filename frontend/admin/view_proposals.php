<?php
session_start();
require_once '../../database/db.php';

// Protect the page: check if user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch all pending proposals, joining with the organizations table to get the org name
$query = "SELECT p.proposal_id, p.activity_name, p.submitted_at, o.org_name 
          FROM activity_proposals p
          JOIN organizations o ON p.org_id = o.org_id
          ORDER BY p.submitted_at ASC";
$result = $conn->query($query);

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
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-building text-lg"></i>
                <span class="font-medium">Organizations</span>
            </a>
            <a href="manage_campuses.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-geo-alt text-lg"></i>
                <span class="font-medium">Campuses</span>
            </a>
            <a href="view_proposals.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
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
            <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Review Activity Proposals</h1>
            <p class="text-neutral-600">Review and approve or reject submitted activity proposals.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100">
                <h3 class="font-display font-bold text-lg text-neutral-800">Submitted Proposals</h3>
            </div>
            <div class="p-6">
                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="flex justify-between items-center gap-4 mb-4">
                        <input id="reviewSearch" class="flex-1 max-w-md px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Search proposals or orgs...">
                        <select id="reviewSort" class="px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                            <option value="submitted_desc">Newest</option>
                            <option value="submitted_asc">Oldest</option>
                            <option value="title_asc">Title A→Z</option>
                            <option value="title_desc">Title Z→A</option>
                        </select>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="reviewProposalsTable">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Activity Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Organization</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Submitted On</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr data-title="<?php echo htmlspecialchars(strtolower($row['activity_name'])); ?>" data-org="<?php echo htmlspecialchars(strtolower($row['org_name'])); ?>" data-submitted="<?php echo htmlspecialchars($row['submitted_at']); ?>" class="hover:bg-neutral-50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($row['activity_name']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($row['org_name']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-500"><?php echo date("F j, Y", strtotime($row['submitted_at'])); ?></td>
                                        <td class="px-6 py-4">
                                            <a href="review_proposal.php?id=<?php echo $row['proposal_id']; ?>" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium text-sm transition-all duration-300 inline-block">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="bg-blue-50 border border-blue-200 rounded-2xl px-6 py-8 text-center">
                        <i class="bi bi-info-circle text-4xl text-blue-500 mb-3"></i>
                        <p class="text-blue-700 font-medium">There are no activity proposals to review at this time.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
// Include the footer
require_once '../includes/footer.php';
?>

<script src="../../assets/js/table-utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#reviewProposalsTable', search: '#reviewSearch', sort: '#reviewSort', columns: { titleAttr: 'data-title', dateAttr: 'data-submitted', statusAttr: 'data-org' } });
});
</script>
