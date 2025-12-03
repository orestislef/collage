<?php
// Simple logging endpoint
$logFile = __DIR__ . '/uploads/debug.log';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = $_POST['message'] ?? '';
    if ($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] $message\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        echo json_encode(['success' => true]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Read log
    if (file_exists($logFile)) {
        header('Content-Type: text/plain');
        readfile($logFile);
    } else {
        echo "No log file yet";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE' || isset($_GET['clear'])) {
    // Clear log
    if (file_exists($logFile)) {
        unlink($logFile);
    }
    echo "Log cleared";
}
