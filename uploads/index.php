<?php
// This script serves uploaded images with proper headers
// Get the requested file path
$requestUri = $_SERVER['REQUEST_URI'];
$pathInfo = parse_url($requestUri, PHP_URL_PATH);

// Remove the base path to get just the filename
$basePath = dirname($_SERVER['SCRIPT_NAME']);
if ($basePath !== '/') {
    $filename = str_replace($basePath . '/uploads/', '', $pathInfo);
} else {
    $filename = str_replace('/uploads/', '', $pathInfo);
}

// Security check - only allow certain file extensions
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
$fileExtension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (!in_array($fileExtension, $allowedExtensions)) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

// Check if file exists
$filepath = __DIR__ . '/' . $filename;
error_log("Trying to serve file: " . $filepath); // Debug log

if (!file_exists($filepath)) {
    http_response_code(404);
    echo "File not found: " . $filename;
    error_log("File not found: " . $filepath); // Debug log
    exit;
}

// Set appropriate content type header
switch ($fileExtension) {
    case 'jpg':
    case 'jpeg':
        header('Content-Type: image/jpeg');
        break;
    case 'png':
        header('Content-Type: image/png');
        break;
    case 'gif':
        header('Content-Type: image/gif');
        break;
}

// Set cache headers
header('Cache-Control: public, max-age=3600'); // Cache for 1 hour
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');

// Output the image
readfile($filepath);
exit;
?>