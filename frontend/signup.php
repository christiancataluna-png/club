<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Organization & Club Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'sksu-green': {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#059669',
                            600: '#047857',
                            700: '#065f46',
                            800: '#064e3b',
                            900: '#022c22'
                        }
                    },
                    fontFamily: {
                        'display': ['Poppins', 'sans-serif'],
                        'body': ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="font-body bg-gradient-to-br from-neutral-50 via-white to-neutral-50 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-gradient-to-br from-sksu-green-500 to-sksu-green-700 shadow-glow mb-4">
                <img src="../assets/images/sksu-logo.png" alt="SKSU Logo" class="h-12 w-12 object-contain">
            </div>
            <h1 class="text-3xl font-display font-bold text-neutral-800 mb-2">Create Account</h1>
            <p class="text-neutral-600">Join your organization or club</p>
        </div>

        <div class="bg-white rounded-3xl shadow-glow overflow-hidden">
            <div class="p-8">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl px-6 py-4 mb-6">
                        <?php 
                            echo $_SESSION['message']; 
                            unset($_SESSION['message']);
                        ?>
                    </div>
                <?php endif; ?>

                <form id="signupForm" action="../backend/auth_controller.php" method="POST" class="space-y-5">
                    <input type="hidden" name="action" value="register">

                    <div>
                        <label for="full_name" class="block text-sm font-semibold text-neutral-700 mb-2">Full Name</label>
                        <input type="text" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="full_name" name="full_name" required>
                    </div>
                    <div>
                        <label for="student_id" class="block text-sm font-semibold text-neutral-700 mb-2">Student ID</label>
                        <input type="text" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="student_id" name="student_id" required>
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-neutral-700 mb-2">Email Address</label>
                        <input type="email" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="email" name="email" required>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-neutral-700 mb-2">Password</label>
                        <input type="password" class="w-full px-4 py-3 rounded-xl border border-neutral-200 focus:border-sksu-green-500 focus:ring-2 focus:ring-sksu-green-200 transition-all outline-none" id="password" name="password" required>
                    </div>
                    <div class="pt-2">
                        <button type="submit" class="w-full px-6 py-3 rounded-xl bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white hover:shadow-glow font-medium transition-all duration-300">
                            <i class="bi bi-person-check-fill me-2"></i>Register
                        </button>
                    </div>
                </form>
                <div class="text-center mt-6">
                    <p class="text-neutral-600">Already have an account? <a href="login.php" class="text-sksu-green-600 hover:text-sksu-green-700 font-semibold">Login here</a></p>
                </div>
            </div>
        </div>

        <div class="text-center mt-6 text-sm text-neutral-500">
            <p>&copy; 2025 SKSU OSAS. All rights reserved.</p>
        </div>
    </div>

    <script>
        document.getElementById('signupForm').addEventListener('submit', function(event) {
            event.preventDefault(); // Stop the form from submitting immediately

            Swal.fire({
                title: 'Confirm Signup',
                text: "Are you sure you want to create this account?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, create it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // If confirmed, submit the form
                    event.target.submit();
                }
            });
        });
    </script>
</body>
</html>
