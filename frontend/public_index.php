<?php
// Public homepage listing organizations for non-logged-in viewers
require_once __DIR__ . '/../database/db.php';
?>
<!DOCTYPE html>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organizations - Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'sksu-green': { 50: '#f0fdf4', 100: '#dcfce7', 200: '#bbf7d0', 300: '#86efac', 400: '#4ade80', 500: '#16a34a', 600: '#15803d', 700: '#166534', 800: '#14532d', 900: '#052e16' },
                        'sksu-gold': { 50: '#fefce8', 100: '#fef9c3', 200: '#fef08a', 300: '#fde047', 400: '#facc15', 500: '#eab308', 600: '#ca8a04', 700: '#a16207', 800: '#854d0e', 900: '#713f12' }
                    },
                    fontFamily: { 'display': ['Poppins', 'sans-serif'], 'sans': ['Inter', 'sans-serif'] },
                    boxShadow: { 'soft': '0 2px 8px rgba(0, 0, 0, 0.08)', 'glow': '0 0 20px rgba(22, 163, 74, 0.3)' }
                }
            }
        }
    </script>
    <style>
        .org-card-cover { height:140px; object-fit:cover; }
        .rating-stars { font-size:1rem; color:#f1c40f; letter-spacing:2px; display:inline-block; }
        .rating-count { margin-left:8px; font-size:.85rem; color:#6c757d; }
        /* Force-center rating modal and keep it above sticky header */
        #ratingModal .rating-dialog { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); max-height:90vh; overflow:auto; }
        #ratingModal .star { background:transparent; border:none; padding:0 6px; cursor:pointer; }
    </style>
</head>
<body class="bg-gradient-to-br from-neutral-50 to-neutral-100 min-h-screen font-sans">
<nav class="bg-white/80 backdrop-blur-xl border-b border-neutral-200 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-8 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="../assets/images/sksu-logo.png" alt="SKSU Logo" class="h-10 w-10 object-contain">
                <a href="public_index.php" class="text-2xl font-display font-bold bg-gradient-to-r from-sksu-green-600 to-sksu-green-700 bg-clip-text text-transparent">Organization Directory</a>
            </div>
            <div class="flex gap-3">
                <a href="login.php" class="px-4 py-2 rounded-xl border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 transition-colors">Login</a>
                <a href="signup.php" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Sign Up</a>
            </div>
        </div>
    </div>

    <!-- Rating modal was here — moved to global modals area to avoid clipping -->
</nav>

<header class="bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 text-white py-16">
    <div class="max-w-7xl mx-auto px-8 text-center">
        <h1 class="text-5xl font-display font-bold mb-4">Discover Student Organizations</h1>
        <p class="text-xl text-white/90 mb-8">Explore student groups, their missions, and members across campuses.</p>
        <div class="flex justify-center">
            <div class="w-full max-w-2xl">
                <div class="flex items-center bg-white rounded-2xl shadow-lg overflow-hidden" role="search" aria-label="Search organizations">
                    <span class="pl-6 text-neutral-400"><i class="bi bi-search text-xl"></i></span>
                    <input id="orgSearchHero" class="flex-1 px-4 py-4 text-lg text-neutral-800 focus:outline-none" placeholder="Search organizations, missions or campus..." aria-label="Search organizations">
                </div>
            </div>
        </div>
        <div class="mt-6 flex justify-center gap-3">
            <span class="px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 cursor-pointer transition-all filter-chip" data-filter="most_members">Most members</span>
            <span class="px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 cursor-pointer transition-all filter-chip" data-filter="new">New</span>
            <span class="px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 cursor-pointer transition-all filter-chip" data-filter="accredited">Accredited</span>
        </div>
    </div>
</header>

<?php
// allow hero search to populate our search input
if (!empty($_GET['q'])) {
        $q_param = htmlspecialchars($_GET['q']);
} else { $q_param = ''; }
?>

<?php
$orgs = [];
$res = $conn->query("SELECT o.org_id, o.org_name, o.cover_photo, o.mission, c.campus_name, (SELECT COUNT(*) FROM users u WHERE u.org_id = o.org_id) AS member_count FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.accreditation_status NOT IN ('Pending','Rejected') ORDER BY o.org_name ASC");
if ($res) {
    while ($r = $res->fetch_assoc()) { $orgs[] = $r; }
}

// Fetch active public announcements
$announcements = [];
$ann_q = $conn->prepare("SELECT announcement_id, title, body, created_at, expires_at FROM announcements WHERE is_active = 1 AND target = 'public' AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC");
$now = date('Y-m-d H:i:s');
if ($ann_q) {
    $ann_q->bind_param('s', $now);
    $ann_q->execute();
    $ar = $ann_q->get_result();
    if ($ar) while ($a = $ar->fetch_assoc()) $announcements[] = $a;
    $ann_q->close();
}

// Gather campus options
$campuses = [];
foreach ($orgs as $o) { if (!empty($o['campus_name'])) $campuses[$o['campus_name']] = true; }

// Fetch recent activity proposals with documents
$recent_proposals = [];
$prop_query = $conn->prepare("SELECT ap.proposal_id, ap.activity_name, ap.details, ap.status, ap.submitted_at, o.org_id, o.org_name FROM activity_proposals ap LEFT JOIN organizations o ON ap.org_id = o.org_id ORDER BY ap.submitted_at DESC LIMIT 5");
if ($prop_query) {
    $prop_query->execute();
    $prop_result = $prop_query->get_result();
    while ($p = $prop_result->fetch_assoc()) {
        // Fetch documents for each proposal
        $doc_query = $conn->prepare("SELECT prop_doc_id, doc_name, file_path FROM proposal_documents WHERE proposal_id = ? ORDER BY uploaded_at DESC");
        if ($doc_query) {
            $doc_query->bind_param("i", $p['proposal_id']);
            $doc_query->execute();
            $doc_result = $doc_query->get_result();
            $p['documents'] = [];
            while ($d = $doc_result->fetch_assoc()) {
                $p['documents'][] = $d;
            }
            $doc_query->close();
        }
        $recent_proposals[] = $p;
    }
    $prop_query->close();
}
?>

<div class="max-w-7xl mx-auto px-8 py-8">
    <?php // Featured carousel: pick up to 4 first orgs as spotlight ?>
    <?php $featured = array_slice($orgs, 0, 4); ?>
    <?php if (!empty($featured)): ?>
        <?php if (!empty($announcements)): ?>
            <div class="mb-6">
                <div id="annPanel" class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6">
                    <div class="flex justify-between items-center mb-4">
                        <div class="flex items-center gap-2">
                            <i class="bi bi-megaphone-fill text-sksu-green-600 text-xl"></i>
                            <span class="font-semibold text-lg text-neutral-800">Announcements</span>
                            <span id="annNewDot" class="hidden w-2 h-2 bg-red-500 rounded-full"></span>
                        </div>
                        <button id="annToggleBtn" class="px-4 py-2 rounded-xl border border-neutral-300 text-neutral-600 hover:bg-neutral-50 transition-colors text-sm">Show more</button>
                    </div>

                    <div class="mb-4">
                        <input id="annSearch" class="w-full px-4 py-2 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" placeholder="Search announcements...">
                    </div>

                    <div id="annList" class="space-y-3 max-h-0 overflow-hidden transition-all duration-300">
                        <?php foreach ($announcements as $i => $a): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4" data-ann-id="<?php echo intval($a['announcement_id']); ?>">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="font-semibold text-neutral-800"><?php echo htmlspecialchars($a['title']); ?></div>
                                        <div class="text-sm text-neutral-500 mt-1"><?php echo htmlspecialchars($a['created_at']); ?></div>
                                    </div>
                                    <?php if ($i === 0): ?>
                                        <button class="px-3 py-1 rounded-lg bg-blue-500 text-white text-sm hover:bg-blue-600 transition-colors mark-read-btn">Mark read</button>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-3 text-neutral-700"><?php echo nl2br(htmlspecialchars($a['body'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="mb-8 relative overflow-hidden rounded-2xl shadow-soft">
            <div id="featuredCarousel" class="relative">
                <div class="relative h-96">
                    <?php foreach ($featured as $i => $f): ?>
                        <div class="carousel-slide absolute inset-0 transition-opacity duration-500 <?php echo $i===0? 'opacity-100':'opacity-0'; ?>" data-slide="<?php echo $i; ?>">
                            <?php $fcover = !empty($f['cover_photo']) ? '../uploads/cover_photos/' . htmlspecialchars($f['cover_photo']) : '../assets/css/placeholder-cover.png'; ?>
                            <div class="relative h-full">
                                <img loading="lazy" src="<?php echo $fcover; ?>" class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($f['org_name']); ?>">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent"></div>
                                <div class="absolute bottom-0 left-0 right-0 p-8 text-white">
                                    <h4 class="text-3xl font-display font-bold mb-2"><?php echo htmlspecialchars($f['org_name']); ?></h4>
                                    <p class="text-lg text-white/90"><?php echo htmlspecialchars(strlen($f['mission'])>120?substr($f['mission'],0,120).'...':$f['mission']); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-btn-prev absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/30 backdrop-blur-sm hover:bg-white/50 transition-all flex items-center justify-center text-white" type="button">
                    <i class="bi bi-chevron-left text-2xl"></i>
                </button>
                <button class="carousel-btn-next absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/30 backdrop-blur-sm hover:bg-white/50 transition-all flex items-center justify-center text-white" type="button">
                    <i class="bi bi-chevron-right text-2xl"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-1">
            <button class="lg:hidden w-full px-4 py-2 mb-4 rounded-xl border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 transition-colors" id="toggleSidebar">Toggle Filters</button>
            <aside class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6" id="filterSidebar">
                <h5 class="text-lg font-display font-bold text-neutral-800 mb-4">Filters</h5>
                <div class="space-y-6">
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-3">Campus</label>
                        <div class="space-y-2">
                            <?php foreach (array_keys($campuses) as $c): ?>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input class="w-4 h-4 text-sksu-green-600 rounded focus:ring-sksu-green-500 campus-checkbox" type="checkbox" value="<?php echo htmlspecialchars($c); ?>" id="camp_<?php echo md5($c); ?>">
                                    <span class="text-neutral-700"><?php echo htmlspecialchars($c); ?></span>
                                </label>
                            <?php endforeach; ?>
                            <label class="flex items-center gap-2 cursor-pointer mt-3 pt-3 border-t border-neutral-200">
                                <input class="w-4 h-4 text-sksu-green-600 rounded focus:ring-sksu-green-500" type="checkbox" id="camp_all" checked>
                                <span class="text-neutral-600 italic">Show all campuses</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-3">Sort</label>
                        <select id="sortBy" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent">
                            <option value="name_asc">Name ↑</option>
                            <option value="name_desc">Name ↓</option>
                            <option value="members_desc">Members ↓</option>
                            <option value="members_asc">Members ↑</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-3">Quick</label>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3 py-1 rounded-full bg-neutral-100 hover:bg-neutral-200 cursor-pointer text-sm transition-colors filter-chip" data-filter="most_members">Most members</span>
                            <span class="px-3 py-1 rounded-full bg-neutral-100 hover:bg-neutral-200 cursor-pointer text-sm transition-colors filter-chip" data-filter="new">New</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <div class="lg:col-span-3">
            <div class="flex justify-between items-center mb-6">
                <div class="flex-1 max-w-2xl">
                    <input id="orgSearch" class="w-full px-4 py-3 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" placeholder="Search organizations by name, mission or campus..." value="<?php echo $q_param; ?>">
                </div>
                <div class="ml-4 text-neutral-500">
                    <span class="text-sm">Total: <strong class="text-neutral-800"><?php echo count($orgs); ?></strong></span>
                </div>
            </div>

            <div id="orgsGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <?php if (empty($orgs)): ?>
            <div class="col-span-full bg-neutral-100 rounded-xl p-8 text-center text-neutral-600">No organizations found.</div>
        <?php else: foreach ($orgs as $org): ?>
            <div class="org-item transition-all duration-300 hover:-translate-y-2" itemscope itemtype="http://schema.org/Organization" aria-label="Organization: <?php echo htmlspecialchars($org['org_name']); ?>" data-orgid="<?php echo intval($org['org_id']); ?>" data-name="<?php echo htmlspecialchars(strtolower($org['org_name'] . ' ' . $org['mission'] . ' ' . ($org['campus_name'] ?? ''))); ?>" data-campus="<?php echo htmlspecialchars($org['campus_name'] ?? ''); ?>" data-members="<?php echo intval($org['member_count']); ?>">
                <div class="bg-white rounded-2xl shadow-soft hover:shadow-xl transition-shadow duration-300 overflow-hidden h-full flex flex-col">
                    <?php $cover = !empty($org['cover_photo']) ? '../uploads/cover_photos/' . htmlspecialchars($org['cover_photo']) : '../assets/css/placeholder-cover.png'; ?>
                    <img loading="lazy" src="<?php echo $cover; ?>" class="w-full org-card-cover" alt="<?php echo htmlspecialchars($org['org_name']); ?>">
                    <div class="p-5 flex flex-col flex-1">
                        <h5 class="text-xl font-display font-bold text-neutral-800 mb-2"><?php echo htmlspecialchars($org['org_name']); ?></h5>
                        <div class="flex items-center gap-4 text-sm text-neutral-500 mb-3">
                            <span class="flex items-center gap-1"><i class="bi bi-building"></i> <?php echo htmlspecialchars($org['campus_name'] ?? 'Unassigned'); ?></span>
                            <span class="flex items-center gap-1"><i class="bi bi-people"></i> <?php echo intval($org['member_count']); ?> members</span>
                        </div>
                        <div class="rating-block mb-3">
                            <div class="rating-placeholder text-sm text-neutral-400">Loading rating…</div>
                        </div>
                        <p class="text-neutral-600 mb-4 flex-1 line-clamp-3"><?php echo htmlspecialchars($org['mission'] ? (strlen($org['mission'])>240?substr($org['mission'],0,240).'...':$org['mission']) : 'No mission provided.'); ?></p>
                        <div class="flex gap-2">
                            <button class="flex-1 px-4 py-2 rounded-xl border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 transition-colors view-org-btn" data-orgid="<?php echo intval($org['org_id']); ?>">View</button>
                            <button class="flex-1 px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300 rate-org-btn" data-orgid="<?php echo intval($org['org_id']); ?>" data-org-name="<?php echo htmlspecialchars($org['org_name']); ?>">Rate</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
    </div>
    </div>

    <!-- Recent Activity Proposals Section -->
    <?php if (!empty($recent_proposals)): ?>
    <div class="max-w-7xl mx-auto px-8 py-12 mt-12">
        <div class="bg-gradient-to-br from-white to-neutral-50 rounded-2xl shadow-soft overflow-hidden border border-neutral-100 mb-8">
            <div class="px-6 py-4 border-b border-neutral-100 bg-gradient-to-r from-sksu-green-50 to-white">
                <div class="flex items-center gap-3 mb-2">
                    <i class="bi bi-calendar-event text-2xl text-sksu-green-600"></i>
                    <h3 class="text-2xl font-display font-bold text-neutral-800">Recent Activity Proposals</h3>
                </div>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <?php foreach ($recent_proposals as $proposal): ?>
                    <div class="bg-white rounded-xl border border-neutral-200 hover:border-sksu-green-300 hover:shadow-md transition-all duration-300 overflow-hidden cursor-pointer proposal-item" data-proposal-id="<?php echo $proposal['proposal_id']; ?>" data-org-name="<?php echo htmlspecialchars($proposal['org_name'] ?? 'Unknown Organization'); ?>">
                        <div class="p-5">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1">
                                    <h4 class="text-xl font-display font-bold text-neutral-800"><?php echo htmlspecialchars($proposal['activity_name']); ?></h4>
                                    <div class="flex items-center gap-3 text-sm text-neutral-600 mt-2">
                                        <span class="flex items-center gap-1">
                                            <i class="bi bi-building"></i>
                                            <?php echo htmlspecialchars($proposal['org_name'] ?? 'Unknown Organization'); ?>
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <i class="bi bi-calendar"></i>
                                            <?php echo date('M d, Y', strtotime($proposal['submitted_at'])); ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-lg text-xs font-semibold <?php 
                                    echo ($proposal['status'] === 'Approved') ? 'bg-green-100 text-green-700' : 
                                         (($proposal['status'] === 'Pending') ? 'bg-yellow-100 text-yellow-700' : 
                                         (($proposal['status'] === 'Rejected') ? 'bg-red-100 text-red-700' : 'bg-neutral-100 text-neutral-700')); 
                                ?>">
                                    <?php echo htmlspecialchars($proposal['status']); ?>
                                </span>
                            </div>
                            
                            <div class="bg-neutral-50 rounded-lg p-4 mb-4">
                                <p class="text-neutral-700 text-sm leading-relaxed line-clamp-3"><?php echo nl2br(htmlspecialchars($proposal['details'])); ?></p>
                            </div>

                            <?php if (!empty($proposal['documents'])): ?>
                            <div class="border-t border-neutral-200 pt-4">
                                <h5 class="text-sm font-semibold text-neutral-800 mb-3 flex items-center gap-2">
                                    <i class="bi bi-file-earmark-text"></i>
                                    Documents (<?php echo count($proposal['documents']); ?>)
                                </h5>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    <?php foreach ($proposal['documents'] as $doc): ?>
                                    <?php
                                        $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                        $icon_class = '';
                                        $icon_color = '';
                                        if ($ext === 'pdf') { $icon_class = 'bi-file-pdf'; $icon_color = 'text-red-500'; }
                                        elseif (in_array($ext, ['doc', 'docx'])) { $icon_class = 'bi-file-word'; $icon_color = 'text-blue-500'; }
                                        elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) { $icon_class = 'bi-image'; $icon_color = 'text-purple-500'; }
                                        else { $icon_class = 'bi-file-earmark'; $icon_color = 'text-neutral-500'; }
                                    ?>
                                    <div class="flex items-center justify-between bg-neutral-50 rounded-lg p-3 hover:bg-neutral-100 transition-colors group">
                                        <div class="flex items-center gap-2 min-w-0 flex-1">
                                            <i class="bi <?php echo $icon_class; ?> <?php echo $icon_color; ?> text-lg flex-shrink-0"></i>
                                            <span class="text-sm text-neutral-700 truncate" title="<?php echo htmlspecialchars($doc['doc_name']); ?>">
                                                <?php echo htmlspecialchars($doc['doc_name']); ?>
                                            </span>
                                        </div>
                                        <button type="button" onclick="previewPublicDocument('<?php echo addslashes($doc['file_path']); ?>', '<?php echo addslashes($doc['doc_name']); ?>', '<?php echo $ext; ?>')" class="ml-2 px-3 py-1.5 text-xs font-medium text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 rounded-lg transition-colors whitespace-nowrap group-hover:shadow-sm">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Org detail modal (AJAX loaded into #orgDetailBody) -->
<div id="orgDetailModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-auto">
        <div class="flex items-center justify-between p-4 border-b">
            <h5 class="text-lg font-display font-bold">Organization Details</h5>
            <button type="button" class="modal-close text-neutral-500 hover:text-neutral-700" data-modal="orgDetailModal"><i class="bi bi-x-lg text-2xl"></i></button>
        </div>
        <div id="orgDetailBody" class="p-4">Loading...</div>
    </div>
</div>

<!-- Document preview modal -->
<div id="documentPreviewModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-auto">
        <div class="flex items-center justify-between p-4 border-b">
            <div>
                <div id="previewDocTitle" class="text-sm text-neutral-500">Document Preview</div>
                <div id="previewDocName" class="font-semibold text-neutral-800"></div>
 
            <!-- rating modal placeholder removed from here to avoid nesting -->
            </div>
            <div class="flex items-center gap-2">
                <a id="downloadBtn" class="px-3 py-2 rounded-lg bg-sksu-green-50 text-sksu-green-600 text-sm" href="#">Download</a>
                <button type="button" class="modal-close text-neutral-500 hover:text-neutral-700" data-modal="documentPreviewModal"><i class="bi bi-x-lg text-2xl"></i></button>
            </div>
        </div>
        <div id="previewContent" class="p-6"></div>
    </div>
</div>

<!-- Minimal proposal modal placeholder -->
<div id="proposalDetailsModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-40 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl p-4">
        <div class="flex items-center justify-between mb-3">
            <h5 class="font-bold">Proposal Details</h5>
            <button type="button" class="modal-close text-neutral-500" data-modal="proposalDetailsModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="proposalBody">Loading...</div>
    </div>
</div>

<!-- External libs for previews (match versions used elsewhere) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>

<script>
// PDF.js setup (use global created by the CDN script)
const pdfjsLib = window.pdfjsLib || window['pdfjs-dist/build/pdf'] || window.pdfjs;
window._currentPdfLoadingTask = null;

function showModal(id){ document.getElementById(id)?.classList.remove('hidden'); }
function hideModal(id){ document.getElementById(id)?.classList.add('hidden'); }
document.addEventListener('click', function(e){ const btn = e.target.closest('.modal-close'); if (btn){ const m = btn.getAttribute('data-modal'); if (m) hideModal(m); } });

// Fallback delegated handler: ensure Rate buttons open modal even if other scripts fail
document.addEventListener('click', function(ev){
    try {
        var b = ev.target.closest && ev.target.closest('.rate-org-btn');
        if (!b) return;
        console.log('Fallback rate button handler triggered for org', b.getAttribute('data-orgid'));
        ev.preventDefault(); ev.stopPropagation();
        var orgId = b.getAttribute('data-orgid') || '';
        var elOrg = document.getElementById('rate_org_id'); if (elOrg) elOrg.value = orgId;
        var rn = document.getElementById('rater_name'); if (rn) rn.value = '';
        var sid = document.getElementById('student_id'); if (sid) sid.value = '';
        // set stars if function exists
        try{ if (typeof setStars === 'function') setStars(0); }catch(e){}
        // Add fallback star click handler if not already added
        try {
            const stars = modal.querySelectorAll('.star');
            if (stars.length > 0 && !stars[0].hasAttribute('data-handler-added')) {
                stars.forEach(star => {
                    star.addEventListener('click', function() {
                        const rating = parseInt(this.getAttribute('data-rating'));
                        setStars(rating);
                    });
                    star.setAttribute('data-handler-added', 'true');
                });
            }
        } catch(e) { console.error('fallback star handler error', e); }
        var msg = document.getElementById('ratingMsg'); if (msg) msg.innerHTML = '';
        var modal = document.getElementById('ratingModal'); if (modal) {
            modal.classList.remove('hidden');
            console.log('rating modal shown (fallback)');
            var firstInput = modal.querySelector('input, button, textarea'); if (firstInput) try{ firstInput.focus(); }catch(e){}
        } else {
            console.warn('rating modal element not found');
        }
    } catch(e){ console.error('fallback rate handler error', e); }
});

document.addEventListener('DOMContentLoaded', function(){
// Function to set star rating
function setStars(rating) {
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('rating');
    if (ratingInput) ratingInput.value = rating;
    
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.remove('text-neutral-300');
            star.classList.add('text-sksu-gold');
        } else {
            star.classList.remove('text-sksu-gold');
            star.classList.add('text-neutral-300');
        }
    });
}

    // Announcements: expand/collapse, search, and mark-read indicator
    try {
        const annToggleBtn = document.getElementById('annToggleBtn');
        const annList = document.getElementById('annList');
        const annNewDot = document.getElementById('annNewDot');
        const annSearchInp = document.getElementById('annSearch');
        if (annList && annToggleBtn) {
            const firstChild = annList.querySelector('[data-ann-id]');
            const newestId = firstChild ? parseInt(firstChild.getAttribute('data-ann-id')||0,10) : 0;
            const stored = parseInt(localStorage.getItem('ann_last_read')||'0',10);
            if (newestId > stored) { annNewDot && annNewDot.classList.remove('hidden'); }

            let expanded = false;
            function setExpanded(exp){
                expanded = !!exp;
                if (expanded) {
                    annList.style.maxHeight = annList.scrollHeight + 'px';
                    annToggleBtn.textContent = 'Show less';
                } else {
                    annList.style.maxHeight = '0';
                    annToggleBtn.textContent = 'Show more';
                }
            }
            setExpanded(false);
            annToggleBtn.addEventListener('click', function(){ setExpanded(!expanded); });

            // mark-read (first announcement has mark-read button)
            const markBtn = annList.querySelector('.mark-read-btn');
            if (markBtn) markBtn.addEventListener('click', function(ev){ ev.stopPropagation(); if (newestId>0) { localStorage.setItem('ann_last_read', String(newestId)); annNewDot && annNewDot.classList.add('hidden'); markBtn.textContent = 'Marked'; } });

            // simple client-side search within announcements
            if (annSearchInp) annSearchInp.addEventListener('input', function(){ const q=(this.value||'').trim().toLowerCase(); const items = Array.from(annList.querySelectorAll('[data-ann-id]')); items.forEach(it=>{ const text = (it.textContent||'').toLowerCase(); it.style.display = (q==='' || text.indexOf(q)!==-1) ? '' : 'none'; }); // expand when searching
                if ((this.value||'').trim()!=='') setExpanded(true);
            });
        }
    } catch(e){ console.error('announcements init', e); }
    // hero search mirrors main search
    var hero = document.getElementById('orgSearchHero'); var mainSearch = document.getElementById('orgSearch');
    if (hero && mainSearch) hero.addEventListener('input', function(){ mainSearch.value = this.value; mainSearch.dispatchEvent(new Event('input')); });

    // View organization (AJAX)
    document.addEventListener('click', function(e){
        const v = e.target.closest('.view-org-btn'); if (!v) return;
        const id = v.getAttribute('data-orgid'); const body = document.getElementById('orgDetailBody');
        body.innerHTML = '<div class="text-center p-8 text-neutral-500"><i class="bi bi-hourglass-split text-2xl animate-spin mb-2 block"></i>Loading organization details...</div>';
        showModal('orgDetailModal');
        fetch('view_org_public.php?org_id=' + encodeURIComponent(id)).then(r=>r.text()).then(html=>{ body.innerHTML = html; }).catch(err=>{ console.error(err); body.innerHTML = '<div class="text-red-600 p-8 text-center">Failed to load organization details.</div>'; });
    });

    // Simple filters and UI wiring (search, sort, chips)
    try {
        const search = document.getElementById('orgSearch'); const sortBy = document.getElementById('sortBy'); const grid = document.getElementById('orgsGrid');
        function getSelectedCampuses(){ var boxes = Array.from(document.querySelectorAll('.campus-checkbox')); var selected = boxes.filter(b=>b.checked).map(b=>b.value); var allBox = document.getElementById('camp_all'); if (allBox && allBox.checked) return []; return selected; }
        function applyFilters(){ if(!grid) return; const q=(search?.value||'').trim().toLowerCase(); const sel=getSelectedCampuses(); const items=Array.from(document.querySelectorAll('.org-item')); let filtered = items.filter(it=>{ const name=it.getAttribute('data-name')||''; const camp=it.getAttribute('data-campus')||''; const matchesQ = q==='' || name.indexOf(q)!==-1; const matchesC = sel.length===0 || sel.indexOf(camp)!==-1; return matchesQ && matchesC; }); const sort=sortBy?.value; filtered.sort((a,b)=>{ const aTitle=a.querySelector('h5')?.textContent.trim()||''; const bTitle=b.querySelector('h5')?.textContent.trim()||''; if(sort==='name_asc') return aTitle.localeCompare(bTitle); if(sort==='name_desc') return bTitle.localeCompare(aTitle); if(sort==='members_asc') return parseInt(a.getAttribute('data-members'))-parseInt(b.getAttribute('data-members')); if(sort==='members_desc') return parseInt(b.getAttribute('data-members'))-parseInt(a.getAttribute('data-members')); return 0; }); grid.innerHTML=''; filtered.forEach(it=>grid.appendChild(it)); }
        [search, sortBy].forEach(el=>el && el.addEventListener('input', applyFilters)); document.querySelectorAll('.campus-checkbox, #camp_all').forEach(cb=>cb.addEventListener('change', function(){ if(this.id==='camp_all'&&this.checked){ document.querySelectorAll('.campus-checkbox').forEach(c=>c.checked=false); } if(this.classList && this.classList.contains('campus-checkbox')){ document.getElementById('camp_all').checked=false; } applyFilters(); }));
        document.querySelectorAll('.filter-chip').forEach(function(chip){ chip.addEventListener('click', function(){ document.querySelectorAll('.filter-chip').forEach(c=>c.classList.remove('active')); this.classList.add('active'); var f=this.getAttribute('data-filter'); if(f==='most_members'){ document.getElementById('sortBy').value='members_desc'; document.getElementById('sortBy').dispatchEvent(new Event('input')); } if(f==='new'){ document.getElementById('sortBy').value='name_desc'; document.getElementById('sortBy').dispatchEvent(new Event('input')); } }); });
    } catch(e){ console.error(e); }

    // Star rating click handlers
    document.querySelectorAll('.star').forEach(star => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.getAttribute('data-rating'));
            setStars(rating);
        });
    });
    
    // Cancel rating button
    const cancelBtn = document.getElementById('cancelRatingBtn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            document.getElementById('ratingModal').classList.add('hidden');
        });
    }
    
    // Load public ratings
    (function loadPublicRatings(){ try{ var items=document.querySelectorAll('.org-item[data-orgid]'); items.forEach(function(it){ var orgId=it.getAttribute('data-orgid'); if(!orgId) return; var rb=it.querySelector('.rating-block'); if(!rb) return; fetch('../backend/rating_actions.php?action=org_summary&org_id='+encodeURIComponent(orgId), {credentials:'same-origin'}).then(r=>r.json()).then(function(d){ if(!d||!d.ok||!d.summary){ rb.innerHTML='<div class="text-sm text-neutral-400">No ratings yet</div>'; it.classList.add('rating-loaded'); return; } var s=d.summary; var avg=parseFloat(s.average||0); var total=parseInt(s.total||0,10); var filled=Math.round(avg); var starStr=''; for(var i=1;i<=5;i++){ starStr += (i<=filled)?'★':'☆'; } var html = (total===0)?'<div class="text-sm text-neutral-400">No ratings yet</div>':'<span class="rating-stars" aria-hidden="true">'+starStr+'</span><span class="rating-count">'+(avg>0?(avg.toFixed(2)+' avg'):'')+(total>0?(' • '+total+' votes'):'')+'</span>'; rb.innerHTML = html; setTimeout(function(){ it.classList.add('rating-loaded'); }, 60 + Math.floor(Math.random()*200)); }).catch(function(){ rb.innerHTML='<div class="text-sm text-neutral-400">Unable to load</div>'; it.classList.add('rating-loaded'); }); }); }catch(e){ console.error('loadPublicRatings error', e); } })();
});

// Document preview helpers
function previewPublicDocument(filePath, fileName, ext){ try{ hideModal('orgDetailModal'); }catch(e){ document.getElementById('orgDetailModal')?.classList.add('hidden'); } if(window._currentPdfLoadingTask){ try{ window._currentPdfLoadingTask.destroy(); }catch(e){ console.warn('Failed to destroy previous pdf task', e); } window._currentPdfLoadingTask = null; }
    const modal = document.getElementById('documentPreviewModal'); const contentDiv = document.getElementById('previewContent'); const titleSpan = document.getElementById('previewDocTitle'); const nameSpan = document.getElementById('previewDocName'); const downloadBtn = document.getElementById('downloadBtn');
    titleSpan.textContent = 'Document Preview'; nameSpan.textContent = fileName; contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block animate-spin"></i><p class="text-neutral-500">Loading preview...</p></div>';
    let absolutePath = filePath; if(!filePath.startsWith('http') && !filePath.startsWith('/')) absolutePath = '../'+filePath;
    // Ensure download link works like other viewers
    if (downloadBtn) { downloadBtn.setAttribute('href', absolutePath); downloadBtn.setAttribute('download', fileName || ''); }
    setTimeout(()=>{ modal.classList.remove('hidden'); if(ext==='pdf') renderPDFPreview(absolutePath, contentDiv); else if(['docx','doc'].includes(ext)) renderDocxPreview(absolutePath, contentDiv); else if(['jpg','jpeg','png','gif','webp'].includes(ext)) contentDiv.innerHTML = '<div class="flex justify-center"><img src="'+absolutePath+'" class="max-w-full max-h-96 object-contain rounded-lg shadow-md" /></div>'; else contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark text-6xl text-neutral-300 mb-4"></i><p class="text-neutral-600">Preview not available for this file type.</p><p class="text-sm text-neutral-500 mt-2">Please download the file to view it.</p></div>' }, 120);
}

function closeDocumentPreview(){ const modal = document.getElementById('documentPreviewModal'); if(modal) modal.classList.add('hidden'); if(window._currentPdfLoadingTask){ try{ window._currentPdfLoadingTask.destroy(); }catch(e){ console.warn('Failed to destroy pdf task', e); } window._currentPdfLoadingTask = null; } const contentDiv = document.getElementById('previewContent'); if(contentDiv) contentDiv.innerHTML = ''; }

function renderPDFPreview(absolutePath, container){ if(window._currentPdfLoadingTask){ try{ window._currentPdfLoadingTask.destroy(); }catch(e){ console.warn(e); } window._currentPdfLoadingTask = null; }
    console.log('Loading PDF from:', absolutePath);
    if(!pdfjsLib){
        const docName = document.getElementById('previewDocName')?.textContent || '';
        const downloadHref = document.getElementById('downloadBtn')?.getAttribute('href') || '#';
        container.innerHTML = '<div class="text-center py-8">'
            + '<div class="text-sm text-neutral-500">Document Preview</div>'
            + '<div class="font-semibold text-neutral-800 mb-3">' + escapeHtml(docName) + '</div>'
            + '<div class="mb-4"><a class="px-3 py-2 rounded-lg bg-sksu-green-50 text-sksu-green-600 text-sm inline-block" href="' + escapeHtml(downloadHref) + '">Download</a></div>'
            + '<div class="text-red-600 font-medium">PDF library not available.</div>'
            + '<div class="text-sm text-neutral-600 mt-2">This preview requires the PDF library. Please download the file to view it.</div>'
            + '</div>';
        return;
    }
    const loadingTask = pdfjsLib.getDocument({ url: absolutePath, withCredentials: false }); window._currentPdfLoadingTask = loadingTask;
    loadingTask.promise.then(doc=>{ if(window._currentPdfLoadingTask !== loadingTask) return; container.innerHTML=''; let currentPage=1; const maxPages = Math.min(doc.numPages, 50); const renderNext = ()=>{ if(window._currentPdfLoadingTask !== loadingTask) return; if(currentPage>maxPages){ if(currentPage<=doc.numPages){ const more = document.createElement('div'); more.className='text-center py-4 text-neutral-500 text-sm'; more.textContent = 'Showing first '+maxPages+' of '+doc.numPages+' pages. This is a preview.'; container.appendChild(more); } return; } doc.getPage(currentPage).then(page=>{ const scale=1.5; const vp = page.getViewport({ scale }); const canvas = document.createElement('canvas'); const ctx = canvas.getContext('2d'); canvas.width = vp.width; canvas.height = vp.height; canvas.style.maxWidth='100%'; canvas.style.display='block'; canvas.style.margin='10px auto'; canvas.style.borderRadius='8px'; canvas.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'; canvas.style.backgroundColor='#fff'; page.render({ canvasContext: ctx, viewport: vp }).promise.then(()=>{ if(window._currentPdfLoadingTask !== loadingTask) return; container.appendChild(canvas); currentPage++; renderNext(); }).catch(err=>{ console.error('render error',err); currentPage++; renderNext(); }); }).catch(err=>{ console.error('page error',err); currentPage++; renderNext(); }); }; renderNext(); }).catch(err=>{ console.error('PDF loading error', err); container.innerHTML = '<div class="text-center py-12"><div class="mb-4"><i class="bi bi-exclamation-triangle text-6xl text-red-300"></i></div><p class="text-red-600 mb-2 font-medium">Error loading PDF preview</p><p class="text-sm text-neutral-600 mb-4">The PDF file could not be loaded. It may be corrupted or inaccessible.</p><p class="text-xs text-neutral-500">Path: '+escapeHtml(absolutePath)+'</p></div>'; if(window._currentPdfLoadingTask === loadingTask) window._currentPdfLoadingTask = null; }); }

function renderDocxPreview(absolutePath, container){ fetch(absolutePath).then(r=>r.arrayBuffer()).then(data=>mammoth.convertToHtml({ arrayBuffer: data })).then(result=>{ container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto" style="font-family: Calibri, sans-serif;">' + result.value + '</div>'; container.querySelectorAll('img').forEach(img=>{ img.style.maxWidth='100%'; img.style.height='auto'; }); }).catch(err=>{ console.error('DOCX error',err); container.innerHTML = '<div class="text-center py-12"><div class="mb-4"><i class="bi bi-exclamation-triangle text-6xl text-red-300"></i></div><p class="text-red-600 mb-2 font-medium">Error loading Word document preview</p><p class="text-sm text-neutral-600">The document could not be loaded. It may be corrupted or inaccessible.</p></div>'; }); }

function escapeHtml(text){ const map = { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}; return String(text).replace(/[&<>"']/g, m => map[m]); }
</script>

<script>
// Carousel initialization and rating modal wiring
document.addEventListener('DOMContentLoaded', function(){
    // Carousel
    try {
        let currentSlide = 0;
        const slides = Array.from(document.querySelectorAll('.carousel-slide'));
        const prevBtn = document.querySelector('.carousel-btn-prev');
        const nextBtn = document.querySelector('.carousel-btn-next');
        function showSlide(n){ if (!slides.length) return; slides.forEach(s=>s.classList.remove('opacity-100')); slides.forEach(s=>s.classList.add('opacity-0')); currentSlide = (n + slides.length) % slides.length; slides[currentSlide].classList.add('opacity-100'); slides[currentSlide].classList.remove('opacity-0'); }
        if (prevBtn) prevBtn.addEventListener('click', ()=> showSlide(currentSlide - 1));
        if (nextBtn) nextBtn.addEventListener('click', ()=> showSlide(currentSlide + 1));
        if (slides.length) { showSlide(0); setInterval(()=> showSlide(currentSlide + 1), 5000); }
    } catch(e){ console.error('carousel init', e); }

    // Rating modal
    try {
        // Safe setter for stars: queries DOM each time to avoid stale/null refs
        function setStars(val){
            var rv = document.getElementById('rating_value'); if (rv) rv.value = val;
            var sc = document.getElementById('starContainer');
            if (!sc) return;
            Array.from(sc.querySelectorAll('.star')).forEach(function(s){
                try { s.textContent = (parseInt(s.getAttribute('data-value')||'0',10) <= val) ? '★' : '☆'; } catch(e){}
            });
        }

        // star click (delegated) — only attach if container exists
        var stars = document.getElementById('starContainer');
        if (stars) {
            stars.addEventListener('click', function(e){
                var s = e.target.closest('.star'); if (!s) return; var v = parseInt(s.getAttribute('data-value')||'0',10); if (isNaN(v)) return; setStars(v);
            });
        }

        // rate buttons: delegated handler (works even if elements are replaced dynamically)
        document.addEventListener('click', function(ev){
            var btn = ev.target.closest('.rate-org-btn');
            if (!btn) return;
            try { ev.preventDefault(); ev.stopPropagation(); } catch(e){}
            var orgId = btn.getAttribute('data-orgid') || '';
            var elOrg = document.getElementById('rate_org_id'); if (elOrg) elOrg.value = orgId;
            var rn = document.getElementById('rater_name'); if (rn) rn.value = '';
            var sid = document.getElementById('student_id'); if (sid) sid.value = '';
            setStars(0);
            var msg = document.getElementById('ratingMsg'); if (msg) msg.innerHTML = '';
            var modal = document.getElementById('ratingModal'); if (modal) {
                modal.classList.remove('hidden');
                // ensure dialog is focused for accessibility
                var firstInput = modal.querySelector('input, button, textarea'); if (firstInput) try{ firstInput.focus(); }catch(e){}
            }
        });

        // submit — guard existence of button and form
        var submitBtn = document.getElementById('submitRatingBtn');
        if (submitBtn) {
            submitBtn.addEventListener('click', function(){
                var form = document.getElementById('ratingForm'); if (!form) { console.error('rating form missing'); return; }
                var data = new FormData(form);
                var orgId = data.get('org_id'); var rname = (data.get('rater_name')||'').trim(); var sid = (data.get('student_id')||'').trim(); var rating = parseInt(data.get('rating')||'0',10);
                var msgEl = document.getElementById('ratingMsg');
                if (!rname || !sid || rating < 1) { if (msgEl) msgEl.innerHTML = '<div class="text-red-600">Please fill all fields and select a rating.</div>'; return; }
                if (msgEl) msgEl.innerHTML = '<div class="text-neutral-500">Submitting...</div>';
                var params = new URLSearchParams(); params.append('action','submit'); params.append('org_id', orgId); params.append('rater_name', rname); params.append('student_id', sid); params.append('rating', String(rating));
                fetch('../backend/rating_actions.php', { method: 'POST', body: params, credentials: 'same-origin' }).then(function(r){ return r.json(); }).then(function(d){
                    if (d && d.ok) {
                        if (msgEl) msgEl.innerHTML = '<div class="text-green-600">Thank you — your rating was recorded.</div>';
                        setTimeout(function(){ var modal = document.getElementById('ratingModal'); if (modal) modal.classList.add('hidden'); location.reload(); }, 800);
                    } else {
                        if (msgEl) msgEl.innerHTML = '<div class="text-red-600">' + (d && d.error ? d.error : 'Failed to submit') + '</div>';
                    }
                }).catch(function(e){ if (msgEl) msgEl.innerHTML = '<div class="text-red-600">Network error</div>'; console.error(e); });
            });
        }
    } catch(e){ console.error('rating init', e); }
});
</script>

<!-- Rating Modal -->
<div id="ratingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="rating-dialog bg-white rounded-2xl shadow-xl max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-display font-bold text-neutral-800">Rate this Organization</h3>
            <button data-modal="ratingModal" class="modal-close text-neutral-400 hover:text-neutral-600"><i class="bi bi-x-lg"></i></button>
        </div>
        
        <form id="ratingForm" class="space-y-4">
            <input type="hidden" id="rate_org_id" name="org_id" value="">
            
            <div>
                <label class="block font-medium text-neutral-700 mb-1">Your Name</label>
                <input type="text" id="rater_name" name="rater_name" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" required>
            </div>
            
            <div>
                <label class="block font-medium text-neutral-700 mb-1">Student ID</label>
                <input type="text" id="student_id" name="student_id" class="w-full px-4 py-2 rounded-xl border border-neutral-300 focus:ring-2 focus:ring-sksu-green-500 focus:border-transparent" required>
            </div>
            
            <div>
                <label class="block font-medium text-neutral-700 mb-1">Rating</label>
                <div class="flex gap-1" id="starRating">
                    <button type="button" class="star text-2xl text-neutral-300 hover:text-sksu-gold" data-rating="1">★</button>
                    <button type="button" class="star text-2xl text-neutral-300 hover:text-sksu-gold" data-rating="2">★</button>
                    <button type="button" class="star text-2xl text-neutral-300 hover:text-sksu-gold" data-rating="3">★</button>
                    <button type="button" class="star text-2xl text-neutral-300 hover:text-sksu-gold" data-rating="4">★</button>
                    <button type="button" class="star text-2xl text-neutral-300 hover:text-sksu-gold" data-rating="5">★</button>
                </div>
                <input type="hidden" id="rating" name="rating" value="0">
            </div>
            
            <div id="ratingMsg" class="text-sm h-6"></div>
            
            <div class="flex gap-3 pt-2">
                <button type="button" id="cancelRatingBtn" class="flex-1 px-4 py-2 rounded-xl border border-neutral-300 text-neutral-600 hover:bg-neutral-50 transition-colors">Cancel</button>
                <button type="submit" id="submitRatingBtn" class="flex-1 px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Submit Rating</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
