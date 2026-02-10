<?php
session_start();
require_once '../database/db.php';

// Security check: Ensure only admins can access this script's functions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    // Using a generic error message to avoid revealing script details
    die("Error: You do not have permission to perform this action.");
}

// A simple function to redirect with a message
function redirect_admin($url, $message, $is_error = false) {
    $_SESSION['admin_message'] = $message;
    $_SESSION['is_error'] = $is_error;
    header("Location: $url");
    exit();
}

// Log action into action_history
function log_action_admin($conn, $org_id, $user_id, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("iiss", $org_id, $user_id, $action, $details);
        $stmt->execute();
        $stmt->close();
    }
}

// Check if an action is set
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    $action = $_POST['action'];

    switch ($action) {
        case 'create_admin':
            $full_name = trim($_POST['full_name']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];

            // 1. Validate inputs
            if (empty($full_name) || empty($email) || empty($password)) {
                redirect_admin('../frontend/admin/add_admin.php', 'All fields are required.', true);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                redirect_admin('../frontend/admin/add_admin.php', 'Invalid email format.', true);
            }

            // 2. Check if email already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $stmt->close();
                redirect_admin('../frontend/admin/add_admin.php', 'An account with this email already exists.', true);
            }
            $stmt->close();

            // 3. Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // For admins, we can use a part of their email as a temporary unique student_id
            $username_part = explode('@', $email)[0];
            $admin_pseudo_id = 'admin_' . $username_part . '_' . time();


            // 4. Insert the new admin user
            $stmt = $conn->prepare("INSERT INTO users (full_name, student_id, email, password_hash, role) VALUES (?, ?, ?, ?, 'Admin')");
            $stmt->bind_param("ssss", $full_name, $admin_pseudo_id, $email, $password_hash);
            
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/add_admin.php', 'Admin account created successfully!');
            } else {
                redirect_admin('../frontend/admin/add_admin.php', 'An unexpected error occurred.', true);
            }
            
            $stmt->close();
            $conn->close();
            break;
        
        case 'approve_org':
            $org_id = $_POST['org_id'];
            $stmt = $conn->prepare("UPDATE organizations SET accreditation_status = 'Approved' WHERE org_id = ?");
            $stmt->bind_param("i", $org_id);
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/manage_orgs.php', 'Organization approved successfully!');
            } else {
                redirect_admin('../frontend/admin/manage_orgs.php', 'An error occurred.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'reject_org':
            $org_id = $_POST['org_id'];
            $stmt = $conn->prepare("UPDATE organizations SET accreditation_status = 'Rejected' WHERE org_id = ?");
            $stmt->bind_param("i", $org_id);
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/manage_orgs.php', 'Organization rejected successfully!');
            } else {
                redirect_admin('../frontend/admin/manage_orgs.php', 'An error occurred.', true);
            }
            $stmt->close();
            $conn->close();
            break;
            
        case 'review_proposal':
            if (!isset($_POST['proposal_id']) || !isset($_POST['review_status'])) {
                redirect_admin('../frontend/admin/view_proposals.php', 'Invalid data submitted.', true);
            }

            $proposal_id = $_POST['proposal_id'];
            $new_status = $_POST['review_status'];
            $valid_statuses = ['Approved', 'Rejected'];

            if (!in_array($new_status, $valid_statuses)) {
                redirect_admin("../frontend/admin/review_proposal.php?id=$proposal_id", 'Invalid review action.', true);
            }

            $stmt = $conn->prepare("UPDATE activity_proposals SET status = ? WHERE proposal_id = ?");
            $stmt->bind_param("si", $new_status, $proposal_id);

            if ($stmt->execute()) {
                // Log the proposal review action (find org_id for this proposal)
                $org_q = $conn->prepare("SELECT org_id FROM activity_proposals WHERE proposal_id = ?");
                if ($org_q) {
                    $org_q->bind_param("i", $proposal_id);
                    $org_q->execute();
                    $org_q->bind_result($proposal_org_id);
                    $org_q->fetch();
                    $org_q->close();
                    log_action_admin($conn, $proposal_org_id, $_SESSION['user_id'], 'Proposal Reviewed', "Proposal ID $proposal_id set to $new_status");
                }
                redirect_admin("../frontend/admin/review_proposal.php?id=$proposal_id", "Proposal status updated to '{$new_status}'.");
            } else {
                redirect_admin("../frontend/admin/review_proposal.php?id=$proposal_id", 'An error occurred while updating the proposal status.', true);
            }
            
            $stmt->close();
            $conn->close();
            break;
        
        case 'review_document':
            if (!isset($_POST['doc_id']) || !isset($_POST['review_status']) || !isset($_POST['org_id'])) {
                redirect_admin('../frontend/admin/manage_orgs.php', 'Invalid data submitted.', true);
            }

            $doc_id = $_POST['doc_id'];
            $org_id = $_POST['org_id']; // For the redirect
            $new_status = $_POST['review_status'];
            $valid_statuses = ['Approved', 'Rejected'];

            if (!in_array($new_status, $valid_statuses)) {
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", 'Invalid review action.', true);
            }

            $stmt = $conn->prepare("UPDATE accreditation_docs SET status = ? WHERE doc_id = ?");
            $stmt->bind_param("si", $new_status, $doc_id);

            if ($stmt->execute()) {
                log_action_admin($conn, $org_id, $_SESSION['user_id'], 'Document Reviewed', "Document ID $doc_id set to $new_status");
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", "Document status updated to '{$new_status}'.");
            } else {
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", 'An error occurred while updating the document status.', true);
            }
            
            $stmt->close();
            $conn->close();
            break;

        case 'update_org_status':
            if (!isset($_POST['org_id']) || !isset($_POST['accreditation_status'])) {
                redirect_admin('../frontend/admin/manage_orgs.php', 'Invalid data submitted.', true);
            }

            $org_id = $_POST['org_id'];
            $new_status = $_POST['accreditation_status'];
            $valid_statuses = ['Pending', 'Approved', 'Rejected', 'Not Accredited'];

            // Validate the status
            if (!in_array($new_status, $valid_statuses)) {
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", 'Invalid status selected.', true);
            }

            $stmt = $conn->prepare("UPDATE organizations SET accreditation_status = ? WHERE org_id = ?");
            $stmt->bind_param("si", $new_status, $org_id);

            if ($stmt->execute()) {
                log_action_admin($conn, $org_id, $_SESSION['user_id'], 'Organization Accreditation Status Updated', "Status changed to $new_status");
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", 'Organization status updated successfully!');
            } else {
                redirect_admin("../frontend/admin/view_org.php?id=$org_id", 'An error occurred while updating the status.', true);
            }
            
            $stmt->close();
            $conn->close();
            break;

        case 'create_campus':
            $name = trim($_POST['campus_name'] ?? '');
            if ($name === '') {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Campus name cannot be empty.', true);
            }
            $stmt = $conn->prepare("INSERT INTO campuses (campus_name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Campus created successfully!');
            } else {
                redirect_admin('../frontend/admin/manage_campuses.php', 'An error occurred while creating campus.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'update_campus':
            $id = intval($_POST['campus_id'] ?? 0);
            $name = trim($_POST['campus_name'] ?? '');
            if ($id <= 0 || $name === '') {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Invalid campus data.', true);
            }
            $stmt = $conn->prepare("UPDATE campuses SET campus_name = ? WHERE campus_id = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Campus updated successfully!');
            } else {
                redirect_admin('../frontend/admin/manage_campuses.php', 'An error occurred while updating campus.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'delete_campus':
            $id = intval($_POST['campus_id'] ?? 0);
            if ($id <= 0) {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Invalid campus id.', true);
            }
            // Unset campus_id from organizations referencing this campus first
            $stmt = $conn->prepare("UPDATE organizations SET campus_id = NULL WHERE campus_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM campuses WHERE campus_id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                redirect_admin('../frontend/admin/manage_campuses.php', 'Campus deleted successfully!');
            } else {
                redirect_admin('../frontend/admin/manage_campuses.php', 'An error occurred while deleting campus.', true);
            }
            $stmt->close();
            $conn->close();
            break;
        case 'send_message':
            // Admin sending a message to a specific org's president or to an admin-specified user
            $org_id = isset($_POST['org_id']) ? intval($_POST['org_id']) : 0;
            $recipient = isset($_POST['recipient_user_id']) && is_numeric($_POST['recipient_user_id']) ? intval($_POST['recipient_user_id']) : null;
            $subject = trim($_POST['subject'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if ($org_id <= 0 || $content === '') {
                redirect_admin('../frontend/admin/dashboard.php', 'Organization and message content are required.', true);
            }

            // If no recipient specified, attempt to use current president of the org
            if (!$recipient) {
                $q = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND is_president = 1 LIMIT 1");
                $q->bind_param("i", $org_id);
                $q->execute();
                $q->bind_result($pres_id);
                if ($q->fetch()) {
                    $recipient = $pres_id;
                }
                $q->close();
            }

            // Insert message (recipient may be NULL meaning broadcast to admins; commonly we set recipient to the president)
            $stmt = $conn->prepare("INSERT INTO messages (org_id, sender_user_id, recipient_user_id, subject, content) VALUES (?, ?, ?, ?, ?)");
            $sender = $_SESSION['user_id'];
            $stmt->bind_param("iiiss", $org_id, $sender, $recipient, $subject, $content);
            if ($stmt->execute()) {
                log_action_admin($conn, $org_id, $_SESSION['user_id'], 'Message Sent', "Admin sent message to org $org_id");
                redirect_admin('../frontend/admin/dashboard.php', 'Message sent successfully!');
            } else {
                redirect_admin('../frontend/admin/dashboard.php', 'Failed to send message.', true);
            }
            $stmt->close();
            $conn->close();
            break;
        
        // Other admin actions like 'approve_org' or 'reject_proposal' would go here
        default:
            redirect_admin('../frontend/admin/dashboard.php', 'Invalid action specified.', true);
            break;
    }
} else {
    // Deny direct GET access
    header("Location: ../frontend/admin/dashboard.php");
    exit();
}
?>
