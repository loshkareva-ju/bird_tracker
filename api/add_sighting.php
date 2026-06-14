<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;

if (!isAuthenticated()) {
    sendError('Неавторизован', 401);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
    exit();
}

$user = getCurrentUser();
$bird_id = intval($_POST['bird_id'] ?? 0);
$latitude = floatval($_POST['latitude'] ?? 0);
$longitude = floatval($_POST['longitude'] ?? 0);
$sighted_at = $_POST['sighted_at'] ?? '';
$note = $_POST['note'] ?? '';

if (!$bird_id || !$latitude || !$longitude || !$sighted_at) {
    $logger->log('FAIL_ADD_SIGHTING', $user['username'], 'empty_fields');
    sendError('Заполните все обязательные поля');
    exit();
}

$photo_path = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $_FILES['photo']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($ext, $allowed)) {
        $new_filename = uniqid() . '.' . $ext;
        $target = UPLOAD_DIR . $new_filename;
        
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
            $photo_path = $new_filename;
        }
    }
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("
        INSERT INTO sightings (user_id, bird_id, latitude, longitude, photo_path, note, sighted_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'))
    ");
    
    $stmt->execute([$user['id'], $bird_id, $latitude, $longitude, $photo_path, $note, $sighted_at]);
    
    $logger->log('ADD_SIGHTING', $user['username'], 'bird_id=' . $bird_id);
    
    sendSuccess([
        'id' => $db->lastInsertId(),
        'message' => 'Наблюдение успешно добавлено!'
    ]);
} catch (PDOException $e) {
    $logger->log('ERROR', $user['username'], $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>