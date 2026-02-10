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
$document_types = ['Constitution and By-laws', 'Officer List', 'Activity Plan', 'Other OSAS Requirement'];

// Fetch previously uploaded documents for this organization
$stmt = $conn->prepare("SELECT doc_type, upload_date, status FROM accreditation_docs WHERE org_id = ? ORDER BY upload_date DESC");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();

require_once '../includes/org_header.php';
?>

<div class="max-w-7xl mx-auto p-8">
    <?php
    if (isset($_SESSION['org_message'])) {
        $message = $_SESSION['org_message'];
        $is_error = $_SESSION['is_error'] ?? false;
        $alert_class = $is_error ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700';
        
        echo "<div class='p-4 mb-6 border {$alert_class} rounded-xl' role='alert'>{$message}</div>";
        
        unset($_SESSION['org_message']);
        unset($_SESSION['is_error']);
    }
    ?>
    <div class="grid md:grid-cols-12 gap-6">
        <!-- Upload Form -->
        <div class="md:col-span-5">
            <div class="bg-white rounded-2xl shadow-soft mb-6">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Submit Accreditation Document</h3>
                </div>
                <div class="p-6">
                    <form action="../../backend/org_actions.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_accreditation_doc">
                        
                        <div class="mb-4">
                            <label for="doc_type" class="block text-sm font-medium text-neutral-700 mb-2">Document Type</label>
                            <select class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="doc_type" name="doc_type" required>
                                <?php foreach ($document_types as $type): ?>
                                    <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="document" class="block text-sm font-medium text-neutral-700 mb-2">Select File</label>
                            <input class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" type="file" id="document" name="document" required>
                            <small class="text-neutral-600 text-sm mt-1 block">Allowed types: PDF, DOC, DOCX. Max size: 5MB.</small>
                        </div>

                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Upload Document</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Submitted Documents List -->
        <div class="md:col-span-7">
            <div class="bg-white rounded-2xl shadow-soft">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Submission History</h3>
                </div>
                <div class="p-6">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <div class="flex items-center justify-between mb-6 gap-4">
                            <input id="submissionSearch" class="flex-1 px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search submissions..." style="max-width:360px;">
                            <select id="submissionFilter" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" style="width:220px;">
                                <option value="">All statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full" id="submissionTable">
                                <thead class="bg-neutral-800 text-white">
                                    <tr>
                                        <th class="px-6 py-4 text-left font-semibold">Document Type</th>
                                        <th class="px-6 py-4 text-left font-semibold">Upload Date</th>
                                        <th class="px-6 py-4 text-left font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    <?php while($row = $result->fetch_assoc()): ?>
                                        <tr class="hover:bg-neutral-50 transition-colors" data-type="<?php echo htmlspecialchars(strtolower($row['doc_type'])); ?>" data-submitted="<?php echo htmlspecialchars($row['upload_date']); ?>" data-status="<?php echo htmlspecialchars($row['status']); ?>">
                                            <td class="px-6 py-4 font-medium text-neutral-800"><?php echo htmlspecialchars($row['doc_type']); ?></td>
                                            <td class="px-6 py-4 text-neutral-600"><?php echo date("F j, Y, g:i a", strtotime($row['upload_date'])); ?></td>
                                            <td class="px-6 py-4"><span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-neutral-600">No documents have been submitted yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>

<script src="../../assets/js/table-utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#submissionTable', search: '#submissionSearch', filter: '#submissionFilter', columns: { titleAttr: 'data-type', dateAttr: 'data-submitted', statusAttr: 'data-status' } });
});
</script>
