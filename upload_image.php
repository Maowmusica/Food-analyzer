<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // Get the JSON data from the request
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['image'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing image data']);
        exit;
    }
    
    // Extract the base64 image data
    $imageData = $input['image'];
    
    // Check if it's a data URL and extract the base64 part
    if (strpos($imageData, 'data:image/') === 0) {
        $imageData = substr($imageData, strpos($imageData, ',') + 1);
    }
    
    // Decode the base64 data
    $imageBinary = base64_decode($imageData);
    
    if ($imageBinary === false) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid image data']);
        exit;
    }
    
    // Generate a unique filename
    $filename = uniqid() . '.jpg';
    $filepath = __DIR__ . '/uploads/' . $filename;
    
    // Save the image file
    if (file_put_contents($filepath, $imageBinary) === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save image']);
        exit;
    }
    
    // Get the base URL for the uploads directory
    $baseUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    $basePath = dirname($_SERVER['SCRIPT_NAME']);
    
    // Adjust the base path if it's not the root
    if ($basePath !== '/') {
        $uploadUrl = $baseUrl . $basePath . '/uploads/' . $filename;
    } else {
        $uploadUrl = $baseUrl . '/uploads/' . $filename;
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'url' => $uploadUrl
    ]);
    
} catch (Exception $e) {
    error_log("Error in upload_image.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>