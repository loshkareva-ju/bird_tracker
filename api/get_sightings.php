<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;

if (!isAuthenticated()) {
    sendError('Неавторизован', 401);
    exit();
}

try {
    $db = getDB();
    
    $latitude = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
    $longitude = isset($_GET['lng']) ? floatval($_GET['lng']) : null;
    $radius = isset($_GET['radius']) ? floatval($_GET['radius']) : 10;
    
    if ($latitude && $longitude) {
        $stmt = $db->prepare("
            SELECT 
                s.*,
                bs.name_ru as bird_name,
                bs.icon_color,
                u.username
            FROM sightings s
            JOIN bird_species bs ON s.bird_id = bs.id
            JOIN users u ON s.user_id = u.id
            WHERE (6371 * acos(cos(radians(:lat)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(:lng)) + sin(radians(:lat)) * sin(radians(s.latitude)))) <= :radius
            ORDER BY s.sighted_at DESC
        ");
        $stmt->bindParam(':lat', $latitude);
        $stmt->bindParam(':lng', $longitude);
        $stmt->bindParam(':radius', $radius);
        $stmt->execute();
    } else {
        $stmt = $db->prepare("
            SELECT 
                s.id,
                s.user_id,
                s.bird_id,
                s.latitude,
                s.longitude,
                s.photo_path,
                s.note,
                s.sighted_at,
                s.created_at,
                bs.name_ru as bird_name,
                bs.icon_color,
                u.username
            FROM sightings s
            JOIN bird_species bs ON s.bird_id = bs.id
            JOIN users u ON s.user_id = u.id
            ORDER BY s.sighted_at DESC
            LIMIT 50
        ");
        $stmt->execute();
    }
    
    $sightings = $stmt->fetchAll();
    
    sendSuccess($sightings);
} catch (PDOException $e) {
    $logger->log('ERROR', $_SESSION['username'] ?? 'unknown', $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>