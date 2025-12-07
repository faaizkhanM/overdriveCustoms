<?php
require_once '../config.php';
require_once '../inc/auth.php';

logoutAdmin();
header("Location: login.php");
exit;
?>
