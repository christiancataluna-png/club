<?php
session_start();
require_once '../../database/db.php';

// Protect the page: allow Officers, Admins, an activated President, or Vice President and ensure org association
$role = $_SESSION['role'] ?? '';
$is_president = !empty($_SESSION['is_president']);
$is_vice_president = !empty($_SESSION['is_vice_president']);
$has_authority = ($role === 'Officer' || $role === 'Admin' || $is_president || $is_vice_president);

if (!isset($_SESSION['user_id']) || (!$has_authority) || empty($_SESSION['org_id'])) {
    header("Location: dashboard.php");
    exit();
}

$org_id = $_SESSION['org_id'];
$current_user_id = $_SESSION['user_id'];
$is_president = !empty($_SESSION['is_president']);
$is_vice_president = !empty($_SESSION['is_vice_president']);

// Fetch all members of the organization
$stmt = $conn->prepare("SELECT user_id, full_name, student_id, email, position, profile_picture, is_president, is_vice_president FROM users WHERE org_id = ? ORDER BY is_president DESC, is_vice_president DESC, full_name ASC");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if there's already a vice president
$vp_check = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND is_vice_president = 1");
$vp_check->bind_param("i", $org_id);
$vp_check->execute();
$vp_result = $vp_check->get_result();
$has_vice_president = $vp_result->num_rows > 0;
$vp_check->close();

// Include the header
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

    <div class="bg-white rounded-2xl shadow-soft">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-2xl font-display font-bold text-neutral-800"><?php echo ($is_president || $is_vice_president) ? 'Manage Organization Members' : 'Organization Members'; ?></h3>
            <div class="flex gap-2">
                <?php if (!($is_president || $is_vice_president)): ?>
                    <form action="../../backend/org_actions.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to leave this organization? You will return to your regular profile.');">
                        <input type="hidden" name="action" value="leave_organization">
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-500 text-white hover:bg-red-600 font-medium transition-all duration-300">Leave Organization</button>
                    </form>
                <?php endif; ?>
                <?php if ($is_president): ?>
                    <button class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300" onclick="document.getElementById('addMemberModal').classList.remove('hidden')">+ Add New Member</button>
                <?php endif; ?>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div>
                            <div class="bg-white rounded-xl border border-neutral-200 shadow-sm hover:shadow-md transition-all duration-300 text-center p-6">
                                <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($row['profile_picture']); ?>" class="w-32 h-32 rounded-full object-cover mx-auto mb-4" alt="Profile Picture">
                                <h5 class="font-semibold text-lg text-neutral-800 mb-1"><?php echo htmlspecialchars($row['full_name']); ?></h5>
                                <p class="text-neutral-600 mb-1"><?php echo htmlspecialchars($row['position'] ?? 'Member'); ?></p>
                                <?php if ($row['is_president']): ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800 mb-4">President</span>
                                <?php elseif ($row['is_vice_president']): ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800 mb-4">Vice President</span>
                                <?php else: ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-600 mb-4">Member</span>
                                <?php endif; ?>
                                <div class="flex flex-wrap gap-2 justify-center">
                                <?php 
                                $can_manage = $is_president || ($is_vice_president && !$row['is_president']);
                                if ($can_manage && $row['user_id'] != $current_user_id): 
                                ?>
                                    <button class="px-3 py-1.5 text-sm rounded-lg bg-sksu-green-500 text-white hover:bg-sksu-green-600 transition-colors" onclick="openEditMemberModal(<?php echo $row['user_id']; ?>, '<?php echo htmlspecialchars($row['position'], ENT_QUOTES); ?>')">Edit</button>
                                    <?php if ($is_vice_president && $row['is_vice_president']): ?>
                                        <!-- VP can't remove themselves or president -->
                                    <?php elseif ($is_vice_president && $row['is_president']): ?>
                                        <!-- VP can't remove president -->
                                    <?php else: ?>
                                        <form action="../../backend/org_actions.php" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to remove this member?');">
                                            <input type="hidden" name="action" value="remove_member">
                                            <input type="hidden" name="user_id_to_remove" value="<?php echo $row['user_id']; ?>">
                                            <button type="submit" class="px-3 py-1.5 text-sm rounded-lg bg-red-500 text-white hover:bg-red-600 transition-colors">Remove</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                    <button class="px-3 py-1.5 text-sm rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 transition-colors view-profile-btn" data-userid="<?php echo $row['user_id']; ?>">View Profile</button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-3 p-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl" role="alert">
                        You appear to be the only member of this organization right now.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($is_president): ?>
    <!-- Appoint Vice President Section -->
    <div class="bg-white rounded-2xl shadow-soft mt-6">
        <div class="p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Appoint Vice President</h3>
        </div>
        <div class="p-6">
            <?php if ($has_vice_president): ?>
                <p class="text-neutral-600 mb-4">Your organization already has a Vice President. To appoint a new one, you must first remove the current Vice President.</p>
            <?php else: ?>
                <form action="../../backend/org_actions.php" method="POST">
                    <input type="hidden" name="action" value="appoint_vice_president">
                    <div class="mb-4">
                        <label for="new_vp" class="block text-sm font-medium text-neutral-700 mb-2">Select Member for Vice President</label>
                        <select class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="new_vp" name="new_vice_president_id" required>
                            <option value="">Select a member</option>
                            <?php
                            // Rewind the result set to loop through it again
                            $result->data_seek(0);
                            while($row = $result->fetch_assoc()) {
                                if ($row['user_id'] != $current_user_id && !$row['is_president'] && !$row['is_vice_president']) {
                                    echo "<option value='{$row['user_id']}'>{$row['full_name']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-purple-500 to-purple-600 text-white hover:shadow-glow font-medium transition-all duration-300">Appoint Vice President</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Appoint New President Section -->
    <div class="bg-white rounded-2xl shadow-soft mt-6">
        <div class="p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Appoint New President</h3>
        </div>
        <div class="p-6">
            <form action="../../backend/org_actions.php" method="POST">
                <input type="hidden" name="action" value="appoint_president">
                <div class="mb-4">
                    <label for="new_president" class="block text-sm font-medium text-neutral-700 mb-2">Select New President</label>
                    <select class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="new_president" name="new_president_id" required>
                        <option value="">Select a member</option>
                        <?php
                        // Rewind the result set to loop through it again
                        $result->data_seek(0);
                        while($row = $result->fetch_assoc()) {
                            if ($row['user_id'] != $current_user_id) {
                                echo "<option value='{$row['user_id']}'>{$row['full_name']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-yellow-500 to-yellow-600 text-white hover:shadow-glow font-medium transition-all duration-300" onclick="return confirm('Are you sure you want to appoint a new president? You will be demoted to a regular member.');">Appoint President</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Add Member Modal -->
<div id="addMemberModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-md w-full">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Add New Member</h3>
            <button type="button" onclick="document.getElementById('addMemberModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <form action="../../backend/org_actions.php" method="POST">
            <div class="p-6">
                <input type="hidden" name="action" value="add_member">
                <div class="mb-4">
                    <label for="student_id" class="block text-sm font-medium text-neutral-700 mb-2">Student ID of New Member</label>
                    <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="student_id" name="student_id" required>
                    <small class="text-neutral-600 text-sm mt-1 block">The student must already have an account in the system.</small>
                </div>
                <div class="mb-4">
                    <label for="position" class="block text-sm font-medium text-neutral-700 mb-2">Position</label>
                    <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="position" name="position" placeholder="e.g., Member, Secretary, Treasurer" required>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                <button type="button" onclick="document.getElementById('addMemberModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors">Close</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Add Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Member Modal -->
<div id="editMemberModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-md w-full">
        <div class="flex items-center justify-between p-6 border-b border-neutral-100">
            <h3 class="text-xl font-display font-bold text-neutral-800">Edit Member Position</h3>
            <button type="button" onclick="document.getElementById('editMemberModal').classList.add('hidden')" class="p-2 rounded-xl hover:bg-neutral-100 transition-colors">
                <i class="bi bi-x-lg text-neutral-600"></i>
            </button>
        </div>
        <form action="../../backend/org_actions.php" method="POST">
            <div class="p-6">
                <input type="hidden" name="action" value="edit_member">
                <input type="hidden" name="user_id" id="edit-user-id">
                <div class="mb-4">
                    <label for="edit-position" class="block text-sm font-medium text-neutral-700 mb-2">Position</label>
                    <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="edit-position" name="position" required>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-neutral-100">
                <button type="button" onclick="document.getElementById('editMemberModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors">Close</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditMemberModal(userId, position) {
        document.getElementById('edit-user-id').value = userId;
        document.getElementById('edit-position').value = position;
        document.getElementById('editMemberModal').classList.remove('hidden');
    }
</script>

<!-- Member Profile Modal -->
<div id="memberProfileModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-glow max-w-3xl w-full max-h-[90vh] overflow-y-auto">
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.view-profile-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var userId = this.getAttribute('data-userid');
            var modalEl = document.getElementById('memberProfileModal');
            var body = document.getElementById('memberProfileBody');
            body.innerHTML = '<div class="text-center p-8 text-neutral-600">Loading...</div>';
            fetch('user_profile.php?user_id=' + encodeURIComponent(userId) + '&ajax=1')
                .then(function (r) { return r.text(); })
                .then(function (html) { body.innerHTML = html; modalEl.classList.remove('hidden'); })
                .catch(function () { body.innerHTML = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">Failed to load profile.</div>'; modalEl.classList.remove('hidden'); });
        });
    });
});
</script>

<?php
$stmt->close();
$conn->close();
// Include the footer
require_once '../includes/footer.php';
?>
