<?php
require_once __DIR__ . '/inc/common.php';

$_SESSION = [];
session_destroy();

header("Location: connect.php");
exit();