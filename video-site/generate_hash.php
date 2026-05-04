<?php
// Generate password hash for "gpx400"
$password = 'gpx400';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password hash for '$password':\n";
echo $hash;
echo "\n\nCopy this hash and use it in your SQL UPDATE command.";
?>
