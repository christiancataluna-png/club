<?php
session_start();
require_once '../../database/db.php';
// Only include full page header/footer when not an AJAX partial request
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == '1';
if (!$is_ajax) {
    require_once '../includes/org_header.php';
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// If an AJAX request asks for a specific user_id, show that user's profile (if allowed)
$viewer_id = $_SESSION['user_id'];
$viewer_org = $_SESSION['org_id'] ?? null;
$is_admin = ($_SESSION['role'] ?? '') === 'Admin';

$requested_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : $viewer_id;

$stmt = $conn->prepare("SELECT full_name, student_id, email, profile_picture, org_id, position, role, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $requested_user);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    if (isset($_GET['ajax'])) {
        echo '<div class="p-3">User not found.</div>';
        exit();
    }
    header("Location: ../login.php");
    exit();
}
$user_row = $result->fetch_assoc();
$stmt->close();

// Allow any authenticated user to view other members' profiles. Editing remains restricted to the owner.
// Determine edit permission: only profile owner or Admin may edit
$can_edit = ($viewer_id === $requested_user) || $is_admin;
$full_name = $user_row['full_name'];
$student_id = $user_row['student_id'];
$email = $user_row['email'];
$profile_picture = $user_row['profile_picture'];
$position = $user_row['position'] ?? '';
$role = $user_row['role'] ?? '';
$user_org_id = $user_row['org_id'];

// Fetch organization name if available
$org_name = '';
if (!empty($user_org_id)) {
    $g = $conn->prepare("SELECT org_name FROM organizations WHERE org_id = ?");
    $g->bind_param("i", $user_org_id);
    $g->execute();
    $g->bind_result($org_name_res);
    if ($g->fetch()) $org_name = $org_name_res;
    $g->close();
}

// Account created at
$created_at = $user_row['created_at'] ?? null;
?>

<?php if ($is_ajax): ?>
    <div class="p-4" id="member-profile">
        <div class="text-center mb-6">
            <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="w-32 h-32 rounded-full object-cover mx-auto mb-4">
            <h4 class="text-xl font-display font-bold text-neutral-800"><?php echo htmlspecialchars($full_name); ?> <?php if (!empty($role) && $role === 'Admin') echo '<span class="ml-2 px-2 py-1 rounded-full text-xs font-medium bg-neutral-500 text-white">Admin</span>'; ?></h4>
            <p class="text-neutral-600"><?php echo htmlspecialchars($position ?: 'Member'); ?></p>
            <p class="text-neutral-600"><?php echo htmlspecialchars($email); ?></p>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <p class="mb-2"><strong class="text-neutral-800">Student ID:</strong> <span class="text-neutral-700"><?php echo htmlspecialchars($student_id); ?></span></p>
                <p class="mb-2"><strong class="text-neutral-800">Role:</strong> <span class="text-neutral-700"><?php echo htmlspecialchars($role ?: 'Officer'); ?></span></p>
            </div>
            <div>
                <p class="mb-2"><strong class="text-neutral-800">Organization:</strong> <span class="text-neutral-700"><?php echo htmlspecialchars($org_name ?: 'Not assigned'); ?></span></p>
                <p class="mb-2"><strong class="text-neutral-800">Member Since:</strong> <span class="text-neutral-700"><?php echo $created_at ? date('F j, Y', strtotime($created_at)) : 'Unknown'; ?></span></p>
            </div>
        </div>
<?php else: ?>

<div class="max-w-7xl mx-auto p-8">
    <h2 class="text-3xl font-display font-bold text-neutral-800 mb-6">My Profile</h2>

    <!-- Display Messages -->
    <?php if(isset($_SESSION['message'])): ?>
        <?php 
            $msg_type = $_SESSION['message_type'];
            $alert_class = $msg_type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : ($msg_type === 'danger' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-blue-50 border-blue-200 text-blue-700');
        ?>
        <div class="p-4 mb-6 border <?php echo $alert_class; ?> rounded-xl">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
            ?>
        </div>
    <?php endif; ?>

    <div class="grid md:grid-cols-12 gap-6">
        <!-- Profile Picture Column -->
        <div class="md:col-span-4">
            <div class="bg-white rounded-2xl shadow-soft p-6 text-center">
                <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="w-40 h-40 rounded-full object-cover mx-auto mb-4">
                <h4 class="text-xl font-display font-bold text-neutral-800 mb-2"><?php echo htmlspecialchars($full_name); ?></h4>
                <p class="text-neutral-600 mb-3"><?php echo htmlspecialchars($email); ?></p>
                <p class="mb-2 text-sm"><strong class="text-neutral-800">Organization:</strong> <span class="text-neutral-700"><?php echo htmlspecialchars($org_name ?: 'Not assigned'); ?></span></p>
                <p class="text-sm"><strong class="text-neutral-800">Position:</strong> <span class="text-neutral-700"><?php echo htmlspecialchars($position ?: 'Member'); ?></span></p>
                <?php if ($can_edit): ?>
                <div class="space-y-2 mt-4">
                    <button class="w-full px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300" onclick="document.getElementById('editProfileModal').classList.remove('hidden')">Edit Profile</button>
                    <button class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors" onclick="document.getElementById('changePasswordModal').classList.remove('hidden')">Change Password</button>
                </div>
                <?php else: ?>
                <div class="mt-4"><small class="text-neutral-600">Read-only profile view.</small></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile Details Column -->
        <div class="md:col-span-8">
            <div class="bg-white rounded-2xl shadow-soft mb-6">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Activity Proposals</h3>
                </div>
                <div class="p-6">
                    <?php
                    // Fetch proposals for user's organization if available
                    $prop_result = null;
                    if (!empty($user_org_id)) {
                        $ps = $conn->prepare("SELECT proposal_id, activity_name, status, submitted_at FROM activity_proposals WHERE org_id = ? ORDER BY submitted_at DESC");
                        $ps->bind_param("i", $user_org_id);
                        $ps->execute();
                        $prop_result = $ps->get_result();
                        $ps->close();
                    }

                    // compute proposal status counts for chart
                    $proposal_counts = ['Draft'=>0,'Pending'=>0,'Approved'=>0,'Rejected'=>0];
                    if (!empty($user_org_id)) {
                        $pc = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM activity_proposals WHERE org_id = ? GROUP BY status");
                        $pc->bind_param("i", $user_org_id);
                        $pc->execute();
                        $pcr = $pc->get_result();
                        while ($prow = $pcr->fetch_assoc()) {
                            $s = $prow['status'];
                            $proposal_counts[$s] = intval($prow['cnt']);
                        }
                        $pc->close();
                    }
                    ?>

                    <?php if ($prop_result && $prop_result->num_rows > 0): ?>
                        <div class="grid md:grid-cols-2 gap-6 mb-6">
                            <div class="text-center">
                                <canvas id="proposalsChart" aria-label="Proposals status chart"></canvas>
                            </div>
                            <div></div>
                        </div>
                        <div class="flex items-center justify-between mb-4 gap-4">
                            <input id="userProposalSearch" class="flex-1 px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search proposals..." style="max-width:360px;">
                            <select id="userProposalSort" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" style="width:200px;">
                                <option value="submitted_desc">Newest</option>
                                <option value="submitted_asc">Oldest</option>
                                <option value="title_asc">Title A→Z</option>
                                <option value="title_desc">Title Z→A</option>
                            </select>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full" id="userProposalsTable">
                                <thead class="bg-neutral-800 text-white">
                                    <tr>
                                        <th class="px-6 py-4 text-left font-semibold">Activity</th>
                                        <th class="px-6 py-4 text-left font-semibold">Submitted</th>
                                        <th class="px-6 py-4 text-left font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    <?php while($pr = $prop_result->fetch_assoc()): ?>
                                        <tr class="hover:bg-neutral-50 transition-colors" data-title="<?php echo htmlspecialchars(strtolower($pr['activity_name'])); ?>" data-submitted="<?php echo htmlspecialchars($pr['submitted_at']); ?>" data-status="<?php echo htmlspecialchars($pr['status']); ?>">
                                            <td class="px-6 py-4 font-medium text-neutral-800"><?php echo htmlspecialchars($pr['activity_name']); ?></td>
                                            <td class="px-6 py-4 text-neutral-600"><?php echo date('F j, Y', strtotime($pr['submitted_at'])); ?></td>
                                            <td class="px-6 py-4"><span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?php echo htmlspecialchars($pr['status']); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-neutral-600">No activity proposals found for this organization.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-soft mb-6">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Submission History</h3>
                </div>
                <div class="p-6">
                    <?php
                    $sub_result = null;
                    if (!empty($user_org_id)) {
                        $ss = $conn->prepare("SELECT doc_id, doc_type, file_path, status, upload_date FROM accreditation_docs WHERE org_id = ? ORDER BY upload_date DESC");
                        $ss->bind_param("i", $user_org_id);
                        $ss->execute();
                        $sub_result = $ss->get_result();
                        $ss->close();
                    }
                    // compute submission counts for chart
                    $submission_counts = ['Pending'=>0,'Approved'=>0,'Rejected'=>0];
                    if (!empty($user_org_id)) {
                        $sc = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM accreditation_docs WHERE org_id = ? GROUP BY status");
                        $sc->bind_param("i", $user_org_id);
                        $sc->execute();
                        $scr = $sc->get_result();
                        while ($srw = $scr->fetch_assoc()) {
                            $s = $srw['status'];
                            $submission_counts[$s] = intval($srw['cnt']);
                        }
                        $sc->close();
                    }
                    ?>
                    <?php if ($sub_result && $sub_result->num_rows > 0): ?>
                        <div class="grid md:grid-cols-2 gap-6 mb-6">
                            <div class="text-center">
                                <canvas id="submissionsChart" aria-label="Submissions status chart"></canvas>
                            </div>
                            <div></div>
                        </div>
                        <div class="flex items-center justify-between mb-4 gap-4">
                            <input id="userSubmissionSearch" class="flex-1 px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search submissions..." style="max-width:360px;">
                            <select id="userSubmissionFilter" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" style="width:200px;">
                                <option value="">All statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full" id="userSubmissionTable">
                                <thead class="bg-neutral-800 text-white">
                                    <tr>
                                        <th class="px-6 py-4 text-left font-semibold">Document</th>
                                        <th class="px-6 py-4 text-left font-semibold">Uploaded</th>
                                        <th class="px-6 py-4 text-left font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    <?php while($sr = $sub_result->fetch_assoc()): ?>
                                        <tr class="hover:bg-neutral-50 transition-colors" data-type="<?php echo htmlspecialchars(strtolower($sr['doc_type'])); ?>" data-submitted="<?php echo htmlspecialchars($sr['upload_date']); ?>" data-status="<?php echo htmlspecialchars($sr['status']); ?>">
                                            <td class="px-6 py-4"><a href="../../uploads/accreditation_docs/<?php echo htmlspecialchars(basename($sr['file_path'])); ?>" target="_blank" class="text-sksu-green-600 hover:underline font-medium"><?php echo htmlspecialchars($sr['doc_type']); ?></a></td>
                                            <td class="px-6 py-4 text-neutral-600"><?php echo date('F j, Y, g:i a', strtotime($sr['upload_date'])); ?></td>
                                            <td class="px-6 py-4"><span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?php echo htmlspecialchars($sr['status']); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-neutral-600">No submissions found for this organization.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-soft">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Action History (by user)</h3>
                </div>
                <div class="p-6">
                    <?php
                    $act_result = null;
                    $as = $conn->prepare("SELECT history_id, action, details, action_date FROM action_history WHERE user_id = ? ORDER BY action_date DESC");
                    $as->bind_param("i", $requested_user);
                    $as->execute();
                    $act_result = $as->get_result();
                    $as->close();
                    ?>

                    <?php if ($act_result && $act_result->num_rows > 0): ?>
                        <div class="flex items-center justify-between mb-4 gap-4">
                            <input id="userActionSearch" class="flex-1 px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search actions..." style="max-width:360px;">
                            <select id="userActionSort" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" style="width:200px;">
                                <option value="submitted_desc">Newest</option>
                                <option value="submitted_asc">Oldest</option>
                                <option value="title_asc">Action A→Z</option>
                                <option value="title_desc">Action Z→A</option>
                            </select>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full" id="userActionTable">
                                <thead class="bg-neutral-800 text-white">
                                    <tr>
                                        <th class="px-6 py-4 text-left font-semibold">Action</th>
                                        <th class="px-6 py-4 text-left font-semibold">Details</th>
                                        <th class="px-6 py-4 text-left font-semibold">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    <?php while($ar = $act_result->fetch_assoc()): ?>
                                        <tr class="hover:bg-neutral-50 transition-colors" data-action="<?php echo htmlspecialchars(strtolower($ar['action'])); ?>" data-submitted="<?php echo htmlspecialchars($ar['action_date']); ?>">
                                            <td class="px-6 py-4 font-medium text-neutral-800"><?php echo htmlspecialchars($ar['action']); ?></td>
                                            <td class="px-6 py-4 text-neutral-600"><?php echo htmlspecialchars($ar['details']); ?></td>
                                            <td class="px-6 py-4 text-neutral-600"><?php echo date('F j, Y, g:i a', strtotime($ar['action_date'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-neutral-600">This user has no recorded actions.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($can_edit): ?>
    <!-- Edit Profile Modal -->
    <div id="editProfileModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-glow max-w-md w-full">
            <form action="../../backend/user_actions.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Edit Profile</h3>
                    <button type="button" onclick="document.getElementById('editProfileModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                        <i class="bi bi-x-lg text-neutral-600"></i>
                    </button>
                </div>
                <div class="p-6">
                    <div class="mb-4">
                            <label class="block text-sm font-medium text-neutral-700 mb-2">Full Name</label>
                            <input type="text" name="full_name" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" value="<?php echo htmlspecialchars($full_name); ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-neutral-700 mb-2">Email</label>
                            <input type="email" name="email" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-neutral-700 mb-2">Profile Picture</label>
                            <input type="file" name="profile_picture" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent">
                        </div>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                    <button type="button" onclick="document.getElementById('editProfileModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors">Close</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-glow max-w-md w-full">
            <form action="../../backend/user_actions.php" method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Change Password</h3>
                    <button type="button" onclick="document.getElementById('changePasswordModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                        <i class="bi bi-x-lg text-neutral-600"></i>
                    </button>
                </div>
                <div class="p-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-neutral-700 mb-2">Current Password</label>
                        <input type="password" name="current_password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-neutral-700 mb-2">New Password</label>
                        <input type="password" name="new_password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-neutral-700 mb-2">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" required>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                    <button type="button" onclick="document.getElementById('changePasswordModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors">Close</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-red-500 to-red-600 text-white hover:shadow-glow transition-all duration-300">Change Password</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php endif; // End of if ($is_ajax) else ?>
<?php if (!$is_ajax) require_once '../includes/footer.php'; ?>

<?php if (!$is_ajax): ?>
<script src="../../assets/js/table-utils.js"></script>
<!-- Chart.js for pie charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#userProposalsTable', search: '#userProposalSearch', sort: '#userProposalSort', columns: { titleAttr: 'data-title', dateAttr: 'data-submitted', statusAttr: 'data-status' } });
    TableUtils.init({ table: '#userSubmissionTable', search: '#userSubmissionSearch', filter: '#userSubmissionFilter', columns: { titleAttr: 'data-type', dateAttr: 'data-submitted', statusAttr: 'data-status' } });
    TableUtils.init({ table: '#userActionTable', search: '#userActionSearch', sort: '#userActionSort', columns: { titleAttr: 'data-action', dateAttr: 'data-submitted' } });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    // Prepare data from server-side PHP counts
    var proposalCounts = <?php echo json_encode(array_values($proposal_counts)); ?> || [0,0,0,0];
    var proposalLabels = <?php echo json_encode(array_keys($proposal_counts)); ?>;
    var submissionCounts = <?php echo json_encode(array_values($submission_counts)); ?> || [0,0,0];
    var submissionLabels = <?php echo json_encode(array_keys($submission_counts)); ?>;

    // Proposals pie chart
    var pCtx = document.getElementById('proposalsChart');
    if (pCtx) {
        new Chart(pCtx, {
            type: 'pie',
            data: {
                labels: proposalLabels,
                datasets: [{
                    data: proposalCounts,
                    backgroundColor: ['#6c757d','#ffc107','#198754','#dc3545'],
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                animation: { duration: 800, easing: 'easeOutQuart' }
            }
        });
    }

    // Submissions pie chart
    var sCtx = document.getElementById('submissionsChart');
    if (sCtx) {
        new Chart(sCtx, {
            type: 'pie',
            data: {
                labels: submissionLabels,
                datasets: [{
                    data: submissionCounts,
                    backgroundColor: ['#ffc107','#198754','#dc3545'],
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                animation: { duration: 800, easing: 'easeOutQuart' }
            }
        });
    }
});
</script>
<?php endif; ?>