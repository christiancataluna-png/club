<?php
session_start();
require_once '../../database/db.php';

// Protect the page and check for ID
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: view_proposals.php");
    exit();
}

$proposal_id = $_GET['id'];

// Fetch proposal details along with organization name and any attachments
$stmt = $conn->prepare("SELECT p.*, o.org_name, pd.doc_name, pd.file_path 
                        FROM activity_proposals p 
                        JOIN organizations o ON p.org_id = o.org_id 
                        LEFT JOIN proposal_documents pd ON p.proposal_id = pd.proposal_id
                        WHERE p.proposal_id = ?");
$stmt->bind_param("i", $proposal_id);
$stmt->execute();
$result = $stmt->get_result();
$proposal = $result->fetch_assoc();
$stmt->close();

if (!$proposal) {
    header("Location: view_proposals.php");
    exit();
}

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
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm">
                <li><a href="dashboard.php" class="text-sksu-green-600 hover:text-sksu-green-700">Dashboard</a></li>
                <li class="text-neutral-400">/</li>
                <li><a href="view_proposals.php" class="text-sksu-green-600 hover:text-sksu-green-700">Review Proposals</a></li>
                <li class="text-neutral-400">/</li>
                <li class="text-neutral-600">Review: <?php echo htmlspecialchars($proposal['activity_name']); ?></li>
            </ol>
        </nav>

        <?php
        if (isset($_SESSION['admin_message'])) {
            $message = $_SESSION['admin_message'];
            $is_error = $_SESSION['is_error'] ?? false;
            $alert_class = $is_error ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700';
            echo "<div class='$alert_class border rounded-2xl px-6 py-4 mb-6'>$message</div>";
            unset($_SESSION['admin_message']);
            unset($_SESSION['is_error']);
        }
        ?>

        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100">
                <h3 class="font-display font-bold text-xl text-neutral-800"><?php echo htmlspecialchars($proposal['activity_name']); ?></h3>
                <p class="text-sm text-neutral-500 mt-1">Submitted by: <span class="font-semibold text-neutral-700"><?php echo htmlspecialchars($proposal['org_name']); ?></span> on <?php echo date("F j, Y", strtotime($proposal['submitted_at'])); ?></p>
            </div>
            <div class="p-6 space-y-6">
                <div>
                    <h5 class="font-display font-bold text-lg text-neutral-800 mb-3">Activity Details</h5>
                    <p class="text-neutral-700 whitespace-pre-wrap"><?php echo htmlspecialchars($proposal['details']); ?></p>
                </div>

                <?php if (!empty($proposal['file_path'])): ?>
                    <div class="pt-4 border-t border-neutral-100">
                        <h5 class="font-display font-bold text-lg text-neutral-800 mb-3">Attachment</h5>
                        <div class="flex gap-3 mb-4 flex-wrap">
                            <button onclick="openDocumentViewer('../../<?php echo htmlspecialchars($proposal['file_path']); ?>', '<?php echo htmlspecialchars($proposal['doc_name']); ?>')" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-sksu-green-50 text-sksu-green-600 hover:bg-sksu-green-100 font-medium transition-all duration-300">
                                <i class="bi bi-eye me-2"></i>View Document
                            </button>
                            <a href="../../<?php echo htmlspecialchars($proposal['file_path']); ?>" download class="inline-flex items-center px-4 py-2.5 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 font-medium transition-all duration-300">
                                <i class="bi bi-download me-2"></i>Download
                            </a>
                            <button onclick="printDocument('../../<?php echo htmlspecialchars($proposal['file_path']); ?>')" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-purple-50 text-purple-600 hover:bg-purple-100 font-medium transition-all duration-300">
                                <i class="bi bi-printer me-2"></i>Print
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="px-6 py-4 bg-neutral-50 border-t border-neutral-100">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-neutral-600">Current Status:</span>
                        <?php
                            $status_badge = '';
                            switch ($proposal['status']) {
                                case 'Approved': $status_badge = 'bg-gradient-to-r from-green-500 to-green-600 text-white'; break;
                                case 'Pending': $status_badge = 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white'; break;
                                case 'Rejected': $status_badge = 'bg-gradient-to-r from-red-500 to-red-600 text-white'; break;
                                default: $status_badge = 'bg-neutral-200 text-neutral-700'; break;
                            }
                        ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-sm font-semibold <?php echo $status_badge; ?> shadow-soft">
                            <?php echo htmlspecialchars($proposal['status']); ?>
                        </span>
                    </div>
                    <?php if ($proposal['status'] == 'Pending'): ?>
                        <form action="../../backend/admin_actions.php" method="POST" class="flex gap-3">
                            <input type="hidden" name="action" value="review_proposal">
                            <input type="hidden" name="proposal_id" value="<?php echo $proposal['proposal_id']; ?>">
                            <button type="submit" name="review_status" value="Approved" class="px-6 py-3 rounded-xl bg-gradient-to-r from-green-500 to-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                                <i class="bi bi-check-circle me-2"></i>Approve
                            </button>
                            <button type="submit" name="review_status" value="Rejected" class="px-6 py-3 rounded-xl bg-gradient-to-r from-red-500 to-red-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                                <i class="bi bi-x-circle me-2"></i>Reject
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Document Viewer Modal -->
<div id="docViewerModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-6xl w-full max-h-[95vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 bg-white sticky top-0 z-10">
            <h3 id="docViewerTitle" class="text-xl font-display font-bold text-neutral-800">Document Viewer</h3>
            <div class="flex gap-2">
                <button onclick="printCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Print">
                    <i class="bi bi-printer text-lg"></i>
                </button>
                <button onclick="downloadCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Download">
                    <i class="bi bi-download text-lg"></i>
                </button>
                <button type="button" onclick="closeDocumentViewer()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
                </button>
            </div>
        </div>
        <div id="docViewerContent" class="flex-1 overflow-y-auto bg-neutral-50 p-6">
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
$conn->close();
require_once '../includes/footer.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

let currentDocPath = '';
let currentDocName = '';

function openDocumentViewer(filePath, fileName) {
    currentDocPath = filePath;
    currentDocName = fileName;
    
    const modal = document.getElementById('docViewerModal');
    const contentDiv = document.getElementById('docViewerContent');
    const titleSpan = document.getElementById('docViewerTitle');
    
    titleSpan.textContent = 'Viewing: ' + fileName;
    contentDiv.innerHTML = '<div class="flex items-center justify-center h-full"><div class="text-center"><i class="bi bi-hourglass-split text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-500">Loading...</p></div></div>';
    
    const ext = fileName.split('.').pop().toLowerCase();
    
    if (ext === 'pdf') {
        renderPDFViewer(filePath, contentDiv);
    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        contentDiv.innerHTML = '<img src="' + filePath + '" class="max-w-full max-h-full object-contain rounded-lg" />';
    } else if (['txt', 'csv'].includes(ext)) {
        renderTextViewer(filePath, contentDiv);
    } else {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-600 mb-4">Direct preview not available for this file type</p><p class="text-sm text-neutral-500 mb-6">' + fileName + '</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download File</a></div>';
    }
    
    modal.classList.remove('hidden');
}

function closeDocumentViewer() {
    document.getElementById('docViewerModal').classList.add('hidden');
    currentDocPath = '';
    currentDocName = '';
}

function renderPDFViewer(filePath, container) {
    const pdf = pdfjsLib.getDocument(filePath);
    pdf.promise.then(doc => {
        container.innerHTML = '';
        for (let i = 1; i <= doc.numPages; i++) {
            doc.getPage(i).then(page => {
                const scale = 2;
                const viewport = page.getViewport({ scale });
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                canvas.style.maxWidth = '100%';
                canvas.style.display = 'block';
                canvas.style.margin = '10px auto';
                canvas.style.borderRadius = '8px';
                canvas.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
                
                page.render({ canvasContext: ctx, viewport }).promise.then(() => {
                    container.appendChild(canvas);
                });
            });
        }
    }).catch(err => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600 mb-4">Error loading PDF</p><a href="' + filePath + '" target="_blank" class="text-blue-600 underline">Open in new tab</a></div>';
    });
}

function renderTextViewer(filePath, container) {
    fetch(filePath).then(r => r.text()).then(text => {
        container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto"><pre class="whitespace-pre-wrap font-mono text-sm leading-relaxed text-neutral-700">' + escapeHtml(text) + '</pre></div>';
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600">Error loading file</p></div>';
    });
}

function escapeHtml(text) {
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

function printCurrentDocument() {
    if (!currentDocPath) return;
    const printWindow = window.open(currentDocPath, '_blank');
    printWindow.onload = function() {
        setTimeout(() => printWindow.print(), 500);
    };
}

function downloadCurrentDocument() {
    if (!currentDocPath) return;
    const a = document.createElement('a');
    a.href = currentDocPath;
    a.download = currentDocName;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

document.getElementById('docViewerModal').addEventListener('click', function(e) {
    if (e.target === this) closeDocumentViewer();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !document.getElementById('docViewerModal').classList.contains('hidden')) {
        closeDocumentViewer();
    }
});
</script>
