<?php
session_start();
require_once '../database/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? null;
if (!$action) { echo json_encode(['error' => 'No action specified']); exit(); }

function resp($arr) { echo json_encode($arr); exit(); }

switch ($action) {
    case 'submit':
        // expected POST: org_id, rater_name, student_id, campus, rating
        $org_id = intval($_POST['org_id'] ?? 0);
        $rater_name = trim($_POST['rater_name'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $campus = trim($_POST['campus'] ?? '');
        $rating = intval($_POST['rating'] ?? 0);
        if ($org_id <= 0 || $rater_name === '' || $student_id === '' || $rating < 1 || $rating > 5) resp(['error' => 'Missing or invalid fields']);

        // prevent duplicates: check unique constraints
        $chk = $conn->prepare("SELECT rating_id FROM ratings WHERE org_id = ? AND (student_id = ? OR rater_name = ?) LIMIT 1");
        $chk->bind_param('iss', $org_id, $student_id, $rater_name);
        $chk->execute();
        $cr = $chk->get_result();
        if ($cr && $cr->num_rows > 0) { $chk->close(); resp(['error' => 'You have already submitted a rating for this organization']); }
        $chk->close();

        $ins = $conn->prepare("INSERT INTO ratings (org_id, rater_name, student_id, campus, rating) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param('isssi', $org_id, $rater_name, $student_id, $campus, $rating);
        $ok = $ins->execute();
        $ins->close();
        if (!$ok) resp(['error' => 'Failed to submit rating']);
        resp(['ok' => true]);
        break;

    case 'org_summary':
        // returns distribution counts and average for an org
        $org_id = intval($_GET['org_id'] ?? $_POST['org_id'] ?? 0);
        if ($org_id <= 0) resp(['error' => 'Invalid org id']);
        $out = ['counts' => [1=>0,2=>0,3=>0,4=>0,5=>0], 'total'=>0, 'average'=>0.0];
        $q = $conn->prepare("SELECT rating, COUNT(*) AS c FROM ratings WHERE org_id = ? GROUP BY rating");
        $q->bind_param('i', $org_id);
        $q->execute();
        $r = $q->get_result();
        $total = 0; $sum = 0;
        if ($r) while ($row = $r->fetch_assoc()) { $val = intval($row['rating']); $out['counts'][$val] = intval($row['c']); $total += intval($row['c']); $sum += $val * intval($row['c']); }
        $q->close();
        $out['total'] = $total;
        $out['average'] = $total>0 ? round($sum/$total,2) : 0;
        resp(['ok'=>true,'summary'=>$out]);
        break;

    case 'leaderboard':
        // return top orgs by average rating
        $limit = intval($_GET['limit'] ?? 10);
        $q = $conn->prepare("SELECT o.org_id, o.org_name, COUNT(r.rating_id) AS cnt, AVG(r.rating) AS avg_rating FROM organizations o LEFT JOIN ratings r ON o.org_id = r.org_id GROUP BY o.org_id ORDER BY avg_rating DESC, cnt DESC LIMIT ?");
        $q->bind_param('i', $limit);
        $q->execute();
        $res = $q->get_result();
        $out = [];
        if ($res) while ($row = $res->fetch_assoc()) { $out[] = $row; }
        $q->close();
        resp(['ok'=>true,'leaderboard'=>$out]);
        break;

    default:
        resp(['error' => 'Unknown action']);
}
?>