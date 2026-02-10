<?php
session_start();
require_once '../includes/org_header.php'; 
require_once '../../database/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $conn->prepare("SELECT full_name, student_id, email, profile_picture FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $student_id, $email, $profile_picture);
$stmt->fetch();
$stmt->close();
?>

<div class="max-w-7xl mx-auto p-8">
    <h2 class="text-3xl font-display font-bold text-neutral-800 mb-6">My Profile</h2>
    
    <!-- Display Messages -->
    <?php if(isset($_SESSION['message'])): ?>
        <?php 
            $msg_type = $_SESSION['message_type'];
            $alert_class = $msg_type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : ($msg_type === 'danger' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-blue-50 border-blue-200 text-blue-700');
        ?>
        <div class="p-4 mb-6 border <?php echo $alert_class; ?> rounded-xl">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
            ?>
        </div>
    <?php endif; ?>

    <div class="grid md:grid-cols-12 gap-6">
        <!-- Profile Picture Column -->
        <div class="md:col-span-4 text-center">
            <div class="bg-white rounded-2xl shadow-soft p-6">
                <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="w-40 h-40 rounded-full object-cover mx-auto mb-4">
                <h4 class="text-xl font-display font-bold text-neutral-800 mb-2"><?php echo htmlspecialchars($full_name); ?></h4>
                <p class="text-neutral-600"><?php echo htmlspecialchars($email); ?></p>
            </div>
        </div>

        <!-- Profile Details Column -->
        <div class="md:col-span-8">
            <div class="bg-white rounded-2xl shadow-soft mb-6">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Edit Profile</h3>
                </div>
                <div class="p-6">
                    <form action="../../backend/user_actions.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-6">
                            <label for="full_name" class="block text-sm font-medium text-neutral-700 mb-2">Full Name</label>
                            <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>
                        </div>
                        <div class="mb-6">
                            <label for="student_id" class="block text-sm font-medium text-neutral-700 mb-2">Student ID</label>
                            <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 bg-neutral-50 cursor-not-allowed" id="student_id" name="student_id" value="<?php echo htmlspecialchars($student_id); ?>" readonly>
                        </div>
                        <div class="mb-6">
                            <label for="email" class="block text-sm font-medium text-neutral-700 mb-2">Email</label>
                            <input type="email" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 bg-neutral-50 cursor-not-allowed" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
                        </div>
                        <div class="mb-6">
                            <label for="profile_picture" class="block text-sm font-medium text-neutral-700 mb-2">Profile Picture</label>
                            <input type="file" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="profile_picture" name="profile_picture">
                        </div>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Update Profile</button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-soft">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-xl font-display font-bold text-neutral-800">Change Password</h3>
                </div>
                <div class="p-6">
                    <form action="../../backend/user_actions.php" method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-6">
                            <label for="current_password" class="block text-sm font-medium text-neutral-700 mb-2">Current Password</label>
                            <input type="password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-6">
                            <label for="new_password" class="block text-sm font-medium text-neutral-700 mb-2">New Password</label>
                            <input type="password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-6">
                            <label for="confirm_password" class="block text-sm font-medium text-neutral-700 mb-2">Confirm New Password</label>
                            <input type="password" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-red-600 text-white hover:shadow-glow font-medium transition-all duration-300">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>