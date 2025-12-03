<?php
$filename = $_GET['file'] ?? '';

// Sanitize filename
$filename = basename($filename);

$filepath = __DIR__ . '/uploads/final/' . $filename;

// Validate file exists and is in the correct directory
if (!file_exists($filepath) || !is_file($filepath)) {
    http_response_code(404);
    die('File not found');
}

// Validate file extension
$allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_extensions)) {
    http_response_code(403);
    die('Invalid file type');
}

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Output file
readfile($filepath);

// Optional: Delete file after download (uncomment if desired)
// unlink($filepath);
