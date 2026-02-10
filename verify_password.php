<?php
$password = '123456';
$hash = '$2y$10$Euv6k59aK6T5m2P3a5s9a.j2q8L3C5D7F1G9H1I5K3M7N5O9P1Q3';

if (password_verify($password, $hash)) {
    echo 'Password is valid!';
} else {
    echo 'Invalid password.';
}
?>
