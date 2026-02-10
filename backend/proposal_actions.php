<?php
// Logic for handling activity proposal submissions and status changes.session_start();
require_once '../database/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    if ($action === 'get_documents' && isset($_GET['proposal_id'])) {
        $proposal_id = intval($_GET['proposal_id']);

        $stmt = $conn->prepare("SELECT prop_doc_id, doc_name, file_path FROM proposal_documents WHERE proposal_id = ? ORDER BY uploaded_at DESC");
        $stmt->bind_param("i", $proposal_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $documents = [];
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        $stmt->close();

        echo json_encode(['ok' => true, 'documents' => $documents]);
        exit;
    }

    if ($action === 'get_proposal_details' && isset($_GET['proposal_id'])) {
        $proposal_id = intval($_GET['proposal_id']);

        // Fetch proposal details
        $stmt = $conn->prepare("SELECT proposal_id, activity_name, details, status, submitted_at FROM activity_proposals WHERE proposal_id = ?");
        $stmt->bind_param("i", $proposal_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $proposal = $result->fetch_assoc();
        $stmt->close();

        if (!$proposal) {
            echo json_encode(['ok' => false, 'error' => 'Proposal not found']);
            exit;
        }

        // Fetch documents for this proposal
        $stmt = $conn->prepare("SELECT prop_doc_id, doc_name, file_path FROM proposal_documents WHERE proposal_id = ? ORDER BY uploaded_at DESC");
        $stmt->bind_param("i", $proposal_id);
        $stmt->execute();
        $doc_result = $stmt->get_result();

        $documents = [];
        while ($row = $doc_result->fetch_assoc()) {
            $documents[] = $row;
        }
        $stmt->close();

        echo json_encode([
            'ok' => true, 
            'proposal' => $proposal,
            'documents' => $documents
        ]);
        exit;
    }
}

echo json_encode(['ok' => false, 'error' => 'Invalid request']);
?>