<?php
session_start();
require_once '../database/db.php';

// Security check: Allow Officers, Admins, or an activated President
$role = $_SESSION['role'] ?? '';
$is_president = !empty($_SESSION['is_president']);
if (!isset($_SESSION['user_id']) || !($role === 'Officer' || $role === 'Admin' || $is_president)) {
    die("Error: You do not have permission to perform this action.");
}

function log_action($conn, $org_id, $user_id, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO action_history (org_id, user_id, action, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $org_id, $user_id, $action, $details);
    $stmt->execute();
    $stmt->close();
}

// A simple function to redirect with a message
function redirect_org($url, $message, $is_error = false) {
    $_SESSION['org_message'] = $message;
    $_SESSION['is_error'] = $is_error;
    header("Location: $url");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];

    switch ($action) {
        case 'create_organization':
            // Check if user is already in an org
            if (!empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'You already belong to an organization.', true);
            }

            // Validate accreditation document upload
            if (!isset($_FILES['accreditation_doc']) || $_FILES['accreditation_doc']['error'] !== UPLOAD_ERR_OK) {
                redirect_org('../frontend/organization/create_org.php', 'Accreditation document is required. Please upload a file.', true);
            }

            $org_name = trim($_POST['org_name']);
            $org_adviser = trim($_POST['org_adviser']);
            $mission = trim($_POST['mission']);
            $vision = trim($_POST['vision']);
            $campus_id = !empty($_POST['campus_id']) ? intval($_POST['campus_id']) : null;
            $user_id = $_SESSION['user_id'];

            if (empty($org_name) || empty($org_adviser)) {
                redirect_org('../frontend/organization/create_org.php', 'Organization Name and Adviser are required.', true);
            }

            // Check for duplicate organization name
            $stmt = $conn->prepare("SELECT org_id FROM organizations WHERE org_name = ?");
            $stmt->bind_param("s", $org_name);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $stmt->close();
                redirect_org('../frontend/organization/create_org.php', 'An organization with this name already exists.', true);
            }
            $stmt->close();

            // --- File Validation ---
            $file = $_FILES['accreditation_doc'];
            $max_size = 5 * 1024 * 1024; // 5MB
            if ($file['size'] > $max_size) {
                redirect_org('../frontend/organization/create_org.php', 'Error: Accreditation file size exceeds the 5MB limit.', true);
            }

            $allowed_types = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];
            if (!in_array($file['type'], $allowed_types)) {
                redirect_org('../frontend/organization/create_org.php', 'Error: Invalid accreditation file type. Only PDF, DOC, and DOCX are allowed.', true);
            }

            // --- Prepare upload directory (server path) ---
            $upload_dir = __DIR__ . '/../uploads/accreditation_docs/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    redirect_org('../frontend/organization/create_org.php', 'Server error: cannot create upload directory.', true);
                }
            }

            // --- Build a sanitized filename ---
            $original_name = basename($file['name']);
            $ext = pathinfo($original_name, PATHINFO_EXTENSION);
            $ext = strtolower($ext);

            // Get uploader name
            $uploader_name = 'user' . ($_SESSION['user_id'] ?? '');
            $u_stmt = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
            if ($u_stmt) {
                $u_stmt->bind_param("i", $_SESSION['user_id']);
                $u_stmt->execute();
                $u_stmt->bind_result($full_name_u);
                if ($u_stmt->fetch()) {
                    $uploader_name = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '_', substr($full_name_u, 0, 30)));
                }
                $u_stmt->close();
            }

            $timestamp = date('Ymd_His');
            $new_filename = "org_reg_{$uploader_name}_{$timestamp}" . ($ext ? '.' . $ext : '');
            $target_path = $upload_dir . $new_filename;

            // Start a transaction
            $conn->begin_transaction();

            try {
                // Insert into organizations table with accreditation_status = 'Pending'
                $accreditation_status = 'Pending';
                $stmt1 = $conn->prepare("INSERT INTO organizations (org_name, org_adviser, mission, vision, campus_id, accreditation_status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt1->bind_param("sssssi", $org_name, $org_adviser, $mission, $vision, $campus_id, $accreditation_status);
                $stmt1->execute();
                $new_org_id = $conn->insert_id; // Get the new org ID
                $stmt1->close();

                // Update users table
                $stmt2 = $conn->prepare("UPDATE users SET org_id = ? WHERE user_id = ?");
                $stmt2->bind_param("ii", $new_org_id, $user_id);
                $stmt2->execute();
                $stmt2->close();

                // Move the uploaded accreditation file
                if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                    throw new Exception('Error moving uploaded accreditation file to target path.');
                }
                @chmod($target_path, 0644);

                // Insert into accreditation_docs table
                $db_path = 'uploads/accreditation_docs/' . $new_filename;
                $doc_type = 'Organization Registration Document';
                $stmt3 = $conn->prepare("INSERT INTO accreditation_docs (org_id, doc_type, file_path, status) VALUES (?, ?, ?, 'Pending')");
                $stmt3->bind_param("iss", $new_org_id, $doc_type, $db_path);
                $stmt3->execute();
                $stmt3->close();

                // Log action
                log_action($conn, $new_org_id, $user_id, 'Organization Created', 'Organization registered with pending accreditation document for admin review.');
                
                // If all good, commit the transaction
                $conn->commit();

                // Update session and redirect
                $_SESSION['org_id'] = $new_org_id;
                redirect_org('../frontend/organization/dashboard.php', 'Organization created successfully! Your accreditation is pending admin review. Please wait for approval.');

            } catch (Exception $e) {
                $conn->rollback();
                // Clean up the uploaded file if it was moved
                if (file_exists($target_path)) {
                    @unlink($target_path);
                }
                redirect_org('../frontend/organization/create_org.php', 'An error occurred during creation: ' . $e->getMessage(), true);
            }
            
            $conn->close();
            break;

        case 'update_profile':
            if (empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'You are not associated with an organization.', true);
            }

            $org_adviser = trim($_POST['org_adviser']);
            $mission = trim($_POST['mission']);
            $vision = trim($_POST['vision']);
            $campus_id = !empty($_POST['campus_id']) ? intval($_POST['campus_id']) : null;
            $org_id = $_SESSION['org_id'];

            if (empty($org_adviser)) {
                redirect_org('../frontend/organization/profile.php', 'Organization Adviser cannot be empty.', true);
            }

            $stmt = $conn->prepare("UPDATE organizations SET org_adviser = ?, mission = ?, vision = ?, campus_id = ? WHERE org_id = ?");
            $stmt->bind_param("sssii", $org_adviser, $mission, $vision, $campus_id, $org_id);

            if ($stmt->execute()) {
                redirect_org('../frontend/organization/profile.php', 'Profile updated successfully!');
            } else {
                redirect_org('../frontend/organization/profile.php', 'An error occurred while updating the profile.', true);
            }

            $stmt->close();
            $conn->close();
            break;

        case 'upload_accreditation_doc':
            if (empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'You must create an organization first.', true);
            }
            if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                redirect_org('../frontend/organization/accreditation.php', 'File upload error. Please try again.', true);
            }

            $org_id = $_SESSION['org_id'];
            $doc_type = trim($_POST['doc_type']);
            $file = $_FILES['document'];

            // --- File Validation ---
            $max_size = 5 * 1024 * 1024; // 5MB
            if ($file['size'] > $max_size) {
                redirect_org('../frontend/organization/accreditation.php', 'Error: File size exceeds the 5MB limit.', true);
            }

            $allowed_types = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];
            if (!in_array($file['type'], $allowed_types)) {
                redirect_org('../frontend/organization/accreditation.php', 'Error: Invalid file type. Only PDF, DOC, and DOCX are allowed.', true);
            }

            // --- Prepare upload directory (server path) ---
            $upload_dir = __DIR__ . '/../uploads/accreditation_docs/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    redirect_org('../frontend/organization/accreditation.php', 'Server error: cannot create upload directory.', true);
                }
            }

            // --- Build a sanitized filename: org{orgid}_{doctype}_{uploader}_{timestamp}.{ext} ---
            $original_name = basename($file['name']);
            $ext = pathinfo($original_name, PATHINFO_EXTENSION);
            $ext = strtolower($ext);
            $doc_type_safe = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '_', substr($doc_type, 0, 30)));

            // Get uploader name
            $uploader_name = 'user' . ($_SESSION['user_id'] ?? '');
            $u_stmt = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
            if ($u_stmt) {
                $u_stmt->bind_param("i", $_SESSION['user_id']);
                $u_stmt->execute();
                $u_stmt->bind_result($full_name_u);
                if ($u_stmt->fetch()) {
                    $uploader_name = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '_', substr($full_name_u, 0, 30)));
                }
                $u_stmt->close();
            }

            $timestamp = date('Ymd_His');
            $new_filename = "org{$org_id}_{$doc_type_safe}_{$uploader_name}_{$timestamp}" . ($ext ? '.' . $ext : '');
            $target_path = $upload_dir . $new_filename;

            // Move the uploaded file
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                // set file permissions
                @chmod($target_path, 0644);

                // --- Insert into Database (store relative path for web access) ---
                $db_path = 'uploads/accreditation_docs/' . $new_filename; // Path to store in DB (relative to project root)
                $stmt = $conn->prepare("INSERT INTO accreditation_docs (org_id, doc_type, file_path) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $org_id, $doc_type, $db_path);

                if ($stmt->execute()) {
                    // Log action
                    log_action($conn, $org_id, $_SESSION['user_id'], 'Accreditation Uploaded', "Uploaded $doc_type_safe as $new_filename");
                    redirect_org('../frontend/organization/accreditation.php', 'Document uploaded successfully!');
                } else {
                    // If DB insert fails, try to delete the uploaded file
                    @unlink($target_path);
                    redirect_org('../frontend/organization/accreditation.php', 'Database error after file upload.', true);
                }
                $stmt->close();
            } else {
                // Provide more context to help debugging
                $err = error_get_last();
                $msg = 'Error moving uploaded file to target path.';
                if ($err && isset($err['message'])) $msg .= ' ' . $err['message'];
                redirect_org('../frontend/organization/accreditation.php', $msg, true);
            }

            $conn->close();
            break;

        case 'add_member':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/members.php', 'You do not have permission to add members.', true);
            }
            if (empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'Error: You must belong to an organization to add members.', true);
            }
            if (!isset($_POST['student_id'], $_POST['position']) || empty($_POST['student_id']) || empty($_POST['position'])) {
                redirect_org('../frontend/organization/members.php', 'Error: Student ID and Position are required.', true);
            }

            $student_id = trim($_POST['student_id']);
            $position = trim($_POST['position']);
            $org_id = $_SESSION['org_id'];

            // Find the user and check if they are available to be added
            $stmt = $conn->prepare("SELECT user_id, org_id FROM users WHERE student_id = ?");
            $stmt->bind_param("s", $student_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 0) {
                redirect_org('../frontend/organization/members.php', 'Error: No user found with that Student ID.', true);
            }

            $user_to_add = $result->fetch_assoc();
            if ($user_to_add['org_id'] !== null) {
                redirect_org('../frontend/organization/members.php', 'Error: This user already belongs to an organization.', true);
            }
            
            // Add the user to the organization
            $update_stmt = $conn->prepare("UPDATE users SET org_id = ?, position = ? WHERE user_id = ?");
            $update_stmt->bind_param("isi", $org_id, $position, $user_to_add['user_id']);
            
            if ($update_stmt->execute()) {
                log_action($conn, $org_id, $_SESSION['user_id'], 'Member Added', "Added user with ID: {$user_to_add['user_id']} as $position");
                redirect_org('../frontend/organization/members.php', 'Member added successfully!');
            } else {
                redirect_org('../frontend/organization/members.php', 'An error occurred while adding the member.', true);
            }
            $stmt->close();
            $update_stmt->close();
            $conn->close();
            break;

        case 'edit_organization':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/org_profile.php', 'You do not have permission to edit the organization profile.', true);
            }

            $org_name = trim($_POST['org_name']);
            $org_adviser = trim($_POST['org_adviser']);
            $mission = trim($_POST['mission']);
            $vision = trim($_POST['vision']);
            $campus_id = !empty($_POST['campus_id']) ? intval($_POST['campus_id']) : null;

            // Handle optional adviser picture upload
            $adviser_file_name = null;
            if (isset($_FILES['adviser_picture']) && $_FILES['adviser_picture']['error'] === UPLOAD_ERR_OK) {
                $afile = $_FILES['adviser_picture'];
                $ext = pathinfo($afile['name'], PATHINFO_EXTENSION);
                $safe = preg_replace('/[^a-zA-Z0-9._-]/', '', substr($afile['name'], 0, 100));
                $adviser_file_name = 'adviser_' . $_SESSION['org_id'] . '_' . uniqid() . ($ext ? '.' . strtolower($ext) : '');
                $adviser_dir = __DIR__ . '/../uploads/adviser_pictures/';
                if (!is_dir($adviser_dir)) mkdir($adviser_dir, 0755, true);
                $adviser_target = $adviser_dir . $adviser_file_name;
                if (!move_uploaded_file($afile['tmp_name'], $adviser_target)) {
                    redirect_org('../frontend/organization/edit_org_profile.php', 'Failed to upload adviser picture.', true);
                }
                @chmod($adviser_target, 0644);
            }

            // Handle optional cover photo upload
            $cover_file_name = null;
            if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['cover_photo'];
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $cover_file_name = 'cover_' . $_SESSION['org_id'] . '_' . uniqid() . ($ext ? '.' . strtolower($ext) : '');
                $target_dir = __DIR__ . '/../uploads/cover_photos/';
                if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
                $target_file = $target_dir . $cover_file_name;

                if (!move_uploaded_file($file['tmp_name'], $target_file)) {
                    redirect_org('../frontend/organization/edit_org_profile.php', 'Failed to upload cover photo.', true);
                }
                @chmod($target_file, 0644);
            }

            // Build UPDATE statement dynamically to include uploaded filenames
            $org_id_sess = $_SESSION['org_id'];
            if ($cover_file_name !== null && $adviser_file_name !== null) {
                $stmt = $conn->prepare("UPDATE organizations SET org_name = ?, org_adviser = ?, mission = ?, vision = ?, campus_id = ?, cover_photo = ?, adviser_picture = ? WHERE org_id = ?");
                $stmt->bind_param("ssssissi", $org_name, $org_adviser, $mission, $vision, $campus_id, $cover_file_name, $adviser_file_name, $org_id_sess);
            } elseif ($cover_file_name !== null) {
                $stmt = $conn->prepare("UPDATE organizations SET org_name = ?, org_adviser = ?, mission = ?, vision = ?, campus_id = ?, cover_photo = ? WHERE org_id = ?");
                $stmt->bind_param("ssssisi", $org_name, $org_adviser, $mission, $vision, $campus_id, $cover_file_name, $org_id_sess);
            } elseif ($adviser_file_name !== null) {
                $stmt = $conn->prepare("UPDATE organizations SET org_name = ?, org_adviser = ?, mission = ?, vision = ?, campus_id = ?, adviser_picture = ? WHERE org_id = ?");
                $stmt->bind_param("ssssisi", $org_name, $org_adviser, $mission, $vision, $campus_id, $adviser_file_name, $org_id_sess);
            } else {
                $stmt = $conn->prepare("UPDATE organizations SET org_name = ?, org_adviser = ?, mission = ?, vision = ?, campus_id = ? WHERE org_id = ?");
                $stmt->bind_param("ssssii", $org_name, $org_adviser, $mission, $vision, $campus_id, $org_id_sess);
            }

            if ($stmt->execute()) {
                redirect_org('../frontend/organization/org_profile.php', 'Organization profile updated successfully!');
            } else {
                redirect_org('../frontend/organization/edit_org_profile.php', 'An error occurred.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'appoint_president':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/members.php', 'You do not have permission to appoint a new president.', true);
            }
            $new_president_id = $_POST['new_president_id'];
            // Demote current president (archive messages associated with them)
            $current_president_id = $_SESSION['user_id'];
            $stmt = $conn->prepare("UPDATE users SET is_president = 0, position = 'Member' WHERE user_id = ?");
            $stmt->bind_param("i", $current_president_id);
            $stmt->execute();
            $stmt->close();
            log_action($conn, $_SESSION['org_id'], $current_president_id, 'President Demoted', "User with ID: {$current_president_id} was demoted from president.");

            // Archive messages where the demoted user was sender or recipient (keeps history in DB)
            $arch = $conn->prepare("UPDATE messages SET is_archived = 1 WHERE org_id = ? AND (sender_user_id = ? OR recipient_user_id = ?)");
            if ($arch) {
                $arch->bind_param("iii", $_SESSION['org_id'], $current_president_id, $current_president_id);
                $arch->execute();
                $arch->close();
            }

            // Promote new president
            $stmt = $conn->prepare("UPDATE users SET is_president = 1, position = 'President' WHERE user_id = ?");
            $stmt->bind_param("i", $new_president_id);
            $stmt->execute();
            $stmt->close();
            log_action($conn, $_SESSION['org_id'], $current_president_id, 'President Appointed', "User with ID: $new_president_id was appointed as the new president.");

            redirect_org('../frontend/organization/members.php', 'New president appointed successfully!');
            $conn->close();
            break;

        case 'send_message':
            // Presidents and Vice Presidents can send messages to admins (recipient_user_id optional)
            $is_vp = !empty($_SESSION['is_vice_president']);
            if (!$_SESSION['is_president'] && !$is_vp) {
                redirect_org('../frontend/organization/members.php', 'You do not have permission to send messages.', true);
            }
            $org_id = $_SESSION['org_id'] ?? null;
            if (!$org_id) redirect_org('../frontend/organization/dashboard.php', 'You are not associated with an organization.', true);

            $subject = trim($_POST['subject'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $recipient = isset($_POST['recipient_user_id']) && is_numeric($_POST['recipient_user_id']) ? intval($_POST['recipient_user_id']) : null;

            if ($content === '') {
                redirect_org('../frontend/organization/dashboard.php', 'Message content cannot be empty.', true);
            }

            $stmt = $conn->prepare("INSERT INTO messages (org_id, sender_user_id, recipient_user_id, subject, content) VALUES (?, ?, ?, ?, ?)");
            $sender = $_SESSION['user_id'];
            $stmt->bind_param("iiiss", $org_id, $sender, $recipient, $subject, $content);
            if ($stmt->execute()) {
                log_action($conn, $org_id, $sender, 'Message Sent', "Message sent to admin.");
                redirect_org('../frontend/organization/dashboard.php', 'Message sent successfully!');
            } else {
                redirect_org('../frontend/organization/dashboard.php', 'Failed to send message.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'activate_presidency':
            // Check if a president already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE org_id = ? AND is_president = 1");
            $stmt->bind_param("i", $_SESSION['org_id']);
            $stmt->execute();
            $stmt->store_result();
            $has_president = $stmt->num_rows > 0;
            $stmt->close();

            if (!$has_president) {
                $stmt = $conn->prepare("UPDATE users SET is_president = 1, position = 'President' WHERE user_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                if ($stmt->execute()) {
                    log_action($conn, $_SESSION['org_id'], $_SESSION['user_id'], 'President Activated', "User with ID: {$_SESSION['user_id']} became president.");
                    redirect_org('../frontend/organization/dashboard.php', 'You are now the president of the organization!');
                } else {
                    redirect_org('../frontend/organization/dashboard.php', 'An error occurred.', true);
                }
                $stmt->close();
            } else {
                redirect_org('../frontend/organization/dashboard.php', 'A president already exists for this organization.', true);
            }
            $conn->close();
            break;

        case 'edit_member':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/members.php', 'You do not have permission to edit members.', true);
            }
            $user_id_to_edit = $_POST['user_id'];
            $new_position = $_POST['position'];

            $stmt = $conn->prepare("UPDATE users SET position = ? WHERE user_id = ? AND org_id = ?");
            $stmt->bind_param("sii", $new_position, $user_id_to_edit, $_SESSION['org_id']);
            if ($stmt->execute()) {
                log_action($conn, $_SESSION['org_id'], $_SESSION['user_id'], 'Member Edited', "Edited user with ID: $user_id_to_edit, new position: $new_position");
                redirect_org('../frontend/organization/members.php', 'Member updated successfully!');
            } else {
                redirect_org('../frontend/organization/members.php', 'An error occurred.', true);
            }
            $stmt->close();

            $conn->close();
            break;

        case 'remove_member':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/members.php', 'You do not have permission to remove members.', true);
            }
            if (empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'Error: You must belong to an organization to remove members.', true);
            }
            if (!isset($_POST['user_id_to_remove'])) {
                redirect_org('../frontend/organization/members.php', 'Error: Invalid request.', true);
            }

            $user_id_to_remove = $_POST['user_id_to_remove'];
            
            // Prevent an officer from removing themselves
            if ($user_id_to_remove == $_SESSION['user_id']) {
                redirect_org('../frontend/organization/members.php', 'Error: You cannot remove yourself from the organization.', true);
            }

            // Set the user's org_id and position to NULL
            $stmt = $conn->prepare("UPDATE users SET org_id = NULL, position = NULL, is_president = 0 WHERE user_id = ? AND org_id = ?");
            $stmt->bind_param("ii", $user_id_to_remove, $_SESSION['org_id']);

            if ($stmt->execute()) {
                log_action($conn, $_SESSION['org_id'], $_SESSION['user_id'], 'Member Removed', "Removed user with ID: $user_id_to_remove");
                redirect_org('../frontend/organization/members.php', 'Member removed successfully.');
            } else {
                redirect_org('../frontend/organization/members.php', 'An error occurred while removing the member.', true);
            }
            $stmt->close();
            $conn->close();
            break;

        case 'submit_proposal':
            if (empty($_SESSION['org_id'])) {
                redirect_org('../frontend/organization/dashboard.php', 'Error: You must belong to an organization to submit a proposal.', true);
            }
            if (!isset($_POST['activity_name'], $_POST['details']) || empty($_POST['activity_name']) || empty($_POST['details'])) {
                redirect_org('../frontend/organization/create_proposal.php', 'Error: Activity Name and Details are required.', true);
            }

            $org_id = $_SESSION['org_id'];
            $activity_name = trim($_POST['activity_name']);
            $details = trim($_POST['details']);

            $conn->begin_transaction();

            try {
                // Insert the proposal text data
                $stmt1 = $conn->prepare("INSERT INTO activity_proposals (org_id, activity_name, details, status) VALUES (?, ?, ?, 'Pending')");
                $stmt1->bind_param("iss", $org_id, $activity_name, $details);
                $stmt1->execute();
                $new_proposal_id = $conn->insert_id;
                $stmt1->close();

                // Check for and handle optional file upload
                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['attachment'];

                    // Validation
                    $max_size = 5 * 1024 * 1024; // 5MB
                    if ($file['size'] > $max_size) throw new Exception('File size exceeds the 5MB limit.');

                    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    if (!in_array($file['type'], $allowed_types)) throw new Exception('Invalid file type. Only PDF, DOC, and DOCX are allowed.');

                    // Prepare upload directory (server path)
                    $upload_dir = __DIR__ . '/../uploads/proposal_docs/';
                    if (!is_dir($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            throw new Exception('Server error: cannot create proposal upload directory.');
                        }
                    }

                    // Build sanitized filename
                    $original_name = basename($file['name']);
                    $ext = pathinfo($original_name, PATHINFO_EXTENSION);
                    $ext = strtolower($ext);
                    $safe_original = preg_replace('/[^a-zA-Z0-9._-]/', '', substr($original_name, 0, 100));
                    $timestamp = date('Ymd_His');
                    $new_filename = "prop{$new_proposal_id}_{$timestamp}_{$safe_original}" . ($ext ? '.' . $ext : '');
                    $target_path = $upload_dir . $new_filename;

                    if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                        $err = error_get_last();
                        $msg = 'Failed to move uploaded file.' . ($err['message'] ?? '');
                        throw new Exception($msg);
                    }
                    @chmod($target_path, 0644);

                    // Insert file record into proposal_documents (store relative path)
                    $db_path = 'uploads/proposal_docs/' . $new_filename;
                    $stmt2 = $conn->prepare("INSERT INTO proposal_documents (proposal_id, doc_name, file_path) VALUES (?, ?, ?)");
                    $stmt2->bind_param("iss", $new_proposal_id, $original_name, $db_path);
                    $stmt2->execute();
                    $stmt2->close();

                    // Log action
                    log_action($conn, $org_id, $_SESSION['user_id'], 'Proposal Attachment Uploaded', "Uploaded proposal attachment: $new_filename");
                }

                $conn->commit();
                $_SESSION['proposal_message'] = 'Proposal submitted successfully for review!';
                header("Location: ../frontend/organization/proposals.php");
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['proposal_message'] = 'An error occurred: ' . $e->getMessage();
                $_SESSION['is_error'] = true;
                header("Location: ../frontend/organization/create_proposal.php");
                exit();
            }

            $conn->close();
            break;

        case 'appoint_vice_president':
            if (!$_SESSION['is_president']) {
                redirect_org('../frontend/organization/members.php', 'Only the president can appoint a vice president.', true);
            }
            
            $new_vp_id = intval($_POST['new_vice_president_id']);
            $org_id = $_SESSION['org_id'];
            
            // Check if member exists in this org
            $check = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND org_id = ?");
            $check->bind_param("ii", $new_vp_id, $org_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $check->close();
                redirect_org('../frontend/organization/members.php', 'Invalid member selected.', true);
            }
            $check->close();
            
            // Remove existing vice president if any
            $remove_vp = $conn->prepare("UPDATE users SET is_vice_president = 0 WHERE org_id = ? AND is_vice_president = 1");
            $remove_vp->bind_param("i", $org_id);
            $remove_vp->execute();
            $remove_vp->close();
            
            // Appoint new vice president
            $stmt = $conn->prepare("UPDATE users SET is_vice_president = 1 WHERE user_id = ?");
            $stmt->bind_param("i", $new_vp_id);
            $stmt->execute();
            $stmt->close();
            
            log_action($conn, $org_id, $_SESSION['user_id'], 'Vice President Appointed', "User with ID: $new_vp_id was appointed as Vice President.");
            redirect_org('../frontend/organization/members.php', 'Vice President appointed successfully!');
            $conn->close();
            break;

        case 'leave_organization':
            $user_id = $_SESSION['user_id'];
            $org_id = $_SESSION['org_id'];
            
            if (empty($org_id)) {
                redirect_org('../frontend/organization/dashboard.php', 'You are not part of an organization.', true);
            }
            
            // Check if user is president
            if (!empty($_SESSION['is_president'])) {
                redirect_org('../frontend/organization/members.php', 'President cannot leave organization. Please appoint a new president first.', true);
            }
            
            // Remove user from organization
            $stmt = $conn->prepare("UPDATE users SET org_id = NULL, is_vice_president = 0, is_president = 0 WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            log_action($conn, $org_id, $user_id, 'Member Left', "User with ID: $user_id left the organization.");
            
            // Update session
            unset($_SESSION['org_id']);
            unset($_SESSION['is_president']);
            unset($_SESSION['is_vice_president']);
            
            $_SESSION['message'] = 'You have successfully left the organization.';
            header("Location: ../frontend/public_index.php");
            exit();
            break;

        // Future actions like 'update_profile' will go here
        default:
            redirect_org('../frontend/organization/dashboard.php', 'Invalid action specified.', true);
            break;
    }
} else {
    if (isset($_GET['action']) && $_GET['action'] === 'get_accreditation_docs') {
        // user must be logged in to an org to view other orgs' docs
        if (empty($_SESSION['org_id'])) {
             header("HTTP/1.1 403 Forbidden");
             echo json_encode(['ok' => false, 'error' => 'Permission denied.']);
             exit;
        }
        if (!isset($_GET['org_id'])) {
            echo json_encode(['ok' => false, 'error' => 'Missing org_id']);
            exit;
        }
        $org_id = intval($_GET['org_id']);
        $docs = [];
        // Only fetch approved documents for public viewing
        $stmt = $conn->prepare("SELECT doc_type, file_path FROM accreditation_docs WHERE org_id = ? AND status = 'Approved'");
        $stmt->bind_param("i", $org_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $docs[] = $row;
        }
        $stmt->close();
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'documents' => $docs]);
        exit;
    }

    // Deny other direct GET access
    header("Location: ../frontend/organization/dashboard.php");
    exit();
}
?>
