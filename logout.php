<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: akses.php');
exit;
