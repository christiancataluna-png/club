<?php
session_start();
require_once '../../database/db.php';

// Allow Officers, Admins, or an activated President and ensure org association
$role = $_SESSION['role'] ?? '';
$is_president = !empty($_SESSION['is_president']);
if (!isset($_SESSION['user_id']) || (!($role === 'Officer' || $role === 'Admin' || $is_president)) || empty($_SESSION['org_id'])) {
    header("Location: dashboard.php");
    exit();
}

$org_id = $_SESSION['org_id'];

// Fetch all proposals for this organization
$stmt = $conn->prepare("SELECT proposal_id, activity_name, submitted_at, status, details FROM activity_proposals WHERE org_id = ? ORDER BY submitted_at DESC");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();

require_once '../includes/org_header.php';
?>

<div class="max-w-7xl mx-auto p-8">

    <?php
    // To be used later for feedback messages
    if (isset($_SESSION['proposal_message'])) {
        $message = $_SESSION['proposal_message'];
        $is_error = $_SESSION['is_error'] ?? false;
        $alert_class = $is_error ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700';
        echo "<div class='p-4 mb-6 border {$alert_class} rounded-xl' role='alert'>{$message}</div>";
        unset($_SESSION['proposal_message']);
        unset($_SESSION['is_error']);
    }
    ?>

    <div class="bg-white rounded-2xl shadow-soft">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-2xl font-display font-bold text-neutral-800">Activity Proposals</h3>
            <a href="create_proposal.php" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">+ Submit New Proposal</a>
        </div>
        <div class="p-6">
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="flex items-center justify-between mb-6 gap-4">
                    <div class="flex-1" style="min-width:300px;">
                        <input id="proposalSearch" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search proposals...">
                    </div>
                    <div class="flex items-center gap-3">
                        <select id="proposalStatusFilter" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200">
                            <option value="">All statuses</option>
                            <option value="Draft">Draft</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                        <div class="text-neutral-700">Sort:</div>
                        <select id="proposalSort" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200">
                            <option value="submitted_desc">Newest</option>
                            <option value="submitted_asc">Oldest</option>
                            <option value="title_asc">Title A→Z</option>
                            <option value="title_desc">Title Z→A</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full table-searchable" id="proposalsTable">
                        <thead class="bg-neutral-800 text-white">
                            <tr>
                                <th class="px-6 py-4 text-left font-semibold" data-sort="title">Activity Title</th>
                                <th class="px-6 py-4 text-left font-semibold" data-sort="submitted">Submitted On</th>
                                <th class="px-6 py-4 text-left font-semibold" data-sort="status">Status</th>
                                <th class="px-6 py-4 text-left font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            <?php while($row = $result->fetch_assoc()): ?>
                                <?php
                                    // Fetch any attached documents for this proposal
                                    $docs_html = '';
                                    $pstmt = $conn->prepare("SELECT doc_name, file_path FROM proposal_documents WHERE proposal_id = ? ORDER BY uploaded_at DESC");
                                    $pstmt->bind_param("i", $row['proposal_id']);
                                    $pstmt->execute();
                                    $pres = $pstmt->get_result();
                                    if ($pres && $pres->num_rows > 0) {
                                        while ($d = $pres->fetch_assoc()) {
                                            $safePath = htmlspecialchars($d['file_path']);
                                            $docs_html .= '<div><a href="../../uploads/proposal_docs/' . basename($safePath) . '" target="_blank" class="text-sksu-green-600 hover:underline">' . htmlspecialchars($d['doc_name']) . '</a></div>';
                                        }
                                    }
                                    $pstmt->close();
                                ?>
                                <tr class="hover:bg-neutral-50 transition-colors" data-title="<?php echo htmlspecialchars(strtolower($row['activity_name'])); ?>" data-status="<?php echo htmlspecialchars($row['status']); ?>" data-submitted="<?php echo htmlspecialchars($row['submitted_at']); ?>">
                                    <td class="px-6 py-4 font-medium text-neutral-800"><?php echo htmlspecialchars($row['activity_name']); ?></td>
                                    <td class="px-6 py-4 text-neutral-600"><?php echo date("F j, Y", strtotime($row['submitted_at'])); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?php echo htmlspecialchars($row['status']); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <button class="px-4 py-2 rounded-lg bg-sksu-green-500 text-white hover:bg-sksu-green-600 transition-colors text-sm view-proposal-btn" data-proposal-id="<?php echo $row['proposal_id']; ?>">View Details</button>
                                        <div class="hidden proposal-detail-content" id="proposal-detail-<?php echo $row['proposal_id']; ?>">
                                            <h5 class="text-xl font-display font-bold text-neutral-800 mb-2"><?php echo htmlspecialchars($row['activity_name']); ?></h5>
                                            <div class="text-neutral-500 text-sm mb-4">Submitted: <?php echo date("F j, Y, g:i a", strtotime($row['submitted_at'])); ?></div>
                                            <div class="mb-3"><strong class="text-neutral-800">Status:</strong> <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?php echo htmlspecialchars($row['status']); ?></span></div>
                                            <div class="mb-4"><strong class="text-neutral-800">Details:</strong><div class="mt-2 text-neutral-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($row['details'])); ?></div></div>
                                            <?php if (!empty($docs_html)): ?>
                                                <div><strong class="text-neutral-800">Attachments:</strong><?php echo $docs_html; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl" role="alert">
                    You have not submitted any activity proposals yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>

<!-- Proposal Details Modal -->
<div id="proposalDetailModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Proposal Details</h3>
            <button type="button" onclick="document.getElementById('proposalDetailModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <div class="p-6" id="proposalDetailBody">
            <div class="text-center p-8 text-neutral-600">Loading...</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('proposalSearch');
    const statusFilter = document.getElementById('proposalStatusFilter');
    const sortSelect = document.getElementById('proposalSort');
    const table = document.getElementById('proposalsTable');
    const tbody = table.querySelector('tbody');

    function applyFilters() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const status = (statusFilter.value || '').trim();
        Array.from(tbody.querySelectorAll('tr')).forEach(function (tr) {
            const title = tr.getAttribute('data-title') || '';
            const st = tr.getAttribute('data-status') || '';
            const matchQ = q === '' || title.indexOf(q) !== -1;
            const matchStatus = status === '' || st === status;
            tr.style.display = (matchQ && matchStatus) ? '' : 'none';
        });
    }

    function sortRows(mode) {
        const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.style.display !== 'none');
        let compare;
        if (mode === 'submitted_desc') {
            compare = (a,b) => new Date(b.getAttribute('data-submitted')) - new Date(a.getAttribute('data-submitted'));
        } else if (mode === 'submitted_asc') {
            compare = (a,b) => new Date(a.getAttribute('data-submitted')) - new Date(b.getAttribute('data-submitted'));
        } else if (mode === 'title_asc') {
            compare = (a,b) => a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'));
        } else if (mode === 'title_desc') {
            compare = (a,b) => b.getAttribute('data-title').localeCompare(a.getAttribute('data-title'));
        }
        if (!compare) return;
        rows.sort(compare);
        rows.forEach(r => tbody.appendChild(r));
    }

    if (searchInput) searchInput.addEventListener('input', function () { applyFilters(); });
    if (statusFilter) statusFilter.addEventListener('change', function () { applyFilters(); });
    if (sortSelect) sortSelect.addEventListener('change', function () { sortRows(this.value); });

    // View details
    document.querySelectorAll('.view-proposal-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const pid = this.getAttribute('data-proposal-id');
            const modalEl = document.getElementById('proposalDetailModal');
            const body = document.getElementById('proposalDetailBody');
            const hidden = document.getElementById('proposal-detail-' + pid);
            if (hidden) {
                body.innerHTML = hidden.innerHTML;
            } else {
                body.innerHTML = '<div class="p-4 bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-xl">Details not available.</div>';
            }
            modalEl.classList.remove('hidden');
        });
    });

    // initial sort
    sortRows(sortSelect.value || 'submitted_desc');
});
</script>
