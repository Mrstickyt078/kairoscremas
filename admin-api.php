<?php
$dataFile = 'kairos-data.json';
$uploadDir = 'imagenes/';
$adminPassword = 'kairos2026';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// UPLOAD - Cargar imagen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $file = $_FILES['image'];
    
    // Validar tipo de archivo
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Tipo de archivo no permitido']);
        exit;
    }
    
    // Validar tamaño (máximo 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['error' => 'Archivo muy grande (máximo 2MB)']);
        exit;
    }
    
    // Generar nombre único
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'producto_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $filepath = $uploadDir . $filename;
    
    // Guardar archivo
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        echo json_encode([
            'success' => true,
            'image' => $filepath,
            'message' => 'Imagen guardada correctamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Error al guardar la imagen']);
    }
    exit;
}

// JSON POST - Verificar contraseña y procesar datos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_FILES['image'])) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['password']) || $data['password'] !== $adminPassword) {
        http_response_code(401);
        echo json_encode(['error' => 'No autorizado']);
        exit;
    }
    
    // GET - Obtener datos
    if ($data['action'] === 'get') {
        if (file_exists($dataFile)) {
            echo file_get_contents($dataFile);
        } else {
            echo json_encode([
                'productos' => [],
                'combos' => [],
                'promotion' => [
                    'code' => 'KAIROS2026',
                    'percent' => 20,
                    'desc' => 'Descuento en primer compra'
                ]
            ]);
        }
    }
    
    // SAVE - Guardar datos
    elseif ($data['action'] === 'save') {
        $saveData = [
            'productos' => $data['productos'] ?? [],
            'combos' => $data['combos'] ?? [],
            'promotion' => $data['promotion'] ?? []
        ];
        
        if (file_put_contents($dataFile, json_encode($saveData, JSON_PRETTY_PRINT))) {
            echo json_encode(['success' => true, 'message' => 'Datos guardados correctamente']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al guardar datos']);
        }
    }
}
?>