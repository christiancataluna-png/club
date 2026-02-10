<?php
session_start(); // Start the session at the very beginning

// Include the database connection file
require_once '../database/db.php';

// A simple function to redirect with a message
function redirect($url, $message) {
    $_SESSION['message'] = $message;
    header("Location: $url");
    exit();
}

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    $action = $_POST['action'];

    switch ($action) {
        case 'register':
            // --- Handle User Registration ---
            $full_name = trim($_POST['full_name']);
            $student_id = trim($_POST['student_id']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];

            // 1. Validate the inputs
            if (empty($full_name) || empty($student_id) || empty($email) || empty($password)) {
                redirect('../frontend/signup.php', 'Error: All fields are required.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                redirect('../frontend/signup.php', 'Error: Invalid email format.');
            }

            // 2. Check if the email or student_id already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? OR student_id = ?");
            $stmt->bind_param("ss", $email, $student_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                redirect('../frontend/signup.php', 'Error: A user with this email or student ID already exists.');
                $stmt->close();
                $conn->close();
                exit();
            }
            $stmt->close();

            // 3. Hash the password for security
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // 4. Insert the new user into the `users` table
            $stmt = $conn->prepare("INSERT INTO users (full_name, student_id, email, password_hash, role) VALUES (?, ?, ?, ?, 'Officer')");
            $stmt->bind_param("ssss", $full_name, $student_id, $email, $password_hash);
            
            if ($stmt->execute()) {
                // Redirect to login page with a success message
                redirect('../frontend/login.php', 'Registration successful! You can now log in.');
            } else {
                // Handle potential error
                redirect('../frontend/signup.php', 'Error: An unexpected error occurred during registration.');
            }
            
            $stmt->close();
            $conn->close();
            break;

        case 'login':
            // --- Handle User Login ---
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $user_type = isset($_POST['user_type']) ? $_POST['user_type'] : 'user';

            $login_page = '../frontend/login.php';
            if ($user_type === 'admin') {
                $login_page = '../frontend/admin/login.php';
            }

            // 1. Validate inputs
            if (empty($email) || empty($password)) {
                redirect($login_page, 'Error: Email and password are required.');
            }

            // 2. Find the user in the database by email
            $stmt = $conn->prepare("SELECT user_id, full_name, password_hash, role, org_id, is_president, is_vice_president FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            // 3. Verify user and password
            if ($stmt->num_rows == 1) {
                $stmt->bind_result($user_id, $full_name, $password_hash, $role, $org_id, $is_president, $is_vice_president);
                $stmt->fetch();

                if (password_verify($password, $password_hash)) {
                    // Password is correct, create session
                    
                    // 4. Regenerate session ID for security
                    session_regenerate_id(true);

                    // Store user data in session
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['role'] = $role;
                    $_SESSION['org_id'] = $org_id;
                    $_SESSION['is_president'] = $is_president;
                    $_SESSION['is_vice_president'] = $is_vice_president;

                    // Redirect to the appropriate dashboard
                    if ($role == 'Admin') {
                        header("Location: ../frontend/admin/dashboard.php");
                        exit();
                    } else {
                        header("Location: ../frontend/organization/dashboard.php");
                        exit();
                    }
                } else {
                    // Incorrect password
                    redirect($login_page, 'Error: Invalid email or password.');
                }
            } else {
                // User not found
                redirect($login_page, 'Error: Invalid email or password.');
            }
            
            $stmt->close();
            $conn->close();
            break;
        
        default:
            redirect('../frontend/login.php', 'Error: Invalid action specified.');
            break;
    }

} else {
    // If someone tries to access this file directly
    echo "Direct access is not allowed.";
    // header("Location: ../frontend/index.php");
    // exit();
}
?>
