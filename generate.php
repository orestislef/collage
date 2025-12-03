<?php
header('Content-Type: application/json');
session_start();

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

// Get POST data
$imageData = $_POST['image_data'] ?? '';
$format = $_POST['format'] ?? 'jpeg';

// Validate image data
if (empty($imageData)) {
    http_response_code(400);
    echo json_encode(['error' => 'No image data provided']);
    exit;
}

// Extract base64 data
if (preg_match('/^data:image\/\w+;base64,/', $imageData)) {
    $imageData = substr($imageData, strpos($imageData, ',') + 1);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid image data format']);
    exit;
}

// Decode base64
$imageData = base64_decode($imageData);

if ($imageData === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Failed to decode image data']);
    exit;
}

try {
    $final_dir = __DIR__ . '/uploads/final/';

    // Ensure directory exists
    if (!is_dir($final_dir)) {
        mkdir($final_dir, 0755, true);
    }

    // Generate filename
    $extension = ($format === 'png') ? 'png' : 'jpg';
    $filename = 'collage_' . date('Y-m-d_His') . '_' . uniqid() . '.' . $extension;
    $filepath = $final_dir . $filename;

    // Check if Imagick is available for better quality
    if (extension_loaded('imagick')) {
        $img = new Imagick();
        $img->readImageBlob($imageData);

        // Set format and quality
        if ($format === 'png') {
            $img->setImageFormat('png');
        } else {
            $img->setImageFormat('jpeg');
            $img->setImageCompression(Imagick::COMPRESSION_JPEG);
            $img->setImageCompressionQuality(95);
        }

        // Write to file
        $img->writeImage($filepath);
        $img->destroy();
    } else {
        // Fallback to file_put_contents
        file_put_contents($filepath, $imageData);
    }

    // Verify file was created
    if (!file_exists($filepath)) {
        throw new Exception('Failed to save image file');
    }

    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'url' => '/collage/uploads/final/' . $filename,
        'download_url' => '/collage/download.php?file=' . urlencode($filename),
        'size' => filesize($filepath)
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate collage: ' . $e->getMessage()]);
}
