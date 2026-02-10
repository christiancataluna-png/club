<?php
session_start();
require_once '../database/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

$action = $_POST['action'] ?? $_GET['action'] ?? null;
if (!$action) { echo json_encode(['error' => 'No action specified']); exit(); }

function resp($arr) { echo json_encode($arr); exit(); }

switch ($action) {
    case 'create':
        // Only Admins can create announcements
        if ($role !== 'Admin') resp(['error' => 'Permission denied']);

        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $target = $_POST['target'] ?? 'public';
        $target_org_id = intval($_POST['target_org_id'] ?? 0) ?: null;
        $expires_at = trim($_POST['expires_at'] ?? '') ?: null;
        $is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        if ($title === '' || $body === '') resp(['error' => 'Missing title or body']);

        // If targeting a specific org, validate the org id exists
        if ($target === 'org') {
            if (empty($target_org_id) || $target_org_id <= 0) resp(['error' => 'Missing target organization id']);
            $oq = $conn->prepare("SELECT org_id FROM organizations WHERE org_id = ? LIMIT 1");
            $oq->bind_param('i', $target_org_id);
            $oq->execute();
            $or = $oq->get_result();
            if (!$or || $or->num_rows === 0) { $oq->close(); resp(['error' => 'Target organization not found']); }
            $oq->close();
        }

        // Insert announcement. Use different SQL when target_org_id is not provided so we don't insert 0 into FK column.
        if (!empty($target_org_id) && $target_org_id > 0) {
            $stmt = $conn->prepare("INSERT INTO announcements (title, body, target, target_org_id, created_by, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiisi", $title, $body, $target, $target_org_id, $user_id, $expires_at, $is_active);
        } else {
            $stmt = $conn->prepare("INSERT INTO announcements (title, body, target, created_by, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisi", $title, $body, $target, $user_id, $expires_at, $is_active);
        }

        $ok = $stmt->execute();
        $new_id = $conn->insert_id;
        $stmt->close();

        // Log to action_history only for org-targeted announcements (action_history.org_id is NOT NULL/fk)
        if ($target === 'org' && !empty($target_org_id) && $target_org_id > 0) {
            $log = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
            $action_text = 'Announcement Created';
            $details = substr($body, 0, 200);
            $org_for_log = intval($target_org_id);
            $log->bind_param("iiss", $org_for_log, $user_id, $action_text, $details);
            $log->execute();
            $log->close();
        }

        resp(['ok' => (bool)$ok, 'announcement_id' => $new_id]);
        break;

    case 'deactivate':
        if ($role !== 'Admin') resp(['error' => 'Permission denied']);
        $aid = intval($_POST['announcement_id'] ?? 0);
        if ($aid <= 0) resp(['error' => 'Invalid id']);
        $u = $conn->prepare("UPDATE announcements SET is_active = 0 WHERE announcement_id = ?");
        $u->bind_param("i", $aid);
        $ok = $u->execute();
        $u->close();
        resp(['ok' => (bool)$ok]);
        break;

    case 'list':
        // list announcements. public requests should supply target=public or provide org_id to get org+public
        $out = [];
        $org_id = intval($_GET['org_id'] ?? $_POST['org_id'] ?? ($_SESSION['org_id'] ?? 0));

        // Base query: active announcements not expired
        $now = date('Y-m-d H:i:s');
        if ($org_id && $org_id > 0) {
            $q = $conn->prepare("SELECT announcement_id, title, body, target, target_org_id, created_by, created_at, expires_at FROM announcements WHERE is_active = 1 AND ( (target='public') OR (target='org' AND target_org_id = ?) ) AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC");
            $q->bind_param("is", $org_id, $now);
        } else {
            $q = $conn->prepare("SELECT announcement_id, title, body, target, target_org_id, created_by, created_at, expires_at FROM announcements WHERE is_active = 1 AND target = 'public' AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC");
            $q->bind_param("s", $now);
        }
        $q->execute();
        $res = $q->get_result();
        if ($res) while ($r = $res->fetch_assoc()) $out[] = $r;
        $q->close();
        resp(['ok' => true, 'announcements' => $out]);
        break;

    default:
        resp(['error' => 'Unknown action']);
}

?>
