<?php
session_start();

// Protect the page: check if user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    // Redirect to admin login page if not logged in or not an admin
    header("Location: login.php");
    exit();
}

// Include the header
require_once '../includes/admin_header.php';

// gather counts and recent items for dashboard
$total_orgs = 0;
$status_counts = [];
$proposals = [];
$actions = [];
$organizations = []; // For the send message modal
$accreditation_list = []; // For the accreditation status table
$submitted_accred_docs = []; // For submitted accreditation documents
$submitted_accred_count = 0;
$pending_orgs = []; // For pending organizations awaiting review

try {
    $res = $conn->query("SELECT COUNT(*) as c FROM organizations");
    if ($res) { $r = $res->fetch_assoc(); $total_orgs = intval($r['c']); }

    $res = $conn->query("SELECT accreditation_status, COUNT(*) as c FROM organizations GROUP BY accreditation_status");
    if ($res) while ($r = $res->fetch_assoc()) { $status_counts[$r['accreditation_status']] = intval($r['c']); }

    // Fetch pending organizations (accreditation_status = 'Pending')
    $pending_orgs_res = $conn->query("SELECT o.org_id, o.org_name, o.org_adviser, o.created_at, c.campus_name, u.full_name as president_name, 
        (SELECT COUNT(*) FROM accreditation_docs WHERE org_id = o.org_id AND status = 'Pending') as pending_docs_count
        FROM organizations o 
        LEFT JOIN campuses c ON o.campus_id = c.campus_id 
        LEFT JOIN users u ON o.org_id = u.org_id AND u.is_president = 1 
        WHERE o.accreditation_status = 'Pending' 
        ORDER BY o.created_at DESC LIMIT 10");
    if ($pending_orgs_res) {
        while ($row = $pending_orgs_res->fetch_assoc()) {
            $pending_orgs[] = $row;
        }
    }

    // Fetch all organizations for the send message dropdown
    $org_res = $conn->query("SELECT org_id, org_name FROM organizations ORDER BY org_name ASC");
    if ($org_res) {
        while ($row = $org_res->fetch_assoc()) {
            $organizations[] = $row;
        }
    }

    // Fetch organizations with their accreditation status, president, and adviser for the new table
    $acc_res = $conn->query("SELECT o.org_id, o.org_name, o.accreditation_status, o.org_adviser, c.campus_name, u.full_name as president_name FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id LEFT JOIN users u ON o.org_id = u.org_id AND u.is_president = 1 ORDER BY o.org_name ASC");
    if ($acc_res) {
        while ($row = $acc_res->fetch_assoc()) {
            $accreditation_list[] = $row;
        }
    }

    // Fetch submitted accreditation documents (Pending status)
    $accred_docs_res = $conn->query("SELECT ad.doc_id, ad.org_id, ad.doc_type, ad.upload_date, o.org_name FROM accreditation_docs ad LEFT JOIN organizations o ON ad.org_id = o.org_id WHERE ad.status = 'Pending' ORDER BY ad.upload_date DESC LIMIT 10");
    if ($accred_docs_res) {
        while ($row = $accred_docs_res->fetch_assoc()) {
            $submitted_accred_docs[] = $row;
        }
        $submitted_accred_count = count($submitted_accred_docs);
    }

    $pstmt = $conn->query("SELECT p.proposal_id, p.activity_name as title, p.status, p.submitted_at as created_at, o.org_name, p.org_id FROM activity_proposals p LEFT JOIN organizations o ON p.org_id = o.org_id ORDER BY p.submitted_at DESC LIMIT 10");
    if ($pstmt) while ($r = $pstmt->fetch_assoc()) $proposals[] = $r;

    $astmt = $conn->query("SELECT ah.history_id as action_id, ah.action, ah.org_id as target_type, ah.action_date as created_at, u.full_name FROM action_history ah LEFT JOIN users u ON ah.user_id = u.user_id ORDER BY ah.action_date DESC LIMIT 10");
    if ($astmt) while ($r = $astmt->fetch_assoc()) $actions[] = $r;
} catch (Exception $e) {
    // ignore DB errors here; page will still render
}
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
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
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

    <!-- Main content -->
    <div class="flex-1 p-8">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Welcome, Admin <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>
                <p class="text-neutral-600">Manage organizations, review proposals and monitor system activity.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('sendMessageModal').classList.remove('hidden')" class="p-2.5 rounded-xl text-sksu-green-600 hover:bg-sksu-green-50 transition-all duration-300" title="Send Message">
                    <i class="bi bi-chat-text text-lg"></i>
                </button>
                <button type="button" id="openAnnouncementModal" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300 font-medium" title="Create Announcement">
                    <i class="bi bi-megaphone me-2"></i>Announcement
                </button>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <a href="manage_orgs.php" class="bg-white rounded-2xl p-6 shadow-soft hover:shadow-soft-lg transition-all duration-300 cursor-pointer block">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-soft">
                        <i class="bi bi-building text-2xl text-white"></i>
                    </div>
                    <div>
                        <div class="text-sm text-neutral-500 mb-1">Total Organizations</div>
                        <div class="text-3xl font-display font-bold text-neutral-800"><?php echo $total_orgs; ?></div>
                    </div>
                </div>
            </a>
            <a href="manage_orgs.php?status=Approved" class="bg-white rounded-2xl p-6 shadow-soft hover:shadow-soft-lg transition-all duration-300 cursor-pointer block">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center shadow-soft">
                        <i class="bi bi-check-circle text-2xl text-white"></i>
                    </div>
                    <div>
                        <div class="text-sm text-neutral-500 mb-1">Approved</div>
                        <div class="text-3xl font-display font-bold text-neutral-800"><?php echo $status_counts['Approved'] ?? 0; ?></div>
                    </div>
                </div>
            </a>
            <a href="manage_orgs.php?status=Pending" class="bg-white rounded-2xl p-6 shadow-soft hover:shadow-soft-lg transition-all duration-300 cursor-pointer block">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-yellow-500 to-yellow-600 flex items-center justify-center shadow-soft">
                        <i class="bi bi-exclamation-circle text-2xl text-white"></i>
                    </div>
                    <div>
                        <div class="text-sm text-neutral-500 mb-1">Pending</div>
                        <div class="text-3xl font-display font-bold text-neutral-800"><?php echo $status_counts['Pending'] ?? 0; ?></div>
                    </div>
                </div>
            </a>
            <a href="manage_orgs.php?status=Rejected" class="bg-white rounded-2xl p-6 shadow-soft hover:shadow-soft-lg transition-all duration-300 cursor-pointer block">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-red-500 to-red-600 flex items-center justify-center shadow-soft">
                        <i class="bi bi-x-circle text-2xl text-white"></i>
                    </div>
                    <div>
                        <div class="text-sm text-neutral-500 mb-1">Rejected</div>
                        <div class="text-3xl font-display font-bold text-neutral-800"><?php echo $status_counts['Rejected'] ?? 0; ?></div>
                    </div>
                </div>
            </a>
            <button type="button" onclick="document.getElementById('submittedAccredModal').classList.remove('hidden')" class="bg-white rounded-2xl p-6 shadow-soft hover:shadow-soft-lg transition-all duration-300 cursor-pointer block text-left">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-cyan-500 to-cyan-600 flex items-center justify-center shadow-soft">
                        <i class="bi bi-file-earmark-check text-2xl text-white"></i>
                    </div>
                    <div>
                        <div class="text-sm text-neutral-500 mb-1">Submitted Documents</div>
                        <div class="text-3xl font-display font-bold text-neutral-800"><?php echo $submitted_accred_count; ?></div>
                    </div>
                </div>
            </button>
        </div>

        <!-- Pending Organizations Section -->
        <?php if (count($pending_orgs) > 0): ?>
        <div class="bg-gradient-to-br from-yellow-50 to-orange-50 rounded-2xl shadow-soft overflow-hidden border-2 border-yellow-200 mb-8">
            <div class="px-6 py-4 border-b border-yellow-200 bg-gradient-to-r from-yellow-100 to-orange-100">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-yellow-500 flex items-center justify-center">
                            <i class="bi bi-exclamation-triangle text-white text-lg"></i>
                        </div>
                        <div>
                            <h3 class="font-display font-bold text-lg text-yellow-900">Organizations Pending Accreditation Review</h3>
                            <p class="text-xs text-yellow-800 mt-0.5"><?php echo count($pending_orgs); ?> organization(s) awaiting admin approval</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-yellow-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Organization</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">President</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Adviser</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Campus</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Submitted</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Documents</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-yellow-900 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-yellow-200 bg-white">
                        <?php foreach ($pending_orgs as $porg): ?>
                        <tr class="hover:bg-yellow-50 transition-colors">
                            <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($porg['org_name']); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($porg['president_name'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($porg['org_adviser'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($porg['campus_name'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-500"><?php echo date("M d, Y", strtotime($porg['created_at'])); ?></td>
                            <td class="px-6 py-4 text-sm text-center">
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-cyan-100 text-cyan-800">
                                    <?php echo $porg['pending_docs_count']; ?> pending
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm flex gap-2">
                                <a href="view_org.php?id=<?php echo $porg['org_id']; ?>" class="px-3 py-2 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 font-medium transition-all duration-300 text-xs">
                                    Review
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Charts & Tables Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Accreditation Chart -->
            <div class="bg-gradient-to-br from-white to-neutral-50 rounded-2xl shadow-soft overflow-hidden border border-neutral-100">
                <div class="flex justify-between items-start p-6 border-b border-neutral-100">
                    <div>
                        <h3 class="font-display font-bold text-lg text-neutral-800">Organization Accreditation Status</h3>
                        <p class="text-sm text-neutral-500 mt-1">Distribution by accreditation state</p>
                    </div>
                    <button id="accChartToggle" onclick="toggleChart()" class="p-2 rounded-lg hover:bg-neutral-100 transition-colors text-neutral-600 hover:text-neutral-800">
                        <i class="bi bi-chevron-up text-lg"></i>
                    </button>
                </div>
                <div id="accChartCollapse" class="p-8 flex flex-col items-center bg-gradient-to-br from-white to-sksu-green-50/30 rounded-xl">
                    <div class="w-80 h-80 flex items-center justify-center mb-4 relative">
                        <canvas id="accChart" class="drop-shadow-lg"></canvas>
                        <div class="absolute inset-0 rounded-xl bg-gradient-to-br from-sksu-green-500/5 to-sksu-green-600/10 pointer-events-none"></div>
                    </div>
                    <div class="mt-6 p-5 bg-white/80 backdrop-blur rounded-xl border border-sksu-green-200 text-center max-w-sm shadow-soft">
                        <h4 class="text-base font-bold text-sksu-green-800 mb-2">Distribution Overview</h4>
                        <p class="text-sm text-sksu-green-700">This chart shows how many organizations are in each accreditation state.</p>
                    </div>
                </div>
            </div>

            <!-- Recent Proposals & Actions -->
            <div class="space-y-6">
                <!-- Recent Proposals -->
                <div class="bg-gradient-to-br from-white to-neutral-50 rounded-2xl shadow-soft overflow-hidden border border-neutral-100">
                    <div class="px-6 py-4 border-b border-neutral-100 flex items-center justify-between bg-gradient-to-r from-neutral-50 to-white">
                        <div>
                            <h3 class="font-display font-bold text-lg text-neutral-800">Recent Proposals</h3>
                            <p class="text-xs text-neutral-500 mt-1">Latest activity proposals</p>
                        </div>
                        <div class="flex gap-2">
                            <button id="printRecentProposals" class="px-3 py-2 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 border border-purple-200 font-medium text-sm transition-all flex items-center gap-1 hover:shadow-md">
                                <i class="bi bi-printer"></i>Print
                            </button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="recentProposalsTable">
                            <thead class="bg-gradient-to-r from-neutral-50 to-sksu-green-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Title</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Org</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Status</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Date</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Documents</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 bg-white">
                            <?php if (count($proposals)===0): ?>
                                <tr><td colspan="5" class="px-6 py-8 text-center text-neutral-400">No proposals found.</td></tr>
                            <?php else: foreach ($proposals as $p): ?>
                                <tr class="hover:bg-neutral-50 transition-colors">
                                    <td class="px-6 py-3 text-sm text-neutral-800"><?php echo htmlspecialchars($p['title']); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-600"><?php echo htmlspecialchars($p['org_name']); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-600"><?php echo htmlspecialchars($p['status']); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-500"><?php echo htmlspecialchars($p['created_at']); ?></td>
                                    <td class="px-6 py-3 text-sm">
                                        <button onclick="openPropDocumentList(<?php echo $p['proposal_id']; ?>)" class="text-sksu-green-600 hover:text-sksu-green-700 text-sm font-medium flex items-center gap-1">
                                            <i class="bi bi-file-earmark-text"></i>View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- System Actions -->
                <div class="bg-gradient-to-br from-white to-neutral-50 rounded-2xl shadow-soft overflow-hidden border border-neutral-100">
                    <div class="px-6 py-4 border-b border-neutral-100 flex items-center justify-between bg-gradient-to-r from-neutral-50 to-white">
                        <div>
                            <h3 class="font-display font-bold text-lg text-neutral-800">System Action History</h3>
                            <p class="text-xs text-neutral-500 mt-1">Recent system activities</p>
                        </div>
                        <div class="flex gap-2">
                            <button id="printSysActionsTable" class="px-3 py-2 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 border border-purple-200 font-medium text-sm transition-all flex items-center gap-1 hover:shadow-md">
                                <i class="bi bi-printer"></i>Print
                            </button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="sysActionsTable">
                            <thead class="bg-gradient-to-r from-neutral-50 to-sksu-green-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Action</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">User</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Target</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 bg-white">
                            <?php if (count($actions)===0): ?>
                                <tr><td colspan="4" class="px-6 py-8 text-center text-neutral-400">No actions found.</td></tr>
                            <?php else: foreach ($actions as $a): ?>
                                <tr class="hover:bg-neutral-50 transition-colors">
                                    <td class="px-6 py-3 text-sm text-neutral-800"><?php echo htmlspecialchars($a['action']); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-600"><?php echo htmlspecialchars($a['full_name'] ?? 'System'); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-600"><?php echo htmlspecialchars($a['target_type']); ?></td>
                                    <td class="px-6 py-3 text-sm text-neutral-500"><?php echo htmlspecialchars($a['created_at']); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Leaderboard Chart -->
        <div class="bg-gradient-to-br from-white to-sksu-green-50/30 rounded-2xl shadow-soft overflow-hidden mb-8 border border-sksu-green-100">
            <div class="flex justify-between items-center px-6 py-4 border-b border-sksu-green-100 bg-gradient-to-r from-sksu-green-50/50 to-white">
                <div>
                    <h3 class="font-display font-bold text-lg text-sksu-green-800">Top Rated Organizations</h3>
                    <p class="text-sm text-sksu-green-600 mt-1">Leaderboard by average rating</p>
                </div>
                <button id="refreshLeaderboard" class="px-4 py-2 rounded-xl bg-sksu-green-100 text-sksu-green-700 hover:bg-sksu-green-200 font-medium transition-all duration-300 shadow-soft">
                    <i class="bi bi-arrow-clockwise me-2"></i>Refresh
                </button>
            </div>
            <div class="p-6 bg-white/60 backdrop-blur">
                <div style="height:300px;" class="relative">
                    <canvas id="leaderboardChart" class="drop-shadow-lg"></canvas>
                    <div class="absolute inset-0 rounded-xl bg-gradient-to-br from-sksu-green-500/5 to-sksu-green-600/10 pointer-events-none"></div>
                </div>
            </div>
        </div>

        <!-- Accreditation Submission History -->
        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100">
                <h3 class="font-display font-bold text-lg text-neutral-800">Organization Accreditation Submission History</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-neutral-50 to-sksu-green-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Organization</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">President</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Adviser</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Campus</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-neutral-700 uppercase tracking-wider border-b border-sksu-green-100">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 bg-white">
                    <?php if (count($accreditation_list)===0): ?>
                        <tr><td colspan="6" class="px-6 py-8 text-center text-neutral-400">No organizations found.</td></tr>
                    <?php else: foreach ($accreditation_list as $org): ?>
                        <tr class="hover:bg-neutral-50 transition-colors">
                            <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($org['org_name']); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($org['president_name'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($org['org_adviser'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4 text-sm text-neutral-600"><?php echo htmlspecialchars($org['campus_name'] ?? 'Unassigned'); ?></td>
                            <td class="px-6 py-4">
                                <?php
                                    $badge_class = '';
                                    switch ($org['accreditation_status']) {
                                        case 'Approved': $badge_class = 'bg-gradient-to-r from-green-500 to-green-600 text-white'; break;
                                        case 'Pending': $badge_class = 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white'; break;
                                        case 'Rejected': $badge_class = 'bg-gradient-to-r from-red-500 to-red-600 text-white'; break;
                                        default: $badge_class = 'bg-neutral-200 text-neutral-700'; break;
                                    }
                                ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold <?php echo $badge_class; ?> shadow-soft">
                                    <?php echo htmlspecialchars($org['accreditation_status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <a href="view_org.php?id=<?php echo $org['org_id']; ?>" class="px-4 py-2 rounded-xl bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 font-medium text-sm transition-all duration-300 inline-block">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Submitted Accreditation Documents Modal -->
<div id="submittedAccredModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 sticky top-0 bg-white">
            <h3 class="text-xl font-display font-bold text-neutral-800">Submitted Accreditation Documents</h3>
            <button type="button" onclick="document.getElementById('submittedAccredModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
            </button>
        </div>
        <div class="p-6">
            <?php if (count($submitted_accred_docs) === 0): ?>
                <div class="text-center py-12">
                    <i class="bi bi-file-earmark-check text-6xl text-neutral-300 mb-4 block"></i>
                    <p class="text-neutral-600 mb-2">No pending accreditation documents</p>
                    <p class="text-sm text-neutral-500">All submitted documents have been reviewed</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($submitted_accred_docs as $doc): ?>
                        <div class="flex items-start justify-between p-4 bg-neutral-50 rounded-xl border border-neutral-200 hover:bg-neutral-100 transition-colors group">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <i class="bi bi-file-earmark text-xl text-cyan-600"></i>
                                    <div>
                                        <p class="font-semibold text-neutral-800"><?php echo htmlspecialchars($doc['org_name'] ?? 'Unknown'); ?></p>
                                        <p class="text-sm text-neutral-600"><?php echo htmlspecialchars($doc['doc_type']); ?></p>
                                    </div>
                                </div>
                                <p class="text-xs text-neutral-500">Submitted: <?php echo date('M d, Y \a\t h:i A', strtotime($doc['upload_date'])); ?></p>
                            </div>
                            <div class="flex gap-2 ml-4">
                                <button onclick="window.location.href='view_org.php?id=<?php echo htmlspecialchars($doc['org_id']); ?>'" class="px-3 py-2 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 transition-all text-sm font-medium group-hover:shadow-soft">
                                    Review
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Send Message Modal -->
<div id="sendMessageModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <form action="../../backend/admin_actions.php" method="POST">
            <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                <h3 class="text-xl font-display font-bold text-neutral-800">Send Message to Organization</h3>
                <button type="button" onclick="document.getElementById('sendMessageModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" name="action" value="send_message">
                <div>
                    <label for="orgSelect" class="block text-sm font-semibold text-neutral-700 mb-2">Organization</label>
                    <select class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="orgSelect" name="org_id" required>
                        <option value="">Select an Organization</option>
                        <?php foreach ($organizations as $org): ?>
                            <option value="<?php echo htmlspecialchars($org['org_id']); ?>">
                                <?php echo htmlspecialchars($org['org_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="messageSubject" class="block text-sm font-semibold text-neutral-700 mb-2">Subject</label>
                    <input type="text" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="messageSubject" name="subject" required>
                </div>
                <div>
                    <label for="messageContent" class="block text-sm font-semibold text-neutral-700 mb-2">Message</label>
                    <textarea class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="messageContent" name="content" rows="5" required></textarea>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                <button type="button" onclick="document.getElementById('sendMessageModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">
                    Close
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                    Send Message
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Announcement Modal -->
<div id="announcementModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <form id="announcementForm">
            <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                <h3 class="text-xl font-display font-bold text-neutral-800">Create Announcement</h3>
                <button type="button" onclick="document.getElementById('announcementModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Target</label>
                    <select id="annTarget" name="target" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                        <option value="public">Public (Homepage)</option>
                        <option value="org">Specific Organization</option>
                    </select>
                </div>
                <div id="orgSelectWrap" class="hidden">
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Organization</label>
                    <select id="annOrgSelect" name="target_org_id" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                        <option value="">Select an Organization</option>
                        <?php foreach ($organizations as $org): ?>
                            <option value="<?php echo htmlspecialchars($org['org_id']); ?>"><?php echo htmlspecialchars($org['org_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Title</label>
                    <input type="text" id="annTitle" name="title" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Message</label>
                    <textarea id="annBody" name="body" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" rows="5" required></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Expires (optional)</label>
                    <input type="datetime-local" id="annExpires" name="expires_at" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                </div>
                <div class="flex items-center">
                    <input class="w-4 h-4 text-sksu-green-600 rounded border-neutral-300 focus:ring-sksu-green-500" type="checkbox" value="1" id="annActive" name="is_active" checked>
                    <label class="ml-2 text-sm text-neutral-700" for="annActive">Active</label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                <button type="button" onclick="document.getElementById('announcementModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">
                    Close
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                    Publish Announcement
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Local JS Scripts -->
<script src="../../assets/js/print_utils.js"></script>
<script src="../../assets/js/print_fix.js"></script>
<script src="../../assets/js/print_sys_actions.js"></script>
<script src="../../assets/js/notification_improvements.js"></script>

<!-- include Chart.js and init chart -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart toggle function
function toggleChart() {
    const collapse = document.getElementById('accChartCollapse');
    const toggle = document.getElementById('accChartToggle');
    const icon = toggle.querySelector('i');
    
    if (collapse.classList.contains('hidden')) {
        collapse.classList.remove('hidden');
        icon.classList.remove('bi-chevron-down');
        icon.classList.add('bi-chevron-up');
    } else {
        collapse.classList.add('hidden');
        icon.classList.remove('bi-chevron-up');
        icon.classList.add('bi-chevron-down');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('accChart');
    if (ctx) {
        const data = <?php echo json_encode(array_values($status_counts)); ?> || [];
        const labels = <?php echo json_encode(array_keys($status_counts)); ?> || [];
        const colors = ['#10b981','#f59e0b','#ef4444','#3b82f6','#6b7280'];
        const accChart = new Chart(ctx, {
            type: 'doughnut',
            data: { 
                labels: labels, 
                datasets: [{ 
                    data: data, 
                    backgroundColor: colors.slice(0, labels.length),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 15
                }] 
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '65%',
                animation: {
                    animateScale: true,
                    animateRotate: true,
                    duration: 1000,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: { 
                        position: 'bottom', 
                        labels: { 
                            boxWidth: 15, 
                            padding: 15, 
                            font: { family: 'Inter', size: 12, weight: '500' },
                            usePointStyle: true,
                            pointStyle: 'circle'
                        } 
                    },
                    tooltip: { 
                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                        titleColor: '#1f2937',
                        bodyColor: '#4b5563',
                        borderColor: '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: true,
                        callbacks: { 
                            label: function(ctx){ 
                                const label = ctx.label || '';
                                const value = ctx.formattedValue;
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((ctx.parsed / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            } 
                        } 
                    }
                }
            }
        });
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    try {
        var lbCtx = document.getElementById('leaderboardChart');
        if (lbCtx) {
            var lbChart = new Chart(lbCtx, { 
                type: 'bar', 
                data: { labels: [], datasets: [{ label: 'Average Rating', data: [], backgroundColor: '#059669', borderRadius: 8 }] }, 
                options: { 
                    responsive:true, 
                    maintainAspectRatio:false, 
                    scales:{ 
                        x:{ ticks:{autoSkip:false, font: { family: 'Inter' }} }, 
                        y:{ beginAtZero:true, max:5, ticks: { font: { family: 'Inter' } } } 
                    },
                    plugins: {
                        legend: { labels: { font: { family: 'Inter' } } }
                    }
                } 
            });
            function loadLeaderboard(){ 
                fetch('../../backend/rating_actions.php?action=leaderboard&limit=10')
                    .then(r=>r.json())
                    .then(function(d){ 
                        if(d && d.ok){ 
                            var labs=[], vals=[]; 
                            d.leaderboard.forEach(function(it){ 
                                labs.push(it.org_name + ' ('+ (it.cnt||0) +')'); 
                                vals.push(parseFloat(parseFloat(it.avg_rating||0).toFixed(2))); 
                            }); 
                            lbChart.data.labels = labs; 
                            lbChart.data.datasets[0].data = vals; 
                            lbChart.update(); 
                        } 
                    }); 
            }
            loadLeaderboard();
            var ref = document.getElementById('refreshLeaderboard'); 
            if (ref) ref.addEventListener('click', loadLeaderboard);
        }
    } catch(e){ console.error(e); }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var openBtn = document.getElementById('openAnnouncementModal');
    var annModal = document.getElementById('announcementModal');
    if (openBtn && annModal) {
        openBtn.addEventListener('click', function () { 
            annModal.classList.remove('hidden'); 
        });
    }

    var annTarget = document.getElementById('annTarget');
    var orgSelectWrap = document.getElementById('orgSelectWrap');
    if (annTarget && orgSelectWrap) {
        annTarget.addEventListener('change', function () { 
            if (this.value === 'org') {
                orgSelectWrap.classList.remove('hidden');
            } else {
                orgSelectWrap.classList.add('hidden');
            }
        });
    }

    var form = document.getElementById('announcementForm');
    if (form) form.addEventListener('submit', function (e) {
        e.preventDefault();
        var expiresInput = document.getElementById('annExpires');
        if (expiresInput) {
            var val = expiresInput.value;
            if (val && val.indexOf('T') !== -1) {
                var parts = val.split('T');
                var dt = parts[0] + ' ' + parts[1] + ':00';
                expiresInput.value = dt;
            }
        }

        var data = new FormData(form);
        data.set('action','create');
        if (!data.has('is_active')) data.set('is_active','0');

        var url = '../../backend/announcement_actions.php';

        fetch(url, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    return response.text().then(function (text) {
                        throw new Error('Server error ' + response.status + ': ' + (text || response.statusText));
                    });
                }
                return response.text();
            })
            .then(function (text) {
                try {
                    var d = JSON.parse(text || '{}');
                } catch (err) {
                    throw new Error('Invalid JSON response from server: ' + text);
                }
                if (d && d.ok) {
                    alert('Announcement published');
                    annModal.classList.add('hidden');
                    location.reload();
                } else {
                    throw new Error(d && d.error ? d.error : 'Unknown error');
                }
            })
            .catch(function (err) {
                console.error('Announcement publish error:', err);
                alert('Publish failed: ' + (err.message || 'Network error'));
            });
    });
});
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.7.2/mammoth.min.js"></script>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

// Document list modal functions
function openPropDocumentList(proposalId) {
    const modal = document.getElementById('propDocListModal');
    const contentDiv = document.getElementById('propDocListContent');
    
    contentDiv.innerHTML = '<div class="flex items-center justify-center h-64"><div class="text-center"><i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block"></i><p class="text-neutral-500">Loading documents...</p></div></div>';
    
    fetch('../../backend/proposal_actions.php?action=get_documents&proposal_id=' + proposalId)
        .then(r => r.json())
        .then(data => {
            if (!data.ok || !data.documents || data.documents.length === 0) {
                contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark text-4xl text-neutral-300 mb-3 block"></i><p class="text-neutral-600">No documents found</p></div>';
            } else {
                let html = '<div class="space-y-3">';
                data.documents.forEach(doc => {
                    const relPath = doc.file_path;
                    const href = '../../' + relPath;
                    html += '<div class="flex items-center justify-between p-4 bg-neutral-50 rounded-lg border border-neutral-200 hover:bg-neutral-100 transition-colors">';
                    html += '<div class="flex-1"><p class="text-sm font-medium text-neutral-800">' + htmlEscapeDoc(doc.doc_name) + '</p><p class="text-xs text-neutral-500 mt-1">' + htmlEscapeDoc(relPath) + '</p></div>';
                    html += '<div class="flex gap-2 ml-3">';
                    html += '<button onclick="openPropDocumentViewer(\'' + href.replace(/'/g, "\\'") + '\', \'' + htmlEscapeDoc(doc.doc_name).replace(/'/g, "\\'") + '\')" class="p-2 rounded-lg text-sksu-green-600 hover:bg-sksu-green-50 transition-colors" title="View"><i class="bi bi-eye"></i></button>';
                    html += '<a href="' + href + '" download class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 transition-colors" title="Download"><i class="bi bi-download"></i></a>';
                    html += '<button onclick="printPropDocument(\'' + href.replace(/'/g, "\\'") + '\')" class="p-2 rounded-lg text-purple-600 hover:bg-purple-50 transition-colors" title="Print"><i class="bi bi-printer"></i></button>';
                    html += '</div></div>';
                });
                html += '</div>';
                contentDiv.innerHTML = html;
            }
        })
        .catch(err => {
            console.error('Error loading documents:', err);
            contentDiv.innerHTML = '<div class="text-center py-12"><p class="text-red-600">Error loading documents</p></div>';
        });
    
    modal.classList.remove('hidden');
}

function closePropDocumentList() {
    document.getElementById('propDocListModal').classList.add('hidden');
}

function htmlEscapeDoc(text) {
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

let propCurrentDocPath = '';
let propCurrentDocName = '';

function openPropDocumentViewer(filePath, fileName) {
    propCurrentDocPath = filePath;
    propCurrentDocName = fileName;
    
    const modal = document.getElementById('propDocViewerModal');
    const contentDiv = document.getElementById('propDocViewerContent');
    const titleSpan = document.getElementById('propDocViewerTitle');
    
    titleSpan.textContent = 'Viewing: ' + fileName;
    contentDiv.innerHTML = '<div class="flex items-center justify-center h-full"><div class="text-center"><i class="bi bi-hourglass-split text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-500">Loading...</p></div></div>';
    
    const ext = fileName.split('.').pop().toLowerCase();
    
    if (ext === 'pdf') {
        renderPropPDFViewer(filePath, contentDiv);
    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        contentDiv.innerHTML = '<img src="' + filePath + '" class="max-w-full max-h-full object-contain rounded-lg" />';
    } else if (['txt', 'csv'].includes(ext)) {
        renderPropTextViewer(filePath, contentDiv);
    } else if (['xlsx', 'xls'].includes(ext)) {
        renderPropExcelViewer(filePath, contentDiv);
    } else if (ext === 'docx') {
        renderPropDOCXViewer(filePath, contentDiv);
    } else if (ext === 'doc') {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark-word text-6xl text-blue-400 mb-4 block"></i><p class="text-neutral-600 mb-4">Word Document (.doc)</p><p class="text-sm text-neutral-500 mb-6">Legacy format - modern viewer unavailable</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download & Open</a></div>';
    } else {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-600 mb-4">Direct preview not available for this file type</p><p class="text-sm text-neutral-500 mb-6">' + fileName + '</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download File</a></div>';
    }
    
    modal.classList.remove('hidden');
}

function closePropDocumentViewer() {
    document.getElementById('propDocViewerModal').classList.add('hidden');
    propCurrentDocPath = '';
    propCurrentDocName = '';
}

function renderPropPDFViewer(filePath, container) {
    const pdf = pdfjsLib.getDocument(filePath);
    pdf.promise.then(doc => {
        container.innerHTML = '';
        let currentPage = 1;
        
        const renderNextPage = () => {
            if (currentPage > doc.numPages) return;
            
            doc.getPage(currentPage).then(page => {
                const scale = 2;
                const viewport = page.getViewport({ scale });
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                canvas.style.maxWidth = '100%';
                canvas.style.display = 'block';
                canvas.style.margin = '15px auto';
                canvas.style.borderRadius = '8px';
                canvas.style.boxShadow = '0 2px 8px rgba(0,0,0,0.15)';
                
                page.render({ canvasContext: ctx, viewport }).promise.then(() => {
                    container.appendChild(canvas);
                    const pageLabel = document.createElement('div');
                    pageLabel.className = 'text-center text-xs text-neutral-400 mt-1 mb-6';
                    pageLabel.textContent = 'Page ' + currentPage + ' of ' + doc.numPages;
                    container.appendChild(pageLabel);
                    currentPage++;
                    renderNextPage();
                });
            });
        };
        renderNextPage();
    }).catch(err => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600 mb-4">Error loading PDF</p><a href="' + filePath + '" target="_blank" class="text-blue-600 underline">Open in new tab</a></div>';
    });
}

function renderPropTextViewer(filePath, container) {
    fetch(filePath).then(r => r.text()).then(text => {
        container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto"><pre class="whitespace-pre-wrap font-mono text-sm leading-relaxed text-neutral-700">' + htmlEscapeDoc(text) + '</pre></div>';
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600">Error loading file</p></div>';
    });
}

function renderPropExcelViewer(filePath, container) {
    fetch(filePath)
        .then(r => r.arrayBuffer())
        .then(data => {
            const workbook = XLSX.read(new Uint8Array(data), { type: 'array' });
            const firstSheet = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheet];
            const html = XLSX.utils.sheet_to_html(worksheet, { editable: false });
            container.innerHTML = '<div class="overflow-x-auto bg-white rounded-lg p-4 max-w-full">' + html + '</div>';
        })
        .catch(err => {
            container.innerHTML = '<div class="text-center py-12"><p class="text-red-600">Error loading Excel file</p></div>';
        });
}

function renderPropDOCXViewer(filePath, container) {
    fetch(filePath)
        .then(r => r.arrayBuffer())
        .then(data => {
            return mammoth.convertToHtml({ arrayBuffer: data });
        })
        .then(result => {
            const html = result.value;
            const warnings = result.messages;
            container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto max-h-[70vh] overflow-y-auto">' + html + '</div>';
        })
        .catch(err => {
            console.error('Error rendering DOCX:', err);
            container.innerHTML = '<div class="text-center py-12"><i class="bi bi-exclamation-circle text-4xl text-red-500 mb-3 block"></i><p class="text-red-600 mb-2">Error loading Word document</p><p class="text-sm text-neutral-500 mb-4">' + escapeHtml(err.message || 'Unknown error') + '</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download & Open</a></div>';
        });
}

function printPropDocument(filePath) {
    // Get filename only for print
    var fileName = filePath.split('/').pop();
    var printWindow = window.open('', '_blank');
    var html = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Document Print</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
                h2 { color: #1b5e20; margin-bottom: 5px; }
                .doc-info { color: #666; font-size: 12px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
                .print-date { margin-top: 10px; font-size: 11px; color: #999; }
                @media print { body { margin: 0; } .print-date { display: block; } }
            </style>
        </head>
        <body>
            <h2>Document: ${escapeHtml(fileName)}</h2>
            <div class="doc-info">
                <div>Printed on: ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</div>
            </div>
            <p style="text-align: center; color: #999; margin-top: 40px;">
                <em>To view the full document, please open it through the application or download it separately.</em>
            </p>
        </body>
        </html>
    `;
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); }, 500);
}

function printPropCurrentDocument() {
    if (!propCurrentDocPath) return;
    var fileName = propCurrentDocName || propCurrentDocPath.split('/').pop();
    var printWindow = window.open('', '_blank');
    var html = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Document Print</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
                h2 { color: #1b5e20; margin-bottom: 5px; }
                .doc-info { color: #666; font-size: 12px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
                .print-date { margin-top: 10px; font-size: 11px; color: #999; }
                @media print { body { margin: 0; } .print-date { display: block; } }
            </style>
        </head>
        <body>
            <h2>Document: ${escapeHtml(fileName)}</h2>
            <div class="doc-info">
                <div>Printed on: ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</div>
            </div>
            <p style="text-align: center; color: #999; margin-top: 40px;">
                <em>To view the full document, please open it through the application or download it separately.</em>
            </p>
        </body>
        </html>
    `;
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); }, 500);
}

function escapeHtml(text) {
    var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

function downloadPropCurrentDocument() {
    if (!propCurrentDocPath) return;
    const a = document.createElement('a');
    a.href = propCurrentDocPath;
    a.download = propCurrentDocName;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

document.getElementById('propDocListModal').addEventListener('click', function(e) {
    if (e.target === this) closePropDocumentList();
});

document.getElementById('propDocViewerModal').addEventListener('click', function(e) {
    if (e.target === this) closePropDocumentViewer();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const listModal = document.getElementById('propDocListModal');
        const viewerModal = document.getElementById('propDocViewerModal');
        if (!listModal.classList.contains('hidden')) closePropDocumentList();
        if (!viewerModal.classList.contains('hidden')) closePropDocumentViewer();
    }
});



<!-- Document List Modal -->
<div id="propDocListModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 sticky top-0 bg-white">
            <h3 class="text-xl font-display font-bold text-neutral-800">Proposal Documents</h3>
            <button type="button" onclick="closePropDocumentList()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
            </button>
        </div>
        <div id="propDocListContent" class="p-6">
            <div class="flex items-center justify-center h-32">
                <div class="text-center">
                    <i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block"></i>
                    <p class="text-neutral-500">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Document Viewer Modal -->
<div id="propDocViewerModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-6xl w-full max-h-[95vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 bg-white sticky top-0 z-10">
            <h3 id="propDocViewerTitle" class="text-xl font-display font-bold text-neutral-800">Document Viewer</h3>
            <div class="flex gap-2">
                <button onclick="printPropCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Print">
                    <i class="bi bi-printer text-lg"></i>
                </button>
                <button onclick="downloadPropCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Download">
                    <i class="bi bi-download text-lg"></i>
                </button>
                <button type="button" onclick="closePropDocumentViewer()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
                </button>
            </div>
        </div>
        <div id="propDocViewerContent" class="flex-1 overflow-y-auto bg-neutral-50 p-6">
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <i class="bi bi-file-earmark text-6xl text-neutral-300 mb-4 block"></i>
                    <p class="text-neutral-500">Loading document...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include the footer
require_once '../includes/footer.php';
?>
