<?php
require_once 'config.php';

if (!isAuthenticated()) {
    sendError('Неавторизован', 401);
    exit();
}

try {
    $db = getDB();
    $stmt = $db->query("SELECT id, name_ru, name_latin, icon_color FROM bird_species ORDER BY name_ru");
    $birds = $stmt->fetchAll();
    
    sendSuccess($birds);
} catch (PDOException $e) {
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>