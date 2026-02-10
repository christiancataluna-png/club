<?php
session_start();
require_once '../database/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? null;
if (!$action) {
    echo json_encode(['error' => 'No action specified']);
    exit();
}

function resp($arr) { echo json_encode($arr); exit(); }

switch ($action) {
    case 'mark_read':
        $msg_id = intval($_POST['message_id'] ?? 0);
        if ($msg_id <= 0) resp(['error' => 'Invalid message id']);

        // Ensure user is allowed to mark this message
        $stmt = $conn->prepare("SELECT org_id, sender_user_id, recipient_user_id FROM messages WHERE message_id = ? LIMIT 1");
        $stmt->bind_param("i", $msg_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res || $res->num_rows === 0) resp(['error' => 'Message not found']);
        $m = $res->fetch_assoc();
        $stmt->close();

        // only allow if user is sender or recipient or admin
        if (!($role === 'Admin' || intval($m['sender_user_id']) === $user_id || intval($m['recipient_user_id']) === $user_id)) {
            resp(['error' => 'Permission denied']);
        }

        $u = $conn->prepare("UPDATE messages SET is_read = 1 WHERE message_id = ?");
        $u->bind_param("i", $msg_id);
        $ok = $u->execute();
        $u->close();
        resp(['ok' => (bool)$ok]);
        break;

    case 'counts':
        // Return notification counts depending on role/org
        $out = ['ok' => true, 'count' => 0];
        // If user belongs to an org, compute org notifications like header
        $org_id = $_SESSION['org_id'] ?? 0;
        if ($org_id && isset($conn)) {
            $org_id_i = intval($org_id);
            $count = 0;
            // action history count
            $ah = $conn->prepare("SELECT COUNT(*) AS c FROM action_history WHERE org_id = ?");
            $ah->bind_param("i", $org_id_i);
            $ah->execute();
            $ar = $ah->get_result();
            if ($ar) { $r = $ar->fetch_assoc(); $count += intval($r['c']); }
            $ah->close();

            // messages count (non-archived) for this org and relevant to user
            $ms = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE org_id = ? AND is_archived = 0");
            $ms->bind_param("i", $org_id_i);
            $ms->execute();
            $mr = $ms->get_result();
            if ($mr) { $rr = $mr->fetch_assoc(); $count += intval($rr['c']); }
            $ms->close();

            $out['count'] = $count;
            resp($out);
        }

        // Admin counts: combine action_history + messages addressed to admins or to this admin
        if ($role === 'Admin') {
            $count = 0;
            $arq = $conn->prepare("SELECT COUNT(*) AS c FROM action_history");
            $arq->execute();
            $arr = $arq->get_result();
            if ($arr) { $r = $arr->fetch_assoc(); $count += intval($r['c']); }
            $arq->close();

            $ms = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE is_archived = 0 AND (recipient_user_id IS NULL OR recipient_user_id = ?)");
            $ms->bind_param("i", $user_id);
            $ms->execute();
            $mr = $ms->get_result();
            if ($mr) { $rr = $mr->fetch_assoc(); $count += intval($rr['c']); }
            $ms->close();

            $out['count'] = $count;
            resp($out);
        }

        resp(['ok' => true, 'count' => 0]);
        break;

    case 'list':
        // Return combined recent action_history and messages for the current user/org
        $items = [];
        if (!empty($_SESSION['org_id'])) {
            $org_id_for_notif = intval($_SESSION['org_id']);
            // action history
            $notif_stmt = @$conn->prepare("SELECT ah.history_id AS id, ah.action, ah.details, ah.action_date, u.full_name, 'action' AS type FROM action_history ah LEFT JOIN users u ON ah.user_id = u.user_id WHERE ah.org_id = ? ORDER BY ah.action_date DESC LIMIT 100");
            if ($notif_stmt) {
                $notif_stmt->bind_param("i", $org_id_for_notif);
                $notif_stmt->execute();
                $res = $notif_stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) { $items[] = $row; }
                }
                $notif_stmt->close();
            }

            // messages
            $msg_stmt = @$conn->prepare("SELECT m.message_id AS id, m.org_id, m.sender_user_id, m.recipient_user_id, m.subject AS action, m.content AS details, m.created_at AS action_date, u.full_name, 'message' AS type FROM messages m LEFT JOIN users u ON m.sender_user_id = u.user_id WHERE m.org_id = ? AND m.is_archived = 0 ORDER BY m.created_at DESC LIMIT 200");
            if ($msg_stmt) {
                $msg_stmt->bind_param("i", $org_id_for_notif);
                $msg_stmt->execute();
                $mres = $msg_stmt->get_result();
                if ($mres) {
                    while ($mr = $mres->fetch_assoc()) { $items[] = $mr; }
                }
                $msg_stmt->close();
            }
        }
        // Admin: global
        if ($role === 'Admin') {
            $a_stmt = $conn->prepare("SELECT ah.history_id AS id, ah.action, ah.details, ah.action_date, u.full_name, 'action' AS type FROM action_history ah LEFT JOIN users u ON ah.user_id = u.user_id ORDER BY ah.action_date DESC LIMIT 200");
            if ($a_stmt) {
                $a_stmt->execute();
                $ar = $a_stmt->get_result();
                while ($r = $ar->fetch_assoc()) { $items[] = $r; }
                $a_stmt->close();
            }
            $m_stmt = $conn->prepare("SELECT m.message_id AS id, m.org_id, m.sender_user_id, m.recipient_user_id, m.subject AS action, m.content AS details, m.created_at AS action_date, u.full_name, 'message' AS type FROM messages m LEFT JOIN users u ON m.sender_user_id = u.user_id WHERE m.is_archived = 0 AND (m.recipient_user_id IS NULL OR m.recipient_user_id = ?) ORDER BY m.created_at DESC LIMIT 200");
            if ($m_stmt) {
                $m_stmt->bind_param("i", $user_id);
                $m_stmt->execute();
                $mr = $m_stmt->get_result();
                while ($r = $mr->fetch_assoc()) { $items[] = $r; }
                $m_stmt->close();
            }
        }

        // sort by action_date desc
        usort($items, function($a,$b){ return strtotime($b['action_date']) - strtotime($a['action_date']); });
        resp(['ok' => true, 'items' => $items]);
        break;

    case 'send_to_org':
        // Send a message from current user to the president(s) of another organization
        $target_org = intval($_POST['target_org_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($target_org <= 0 || $content === '') resp(['error' => 'Missing fields']);

        // find president(s) of target_org (users table uses is_president flag)
        $ps = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND is_president = 1");
        $ps->bind_param("i", $target_org);
        $ps->execute();
        $pr = $ps->get_result();
        $recipients = [];
        if ($pr) {
            while ($row = $pr->fetch_assoc()) { $recipients[] = intval($row['user_id']); }
        }
        $ps->close();

        // If no president flagged, fall back to officers in the org
        if (empty($recipients)) {
            $fs = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND role = 'Officer'");
            $fs->bind_param("i", $target_org);
            $fs->execute();
            $fr = $fs->get_result();
            if ($fr) {
                while ($row = $fr->fetch_assoc()) { $recipients[] = intval($row['user_id']); }
            }
            $fs->close();
        }

        if (empty($recipients)) resp(['error' => 'No recipients (president or officers) found for that organization']);

        $ok_any = false;
        foreach ($recipients as $rid) {
            $stmt = $conn->prepare("INSERT INTO messages (org_id, sender_user_id, recipient_user_id, subject, content) VALUES (?, ?, ?, ?, ?)");
            $sender_org = intval($_SESSION['org_id'] ?? 0);
            $stmt->bind_param("iiiss", $target_org, $user_id, $rid, $subject, $content);
            $ok = $stmt->execute();
            if ($ok) $ok_any = true;
            $stmt->close();
        }

        // log action
        $log = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
        $act = 'Message Sent to Organization';
        $det = substr($content, 0, 200);
        $oo = intval($_SESSION['org_id'] ?? 0);
        $log->bind_param("iiss", $oo, $user_id, $act, $det);
        $log->execute();
        $log->close();

        resp(['ok' => $ok_any]);
        break;

    case 'reply':
        $org_id = intval($_POST['org_id'] ?? 0);
        $recipient = intval($_POST['recipient_user_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($org_id <= 0 || $recipient <= 0 || $content === '') resp(['error' => 'Missing fields']);

        // verify org membership or admin
        if ($role !== 'Admin') {
            // president/officer must belong to the org
            $q = $conn->prepare("SELECT org_id FROM users WHERE user_id = ? LIMIT 1");
            $q->bind_param("i", $user_id);
            $q->execute();
            $qr = $q->get_result();
            $own = $qr->fetch_assoc();
            $q->close();
            if (!$own || intval($own['org_id']) !== $org_id) resp(['error' => 'You do not belong to this organization']);
        }

        $stmt = $conn->prepare("INSERT INTO messages (org_id, sender_user_id, recipient_user_id, subject, content) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $org_id, $user_id, $recipient, $subject, $content);
        $ok = $stmt->execute();
        $new_id = $conn->insert_id;
        $stmt->close();

        // log action in action_history
        $log = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
        $act = 'Message Sent';
        $det = substr($content, 0, 200);
        $log->bind_param("iiss", $org_id, $user_id, $act, $det);
        $log->execute();
        $log->close();

        resp(['ok' => (bool)$ok, 'message_id' => $new_id]);
        break;

    case 'reply_message':
        // Reply to a specific message
        $msg_id = intval($_POST['message_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');
        
        if ($msg_id <= 0 || $content === '') resp(['error' => 'Missing fields']);
        
        // Get the original message to find sender and org
        $orig = $conn->prepare("SELECT sender_user_id, org_id FROM messages WHERE message_id = ?");
        $orig->bind_param("i", $msg_id);
        $orig->execute();
        $orig_res = $orig->get_result();
        if (!$orig_res || $orig_res->num_rows === 0) resp(['error' => 'Message not found']);
        $orig_row = $orig_res->fetch_assoc();
        $orig->close();
        
        $sender_of_original = intval($orig_row['sender_user_id']);
        $org_id = intval($orig_row['org_id']);
        
        // Create reply message
        $stmt = $conn->prepare("INSERT INTO messages (org_id, sender_user_id, recipient_user_id, subject, content) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $org_id, $user_id, $sender_of_original, $subject, $content);
        $ok = $stmt->execute();
        $stmt->close();
        
        // Log action
        $log = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
        $act = 'Message Sent';
        $det = substr($content, 0, 200);
        $log->bind_param("iiss", $org_id, $user_id, $act, $det);
        $log->execute();
        $log->close();
        
        resp(['ok' => (bool)$ok]);
        break;

    default:
        resp(['error' => 'Unknown action']);
}

?>
