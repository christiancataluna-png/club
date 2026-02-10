<?php
session_start();
require_once '../../database/db.php';

// Protect the page: check if user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Check if an organization ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_orgs.php");
    exit();
}

$org_id = $_GET['id'];

// Fetch organization details
$stmt = $conn->prepare("SELECT o.*, c.campus_name FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.org_id = ?");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();
$org = $result->fetch_assoc();
$stmt->close();

if (!$org) {
    // If no organization is found with that ID, redirect back
    header("Location: manage_orgs.php");
    exit();
}

// --- NEW: Fetch accreditation documents ---
$doc_stmt = $conn->prepare("SELECT doc_id, doc_type, file_path, upload_date, status FROM accreditation_docs WHERE org_id = ? ORDER BY upload_date DESC");
$doc_stmt->bind_param("i", $org_id);
$doc_stmt->execute();
$documents = $doc_stmt->get_result();
// --- END NEW ---

$accreditation_statuses = ['Pending', 'Approved', 'Rejected', 'Not Accredited'];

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
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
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

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm">
                <li><a href="dashboard.php" class="text-sksu-green-600 hover:text-sksu-green-700">Dashboard</a></li>
                <li class="text-neutral-400">/</li>
                <li><a href="manage_orgs.php" class="text-sksu-green-600 hover:text-sksu-green-700">Organizations</a></li>
                <li class="text-neutral-400">/</li>
                <li class="text-neutral-600"><?php echo htmlspecialchars($org['org_name']); ?></li>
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Organization Details -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
                    <div class="px-6 py-4 border-b border-neutral-100">
                        <h3 class="font-display font-bold text-lg text-neutral-800">Organization Details</h3>
                    </div>
                    <div class="p-6">
                        <dl class="grid grid-cols-1 gap-4">
                            <div>
                                <dt class="text-sm font-semibold text-neutral-600 mb-1">Organization Name</dt>
                                <dd class="text-base text-neutral-800"><?php echo htmlspecialchars($org['org_name']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-semibold text-neutral-600 mb-1">Adviser</dt>
                                <dd class="text-base text-neutral-800"><?php echo htmlspecialchars($org['org_adviser']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-semibold text-neutral-600 mb-1">Mission</dt>
                                <dd class="text-base text-neutral-800 whitespace-pre-wrap"><?php echo htmlspecialchars($org['mission']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-semibold text-neutral-600 mb-1">Vision</dt>
                                <dd class="text-base text-neutral-800 whitespace-pre-wrap"><?php echo htmlspecialchars($org['vision']); ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-semibold text-neutral-600 mb-1">Campus</dt>
                                <dd class="text-base text-neutral-800"><?php echo htmlspecialchars($org['campus_name'] ?? 'Unassigned'); ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Manage Accreditation -->
            <div>
                <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
                    <div class="px-6 py-4 border-b border-neutral-100">
                        <h3 class="font-display font-bold text-lg text-neutral-800">Manage Accreditation</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-4">
                            <p class="text-sm font-semibold text-neutral-600 mb-2">Current Status:</p>
                            <?php
                                $badge_class = '';
                                switch ($org['accreditation_status']) {
                                    case 'Approved': $badge_class = 'bg-gradient-to-r from-green-500 to-green-600 text-white'; break;
                                    case 'Pending': $badge_class = 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white'; break;
                                    case 'Rejected': $badge_class = 'bg-gradient-to-r from-red-500 to-red-600 text-white'; break;
                                    default: $badge_class = 'bg-neutral-200 text-neutral-700'; break;
                                }
                            ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-sm font-semibold <?php echo $badge_class; ?> shadow-soft">
                                <?php echo htmlspecialchars($org['accreditation_status']); ?>
                            </span>
                        </div>
                        <form action="../../backend/admin_actions.php" method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="update_org_status">
                            <input type="hidden" name="org_id" value="<?php echo $org['org_id']; ?>">
                            
                            <div>
                                <label for="accreditation_status" class="block text-sm font-semibold text-neutral-700 mb-2">Update Status</label>
                                <select class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="accreditation_status" name="accreditation_status">
                                    <?php foreach ($accreditation_statuses as $status): ?>
                                        <option value="<?php echo $status; ?>" <?php echo ($org['accreditation_status'] == $status) ? 'selected' : ''; ?>>
                                            <?php echo $status; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="w-full px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                                Save Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submitted Documents -->
        <div class="bg-white rounded-2xl shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-neutral-100 flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-neutral-800">Submitted Accreditation Documents</h3>
                <div class="flex gap-2">
                    <button id="printAccreditationDocs" class="px-3 py-2 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 border border-purple-200 font-medium text-sm transition-all flex items-center gap-1">
                        <i class="bi bi-printer"></i>Print
                    </button>
                </div>
            </div>
            <div class="p-6">
                <?php if ($documents && $documents->num_rows > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full" id="orgsDocsTable">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Document Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Uploaded On</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">File</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-neutral-600 uppercase tracking-wider">Status / Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php while($doc = $documents->fetch_assoc()): ?>
                                    <tr class="hover:bg-neutral-50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-medium text-neutral-800"><?php echo htmlspecialchars($doc['doc_type']); ?></td>
                                        <td class="px-6 py-4 text-sm text-neutral-600"><?php echo date("F j, Y", strtotime($doc['upload_date'])); ?></td>
                                        <td class="px-6 py-4">
                                            <?php $relPath = htmlspecialchars($doc['file_path']); $href = '../../' . $relPath; ?>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <button onclick="openOrgDocumentViewer('<?php echo $href; ?>', '<?php echo htmlspecialchars($doc['doc_type']); ?>', '<?php echo htmlspecialchars(basename($doc['file_path'])); ?>')" class="text-sksu-green-600 hover:text-sksu-green-700 text-sm font-medium flex items-center gap-1"><i class="bi bi-eye"></i>View</button>
                                                <span class="text-neutral-300">|</span>
                                                <a href="<?php echo $href; ?>" download class="text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1"><i class="bi bi-download"></i>Download</a>
                                                <span class="text-neutral-300">|</span>
                                                <button onclick="printOrgCurrentDocument('<?php echo $href; ?>')" class="text-purple-600 hover:text-purple-700 text-sm font-medium flex items-center gap-1"><i class="bi bi-printer"></i>Print</button>
                                            </div>
                                            <div class="text-xs text-neutral-400 mt-1"><?php echo $relPath; ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($doc['status'] == 'Pending'): ?>
                                                <form action="../../backend/admin_actions.php" method="POST" class="flex gap-2">
                                                    <input type="hidden" name="action" value="review_document">
                                                    <input type="hidden" name="doc_id" value="<?php echo $doc['doc_id']; ?>">
                                                    <input type="hidden" name="org_id" value="<?php echo $org_id; ?>">
                                                    <button type="submit" name="review_status" value="Approved" class="px-3 py-1.5 rounded-lg bg-green-50 text-green-600 hover:bg-green-100 font-medium text-sm transition-all duration-300">Approve</button>
                                                    <button type="submit" name="review_status" value="Rejected" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-medium text-sm transition-all duration-300">Reject</button>
                                                </form>
                                            <?php else: ?>
                                                <?php
                                                    $doc_badge_class = $doc['status'] == 'Approved' ? 'bg-gradient-to-r from-green-500 to-green-600 text-white' : 'bg-gradient-to-r from-red-500 to-red-600 text-white';
                                                ?>
                                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold <?php echo $doc_badge_class; ?> shadow-soft">
                                                    <?php echo htmlspecialchars($doc['status']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-neutral-400 py-8">This organization has not submitted any documents yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Document Viewer Modal -->
<div id="orgDocViewerModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-6xl w-full max-h-[95vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100 bg-white sticky top-0 z-10">
            <h3 id="orgDocViewerTitle" class="text-xl font-display font-bold text-neutral-800">Document Viewer</h3>
            <div class="flex gap-2">
                <button onclick="printOrgCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Print">
                    <i class="bi bi-printer text-lg"></i>
                </button>
                <button onclick="downloadOrgCurrentDocument()" class="p-2 rounded-lg hover:bg-neutral-100 text-neutral-600 hover:text-neutral-800 transition-colors" title="Download">
                    <i class="bi bi-download text-lg"></i>
                </button>
                <button type="button" onclick="closeOrgDocumentViewer()" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                    <i class="bi bi-x-lg text-neutral-600 text-lg"></i>
                </button>
            </div>
        </div>
        <div id="orgDocViewerContent" class="flex-1 overflow-y-auto bg-neutral-50 p-6">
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
$doc_stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.7.2/mammoth.min.js"></script>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

let orgCurrentDocPath = '';
let orgCurrentDocName = '';

function openOrgDocumentViewer(filePath, fileName, actualFilename) {
    const effectiveFilename = actualFilename || fileName;
    orgCurrentDocPath = filePath;
    orgCurrentDocName = effectiveFilename;
    
    const modal = document.getElementById('orgDocViewerModal');
    const contentDiv = document.getElementById('orgDocViewerContent');
    const titleSpan = document.getElementById('orgDocViewerTitle');
    
    titleSpan.textContent = 'Viewing: ' + fileName;
    contentDiv.innerHTML = '<div class="flex items-center justify-center h-full"><div class="text-center"><i class="bi bi-hourglass-split text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-500">Loading...</p></div></div>';
    
    const ext = effectiveFilename.split('.').pop().toLowerCase();
    
    if (ext === 'pdf') {
        renderOrgPDFViewer(filePath, contentDiv);
    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        contentDiv.innerHTML = '<img src="' + filePath + '" class="max-w-full max-h-full object-contain rounded-lg" />';
    } else if (['txt', 'csv'].includes(ext)) {
        renderOrgTextViewer(filePath, contentDiv);
    } else if (['xlsx', 'xls'].includes(ext)) {
        renderOrgExcelViewer(filePath, contentDiv);
    } else if (['docx'].includes(ext)) {
        renderOrgDOCXViewer(filePath, contentDiv);
    } else if (['doc'].includes(ext)) {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark-word text-6xl text-blue-400 mb-4 block"></i><p class="text-neutral-600 mb-4">Word Document (.doc)</p><p class="text-sm text-neutral-500 mb-6">Legacy format - modern viewer unavailable</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download & Open</a></div>';
    } else {
        contentDiv.innerHTML = '<div class="text-center py-12"><i class="bi bi-file-earmark text-6xl text-neutral-300 mb-4 block"></i><p class="text-neutral-600 mb-4">Direct preview not available for this file type</p><p class="text-sm text-neutral-500 mb-6">' + fileName + '</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download File</a></div>';
    }
    
    modal.classList.remove('hidden');
}

function closeOrgDocumentViewer() {
    document.getElementById('orgDocViewerModal').classList.add('hidden');
    orgCurrentDocPath = '';
    orgCurrentDocName = '';
}

function renderOrgPDFViewer(filePath, container) {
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

function renderOrgTextViewer(filePath, container) {
    fetch(filePath).then(r => r.text()).then(text => {
        container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto"><pre class="whitespace-pre-wrap font-mono text-sm leading-relaxed text-neutral-700">' + escapeOrgHtml(text) + '</pre></div>';
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12"><p class="text-red-600">Error loading file</p></div>';
    });
}

function renderOrgExcelViewer(filePath, container) {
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

function renderOrgDOCXViewer(filePath, container) {
    fetch(filePath)
        .then(r => r.arrayBuffer())
        .then(data => {
            return mammoth.convertToHtml({ arrayBuffer: data });
        })
        .then(result => {
            const html = result.value;
            const warnings = result.messages;
            container.innerHTML = '<div class="bg-white rounded-lg p-6 max-w-4xl mx-auto prose prose-sm max-w-none">' + html + '</div>';
        })
        .catch(err => {
            console.error('Error rendering DOCX:', err);
            container.innerHTML = '<div class="text-center py-12"><i class="bi bi-exclamation-circle text-4xl text-red-500 mb-3 block"></i><p class="text-red-600 mb-2">Error loading Word document</p><p class="text-sm text-neutral-500 mb-4">' + escapeOrgHtml(err.message || 'Unknown error') + '</p><a href="' + filePath + '" download class="px-4 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 inline-block font-medium">Download & Open</a></div>';
        });
}

function escapeOrgHtml(text) {
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

function printOrgDocument(filePath) {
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
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>
            <h2>Document: ${escapeOrgHtml(fileName)}</h2>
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

function printOrgCurrentDocument(filePath) {
    if (!filePath) filePath = orgCurrentDocPath;
    if (!filePath) return;
    var fileName = (orgCurrentDocName || filePath.split('/').pop());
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
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>
            <h2>Document: ${escapeOrgHtml(fileName)}</h2>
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

function downloadOrgCurrentDocument() {
    if (!orgCurrentDocPath) return;
    const a = document.createElement('a');
    a.href = orgCurrentDocPath;
    a.download = orgCurrentDocName;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

// Print accreditation documents table
document.getElementById('printAccreditationDocs').addEventListener('click', function() {
    const table = document.getElementById('orgsDocsTable');
    if (!table) return;
    
    const clone = table.cloneNode(true);
    
    // Remove the Action column and file path info from the table
    const headerCells = clone.querySelectorAll('th');
    const actionColIndex = Array.from(headerCells).findIndex(th => th.textContent.includes('Status'));
    if (actionColIndex >= 0) {
        clone.querySelectorAll('tr').forEach(tr => {
            const cells = tr.querySelectorAll('th, td');
            if (cells[actionColIndex]) {
                cells[actionColIndex].remove();
            }
        });
    }
    
    // Remove file paths from File column
    clone.querySelectorAll('tbody tr').forEach(tr => {
        const fileCells = tr.querySelectorAll('td');
        if (fileCells.length > 2) {
            // Keep only Type, Upload Date, and Status - remove the file cell with path
            const lastCell = fileCells[fileCells.length - 1];
            if (lastCell && lastCell.textContent.includes('/')) {
                lastCell.textContent = 'File Available';
            }
        }
    });
    
    const printWindow = window.open('', '_blank');
    const html = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Accreditation Documents Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h1 { color: #1b5e20; margin-bottom: 10px; }
                .info { color: #666; font-size: 12px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
                table { width: 100%; border-collapse: collapse; }
                th { background-color: #f0f0f0; padding: 10px; text-align: left; border: 1px solid #ddd; font-weight: bold; }
                td { padding: 10px; border: 1px solid #ddd; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>
            <h1>Accreditation Documents</h1>
            <div class="info">Organization: ${document.querySelector('h2')?.textContent || 'Report'}</div>
            <div class="info">Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</div>
            ${clone.outerHTML}
        </body>
        </html>
    `;
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); }, 500);
});

document.getElementById('orgDocViewerModal').addEventListener('click', function(e) {
    if (e.target === this) closeOrgDocumentViewer();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !document.getElementById('orgDocViewerModal').classList.contains('hidden')) {
        closeOrgDocumentViewer();
    }
});
</script>
