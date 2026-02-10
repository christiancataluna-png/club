<?php
session_start();
require_once '../database/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../frontend/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name']);
        
        // Handle file upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_picture'];
            $file_name = uniqid() . '-' . $file['name'];
            $target_dir = '../uploads/profile_pictures/';
            $target_file = $target_dir . $file_name;

            // Move the uploaded file
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Update user with new profile picture
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, profile_picture = ? WHERE user_id = ?");
                $stmt->bind_param("ssi", $full_name, $file_name, $user_id);
            } else {
                $_SESSION['message'] = "Failed to upload profile picture.";
                $_SESSION['message_type'] = "danger";
                header("Location: ../frontend/organization/profile.php");
                exit();
            }
        } else {
            // Update user without changing profile picture
            $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
            $stmt->bind_param("si", $full_name, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = "Profile updated successfully.";
            $_SESSION['message_type'] = "success";
            $_SESSION['full_name'] = $full_name; // Update session
        } else {
            $_SESSION['message'] = "Failed to update profile.";
            $_SESSION['message_type'] = "danger";
        }
        $stmt->close();
    }

    if ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $_SESSION['message'] = "New passwords do not match.";
            $_SESSION['message_type'] = "danger";
            header("Location: ../frontend/organization/profile.php");
            exit();
        }

        // Get current password hash
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->fetch();
        $stmt->close();

        // Verify current password
        if (password_verify($current_password, $password_hash)) {
            // Hash new password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

            // Update password
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_password_hash, $user_id);

            if ($stmt->execute()) {
                $_SESSION['message'] = "Password changed successfully.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Failed to change password.";
                $_SESSION['message_type'] = "danger";
            }
            $stmt->close();
        } else {
            $_SESSION['message'] = "Incorrect current password.";
            $_SESSION['message_type'] = "danger";
        }
    }

    header("Location: ../frontend/organization/profile.php");
    exit();
}
