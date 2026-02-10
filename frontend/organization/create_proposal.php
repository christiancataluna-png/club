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

require_once '../includes/org_header.php';
?>

<div class="max-w-7xl mx-auto p-8">
    <div class="flex justify-center">
        <div class="w-full max-w-4xl">
            <div class="bg-white rounded-2xl shadow-soft">
                <div class="p-6 border-b border-neutral-100">
                    <h3 class="text-2xl font-display font-bold text-neutral-800">Submit New Activity Proposal</h3>
                </div>
                <div class="p-6">
                    <form action="../../backend/org_actions.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="submit_proposal">

                        <div class="mb-6">
                            <label for="activity_name" class="block text-sm font-medium text-neutral-700 mb-2">Activity Name / Title</label>
                            <input type="text" class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="activity_name" name="activity_name" required>
                        </div>

                        <div class="mb-6">
                            <label for="details" class="block text-sm font-medium text-neutral-700 mb-2">Activity Details</label>
                            <textarea class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" id="details" name="details" rows="6" required placeholder="Describe the activity, its objectives, date, time, venue, and target participants."></textarea>
                        </div>

                        <div class="mb-6">
                            <label for="attachment" class="block text-sm font-medium text-neutral-700 mb-2">Optional Attachment</label>
                            <input class="w-full px-4 py-2.5 rounded-xl border border-neutral-200 focus:outline-none focus:ring-2 focus:ring-sksu-green-200 focus:border-transparent" type="file" id="attachment" name="attachment">
                            <small class="text-neutral-600 text-sm mt-1 block">You can attach a supporting document (e.g., budget, program). PDF, DOC, DOCX. Max 5MB.</small>
                        </div>

                        <div class="flex gap-3">
                            <a href="proposals.php" class="px-6 py-2.5 rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 transition-colors">Cancel</a>
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">Submit Proposal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>
