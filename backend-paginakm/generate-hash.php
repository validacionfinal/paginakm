<?php
$password = 'admin123';
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
echo "Hash bcrypt para 'admin123':\n";
echo $hash . "\n";
?>