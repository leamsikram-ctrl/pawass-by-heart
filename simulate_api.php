<?php
require_once 'api/database.php';
$pdo = getDB();

$_GET['action'] = 'get_overview';
include 'api/admin.php';
