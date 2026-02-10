<?php
session_start();

// Protect the page: allow Officers, Admins, or an activated President
$role = $_SESSION['role'] ?? '';
$is_president = !empty($_SESSION['is_president']);
if (!isset($_SESSION['user_id']) || !($role === 'Officer' || $role === 'Admin' || $is_president)) {
    header("Location: ../login.php");
    exit();
}

// Check if user already belongs to an organization
if (!empty($_SESSION['org_id'])) {
    // If they do, redirect them to their main dashboard
    header("Location: dashboard.php");
    exit();
}


require_once '../../database/db.php';
// Fetch campuses for selection
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name ASC");

// Include the header
require_once '../includes/org_header.php';
?>

<div class="max-w-7xl mx-auto p-8">
    <div class="flex justify-center">
        <div class="w-full max-w-3xl">
            <div class="bg-white rounded-2xl shadow-soft">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-2xl font-display font-bold text-neutral-800">Create a New Organization</h3>
                </div>
                <div class="p-6">
                    <p class="text-neutral-600 mb-6">You are not yet part of an organization. Register your organization here to get started. <strong>You must submit an accreditation document for admin review before your organization can be fully approved.</strong></p>
                    <hr class="mb-6 border-neutral-200">
                    <form action="../../backend/org_actions.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="create_organization">

                        <div class="mb-6">
                            <label for="org_name" class="block text-sm font-medium text-neutral-700 mb-2">Organization Name</label>
                            <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="org_name" name="org_name" required>
                        </div>
                        <div class="mb-6">
                            <label for="org_adviser" class="block text-sm font-medium text-neutral-700 mb-2">Organization Adviser</label>
                            <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="org_adviser" name="org_adviser" required>
                        </div>
                        <div class="mb-6">
                            <label for="mission" class="block text-sm font-medium text-neutral-700 mb-2">Mission</label>
                            <textarea class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="mission" name="mission" rows="3"></textarea>
                        </div>
                        <div class="mb-6">
                            <label for="campus_id" class="block text-sm font-medium text-neutral-700 mb-2">Campus</label>
                            <select class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="campus_id" name="campus_id">
                                <option value="">Select campus (optional)</option>
                                <?php if ($campuses): while($c = $campuses->fetch_assoc()): ?>
                                    <option value="<?php echo $c['campus_id']; ?>"><?php echo htmlspecialchars($c['campus_name']); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div class="mb-6">
                            <label for="vision" class="block text-sm font-medium text-neutral-700 mb-2">Vision</label>
                            <textarea class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="vision" name="vision" rows="3"></textarea>
                        </div>

                        <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                            <label for="accreditation_doc" class="block text-sm font-medium text-neutral-700 mb-2"><strong>Accreditation Document (Required)</strong></label>
                            <p class="text-neutral-600 text-sm mb-3">Submit an accreditation document (e.g., Constitution and By-laws, Activity Plan, etc.) for admin review.</p>
                            <input type="file" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="accreditation_doc" name="accreditation_doc" required accept=".pdf,.doc,.docx">
                            <small class="text-neutral-600 text-sm mt-1 block">Allowed types: PDF, DOC, DOCX. Max size: 5MB.</small>
                        </div>

                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Create Organization</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include the footer
require_once '../includes/footer.php';
?>
