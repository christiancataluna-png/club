<?php
require_once __DIR__ . '/../database/db.php';

// Get organization ID from query parameter
if (!isset($_GET['org_id']) || !is_numeric($_GET['org_id'])) {
    die(json_encode(['error' => 'Invalid organization ID']));
}

$org_id = intval($_GET['org_id']);

// Fetch organization details
$stmt = $conn->prepare("SELECT o.org_id, o.org_name, o.org_adviser, o.mission, o.vision, o.cover_photo, o.adviser_picture, c.campus_name, (SELECT COUNT(*) FROM users u WHERE u.org_id = o.org_id) AS member_count FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.org_id = ?");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();
$org = $result->fetch_assoc();
$stmt->close();

if (!$org) {
    die('<div class="text-center p-8 text-red-600">Organization not found.</div>');
}

// Fetch members
$members_result = $conn->query("SELECT user_id, full_name, position, profile_picture FROM users WHERE org_id = $org_id ORDER BY is_president DESC, full_name ASC");
$member_count = ($members_result) ? $members_result->num_rows : 0;

// Fetch recent activity proposals with documents
$prop_stmt = $conn->prepare("SELECT proposal_id, activity_name, details, status, submitted_at FROM activity_proposals WHERE org_id = ? ORDER BY submitted_at DESC LIMIT 10");
$prop_stmt->bind_param("i", $org_id);
$prop_stmt->execute();
$prop_result = $prop_stmt->get_result();
$proposals = [];
while ($p = $prop_result->fetch_assoc()) {
    // Fetch documents for each proposal
    $doc_query = $conn->prepare("SELECT prop_doc_id, doc_name, file_path FROM proposal_documents WHERE proposal_id = ? ORDER BY uploaded_at DESC");
    $doc_query->bind_param("i", $p['proposal_id']);
    $doc_query->execute();
    $doc_result = $doc_query->get_result();
    $p['documents'] = [];
    while ($d = $doc_result->fetch_assoc()) {
        $p['documents'][] = $d;
    }
    $doc_query->close();
    $proposals[] = $p;
}
$prop_stmt->close();

// Fetch accreditation documents
$accred_stmt = $conn->prepare("SELECT doc_id, doc_type, file_path, upload_date, status FROM accreditation_docs WHERE org_id = ? ORDER BY upload_date DESC");
$accred_stmt->bind_param("i", $org_id);
$accred_stmt->execute();
$accred_result = $accred_stmt->get_result();
$accred_docs = [];
while ($ad = $accred_result->fetch_assoc()) {
    $accred_docs[] = $ad;
}
$accred_stmt->close();
?>

<div class="space-y-6">
    <!-- Organization Header -->
    <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
        <?php if (!empty($org['cover_photo'])): ?>
            <img src="../uploads/cover_photos/<?php echo htmlspecialchars($org['cover_photo']); ?>" class="w-full h-48 object-cover" alt="Cover">
        <?php else: ?>
            <div class="w-full h-48 bg-gradient-to-br from-sksu-green-500 to-sksu-green-700"></div>
        <?php endif; ?>
        
        <div class="p-6">
            <div class="grid md:grid-cols-12 gap-6">
                <div class="md:col-span-4 text-center border-r border-neutral-200">
                    <?php if (!empty($org['adviser_picture'])): ?>
                        <img src="../uploads/adviser_pictures/<?php echo htmlspecialchars($org['adviser_picture']); ?>" alt="Adviser" class="w-24 h-24 rounded-full object-cover mx-auto mb-4">
                    <?php else: ?>
                        <div class="w-24 h-24 rounded-full bg-neutral-100 inline-block mb-4"></div>
                    <?php endif; ?>
                    <h5 class="text-lg font-semibold text-neutral-800 mt-2">Adviser</h5>
                    <div class="font-bold text-neutral-700 mt-1"><?php echo htmlspecialchars($org['org_adviser']); ?></div>
                    <div class="text-neutral-600 text-sm mt-3"><strong>Campus:</strong> <?php echo htmlspecialchars(!empty($org['campus_name']) ? $org['campus_name'] : 'Unassigned'); ?></div>
                    <div class="text-neutral-600 text-sm mt-1"><strong>Members:</strong> <?php echo intval($member_count); ?></div>
                </div>
                
                <div class="md:col-span-8">
                    <h3 class="text-3xl font-display font-bold text-neutral-800 mb-4"><?php echo htmlspecialchars($org['org_name']); ?></h3>
                    
                    <h5 class="text-lg font-display font-bold text-neutral-800 mb-2">Mission</h5>
                    <p class="text-neutral-700 leading-relaxed mb-6"><?php echo nl2br(htmlspecialchars($org['mission'] ?? 'No mission provided.')); ?></p>
                    
                    <h5 class="text-lg font-display font-bold text-neutral-800 mb-2">Vision</h5>
                    <p class="text-neutral-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($org['vision'] ?? 'No vision provided.')); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Members Section -->
    <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
        <div class="px-6 py-4 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Members (<?php echo intval($member_count); ?>)</h3>
        </div>
        <div class="p-6">
            <?php if ($member_count > 0): ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <?php while ($m = $members_result->fetch_assoc()): ?>
                        <div class="text-center p-3 bg-neutral-50 rounded-lg hover:bg-neutral-100 transition-colors">
                            <?php if (!empty($m['profile_picture'])): ?>
                                <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($m['profile_picture']); ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>" class="w-16 h-16 rounded-full object-cover mx-auto mb-2">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-full bg-neutral-300 mx-auto mb-2"></div>
                            <?php endif; ?>
                            <div class="text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($m['full_name']); ?></div>
                            <div class="text-xs text-neutral-600"><?php echo htmlspecialchars($m['position'] ?? 'Member'); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-neutral-600 text-center">No members yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity Proposals -->
    <?php if (!empty($proposals)): ?>
    <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
        <div class="px-6 py-4 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800 flex items-center gap-2">
                <i class="bi bi-calendar-event"></i>
                Recent Activity Proposals
            </h3>
        </div>
        <div class="p-6 space-y-4">
            <?php foreach ($proposals as $prop): ?>
                <div class="bg-neutral-50 rounded-lg p-4 border border-neutral-200 hover:border-sksu-green-300 transition-colors">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <h4 class="font-semibold text-neutral-800"><?php echo htmlspecialchars($prop['activity_name']); ?></h4>
                            <p class="text-xs text-neutral-600 mt-1"><?php echo date('M d, Y', strtotime($prop['submitted_at'])); ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-lg text-xs font-semibold <?php 
                            echo ($prop['status'] === 'Approved') ? 'bg-green-100 text-green-700' : 
                                 (($prop['status'] === 'Pending') ? 'bg-yellow-100 text-yellow-700' : 
                                 (($prop['status'] === 'Rejected') ? 'bg-red-100 text-red-700' : 'bg-neutral-100 text-neutral-700')); 
                        ?>">
                            <?php echo htmlspecialchars($prop['status']); ?>
                        </span>
                    </div>
                    
                    <p class="text-neutral-700 text-sm mb-3"><?php echo nl2br(htmlspecialchars($prop['details'])); ?></p>
                    
                    <?php if (!empty($prop['documents'])): ?>
                    <div class="border-t border-neutral-200 pt-3 mt-3">
                        <p class="text-xs font-semibold text-neutral-700 mb-2">Documents (<?php echo count($prop['documents']); ?>):</p>
                        <div class="space-y-2">
                            <?php foreach ($prop['documents'] as $doc): ?>
                                <?php
                                    $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                    $icon_class = '';
                                    $icon_color = '';
                                    if ($ext === 'pdf') { $icon_class = 'bi-file-pdf'; $icon_color = 'text-red-500'; }
                                    elseif (in_array($ext, ['doc', 'docx'])) { $icon_class = 'bi-file-word'; $icon_color = 'text-blue-500'; }
                                    elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) { $icon_class = 'bi-image'; $icon_color = 'text-purple-500'; }
                                    else { $icon_class = 'bi-file-earmark'; $icon_color = 'text-neutral-500'; }
                                ?>
                                <div class="flex items-center justify-between bg-white p-2 rounded-lg border border-neutral-200 hover:bg-neutral-50 transition-colors">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <i class="bi <?php echo $icon_class; ?> <?php echo $icon_color; ?> flex-shrink-0"></i>
                                        <span class="text-sm text-neutral-700 truncate" title="<?php echo htmlspecialchars($doc['doc_name']); ?>">
                                            <?php echo htmlspecialchars($doc['doc_name']); ?>
                                        </span>
                                    </div>
                                    <button type="button" onclick="previewPublicDocument('<?php echo addslashes($doc['file_path']); ?>', '<?php echo addslashes($doc['doc_name']); ?>', '<?php echo $ext; ?>')" class="ml-2 px-2 py-1 text-xs font-medium text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 rounded transition-colors whitespace-nowrap">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Accreditation Documents -->
    <?php if (!empty($accred_docs)): ?>
    <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
        <div class="px-6 py-4 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800 flex items-center gap-2">
                <i class="bi bi-file-check"></i>
                Accreditation Documents
            </h3>
        </div>
        <div class="p-6">
            <div class="space-y-2">
                <?php foreach ($accred_docs as $adoc): ?>
                    <?php
                        $ext = strtolower(pathinfo($adoc['file_path'], PATHINFO_EXTENSION));
                        $icon_class = '';
                        $icon_color = '';
                        if ($ext === 'pdf') { $icon_class = 'bi-file-pdf'; $icon_color = 'text-red-500'; }
                        elseif (in_array($ext, ['doc', 'docx'])) { $icon_class = 'bi-file-word'; $icon_color = 'text-blue-500'; }
                        elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) { $icon_class = 'bi-image'; $icon_color = 'text-purple-500'; }
                        else { $icon_class = 'bi-file-earmark'; $icon_color = 'text-neutral-500'; }
                    ?>
                    <div class="flex items-center justify-between bg-neutral-50 p-3 rounded-lg border border-neutral-200 hover:bg-neutral-100 transition-colors">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <i class="bi <?php echo $icon_class; ?> <?php echo $icon_color; ?> text-lg flex-shrink-0"></i>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-neutral-800 truncate"><?php echo htmlspecialchars($adoc['doc_type']); ?></p>
                                <p class="text-xs text-neutral-600"><?php echo date('M d, Y', strtotime($adoc['upload_date'])); ?></p>
                            </div>
                        </div>
                        <span class="px-2 py-1 rounded text-xs font-semibold mx-2 <?php 
                            echo ($adoc['status'] === 'Approved') ? 'bg-green-100 text-green-700' : 
                                 (($adoc['status'] === 'Pending') ? 'bg-yellow-100 text-yellow-700' : 
                                 'bg-red-100 text-red-700'); 
                        ?>">
                            <?php echo htmlspecialchars($adoc['status']); ?>
                        </span>
                        <button type="button" onclick="previewPublicDocument('<?php echo addslashes($adoc['file_path']); ?>', '<?php echo addslashes($adoc['doc_type']); ?>', '<?php echo $ext; ?>')" class="px-3 py-1 text-xs font-medium text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 rounded transition-colors whitespace-nowrap">
                            <i class="bi bi-eye"></i> View
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
