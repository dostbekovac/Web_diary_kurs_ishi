<?php
session_start();

require_once 'config/db.php';
require_once 'classes/User.php';

$userObj = new User($pdo);
$userObj->logout();

header('Location: login.php');
exit;