<?php
require_once 'api/database.php';
session_start();
$_SESSION['role'] = 'admin';
$_SESSION['user_id'] = 1; // Assuming 1 exists for testing

// Simulate $_GET['action']
$_GET['action'] = 'get_overview';

// Buffer output
ob_start();
require 'api/admin.php';
$output = ob_get_clean();

$data = json_decode($output, true);

if ($data && $data['status'] === 'success') {
    echo "API SUCCESS\n";
    echo "Stats: " . json_encode($data['stats'], JSON_PRETTY_PRINT) . "\n";
    echo "Revenue Trend Count: " . count($data['revenue_trend'] ?? []) . "\n";
    echo "Consumption Trend Count: " . count($data['consumption_trend'] ?? []) . "\n";
} else {
    echo "API FAILED\n";
    echo $output;
}
