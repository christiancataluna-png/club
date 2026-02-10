<?php
// Public organization view (no login required). If ?ajax=1 returns only the inner HTML used for modal.
require_once __DIR__ . '/../database/db.php';

$org_id = isset($_GET['org_id']) ? intval($_GET['org_id']) : 0;
if ($org_id <= 0) {
    if (isset($_GET['ajax'])) { echo '<div class="p-3 text-muted">Organization not found.</div>'; exit; }
    header('Location: public_index.php'); exit;
}

$stmt = $conn->prepare("SELECT o.org_name, o.org_adviser, o.mission, o.vision, o.cover_photo, c.campus_name, o.adviser_picture FROM organizations o LEFT JOIN campuses c ON o.campus_id = c.campus_id WHERE o.org_id = ?");
$stmt->bind_param('i', $org_id);
$stmt->execute();
$stmt->bind_result($org_name, $org_adviser, $mission, $vision, $cover_photo, $campus_name, $adviser_picture);
$stmt->fetch();
$stmt->close();

// members
$members = [];
$mres = $conn->query("SELECT user_id, full_name, position, profile_picture FROM users WHERE org_id = $org_id ORDER BY is_president DESC, full_name ASC LIMIT 60");
if ($mres) { while ($r = $mres->fetch_assoc()) $members[] = $r; }

// recent proposals
$props = [];
$pres = $conn->prepare("SELECT proposal_id, activity_name, status, submitted_at FROM activity_proposals WHERE org_id = ? ORDER BY submitted_at DESC LIMIT 10");
$pres->bind_param('i', $org_id);
$pres->execute();
$prop_res = $pres->get_result();
if ($prop_res) { while ($p = $prop_res->fetch_assoc()) $props[] = $p; }
$pres->close();

$cover_url = !empty($cover_photo) ? '../uploads/cover_photos/' . htmlspecialchars($cover_photo) : '../assets/css/placeholder-cover.png';

$inner = '';
$inner .= "<div class='max-w-7xl mx-auto'>";
$inner .= "<div class='mb-6'><h3 class='text-3xl font-display font-bold text-neutral-800'>" . htmlspecialchars($org_name) . "</h3></div>";
$inner .= "<div class='grid grid-cols-1 lg:grid-cols-3 gap-6'>";
$inner .= "<div class='lg:col-span-1'>";
$inner .= "<img src='$cover_url' class='w-full rounded-2xl shadow-soft mb-6' alt='Cover'>";
$inner .= "<div class='bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6 space-y-3'>";
$inner .= "<div><span class='font-semibold text-neutral-700'>Adviser:</span> <span class='text-neutral-600'>" . htmlspecialchars($org_adviser ?: 'N/A') . "</span></div>";
$inner .= "<div><span class='font-semibold text-neutral-700'>Campus:</span> <span class='text-neutral-600'>" . htmlspecialchars($campus_name ?: 'Unassigned') . "</span></div>";
$inner .= "<div><span class='font-semibold text-neutral-700'>Members:</span> <span class='text-neutral-600'>" . count($members) . "</span></div>";
$inner .= "</div></div>";
$inner .= "<div class='lg:col-span-2 space-y-6'>";
$inner .= "<div class='bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6'><h5 class='text-xl font-display font-bold text-neutral-800 mb-4'>Mission</h5><p class='text-neutral-600'>" . nl2br(htmlspecialchars($mission ?: 'No mission provided.')) . "</p></div>";
$inner .= "<div class='bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6'><h5 class='text-xl font-display font-bold text-neutral-800 mb-4'>Vision</h5><p class='text-neutral-600'>" . nl2br(htmlspecialchars($vision ?: 'No vision provided.')) . "</p></div>";
$inner .= "<div class='bg-white/80 backdrop-blur-xl rounded-2xl shadow-soft p-6'><h5 class='text-xl font-display font-bold text-neutral-800 mb-4'>Recent Activity Proposals</h5>";
if (empty($props)) {
    $inner .= "<p class='text-neutral-500'>No recent proposals.</p>";
} else {
    $inner .= "<div class='space-y-2'>";
    foreach ($props as $p) {
        $inner .= "<div class='flex justify-between items-start p-4 bg-neutral-50 rounded-xl'><div><div class='font-semibold text-neutral-800'>" . htmlspecialchars($p['activity_name']) . "</div><div class='text-sm text-neutral-500'>" . date('F j, Y', strtotime($p['submitted_at'])) . "</div></div><span class='px-3 py-1 rounded-full bg-blue-100 text-blue-700 text-sm'>" . htmlspecialchars($p['status']) . "</span></div>";
    }
    $inner .= "</div>";
}
$inner .= "</div></div></div>";

$inner .= "<div class='mt-8'><h5 class='text-2xl font-display font-bold text-neutral-800 mb-6'>Members</h5>";
if (empty($members)) {
    $inner .= "<div class='bg-neutral-100 rounded-xl p-8 text-center text-neutral-600'>No members listed.</div>";
} else {
    $inner .= "<div class='grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6'>";
    foreach ($members as $m) {
        $pic = !empty($m['profile_picture']) ? '../uploads/profile_pictures/' . htmlspecialchars($m['profile_picture']) : '../assets/css/placeholder-profile.png';
        $inner .= "<div class='bg-white rounded-2xl shadow-soft p-4 text-center'><img src='$pic' class='w-28 h-28 rounded-full mx-auto mb-4 object-cover'><div class='font-semibold text-neutral-800'>" . htmlspecialchars($m['full_name']) . "</div><div class='text-sm text-neutral-500'>" . htmlspecialchars($m['position']) . "</div></div>";
    }
    $inner .= "</div>";
}
$inner .= "</div></div>";

if (isset($_GET['ajax'])) {
    echo $inner; exit;
}

// Full page render for non-AJAX
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($org_name); ?> - Organization</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'sksu-green': { 50: '#f0fdf4', 100: '#dcfce7', 200: '#bbf7d0', 300: '#86efac', 400: '#4ade80', 500: '#16a34a', 600: '#15803d', 700: '#166534', 800: '#14532d', 900: '#052e16' },
                        'sksu-gold': { 50: '#fefce8', 100: '#fef9c3', 200: '#fef08a', 300: '#fde047', 400: '#facc15', 500: '#eab308', 600: '#ca8a04', 700: '#a16207', 800: '#854d0e', 900: '#713f12' }
                    },
                    fontFamily: { 'display': ['Poppins', 'sans-serif'], 'sans': ['Inter', 'sans-serif'] },
                    boxShadow: { 'soft': '0 2px 8px rgba(0, 0, 0, 0.08)', 'glow': '0 0 20px rgba(22, 163, 74, 0.3)' }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-neutral-50 to-neutral-100 min-h-screen font-sans">
<nav class="bg-white/80 backdrop-blur-xl border-b border-neutral-200 sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-8 py-4">
    <div class="flex items-center justify-between">
      <a href="public_index.php" class="text-2xl font-display font-bold bg-gradient-to-r from-sksu-green-600 to-sksu-green-700 bg-clip-text text-transparent">Organization Directory</a>
      <div class="flex gap-3">
        <a href="login.php" class="px-4 py-2 rounded-xl border border-sksu-green-500 text-sksu-green-600 hover:bg-sksu-green-50 transition-colors">Login</a>
        <a href="signup.php" class="px-4 py-2 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow transition-all duration-300">Sign Up</a>
      </div>
    </div>
  </div>
</nav>

<div class="max-w-7xl mx-auto px-8 py-8">
    <?php echo $inner; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
