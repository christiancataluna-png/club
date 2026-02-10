<?php
session_start();
require_once '../../database/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Allow viewing other organizations via GET param; default to viewer's org
$org_id = isset($_GET['org_id']) ? intval($_GET['org_id']) : ($_SESSION['org_id'] ?? null);
if ($org_id === null) {
    header("Location: dashboard.php");
    exit();
}

// Now include the header (outputs HTML) after redirects are handled
require_once '../includes/org_header.php';

$stmt = $conn->prepare("SELECT o.org_name, o.org_adviser, o.mission, o.vision, o.cover_photo, c.campus_name, o.adviser_picture FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.org_id = ?");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$stmt->bind_result($org_name, $org_adviser, $mission, $vision, $cover_photo, $campus_name, $adviser_picture);
$stmt->fetch();
$stmt->close();

// Fetch organization members
$members_result = $conn->query("SELECT user_id, full_name, position, profile_picture FROM users WHERE org_id = $org_id ORDER BY is_president DESC, full_name ASC");
$member_count = ($members_result) ? $members_result->num_rows : 0;

// Fetch action history for this organization
$history_stmt = $conn->prepare("SELECT history_id, user_id, action, details, action_date FROM action_history WHERE org_id = ? ORDER BY action_date DESC LIMIT 10");
$history_stmt->bind_param("i", $org_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();

// Fetch recent activity proposals
$prop_stmt = $conn->prepare("SELECT proposal_id, activity_name, status, submitted_at FROM activity_proposals WHERE org_id = ? ORDER BY submitted_at DESC LIMIT 10");
$prop_stmt->bind_param("i", $org_id);
$prop_stmt->execute();
$prop_result = $prop_stmt->get_result();

// Compute proposal status counts for chart
$proposal_counts = ['Draft'=>0,'Pending'=>0,'Approved'=>0,'Rejected'=>0];
$pc = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM activity_proposals WHERE org_id = ? GROUP BY status");
$pc->bind_param("i", $org_id);
$pc->execute();
$pcr = $pc->get_result();
while ($prow = $pcr->fetch_assoc()) {
    $s = $prow['status'];
    if (isset($proposal_counts[$s])) $proposal_counts[$s] = intval($prow['cnt']);
}
$pc->close();
?>

<div class="max-w-7xl mx-auto p-8">
    <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h2 class="text-3xl font-display font-bold text-neutral-800"><?php echo htmlspecialchars($org_name); ?></h2>
            <?php 
                $viewer_is_president = !empty($_SESSION['is_president']) && isset($_SESSION['org_id']) && $_SESSION['org_id'] == $org_id;
                $viewer_is_vice_president = !empty($_SESSION['is_vice_president']) && isset($_SESSION['org_id']) && $_SESSION['org_id'] == $org_id;
                if ($viewer_is_president || $viewer_is_vice_president): 
            ?>
                <a href="edit_org_profile.php" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Edit Profile</a>
            <?php endif; ?>
        </div>
        <img src="../../uploads/cover_photos/<?php echo htmlspecialchars($cover_photo); ?>" class="w-full h-72 object-cover" alt="Cover Photo">
        <div class="p-6">
            <div class="grid md:grid-cols-12 gap-6">
                <div class="md:col-span-4 text-center border-r border-neutral-200">
                    <?php if (!empty($adviser_picture)): ?>
                        <img src="../../uploads/adviser_pictures/<?php echo htmlspecialchars($adviser_picture); ?>" alt="Adviser Picture" class="w-28 h-28 rounded-full object-cover mx-auto mb-4">
                    <?php else: ?>
                        <div class="w-28 h-28 rounded-full bg-neutral-100 inline-block mb-4"></div>
                    <?php endif; ?>
                    <h5 class="text-lg font-semibold text-neutral-800 mt-2">Adviser</h5>
                    <div class="font-bold text-neutral-700 mt-1"><?php echo htmlspecialchars($org_adviser); ?></div>
                    <div class="text-neutral-600 text-sm mt-3"><strong>Campus:</strong> <?php echo htmlspecialchars(!empty($campus_name) ? $campus_name : 'Unassigned'); ?></div>
                    <div class="text-neutral-600 text-sm mt-1"><strong>Members:</strong> <?php echo intval($member_count); ?></div>
                </div>
                <div class="md:col-span-8">
                    <h5 class="text-xl font-display font-bold text-neutral-800 mb-3">Mission</h5>
                    <p class="text-neutral-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($mission)); ?></p>
                    <hr class="my-6 border-neutral-200">
                    <h5 class="text-xl font-display font-bold text-neutral-800 mb-3">Vision</h5>
                    <p class="text-neutral-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($vision)); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-soft mt-6">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-2xl font-display font-bold text-neutral-800">Members <small class="text-neutral-500">(<?php echo intval($member_count); ?>)</small></h3>
            <div>
                <input type="text" id="memberSearch" class="px-4 py-2 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search members..." style="min-width: 220px;">
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6" id="membersContainer">
                <?php while ($member = $members_result->fetch_assoc()): ?>
                    <div class="member-card" data-name="<?php echo htmlspecialchars(strtolower($member['full_name'])); ?>">
                        <div class="bg-white rounded-xl border border-neutral-200 shadow-sm hover:shadow-md transition-all duration-300 text-center p-6">
                            <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($member['profile_picture']); ?>" class="w-32 h-32 rounded-full object-cover mx-auto mb-4" alt="Profile Picture">
                            <h5 class="font-semibold text-lg text-neutral-800 mb-1"><?php echo htmlspecialchars($member['full_name']); ?></h5>
                            <p class="text-neutral-600 mb-4"><?php echo htmlspecialchars($member['position']); ?></p>
                            <button class="px-4 py-2 rounded-lg border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 transition-colors view-profile-btn" data-userid="<?php echo $member['user_id']; ?>">View Profile</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div class="flex justify-end mb-4 mt-6">
        <label class="mr-2 self-center text-neutral-700">Show last:</label>
        <select id="dateFilter" class="px-4 py-2 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200">
            <option value="all">All</option>
            <option value="7">Last 7 days</option>
            <option value="30">Last 30 days</option>
            <option value="90">Last 90 days</option>
        </select>
    </div>
    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow-soft">
            <div class="p-6 border-b border-neutral-100">
                <h4 class="text-xl font-display font-bold text-neutral-800">Recent Action History</h4>
            </div>
            <div class="p-6">
                <?php if ($history_result && $history_result->num_rows > 0): ?>
                    <ul class="space-y-3">
                        <?php while ($h = $history_result->fetch_assoc()): ?>
                            <li class="p-4 border border-neutral-200 rounded-xl hover:bg-neutral-50 transition-colors history-item" data-date="<?php echo htmlspecialchars($h['action_date']); ?>">
                                <strong class="text-neutral-800"><?php echo htmlspecialchars($h['action']); ?></strong>
                                <div class="text-neutral-600 text-sm mt-1"><?php echo htmlspecialchars($h['details']); ?></div>
                                <div class="text-right mt-2"><small class="text-neutral-500"><?php echo date('F j, Y, g:i a', strtotime($h['action_date'])); ?></small></div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-neutral-600">No recent actions recorded.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-soft">
            <div class="p-6 border-b border-neutral-100">
                <h4 class="text-xl font-display font-bold text-neutral-800">Recent Activity Proposals</h4>
            </div>
            <div class="p-6">
                    <?php if ($prop_result && $prop_result->num_rows > 0): ?>
                        <div class="mb-6">
                            <div class="text-center">
                                <canvas id="orgProposalsChart" aria-label="Proposals status chart" style="max-height: 250px;"></canvas>
                            </div>
                        </div>
                        <div class="space-y-4">
                        <?php while ($p = $prop_result->fetch_assoc()): ?>
                            <div class="proposal-card border border-neutral-200 rounded-xl overflow-hidden hover:shadow-md transition-all duration-300" data-date="<?php echo htmlspecialchars($p['submitted_at']); ?>" data-proposal-id="<?php echo $p['proposal_id']; ?>">
                                <div class="p-4 bg-neutral-50 border-b border-neutral-200 cursor-pointer proposal-header flex items-start justify-between" onclick="toggleProposalDetails(this)">
                                    <div class="flex-1">
                                        <div class="font-semibold text-neutral-800 text-lg"><?php echo htmlspecialchars($p['activity_name']); ?></div>
                                        <div class="text-sm text-neutral-500 mt-1"><?php echo date('F j, Y \a\t g:i a', strtotime($p['submitted_at'])); ?></div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700 whitespace-nowrap"><?php echo htmlspecialchars($p['status']); ?></span>
                                        <i class="bi bi-chevron-down text-neutral-600 transition-transform"></i>
                                    </div>
                                </div>
                                <div class="proposal-details hidden p-4" style="max-height: 0; overflow: hidden; transition: max-height 0.3s ease-in-out;">
                                    <div class="proposal-content">Loading details...</div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-neutral-600">No recent proposals.</p>
                    <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<!-- Member Profile Modal -->
<div id="memberProfileModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-3xl w-full max-h-[90vh] overflow-y-auto animate-fade-in">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Member Profile</h3>
            <button type="button" onclick="document.getElementById('memberProfileModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <div class="p-6" id="memberProfileBody">
            <div class="text-center p-8 text-neutral-600">Loading...</div>
        </div>
    </div>
</div>

<!-- Proposal Details Modal -->
<div id="proposalDetailsModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 bg-white sticky top-0 z-10">
            <h3 id="proposalDetailsTitle" class="text-xl font-display font-bold text-neutral-800">Proposal Details</h3>
            <button type="button" onclick="closeProposalDetails()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6" id="proposalDetailsContent">
            <div class="text-center py-8">
                <i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block"></i>
                <p class="text-neutral-500">Loading proposal details...</p>
            </div>
        </div>
        <div class="flex justify-between items-center px-6 py-4 border-t border-neutral-100 bg-white">
            <p class="text-sm text-neutral-600"><i class="bi bi-info-circle me-1"></i> Preview only. Downloading is not permitted.</p>
            <button id="proposalZoomInBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Zoom In">
                <i class="bi bi-zoom-in"></i>
            </button>
            <button id="proposalZoomOutBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Zoom Out">
                <i class="bi bi-zoom-out"></i>
            </button>
            <button id="proposalResetZoomBtn" class="p-2 rounded-lg bg-neutral-100 text-neutral-700 hover:bg-neutral-200 transition-colors" title="Reset Zoom">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
        </div>
    </div>
</div>

<!-- Utility Functions for Proposals -->
<script>
function escapeHtml(text) {
    if (typeof text !== 'string') return '';
    var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

function nl2br(str) {
    if (typeof str !== 'string') return '';
    return str.replace(/\n/g, '<br>');
}

function toggleProposalDetails(headerElement) {
    const card = headerElement.closest('.proposal-card');
    const detailsDiv = card.querySelector('.proposal-details');
    const chevron = headerElement.querySelector('.bi-chevron-down');
    const proposalId = card.getAttribute('data-proposal-id');
    const contentDiv = card.querySelector('.proposal-content');

    const isExpanded = !detailsDiv.classList.contains('hidden');

    if (isExpanded) {
        detailsDiv.style.maxHeight = '0';
        setTimeout(() => {
            detailsDiv.classList.add('hidden');
        }, 300);
        if (chevron) chevron.style.transform = 'rotate(0deg)';
    } else {
        if (contentDiv.textContent === 'Loading details...') {
            loadProposalDetails(proposalId, contentDiv);
        }

        detailsDiv.classList.remove('hidden');
        setTimeout(() => {
            detailsDiv.style.maxHeight = (detailsDiv.scrollHeight + 20) + 'px';
        }, 10);
        if (chevron) chevron.style.transform = 'rotate(180deg)';
    }
}

function loadProposalDetails(proposalId, contentDiv) {
    fetch(`../../backend/proposal_actions.php?action=get_proposal_details&proposal_id=${proposalId}`)
        .then(res => res.json())
        .then(data => {
            if (data.ok && data.proposal) {
                const proposal = data.proposal;
                let html = `
                    <div class="space-y-4">
                        <div>
                            <h5 class="font-semibold text-neutral-800 text-sm uppercase tracking-wide mb-2">Activity Description</h5>
                            <div class="bg-white rounded-lg p-4 text-neutral-700 text-sm border border-neutral-100 leading-relaxed">${nl2br(escapeHtml(proposal.details))}</div>
                        </div>
                `;

                if (data.documents && data.documents.length > 0) {
                    html += `
                        <div>
                            <h5 class="font-semibold text-neutral-800 text-sm uppercase tracking-wide mb-3">Attachments (${data.documents.length})</h5>
                            <div class="grid grid-cols-1 gap-2">
                    `;

                    data.documents.forEach(doc => {
                        const ext = doc.file_path.split('.').pop().toLowerCase();
                        const iconClass = getDocumentIcon(ext);
                        html += `
                            <div class="flex items-center justify-between p-3 bg-white rounded-lg border border-neutral-100 hover:border-neutral-300 hover:bg-neutral-50 transition-colors group">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <i class="${iconClass} text-lg text-neutral-600"></i>
                                    <span class="text-sm font-medium text-neutral-800 truncate">${escapeHtml(doc.doc_name)}</span>
                                </div>
                                <button onclick="previewProposalDocument('${doc.file_path.replace(/'/g, "\\'")}', '${escapeHtml(doc.doc_name).replace(/'/g, "\\'")}', '${ext}')" class="px-3 py-1.5 rounded-lg text-xs font-medium text-sksu-green-600 bg-sksu-green-50 hover:bg-sksu-green-100 transition-colors whitespace-nowrap ml-2 flex items-center gap-1" title="Preview Document">
                                    <i class="bi bi-eye"></i> Preview
                                </button>
                            </div>
                        `;
                    });

                    html += `
                            </div>
                        </div>
                    `;
                }

                html += '</div>';
                contentDiv.innerHTML = html;
            } else {
                contentDiv.innerHTML = '<div class="text-center py-4"><p class="text-red-500 text-sm">Error loading proposal details.</p></div>';
            }
        })
        .catch(err => {
            contentDiv.innerHTML = '<div class="text-center py-4"><p class="text-red-500 text-sm">Error loading proposal details.</p></div>';
        });
}

function getDocumentIcon(ext) {
    const icons = {
        'pdf': 'bi bi-file-pdf text-red-500',
        'docx': 'bi bi-file-word text-blue-500',
        'doc': 'bi bi-file-word text-blue-500',
        'jpg': 'bi bi-image text-purple-500',
        'jpeg': 'bi bi-image text-purple-500',
        'png': 'bi bi-image text-purple-500',
        'gif': 'bi bi-image text-purple-500',
        'webp': 'bi bi-image text-purple-500'
    };
    return icons[ext] || 'bi bi-file text-neutral-500';
}

function previewProposalDocument(filePath, fileName, ext) {
    const modal = document.getElementById('proposalDetailsModal');
    const contentDiv = document.getElementById('proposalDetailsContent');
    const titleSpan = document.getElementById('proposalDetailsTitle');

    titleSpan.textContent = escapeHtml(fileName);
    modal.dataset.filePath = filePath;
    modal.dataset.zoomLevel = 1;

    contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-hourglass-split text-4xl text-neutral-300 mb-3 block animate-spin"></i><p class="text-neutral-500">Loading preview...</p></div>';

    setTimeout(() => {
        if (ext === 'pdf') {
            renderProposalPDFViewer(filePath, contentDiv);
        } else if (['docx', 'doc'].includes(ext)) {
            renderProposalDOCXViewer(filePath, contentDiv);
        } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
            contentDiv.innerHTML = '<div class="flex justify-center p-4"><img src="' + filePath + '" class="preview-image max-w-full max-h-96 object-contain rounded-lg shadow-md" oncontextmenu="return false" ondragstart="return false" /></div>';
            setupProposalImageZoom();
        } else {
            contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-eye-slash text-5xl text-neutral-300 mb-4 block"></i><p class="text-neutral-500">Preview not available for this file type.</p></div>';
        }
        setupProposalZoomControls();
    }, 100);

    modal.classList.remove('hidden');
}

function closeProposalDetails() {
    document.getElementById('proposalDetailsModal').classList.add('hidden');
}

function setupProposalZoomControls() {
    const modal = document.getElementById('proposalDetailsModal');
    const zoomInBtn = document.getElementById('proposalZoomInBtn');
    const zoomOutBtn = document.getElementById('proposalZoomOutBtn');
    const resetZoomBtn = document.getElementById('proposalResetZoomBtn');

    if (zoomInBtn) {
        zoomInBtn.onclick = function() {
            const currentZoom = parseFloat(modal.dataset.zoomLevel || 1);
            const newZoom = Math.min(currentZoom + 0.25, 3);
            modal.dataset.zoomLevel = newZoom;
            applyProposalZoom(modal, newZoom);
        };
    }

    if (zoomOutBtn) {
        zoomOutBtn.onclick = function() {
            const currentZoom = parseFloat(modal.dataset.zoomLevel || 1);
            const newZoom = Math.max(currentZoom - 0.25, 0.5);
            modal.dataset.zoomLevel = newZoom;
            applyProposalZoom(modal, newZoom);
        };
    }

    if (resetZoomBtn) {
        resetZoomBtn.onclick = function() {
            modal.dataset.zoomLevel = 1;
            applyProposalZoom(modal, 1);
        };
    }
}

function applyProposalZoom(modal, zoomLevel) {
    const contentDiv = document.getElementById('proposalDetailsContent');
    const images = contentDiv.querySelectorAll('.preview-image');
    const canvases = contentDiv.querySelectorAll('canvas');

    images.forEach(img => {
        img.style.transform = `scale(${zoomLevel})`;
        img.style.transformOrigin = 'center center';
    });

    canvases.forEach(canvas => {
        canvas.style.transform = `scale(${zoomLevel})`;
        canvas.style.transformOrigin = 'center top';
    });
}

function setupProposalImageZoom() {
    const modal = document.getElementById('proposalDetailsModal');
    const contentDiv = document.getElementById('proposalDetailsContent');
    const images = contentDiv.querySelectorAll('.preview-image');

    images.forEach(img => {
        img.addEventListener('contextmenu', e => e.preventDefault());
        img.addEventListener('dragstart', e => e.preventDefault());
    });

    const zoomLevel = parseFloat(modal.dataset.zoomLevel || 1);
    applyProposalZoom(modal, zoomLevel);
}

function renderProposalPDFViewer(filePath, container) {
    // Ensure absolute path for PDF.js
    let absolutePath = filePath;
    if (!filePath.startsWith('http') && !filePath.startsWith('/')) {
        absolutePath = '../../' + filePath;
    }
    
    const pdf = pdfjsLib.getDocument(absolutePath);
    pdf.promise.then(doc => {
        container.innerHTML = '';
        let currentPage = 1;
        const maxPages = Math.min(doc.numPages, 50);

        const renderNextPage = () => {
            if (currentPage > maxPages) {
                if (currentPage <= doc.numPages) {
                    const moreInfo = document.createElement('div');
                    moreInfo.className = 'text-center py-4 text-neutral-500 text-sm';
                    moreInfo.textContent = `Showing first 50 of ${doc.numPages} pages. This is a preview.`;
                    container.appendChild(moreInfo);
                }
                return;
            }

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
                canvas.style.backgroundColor = '#fff';

                page.render({ canvasContext: ctx, viewport }).promise.then(() => {
                    container.appendChild(canvas);
                    currentPage++;
                    renderNextPage();
                });
            }).catch(err => {
                console.error('Error rendering page:', err);
            });
        };
        renderNextPage();
    }).catch(err => {
        console.error('PDF loading error:', err, 'Path:', absolutePath);
        container.innerHTML = '<div class="text-center py-12"><div class="mb-4"><i class="bi bi-exclamation-triangle text-6xl text-red-300"></i></div><p class="text-red-600 mb-2 font-medium">Error loading PDF preview</p><p class="text-sm text-neutral-600">The PDF file could not be loaded. It may be corrupted or inaccessible.</p></div>';
    });
}

function renderProposalDOCXViewer(filePath, container) {
    // Ensure absolute path for mammoth
    let absolutePath = filePath;
    if (!filePath.startsWith('http') && !filePath.startsWith('/')) {
        absolutePath = '../../' + filePath;
    }
    
    fetch(absolutePath)
        .then(r => r.arrayBuffer())
        .then(data => {
            return mammoth.convertToHtml({ arrayBuffer: data });
        })
        .then(result => {
            container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto" style="font-family: Calibri, sans-serif;">' + result.value + '</div>';
            container.querySelectorAll('img').forEach(img => {
                img.style.maxWidth = '100%';
                img.style.height = 'auto';
                img.addEventListener('contextmenu', e => e.preventDefault());
                img.addEventListener('dragstart', e => e.preventDefault());
            });
        })
        .catch(err => {
            console.error('DOCX loading error:', err);
            container.innerHTML = '<div class="text-center py-12"><div class="mb-4"><i class="bi bi-exclamation-triangle text-6xl text-red-300"></i></div><p class="text-red-600 mb-2 font-medium">Error loading Word document preview</p><p class="text-sm text-neutral-600">The document could not be loaded. It may be corrupted or inaccessible.</p></div>';
        });
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
        // Member search
        const searchInput = document.getElementById('memberSearch');
        if (searchInput) {
                searchInput.addEventListener('input', function () {
                        const q = this.value.trim().toLowerCase();
                        document.querySelectorAll('.member-card').forEach(function (card) {
                                const name = card.getAttribute('data-name') || '';
                                card.style.display = q === '' || name.includes(q) ? '' : 'none';
                        });
                });
        }

        // View profile buttons
        document.querySelectorAll('.view-profile-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                        const userId = this.getAttribute('data-userid');
                        const modalEl = document.getElementById('memberProfileModal');
                        const body = document.getElementById('memberProfileBody');
                        body.innerHTML = '<div class="text-center p-8 text-neutral-600">Loading...</div>';
                        fetch('user_profile.php?user_id=' + encodeURIComponent(userId) + '&ajax=1')
                                .then(res => res.text())
                                .then(html => {
                                        body.innerHTML = html;
                                        modalEl.classList.remove('hidden');
                                })
                                .catch(err => {
                                        body.innerHTML = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">Failed to load profile.</div>';
                                        modalEl.classList.remove('hidden');
                                });
                });
        });
});
</script>

<!-- PDF.js for PDF viewer support -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>

<!-- Mammoth.js for DOCX viewer support -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>

<!-- Chart.js for org proposals pie chart -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var counts = <?php echo json_encode(array_values($proposal_counts)); ?> || [0,0,0,0];
    var labels = <?php echo json_encode(array_keys($proposal_counts)); ?>;
    var ctx = document.getElementById('orgProposalsChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'pie',
            data: { labels: labels, datasets: [{ data: counts, backgroundColor: ['#6c757d','#ffc107','#198754','#dc3545'] }] },
            options: { responsive:true, plugins:{ legend:{ position:'bottom' } }, animation:{ duration:800 } }
        });
    }
});
</script>

<script>
// Date-range filter for action history and proposals
document.addEventListener('DOMContentLoaded', function () {
    var filter = document.getElementById('dateFilter');
    if (!filter) return;
    function applyDateFilter() {
        var val = filter.value;
        var cutoff = null;
        if (val !== 'all') {
            var days = parseInt(val, 10);
            cutoff = new Date();
            cutoff.setDate(cutoff.getDate() - days);
        }

        document.querySelectorAll('.history-item').forEach(function (li) {
            var dt = li.getAttribute('data-date');
            if (!dt) { li.style.display = ''; return; }
            var itemDate = new Date(dt);
            li.style.display = (!cutoff || itemDate >= cutoff) ? '' : 'none';
        });

        document.querySelectorAll('.proposal-card').forEach(function (card) {
            var dt = card.getAttribute('data-date');
            if (!dt) { card.style.display = ''; return; }
            var itemDate = new Date(dt);
            card.style.display = (!cutoff || itemDate >= cutoff) ? '' : 'none';
        });
    }
    filter.addEventListener('change', applyDateFilter);
    // Apply initial filter (default All)
    applyDateFilter();
});
</script>
