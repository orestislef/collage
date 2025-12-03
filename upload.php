<?php
header('Content-Type: application/json');
session_start();

// Debug logging function
function debugLog($message) {
    $logFile = __DIR__ . '/uploads/debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [SERVER] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Debug: Log what we received
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    debugLog('POST request received');
    debugLog('$_POST keys: ' . implode(', ', array_keys($_POST)));
    debugLog('$_FILES keys: ' . implode(', ', array_keys($_FILES)));

    if (isset($_FILES['photos'])) {
        debugLog('$_FILES[photos] exists - count: ' . count($_FILES['photos']['name']));
    } else {
        debugLog('$_FILES[photos] NOT SET - checking for other keys...');
        foreach ($_FILES as $key => $value) {
            debugLog('Found $_FILES[' . $key . ']');
        }
    }
}

// Validate CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        debugLog('CSRF token validation failed');
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token']);
        exit;
    }
    debugLog('CSRF token OK');
}

// Clean old temp files (older than 1 hour)
$temp_dir = __DIR__ . '/uploads/tmp/';
$files = glob($temp_dir . '*');
$now = time();
foreach ($files as $file) {
    if (is_file($file) && $now - filemtime($file) >= 3600) {
        unlink($file);
    }
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    $max_total_size = 30 * 1024 * 1024; // 30MB
    $uploaded_files = [];
    $total_size = 0;

    foreach ($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
        $file_size = $_FILES['photos']['size'][$key];
        $file_type = $_FILES['photos']['type'][$key];
        $file_error = $_FILES['photos']['error'][$key];
        $original_name = $_FILES['photos']['name'][$key];

        if ($file_error !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'Upload error for file ' . $original_name]);
            exit;
        }

        // Get file extension
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        // Check if HEIC/HEIF (mime type might be application/octet-stream on some servers)
        $is_heic = in_array($extension, ['heic', 'heif']) || in_array($file_type, ['image/heic', 'image/heif']);

        // Validate file type
        if (!in_array($file_type, $allowed_types) && !$is_heic) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid file type. Only JPG, PNG, WEBP, and HEIC allowed.']);
            exit;
        }

        $total_size += $file_size;
        if ($total_size > $max_total_size) {
            http_response_code(400);
            echo json_encode(['error' => 'Total file size exceeds 30MB limit']);
            exit;
        }

        // Generate unique filename
        $new_filename = uniqid('photo_', true);

        // Handle HEIC conversion
        if ($is_heic && extension_loaded('imagick')) {
            try {
                $img = new Imagick($tmp_name);
                $img->setImageFormat('jpeg');
                $img->setImageCompression(Imagick::COMPRESSION_JPEG);
                $img->setImageCompressionQuality(95);

                $new_filename .= '.jpg';
                $destination = $temp_dir . $new_filename;
                $img->writeImage($destination);
                $img->destroy();

                $uploaded_files[] = [
                    'filename' => $new_filename,
                    'original_name' => $original_name,
                    'size' => filesize($destination),
                    'url' => '/collage/uploads/tmp/' . $new_filename,
                    'converted' => true
                ];
            } catch (Exception $e) {
                http_response_code(400);
                echo json_encode(['error' => 'Failed to convert HEIC: ' . $e->getMessage()]);
                exit;
            }
        } else {
            // Regular image - just move it
            $new_filename .= '.' . $extension;
            $destination = $temp_dir . $new_filename;

            if (move_uploaded_file($tmp_name, $destination)) {
                $uploaded_files[] = [
                    'filename' => $new_filename,
                    'original_name' => $original_name,
                    'size' => $file_size,
                    'url' => '/collage/uploads/tmp/' . $new_filename
                ];
            }
        }
    }

    echo json_encode([
        'success' => true,
        'files' => $uploaded_files,
        'count' => count($uploaded_files)
    ]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No files uploaded']);
}
