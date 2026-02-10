<?php
session_start();
require_once '../../database/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['org_id'])) {
    header("Location: ../login.php");
    exit();
}

$org_id = $_SESSION['org_id'];

// Include header after redirects to avoid headers already sent
require_once '../includes/org_header.php';

// Fetch action history for the organization
$stmt = $conn->prepare("
    SELECT h.action, h.details, h.action_date, u.full_name 
    FROM action_history h
    JOIN users u ON h.user_id = u.user_id
    WHERE h.org_id = ? 
    ORDER BY h.action_date DESC
");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="max-w-7xl mx-auto p-8">
    <div class="bg-white rounded-2xl shadow-soft">
        <div class="p-6 border-b border-neutral-100">
            <h3 class="text-2xl font-display font-bold text-neutral-800">Action History</h3>
        </div>
        <div class="p-6">
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="flex items-center justify-between mb-6 gap-4">
                    <input id="orgHistorySearch" class="flex-1 px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" placeholder="Search actions..." style="max-width:360px;">
                    <select id="orgHistorySort" class="px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200" style="width:220px;">
                        <option value="submitted_desc">Newest</option>
                        <option value="submitted_asc">Oldest</option>
                        <option value="title_asc">Action A→Z</option>
                        <option value="title_desc">Action Z→A</option>
                    </select>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full" id="orgActionHistoryTable">
                        <thead class="bg-neutral-800 text-white">
                            <tr>
                                <th class="px-6 py-4 text-left font-semibold">Action</th>
                                <th class="px-6 py-4 text-left font-semibold">Details</th>
                                <th class="px-6 py-4 text-left font-semibold">Performed By</th>
                                <th class="px-6 py-4 text-left font-semibold">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-neutral-50 transition-colors" data-action="<?php echo htmlspecialchars(strtolower($row['action'])); ?>" data-submitted="<?php echo htmlspecialchars($row['action_date']); ?>" data-user="<?php echo htmlspecialchars(strtolower($row['full_name'])); ?>">
                                    <td class="px-6 py-4 font-medium text-neutral-800"><?php echo htmlspecialchars($row['action']); ?></td>
                                    <td class="px-6 py-4 text-neutral-600"><?php echo htmlspecialchars($row['details']); ?></td>
                                    <td class="px-6 py-4 text-neutral-700"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td class="px-6 py-4 text-neutral-600"><?php echo date("F j, Y, g:i a", strtotime($row['action_date'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl" role="alert">
                    No actions have been recorded for this organization yet.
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

<script src="../../assets/js/table-utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    TableUtils.init({ table: '#orgActionHistoryTable', search: '#orgHistorySearch', sort: '#orgHistorySort', columns: { titleAttr: 'data-action', dateAttr: 'data-submitted', statusAttr: 'data-user' } });
});
</script>
