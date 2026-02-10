<?php
session_start();

// Protect the page: check if user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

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
            <a href="manage_orgs.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-neutral-700 hover:bg-neutral-100 hover:text-sksu-green-600 transition-all duration-300">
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
                <a href="add_admin.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white shadow-soft-lg transition-all duration-300">
                    <i class="bi bi-person-plus text-lg"></i>
                    <span class="font-medium">Add Admin</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <div class="flex justify-center items-center min-h-full">
            <div class="w-full max-w-2xl">
                <div class="mb-8 text-center">
                    <h1 class="text-3xl font-display font-bold text-neutral-800 mb-1">Create New OSAS Admin Account</h1>
                    <p class="text-neutral-600">Add a new administrator to the system.</p>
                </div>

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
                        <h3 class="font-display font-bold text-lg text-neutral-800">Admin Account Details</h3>
                    </div>
                    <div class="p-6">
                        <form action="../../backend/admin_actions.php" method="POST" class="space-y-5">
                            <input type="hidden" name="action" value="create_admin">

                            <div>
                                <label for="full_name" class="block text-sm font-semibold text-neutral-700 mb-2">Full Name</label>
                                <input type="text" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="full_name" name="full_name" required>
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-semibold text-neutral-700 mb-2">Email Address</label>
                                <input type="email" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="email" name="email" required>
                            </div>
                            <div>
                                <label for="password" class="block text-sm font-semibold text-neutral-700 mb-2">Password</label>
                                <input type="password" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="password" name="password" required>
                            </div>
                            <div class="pt-2">
                                <button type="submit" class="w-full px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                                    <i class="bi bi-person-plus-fill me-2"></i>Create Admin Account
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include the footer
require_once '../includes/footer.php';
?>
