<?php
session_start();
$_SESSION = [];
session_destroy();

// Also clear cookies if they exist
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}
setcookie('bms_logged_in', '', time() - 3600, '/');
setcookie('bms_user',      '', time() - 3600, '/');
setcookie('bms_role',      '', time() - 3600, '/');
setcookie('bms_name',      '', time() - 3600, '/');

header('Location: login.php');
exit();
