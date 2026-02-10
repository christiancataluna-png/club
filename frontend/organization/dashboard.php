<?php
session_start();

// Protect the page: allow Officers, Admins, or an activated President
$role = $_SESSION['role'] ?? '';
$is_president = !empty($_SESSION['is_president']);
$is_vice_president = !empty($_SESSION['is_vice_president']);
if (!isset($_SESSION['user_id']) || !($role === 'Officer' || $role === 'Admin' || $is_president || $is_vice_president)) {
    header("Location: ../login.php");
    exit();
}

require_once '../../database/db.php';
require_once '../includes/org_header.php';

$user_id = $_SESSION['user_id'];

// Fetch user's profile info
$stmt = $conn->prepare("SELECT full_name, position, profile_picture FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $position, $profile_picture);
$stmt->fetch();
$stmt->close();
?>

<div class="flex min-h-screen bg-gradient-to-br from-neutral-50 via-white to-neutral-50">
    <!-- Sidebar -->
    <aside class="w-64 bg-white/80 backdrop-blur-xl border-r border-neutral-200 min-h-screen p-6 shadow-soft">
        <div class="mb-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 shadow-glow mb-3">
                <i class="bi bi-building text-2xl text-white"></i>
            </div>
            <div class="font-display font-bold text-lg text-neutral-800">Organization Portal</div>
            <div class="text-xs text-neutral-500 mt-1">Manage Your Organization</div>
        </div>
        <nav class="space-y-1.5">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
                <i class="bi bi-speedometer2 text-lg"></i>
                <span class="font-medium">Dashboard</span>
            </a>
            <a href="org_profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-building text-lg"></i>
                <span class="font-medium">Organization Profile</span>
            </a>
            <a href="members.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-people text-lg"></i>
                <span class="font-medium"><?php echo ($is_president || $is_vice_president) ? 'Manage Members' : 'View Members'; ?></span>
            </a>
            <a href="accreditation.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-file-earmark-check text-lg"></i>
                <span class="font-medium">Accreditation</span>
            </a>
            <a href="proposals.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-journal-text text-lg"></i>
                <span class="font-medium">Activity Proposals</span>
            </a>
            <a href="action_history.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
                <i class="bi bi-clock-history text-lg"></i>
                <span class="font-medium">Action History</span>
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <div class="mb-8">
            <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
            <p class="text-neutral-600">Manage your organization and stay connected</p>
        </div>

        <?php
        if (isset($_SESSION['org_message'])) {
            $message = $_SESSION['org_message'];
            $is_error = $_SESSION['is_error'] ?? false;
            $alert_class = $is_error ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700';
            echo "<div class='rounded-2xl border px-6 py-4 mb-6 {$alert_class}'>{$message}</div>";
            unset($_SESSION['org_message']);
            unset($_SESSION['is_error']);
        }

        // Show active announcements for this org (and public ones)
        if (!empty($_SESSION['org_id'])) {
            $org_ann = [];
            $org_id_q = intval($_SESSION['org_id']);
            $now = date('Y-m-d H:i:s');
            $aq = $conn->prepare("SELECT announcement_id, title, body, created_at FROM announcements WHERE is_active = 1 AND (target = 'public' OR (target = 'org' AND target_org_id = ?)) AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC");
            if ($aq) {
                $aq->bind_param('is', $org_id_q, $now);
                $aq->execute();
                $ar = $aq->get_result();
                if ($ar) while ($r = $ar->fetch_assoc()) $org_ann[] = $r;
                $aq->close();
            }

            if (!empty($org_ann)) {
                echo '<div class="mb-6">';
                echo '<div id="orgAnnPanel" class="bg-white rounded-2xl shadow-soft overflow-hidden">';
                echo '<div class="flex justify-between items-center px-6 py-4 border-b border-neutral-100"><div><h3 class="font-display font-bold text-lg text-neutral-800">Announcements</h3><span id="orgAnnNewDot" class="inline-block w-2.5 h-2.5 rounded-full bg-red-500 ml-2" style="display:none;"></span></div><div><button id="orgAnnToggleBtn" class="px-4 py-2 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">Show more</button></div></div>';
                    // search input for announcements
                    echo '<div class="px-6 py-3 border-b border-neutral-100"><input id="orgAnnSearch" class="w-full px-3 py-2 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" placeholder="Search announcements..."></div>';
                echo '<div id="orgAnnList" class="p-6 space-y-3">';
                foreach ($org_ann as $i => $ann) {
                    echo '<div class="announcement-item bg-blue-50 rounded-xl p-4 border border-blue-100" data-ann-id="' . intval($ann['announcement_id']) . '">';
                    echo '<div class="flex justify-between items-start"><div><strong class="text-blue-900">' . htmlspecialchars($ann['title']) . '</strong><div class="text-xs text-blue-600 mt-1">' . htmlspecialchars($ann['created_at']) . '</div></div>';
                    if ($i === 0) echo '<button class="px-3 py-1.5 rounded-lg bg-blue-100 text-blue-700 hover:bg-blue-200 text-sm font-medium transition-all duration-300 org-mark-read-btn">Mark read</button>';
                    echo '</div>';
                    echo '<div class="mt-3 text-sm text-blue-800 announcement-body">' . nl2br(htmlspecialchars($ann['body'])) . '</div>';
                    echo '</div>';
                }
                echo '</div></div></div>';
            }
        }

        if (empty($_SESSION['org_id'])) {
            echo '<div class="bg-white rounded-2xl shadow-soft p-8 text-center">';
            echo '<div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 shadow-glow mb-4"><i class="bi bi-building text-2xl text-white"></i></div>';
            echo '<h3 class="text-xl font-display font-bold text-neutral-800 mb-2">Get Started</h3>';
            echo '<p class="text-neutral-600 mb-6">You are not yet associated with an organization.</p>';
            echo '<a href="create_org.php" class="inline-block px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Create Your Organization Now</a>';
            echo '</div>';
        } else {
            $org_id = $_SESSION['org_id'];
            $stmt = $conn->prepare("SELECT accreditation_status FROM organizations WHERE org_id = ?");
            $stmt->bind_param("i", $org_id);
            $stmt->execute();
            $stmt->bind_result($status);
            $stmt->fetch();
            $stmt->close();

            if ($status === 'Pending') {
                echo '<div class="bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-2xl px-6 py-4 mb-6">Your organization is currently pending approval.</div>';
            } elseif ($status === 'Rejected') {
                echo '<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl px-6 py-4 mb-6">Your organization application has been rejected.</div>';
            } elseif ($status === 'Approved') {
                // Check if there is a president
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND is_president = 1");
                $stmt->bind_param("i", $org_id);
                $stmt->execute();
                $stmt->store_result();
                $has_president = $stmt->num_rows > 0;
                $stmt->close();

                if (!$has_president) {
                    echo '<div class="bg-blue-50 border border-blue-200 text-blue-700 rounded-2xl px-6 py-4 mb-6">Your organization has been approved! You can now activate your presidency.</div>';
                    echo '<form action="../../backend/org_actions.php" method="POST">';
                    echo '<input type="hidden" name="action" value="activate_presidency">';
                    echo '<button type="submit" class="px-6 py-3 rounded-xl bg-gradient-to-r from-green-500 to-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Activate Presidency</button>';
                    echo '</form>';
                } else {
        ?>
                <div class="bg-white rounded-2xl shadow-soft overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-neutral-100">
                        <h3 class="font-display font-bold text-lg text-neutral-800">My Profile</h3>
                    </div>
                    <div class="p-8 text-center">
                        <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="w-32 h-32 rounded-full mx-auto mb-4 object-cover shadow-soft">
                        <h4 class="text-xl font-display font-bold text-neutral-800 mb-1"><?php echo htmlspecialchars($full_name); ?></h4>
                        <p class="text-neutral-600 mb-4"><?php echo htmlspecialchars($position); ?></p>
                        <div class="flex justify-center gap-3">
                            <a href="user_profile.php" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Edit My Profile</a>
                            <?php if (!empty($_SESSION['is_president'])): ?>
                                <button onclick="document.getElementById('messageAdminModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 font-medium transition-all duration-300"><i class="bi bi-chat-dots me-1"></i>Message Admin</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Organization Rating Summary + Submit -->
                <div class="bg-white rounded-2xl shadow-soft overflow-hidden mb-6">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-neutral-100">
                        <div>
                            <h3 class="font-display font-bold text-lg text-neutral-800">Ratings</h3>
                            <p class="text-sm text-neutral-500 mt-1">Average score and distribution for your organization</p>
                        </div>
                        <button id="openRateModalOrg" class="px-4 py-2 rounded-xl bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 font-medium transition-all duration-300">Rate this org</button>
                    </div>
                    <div class="p-6">
                        <div id="orgRatingSummary">
                            <div class="flex justify-center">
                                <div id="orgRatingBars" class="w-full max-w-md">
                                    <div class="space-y-3">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 text-right text-sm text-neutral-700"><?php echo $i; ?>★</div>
                                            <div class="flex-1 bg-neutral-100 rounded-full h-3 overflow-hidden">
                                                <div class="rating-bar bg-sksu-green-500 h-3 rounded-full" data-rating="<?php echo $i; ?>" style="width:0%"></div>
                                            </div>
                                            <div class="w-14 text-right text-sm text-neutral-600 rating-count" data-rating="<?php echo $i; ?>">0</div>
                                        </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="text-center mt-4"><small id="orgRatingAvg" class="text-neutral-600"></small></div>
                        </div>
                    </div>
                </div>
                
                <?php $campuses_res = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name ASC"); ?>
                <?php
                    // Optionally show the user's organization in the listings if it has a campus assigned
                    $user_org_stmt = $conn->prepare("SELECT org_id, org_name, cover_photo, campus_id, (SELECT user_id FROM users WHERE org_id = organizations.org_id AND is_president = 1 LIMIT 1) AS president_id FROM organizations WHERE org_id = ? AND accreditation_status = 'Approved' AND campus_id IS NOT NULL");
                    $user_org_stmt->bind_param("i", $org_id);
                    $user_org_stmt->execute();
                    $user_org_res = $user_org_stmt->get_result();
                ?>
                <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 px-6 py-4 border-b border-neutral-100">
                        <h3 class="font-display font-bold text-lg text-neutral-800">Other Organizations</h3>
                        <div class="flex gap-3">
                            <input id="orgSearch" class="px-4 py-2 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" placeholder="Search orgs..." style="min-width:160px;">
                            <select id="campusFilter" class="px-4 py-2 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" style="min-width:200px;">
                                <option value="">All campuses</option>
                                <?php if ($campuses_res): while($cp = $campuses_res->fetch_assoc()): ?>
                                    <option value="<?php echo $cp['campus_id']; ?>"><?php echo htmlspecialchars($cp['campus_name']); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="p-6">
                        <?php
                        $other_stmt = $conn->prepare("SELECT org_id, org_name, cover_photo, accreditation_status, campus_id, (SELECT user_id FROM users WHERE org_id = organizations.org_id AND is_president = 1 LIMIT 1) AS president_id FROM organizations WHERE accreditation_status = 'Approved' AND campus_id IS NOT NULL AND org_id != ? ORDER BY org_name ASC LIMIT 50");
                        $other_stmt->bind_param("i", $org_id);
                        $other_stmt->execute();
                        $other_res = $other_stmt->get_result();
                        if (($user_org_res && $user_org_res->num_rows > 0) || ($other_res && $other_res->num_rows > 0)): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="otherOrgsContainer">
                                <?php if ($user_org_res && $user_org_res->num_rows > 0):
                                    while ($uo = $user_org_res->fetch_assoc()): ?>
                                        <div class="org-card" data-name="<?php echo htmlspecialchars(strtolower($uo['org_name'])); ?>" data-campus="<?php echo htmlspecialchars($uo['campus_id']); ?>">
                                            <div class="bg-white rounded-2xl shadow-soft overflow-hidden border-2 border-sksu-green-500 transition-all duration-300 hover:shadow-glow">
                                                <img src="../../uploads/cover_photos/<?php echo htmlspecialchars($uo['cover_photo']); ?>" class="w-full h-32 object-cover" alt="Cover">
                                                <div class="p-4">
                                                    <h5 class="font-display font-bold text-lg text-neutral-800 mb-3"><?php echo htmlspecialchars($uo['org_name']); ?> <span class="text-sm text-sksu-green-600 font-normal">(My Org)</span></h5>
                                                    <div class="flex flex-wrap gap-2">
                                                        <a href="org_profile.php?org_id=<?php echo $uo['org_id']; ?>" class="px-3 py-1.5 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 text-sm font-medium transition-all duration-300">View Profile</a>
                                                        <?php if (!empty($uo['president_id'])): ?>
                                                            <button class="px-3 py-1.5 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 text-sm font-medium transition-all duration-300 view-president-btn" data-userid="<?php echo intval($uo['president_id']); ?>">View President</button>
                                                        <?php endif; ?>
                                                        <button type="button" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 text-sm font-medium transition-all duration-300 message-president-btn" data-org-id="<?php echo $uo['org_id']; ?>" data-org-name="<?php echo htmlspecialchars($uo['org_name']); ?>">Message President</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; endif;

                                 while ($o = $other_res->fetch_assoc()): ?>
                                    <div class="org-card" data-name="<?php echo htmlspecialchars(strtolower($o['org_name'])); ?>" data-campus="<?php echo htmlspecialchars($o['campus_id']); ?>">
                                        <div class="bg-white rounded-2xl shadow-soft overflow-hidden transition-all duration-300 hover:shadow-soft-lg hover:-translate-y-1">
                                            <img src="../../uploads/cover_photos/<?php echo htmlspecialchars($o['cover_photo']); ?>" class="w-full h-32 object-cover" alt="Cover">
                                            <div class="p-4">
                                                <h5 class="font-display font-bold text-lg text-neutral-800 mb-3"><?php echo htmlspecialchars($o['org_name']); ?></h5>
                                                <div class="flex flex-wrap gap-2">
                                                    <a href="org_profile.php?org_id=<?php echo $o['org_id']; ?>" class="px-3 py-1.5 rounded-lg bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 text-sm font-medium transition-all duration-300">View Profile</a>
                                                    <?php if (!empty($o['president_id'])): ?>
                                                        <button class="px-3 py-1.5 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 text-sm font-medium transition-all duration-300 view-president-btn" data-userid="<?php echo intval($o['president_id']); ?>">View President</button>
                                                    <?php endif; ?>
                                                    <button type="button" class="px-3 py-1.5 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 text-sm font-medium transition-all duration-300 rate-other-btn" data-org-id="<?php echo $o['org_id']; ?>" data-org-name="<?php echo htmlspecialchars($o['org_name']); ?>">Rate</button>
                                                    <button type="button" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 text-sm font-medium transition-all duration-300 message-president-btn" data-org-id="<?php echo $o['org_id']; ?>" data-org-name="<?php echo htmlspecialchars($o['org_name']); ?>">Message President</button>
                                                    <button type="button" class="px-3 py-1.5 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 text-sm font-medium transition-all duration-300 view-accreditation-docs-btn" data-org-id="<?php echo $o['org_id']; ?>" data-org-name="<?php echo htmlspecialchars($o['org_name']); ?>">Accreditation Docs</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-neutral-600 text-center py-8">No other organizations available.</p>
                        <?php endif;
                        $other_stmt->close();
                        if (isset($user_org_stmt)) $user_org_stmt->close();
                        ?>
                    </div>
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const search = document.getElementById('orgSearch');
                    const filter = document.getElementById('campusFilter');
                    const cards = document.querySelectorAll('.org-card');
                    function applyFilter() {
                        const q = search.value.trim().toLowerCase();
                        const campus = filter.value;
                        cards.forEach(c => {
                            const name = c.getAttribute('data-name') || '';
                            const campusId = c.getAttribute('data-campus') || '';
                            const matchQ = q === '' || name.includes(q);
                            const matchCampus = campus === '' || campus === campusId;
                            c.style.display = (matchQ && matchCampus) ? '' : 'none';
                        });
                    }
                    search.addEventListener('input', applyFilter);
                    filter.addEventListener('change', applyFilter);
                });
                </script>
        <?php
                }
            }
        }
        ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<!-- Accreditation Documents Modal -->
<div id="accreditationDocsModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 sticky top-0 bg-white">
            <h3 id="accreditationDocsTitle" class="text-xl font-display font-bold text-neutral-800">Accreditation Documents</h3>
            <button type="button" onclick="closeAccreditationDocsModal()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <div id="accreditationDocsContent" class="p-6">
            <!-- Content will be loaded here via JS -->
        </div>
    </div>
</div>

<!-- Document Viewer Modal (for orgs) -->
<div id="orgDocViewerModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-6xl w-full max-h-[95vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 bg-white sticky top-0 z-10">
            <h3 id="orgDocViewerTitle" class="text-xl font-display font-bold text-neutral-800">Document Viewer</h3>
            <button type="button" onclick="closeOrgDocumentViewer()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
            </button>
        </div>
        <div id="orgDocViewerContent" class="flex-1 overflow-y-auto bg-neutral-50 p-6">
            <div class="flex items-center justify-center h-full">
                <p class="text-neutral-500">Loading document...</p>
            </div>
        </div>
        <div class="flex justify-between items-center px-6 py-4 border-t border-neutral-100 bg-white">
            <p class="text-sm text-neutral-600"><i class="bi bi-info-circle me-1"></i> Preview only. Downloading is not permitted.</p>
            <button id="zoomInBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Zoom In">
                <i class="bi bi-zoom-in"></i>
            </button>
            <button id="zoomOutBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Zoom Out">
                <i class="bi bi-zoom-out"></i>
            </button>
            <button id="resetZoomBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Reset Zoom">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
        </div>
    </div>
</div>


<!-- Rating Modal -->
<div id="ratingModalOrg" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Rate Organization</h3>
            <button type="button" onclick="document.getElementById('ratingModalOrg').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <div class="p-6">
            <form id="ratingFormOrg" class="space-y-4">
                <input type="hidden" id="rate_org_id_org" name="org_id" value="<?php echo intval($_SESSION['org_id'] ?? 0); ?>">
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Your name</label>
                    <input id="rater_name_org" name="rater_name" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Student ID</label>
                    <input id="student_id_org" name="student_id" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Campus</label>
                    <input id="rater_campus_org" name="campus" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Rating</label>
                    <div id="starContainerOrg" class="flex gap-2 text-4xl text-yellow-400">
                        <span class="star cursor-pointer hover:scale-110 transition-transform" data-value="1">☆</span>
                        <span class="star cursor-pointer hover:scale-110 transition-transform" data-value="2">☆</span>
                        <span class="star cursor-pointer hover:scale-110 transition-transform" data-value="3">☆</span>
                        <span class="star cursor-pointer hover:scale-110 transition-transform" data-value="4">☆</span>
                        <span class="star cursor-pointer hover:scale-110 transition-transform" data-value="5">☆</span>
                    </div>
                    <input type="hidden" id="rating_value_org" name="rating" required>
                </div>
            </form>
            <div id="ratingMsgOrg" class="mt-4"></div>
        </div>
        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
            <button type="button" onclick="document.getElementById('ratingModalOrg').classList.add('hidden')" class="px-6 py-2.5 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">Close</button>
            <button type="button" id="submitRatingBtnOrg" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Submit Rating</button>
        </div>
    </div>
</div>


<!-- Message Admin Modal -->
<div id="messageAdminModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-md w-full max-h-[90vh] overflow-y-auto">
        <form action="../../backend/org_actions.php" method="POST">
            <input type="hidden" name="action" value="send_message">
            <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                <h3 class="text-xl font-display font-bold text-neutral-800">Message Admin</h3>
                <button type="button" onclick="document.getElementById('messageAdminModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Subject (optional)</label>
                    <input type="text" name="subject" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-neutral-700 mb-2">Message</label>
                    <textarea name="content" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" rows="4" required></textarea>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                <button type="button" onclick="document.getElementById('messageAdminModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">Close</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Send Message</button>
            </div>
        </form>
    </div>
</div>

        </div>

        <!-- Message President Modal -->
        <div id="messagePresidentModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-glow max-w-md w-full max-h-[90vh] overflow-y-auto">
                <form id="messagePresidentForm">
                    <input type="hidden" id="mp_target_org" name="target_org_id" value="">
                    <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                        <h3 class="text-xl font-display font-bold text-neutral-800">Message Organization President</h3>
                        <button type="button" onclick="document.getElementById('messagePresidentModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                            <i class="bi bi-x-lg text-neutral-600"></i>
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-neutral-700 mb-2">Target Organization</label>
                            <input type="text" id="mp_org_name" class="w-full px-4 py-3 rounded-xl border border-neutral-200 bg-neutral-50" readonly>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-neutral-700 mb-2">Subject (optional)</label>
                            <input id="mp_subject" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" name="subject">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-neutral-700 mb-2">Message</label>
                            <textarea id="mp_content" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" name="content" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                        <button type="button" onclick="document.getElementById('messagePresidentModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl text-neutral-700 hover:bg-neutral-100 font-medium transition-all duration-300">Close</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Send to President(s)</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
                var mpModalEl = document.getElementById('messagePresidentModal');

                document.querySelectorAll('.message-president-btn').forEach(function(btn){
                        btn.addEventListener('click', function () {
                                var orgId = btn.getAttribute('data-org-id');
                                var orgName = btn.getAttribute('data-org-name') || '';
                                document.getElementById('mp_target_org').value = orgId;
                                document.getElementById('mp_org_name').value = orgName;
                                document.getElementById('mp_subject').value = '';
                                document.getElementById('mp_content').value = '';
                                if (mpModalEl) mpModalEl.classList.remove('hidden');
                        });
                });

                document.getElementById('messagePresidentForm').addEventListener('submit', function (e) {
                        e.preventDefault();
                        var target = document.getElementById('mp_target_org').value;
                        var subj = document.getElementById('mp_subject').value.trim();
                        var content = document.getElementById('mp_content').value.trim();
                        if (!target || !content) return alert('Please select an organization and write a message.');

                        var params = new URLSearchParams();
                        params.append('action','send_to_org');
                        params.append('target_org_id', target);
                        params.append('subject', subj);
                        params.append('content', content);

                        fetch('/rp/backend/message_actions.php', { method: 'POST', body: params, credentials: 'same-origin' })
                            .then(r => r.json())
                            .then(function (d) {
                                if (d && d.ok) {
                                        alert('Message sent to organization president(s)');
                                        if (mpModalEl) mpModalEl.classList.add('hidden');
                                        // refresh header badge counts (try both endpoints)
                                        fetch('/rp/backend/message_actions.php?action=counts', {credentials:'same-origin'})
                                            .then(r=>r.json()).then(function(c){ if (c && typeof c.count !== 'undefined') {
                                                    var dd = document.querySelector('#notifDropdown');
                                                    if (dd) {
                                                        var badge = dd.querySelector('.badge');
                                                        if (c.count>0) { if (badge) badge.textContent = c.count; else { var span=document.createElement('span'); span.className='position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger'; span.textContent=c.count; dd.appendChild(span);} } else { if (badge) badge.remove(); }
                                                    }
                                                    var add = document.querySelector('#adminNotifDropdown');
                                                    if (add) {
                                                        var ab = add.querySelector('.badge');
                                                        if (c.count>0) { if (ab) ab.textContent = c.count; else { var sp=document.createElement('span'); sp.className='position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark'; sp.textContent=c.count; add.appendChild(sp);} } else { if (ab) ab.remove(); }
                                                    }
                                            }}).catch(function(){});
                                } else {
                                        alert('Failed to send: ' + (d && d.error ? d.error : 'unknown'));
                                }
                            }).catch(function(){ alert('Network error'); });
                });
        });
        </script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.7.2/mammoth.min.js"></script>
<script>
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
</script>

<!-- include Chart.js for organization pages so charts render -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // init org rating bars (Tailwind-styled)
    try {
        var orgId = <?php echo intval($_SESSION['org_id'] ?? 0); ?>;
        var endpoint = '../../backend/rating_actions.php?action=org_summary&org_id=' + encodeURIComponent(orgId);
        fetch(endpoint).then(r => r.json()).then(function(d){
            if (d && d.ok && d.summary) {
                var s = d.summary;
                // s.counts[1..5]
                var total = parseInt(s.total || 0, 10) || 0;
                for (var i = 1; i <=5; i++){
                    var count = parseInt(s.counts[i] || 0, 10);
                    var pct = total > 0 ? Math.round((count / total) * 100) : 0;
                    var bar = document.querySelector('.rating-bar[data-rating="' + i + '"]');
                    var label = document.querySelector('.rating-count[data-rating="' + i + '"]');
                    if (bar) bar.style.width = pct + '%';
                    if (label) label.textContent = count + (total>0 ? ' • ' + pct + '%' : '');
                }
                document.getElementById('orgRatingAvg').textContent = 'Average: ' + s.average + ' • Total votes: ' + s.total;
            }
        }).catch(function(e){ console.error('Failed to load ratings', e); });
    } catch(e){ console.error(e); }

    // rating modal for org page
    try {
        var openBtn = document.getElementById('openRateModalOrg');
        var ratingModalOrgEl = document.getElementById('ratingModalOrg');
        var starContainerOrg = document.getElementById('starContainerOrg');
        function setStarsOrg(v){ document.getElementById('rating_value_org').value = v; Array.from(starContainerOrg.querySelectorAll('.star')).forEach(function(s){ s.textContent = (parseInt(s.getAttribute('data-value'))<=v)?'★':'☆'; }); }
        if (starContainerOrg) starContainerOrg.addEventListener('click', function(e){ var s=e.target.closest('.star'); if(!s) return; setStarsOrg(parseInt(s.getAttribute('data-value'))); });
        if (openBtn) openBtn.addEventListener('click', function(){ if (ratingModalOrgEl) ratingModalOrgEl.classList.remove('hidden'); });
        // rate buttons for other organizations
        document.querySelectorAll('.rate-other-btn').forEach(function(btn){ btn.addEventListener('click', function(){ var orgId = btn.getAttribute('data-org-id'); var orgName = btn.getAttribute('data-org-name') || ''; document.getElementById('rate_org_id_org').value = orgId;
            document.getElementById('rater_name_org').value = ''; document.getElementById('student_id_org').value = ''; document.getElementById('rater_campus_org').value = ''; setStarsOrg(0); document.getElementById('ratingMsgOrg').innerHTML = ''; if (ratingModalOrgEl) ratingModalOrgEl.classList.remove('hidden'); }); });
        document.getElementById('submitRatingBtnOrg').addEventListener('click', function(){ var form=document.getElementById('ratingFormOrg'); var data=new FormData(form); var orgId=data.get('org_id'); var rname=(data.get('rater_name')||'').trim(); var sid=(data.get('student_id')||'').trim(); var rating=parseInt(data.get('rating')||'0',10); if(!rname||!sid||rating<1){ document.getElementById('ratingMsgOrg').innerHTML='<div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3">Please fill all fields and choose a rating.</div>'; return;} var params=new URLSearchParams(); params.append('action','submit'); params.append('org_id',orgId); params.append('rater_name',rname); params.append('student_id',sid); params.append('campus',data.get('campus')||''); params.append('rating',String(rating)); fetch('../../backend/rating_actions.php',{method:'POST',body:params,credentials:'same-origin'}).then(r=>r.json()).then(function(d){ if(d&&d.ok){ document.getElementById('ratingMsgOrg').innerHTML='<div class="bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3">Rating recorded</div>'; setTimeout(function(){ if(ratingModalOrgEl) ratingModalOrgEl.classList.add('hidden'); location.reload(); },800);} else { document.getElementById('ratingMsgOrg').innerHTML='<div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3">'+(d&&d.error?d.error:'Failed')+'</div>'; }}).catch(function(e){ document.getElementById('ratingMsgOrg').innerHTML='<div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3">Network error</div>'; console.error(e);} ); });
    } catch(e){console.error(e);} 
    try {
        var panel = document.getElementById('orgAnnPanel');
        var list = document.getElementById('orgAnnList');
        var toggle = document.getElementById('orgAnnToggleBtn');
        var dot = document.getElementById('orgAnnNewDot');
        var orgAnnSearch = document.getElementById('orgAnnSearch');
        if (panel && list) {
            var items = Array.from(list.querySelectorAll('.announcement-item'));
            if (items.length > 0) {
                // animate using max-height on the list element but keep scroll inside
                list.style.overflow = 'hidden';
                list.style.transition = 'max-height 320ms ease';
                var latestId = parseInt(items[0].getAttribute('data-ann-id') || '0', 10);
                var orgId = <?php echo intval($_SESSION['org_id'] ?? 0); ?>;
                var key = 'rp_last_ann_id_org_' + orgId;
                var seen = parseInt(localStorage.getItem(key) || '0', 10);
                if (seen < latestId) dot.style.display = 'inline-block';

                var MAX_SCROLL_PX_ORG = Math.min(Math.round(window.innerHeight * 0.38), 380);
                // show only the first item height initially
                var firstH = items[0].scrollHeight + 12;
                list.style.maxHeight = Math.max(0, Math.round(firstH)) + 'px';
                var expanded = false;
                if (toggle) toggle.addEventListener('click', function () {
                    expanded = !expanded;
                    if (expanded) { list.style.maxHeight = MAX_SCROLL_PX_ORG + 'px'; list.style.overflowY = 'auto'; toggle.textContent = 'Collapse'; }
                    else { list.style.maxHeight = Math.max(0, Math.round(firstH)) + 'px'; list.style.overflowY = 'hidden'; toggle.textContent = 'Show more'; }
                });
                var mark = list.querySelector('.org-mark-read-btn');
                if (mark) mark.addEventListener('click', function () { localStorage.setItem(key, String(latestId)); if (dot) dot.style.display = 'none'; mark.textContent = 'Marked'; setTimeout(function(){ mark.textContent='Mark read'; },1200); });

                // search filtering
                if (orgAnnSearch) {
                    orgAnnSearch.addEventListener('input', function () {
                        var q = this.value.trim().toLowerCase();
                        items.forEach(function(it){
                            var txt = (it.textContent || '').toLowerCase();
                            it.style.display = q === '' || txt.indexOf(q) !== -1 ? '' : 'none';
                        });
                        if (expanded) list.style.maxHeight = MAX_SCROLL_PX_ORG + 'px';
                    });
                }
            }
        }
    } catch (e) { console.error(e); }
});

document.addEventListener('DOMContentLoaded', function() {
    // New listener for accreditation docs button
    document.querySelectorAll('.view-accreditation-docs-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const orgId = this.dataset.orgId;
            const orgName = this.dataset.orgName;
            openAccreditationDocsModal(orgId, orgName);
        });
    });
});

function openAccreditationDocsModal(orgId, orgName) {
    const modal = document.getElementById('accreditationDocsModal');
    const contentDiv = document.getElementById('accreditationDocsContent');
    const title = document.getElementById('accreditationDocsTitle');

    title.textContent = 'Accreditation Docs for ' + orgName;
    contentDiv.innerHTML = '<div class="text-center py-8"><i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block"></i><p class="text-neutral-500">Loading...</p></div>';
    modal.classList.remove('hidden');

    fetch(`../../backend/org_actions.php?action=get_accreditation_docs&org_id=${orgId}`)
        .then(res => res.json())
        .then(data => {
            if (data.ok && data.documents.length > 0) {
                let html = '<div class="space-y-3">';
                data.documents.forEach(doc => {
                    const relPath = doc.file_path;
                    const href = '../../' + relPath;
                    html += `<div class="flex items-center justify-between p-4 bg-neutral-50 rounded-lg border border-neutral-200">
                                <p class="text-sm font-medium text-neutral-800">${escapeHtml(doc.doc_type)}</p>
                                <button onclick="openOrgDocumentViewer('${href.replace(/'/g, "\\'")}', '${escapeHtml(doc.doc_type).replace(/'/g, "\\'")}')" class="px-4 py-2 rounded-lg text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 transition-colors font-medium text-sm flex items-center gap-2" title="View">
                                    <i class="bi bi-eye"></i> View
                                </button>
                             </div>`;
                });
                html += '</div>';
                contentDiv.innerHTML = html;
            } else {
                contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark-x text-5xl text-neutral-300 mb-4 block"></i><p class="text-center text-neutral-500">No approved accreditation documents found for this organization.</p></div>';
            }
        })
        .catch(err => {
            contentDiv.innerHTML = '<div class="text-center py-12"><p class="text-red-500">Error loading documents.</p></div>';
        });
}

function closeAccreditationDocsModal() {
    document.getElementById('accreditationDocsModal').classList.add('hidden');
}

function openOrgDocumentViewer(filePath, fileName) {
    const modal = document.getElementById('orgDocViewerModal');
    const contentDiv = document.getElementById('orgDocViewerContent');
    const titleSpan = document.getElementById('orgDocViewerTitle');
    
    titleSpan.textContent = 'Viewing: ' + fileName;
    contentDiv.innerHTML = '<div class="text-center py-8"><i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block"></i><p class="text-neutral-500">Loading document...</p></div>';
    
    const ext = filePath.split('.').pop().toLowerCase();
    
    if (ext === 'pdf') {
        renderOrgPDFViewer(filePath, contentDiv);
    } else if (['docx'].includes(ext)) {
        renderOrgDOCXViewer(filePath, contentDiv);
    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        contentDiv.innerHTML = '<div class="preview-container"><img src="' + filePath + '" class="preview-image max-w-full max-h-full object-contain rounded-lg" /></div>';
        setupImageZoom();
    } else {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-eye-slash text-5xl text-neutral-300 mb-4 block"></i><p class="text-neutral-500">Preview not available for this file type.</p></div>';
    }
    
    modal.classList.remove('hidden');

    // Setup zoom controls
    setupZoomControls();
}

function closeOrgDocumentViewer() {
    document.getElementById('orgDocViewerModal').classList.add('hidden');
}

function escapeHtml(text) {
    if (typeof text !== 'string') return '';
    var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

function renderOrgPDFViewer(filePath, container) {
    const pdf = pdfjsLib.getDocument(filePath);
    pdf.promise.then(doc => {
        container.innerHTML = '';
        let currentPage = 1;
        
        const renderNextPage = () => {
            if (currentPage > doc.numPages) return;
            
            doc.getPage(currentPage).then(page => {
                const scale = 1.5;
                const viewport = page.getViewport({ scale });
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                canvas.style.maxWidth = '100%';
                canvas.style.display = 'block';
                canvas.style.margin = '10px auto';
                canvas.style.borderRadius = '8px';
                canvas.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
                
                page.render({ canvasContext: ctx, viewport }).promise.then(() => {
                    container.appendChild(canvas);
                    currentPage++;
                    renderNextPage();
                });
            });
        };
        renderNextPage();
    }).catch(err => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600 mb-4">Error loading PDF</p></div>';
    });
}

function renderOrgDOCXViewer(filePath, container) {
    fetch(filePath)
        .then(r => r.arrayBuffer())
        .then(data => {
            return mammoth.convertToHtml({ arrayBuffer: data });
        })
        .then(result => {
            container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto prose prose-sm max-w-none">' + result.value + '</div>';
        })
        .catch(err => {
            container.innerHTML = '<div class="text-center py-12"><p class="text-red-600 mb-2">Error loading Word document</p></div>';
        });
}

// Enhanced document viewer functions
function setupZoomControls() {
    const modal = document.getElementById('orgDocViewerModal');
    const zoomInBtn = document.getElementById('zoomInBtn');
    const zoomOutBtn = document.getElementById('zoomOutBtn');
    const resetZoomBtn = document.getElementById('resetZoomBtn');

    // Zoom in
    if (zoomInBtn) {
        zoomInBtn.addEventListener('click', function() {
            const currentZoom = parseFloat(modal.dataset.zoomLevel || 1);
            const newZoom = Math.min(currentZoom + 0.25, 3);
            modal.dataset.zoomLevel = newZoom;
            applyZoom(modal, newZoom);
        });
    }

    // Zoom out
    if (zoomOutBtn) {
        zoomOutBtn.addEventListener('click', function() {
            const currentZoom = parseFloat(modal.dataset.zoomLevel || 1);
            const newZoom = Math.max(currentZoom - 0.25, 0.5);
            modal.dataset.zoomLevel = newZoom;
            applyZoom(modal, newZoom);
        });
    }

    // Reset zoom
    if (resetZoomBtn) {
        resetZoomBtn.addEventListener('click', function() {
            modal.dataset.zoomLevel = 1;
            applyZoom(modal, 1);
        });
    }
}

function applyZoom(modal, zoomLevel) {
    const contentDiv = document.getElementById('orgDocViewerContent');
    const images = contentDiv.querySelectorAll('.preview-image');
    const containers = contentDiv.querySelectorAll('.preview-container');

    images.forEach(img => {
        img.style.transform = `scale(${zoomLevel})`;
    });

    containers.forEach(container => {
        container.style.transform = `scale(${zoomLevel})`;
        container.style.transformOrigin = 'center center';
    });

    // Apply zoom to PDF viewer if it exists
    const pdfCanvases = contentDiv.querySelectorAll('canvas');
    pdfCanvases.forEach(canvas => {
        canvas.style.transform = `scale(${zoomLevel})`;
        canvas.style.transformOrigin = 'center center';
    });
}

function setupImageZoom() {
    const modal = document.getElementById('orgDocViewerModal');
    const contentDiv = document.getElementById('orgDocViewerContent');

    // Disable right-click context menu to prevent downloading
    const images = contentDiv.querySelectorAll('.preview-image');
    images.forEach(img => {
        img.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            return false;
        });

        // Disable drag to prevent saving
        img.addEventListener('dragstart', function(e) {
            e.preventDefault();
            return false;
        });
    });

    // Apply current zoom level if it exists
    const zoomLevel = parseFloat(modal.dataset.zoomLevel || 1);
    applyZoom(modal, zoomLevel);
}

</script>

        <!-- Member/President Profile Modal -->
        <div id="memberProfileModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-glow max-w-3xl w-full max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Profile</h3>
                    <button type="button" onclick="document.getElementById('memberProfileModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                        <i class="bi bi-x-lg text-neutral-600"></i>
                    </button>
                </div>
                <div class="p-6" id="memberProfileBody">
                    <div class="text-center p-8 text-neutral-600">Loading...</div>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.view-president-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var userId = this.getAttribute('data-userid');
                    var modalEl = document.getElementById('memberProfileModal');
                    var body = document.getElementById('memberProfileBody');
                    body.innerHTML = '<div class="text-center p-8 text-neutral-600">Loading...</div>';
                    fetch('user_profile.php?user_id=' + encodeURIComponent(userId) + '&ajax=1')
                        .then(function (r) { return r.text(); })
                                .then(function (html) {
                                    body.innerHTML = html;
                                    var existingLink = body.querySelector('a[href*="user_profile.php?user_id=' + encodeURIComponent(userId) + '"]');
                                    if (!existingLink) {
                                        var footerWrap = document.createElement('div');
                                        footerWrap.className = 'mt-6 text-right profile-open-footer';
                                        var openBtn = document.createElement('a');
                                        openBtn.className = 'inline-block px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300';
                                        openBtn.textContent = 'Open Full Profile';
                                        openBtn.href = 'user_profile.php?user_id=' + encodeURIComponent(userId);
                                        footerWrap.appendChild(openBtn);
                                        var prev = body.querySelector('.profile-open-footer');
                                        if (prev) prev.remove();
                                        body.appendChild(footerWrap);
                                    }
                                    modalEl.classList.remove('hidden');
                                })
                                .catch(function () { body.innerHTML = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">Failed to load profile.</div>'; modalEl.classList.remove('hidden'); });
                });
            });
        });
        </script>
