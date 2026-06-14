<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$login = trim($data['login'] ?? '');
$password = $data['password'] ?? '';

if (empty($login) || empty($password)) {
    $logger->log('FAIL_LOGIN', $login, 'empty_fields');
    sendError('Введите логин/email и пароль');
    exit();
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT id, username, email, password_hash 
        FROM users 
        WHERE username = ? OR email = ?
    ");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $logger->log('FAIL_LOGIN', $login, 'invalid_credentials');
        sendError('Неверный логин или пароль', 401);
        exit();
    }
    
    $stmt = $db->prepare("UPDATE users SET last_login = datetime('now') WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    
    $logger->log('SUCCESS_LOGIN', $user['username']);
    
    sendSuccess([
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'message' => 'Вход выполнен успешно!'
    ]);
    
} catch (PDOException $e) {
    $logger->log('ERROR', $login, $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>