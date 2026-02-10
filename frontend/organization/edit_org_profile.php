<?php
session_start();
require_once '../includes/org_header.php';
require_once '../../database/db.php';

$is_president = !empty($_SESSION['is_president']);
$is_vice_president = !empty($_SESSION['is_vice_president']);

if (!isset($_SESSION['user_id']) || !isset($_SESSION['org_id']) || (!$is_president && !$is_vice_president)) {
    header("Location: org_profile.php");
    exit();
}

$org_id = $_SESSION['org_id'];

$stmt = $conn->prepare("SELECT org_name, org_adviser, mission, vision, campus_id, cover_photo FROM organizations WHERE org_id = ?");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$stmt->bind_result($org_name, $org_adviser, $mission, $vision, $campus_id, $cover_photo);
$stmt->fetch();
$stmt->close();

// Fetch campuses list
$campus_res = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name ASC");
?>

<div class="max-w-7xl mx-auto p-8">
    <div class="bg-white rounded-2xl shadow-soft max-w-4xl mx-auto">
        <div class="p-6 border-b border-neutral-100">
            <h3 class="text-2xl font-display font-bold text-neutral-800">Edit Organization Profile</h3>
        </div>
        <div class="p-6">
            <form action="../../backend/org_actions.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_organization">
                <div class="mb-6">
                    <label for="org_name" class="block text-sm font-medium text-neutral-700 mb-2">Organization Name</label>
                    <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="org_name" name="org_name" value="<?php echo htmlspecialchars($org_name); ?>" required>
                </div>
                <div class="mb-6">
                    <label for="org_adviser" class="block text-sm font-medium text-neutral-700 mb-2">Organization Adviser</label>
                    <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="org_adviser" name="org_adviser" value="<?php echo htmlspecialchars($org_adviser); ?>" required>
                </div>
                <div class="mb-6">
                    <label for="adviser_picture" class="block text-sm font-medium text-neutral-700 mb-2">Adviser Profile Picture</label>
                    <input type="file" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="adviser_picture" name="adviser_picture" accept="image/*">
                    <div class="text-neutral-600 text-sm mt-1">Only the organization president can update this.</div>
                </div>
                <div class="mb-6">
                    <label for="mission" class="block text-sm font-medium text-neutral-700 mb-2">Mission</label>
                    <textarea class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="mission" name="mission" rows="3"><?php echo htmlspecialchars($mission); ?></textarea>
                </div>
                <div class="mb-6">
                    <label for="vision" class="block text-sm font-medium text-neutral-700 mb-2">Vision</label>
                    <textarea class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="vision" name="vision" rows="3"><?php echo htmlspecialchars($vision); ?></textarea>
                </div>
                <div class="mb-6">
                    <label for="campus_id" class="block text-sm font-medium text-neutral-700 mb-2">Campus</label>
                    <select class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="campus_id" name="campus_id">
                        <option value="">Select campus (optional)</option>
                        <?php if ($campus_res): while($row = $campus_res->fetch_assoc()): ?>
                            <option value="<?php echo $row['campus_id']; ?>" <?php echo (isset($campus_id) && $campus_id == $row['campus_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($row['campus_name']); ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="mb-6">
                    <label for="cover_photo" class="block text-sm font-medium text-neutral-700 mb-2">Cover Photo</label>
                    <input type="file" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="cover_photo" name="cover_photo">
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Save Changes</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
