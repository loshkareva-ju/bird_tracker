<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;

if (!isAuthenticated()) {
    sendError('Неавторизован', 401);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
    exit();
}

$user = getCurrentUser();
$sighting_id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

if (!$sighting_id) {
    sendError('ID наблюдения обязателен');
    exit();
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("SELECT user_id, photo_path FROM sightings WHERE id = ?");
    $stmt->execute([$sighting_id]);
    $sighting = $stmt->fetch();
    
    if (!$sighting) {
        $logger->log('FAIL_DELETE_SIGHTING', $user['username'], 'sighting_not_found');
        sendError('Наблюдение не найдено', 404);
        exit();
    }
    
    if ($sighting['user_id'] != $user['id']) {
        $logger->log('FAIL_DELETE_SIGHTING', $user['username'], 'permission_denied');
        sendError('Вы можете удалять только свои наблюдения', 403);
        exit();
    }
    
    if ($sighting['photo_path']) {
        $photo_file = UPLOAD_DIR . $sighting['photo_path'];
        if (file_exists($photo_file)) {
            unlink($photo_file);
        }
    }
    
    $stmt = $db->prepare("DELETE FROM sightings WHERE id = ?");
    $stmt->execute([$sighting_id]);
    
    $logger->log('DELETE_SIGHTING', $user['username'], 'sighting_id=' . $sighting_id);
    
    sendSuccess([
        'message' => 'Наблюдение успешно удалено!'
    ]);
} catch (PDOException $e) {
    $logger->log('ERROR', $user['username'], $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>