<?php

// Simple debug script to test file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (!isset($_FILES['file'])) {
            echo json_encode(['success' => false, 'error' => 'No file uploaded']);
            exit;
        }
        
        $uploadedFile = $_FILES['file'];
        
        // Debug info
        $debug = [
            'name' => $uploadedFile['name'],
            'type' => $uploadedFile['type'],
            'size' => $uploadedFile['size'],
            'tmp_name' => $uploadedFile['tmp_name'],
            'error' => $uploadedFile['error']
        ];
        
        // Check for upload errors
        if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
            ];
            
            echo json_encode([
                'success' => false, 
                'error' => $errors[$uploadedFile['error']] ?? 'Unknown upload error',
                'debug' => $debug
            ]);
            exit;
        }
        
        // Validate file type
        $allowedMimeTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png',
            'text/plain',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        
        if (!in_array($uploadedFile['type'], $allowedMimeTypes)) {
            echo json_encode([
                'success' => false, 
                'error' => 'File type not allowed: ' . $uploadedFile['type'],
                'debug' => $debug
            ]);
            exit;
        }
        
        // Validate file size (10MB limit)
        if ($uploadedFile['size'] > 10 * 1024 * 1024) {
            echo json_encode([
                'success' => false, 
                'error' => 'File size too large (max 10MB)',
                'debug' => $debug
            ]);
            exit;
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'File validation passed!',
            'debug' => $debug
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'error' => 'Exception: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Only POST method allowed']);
}
?>
