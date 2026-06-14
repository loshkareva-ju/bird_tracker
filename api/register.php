<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (empty($username) || empty($email) || empty($password)) {
    $logger->log('FAIL_REGISTER', $username, 'empty_fields');
    sendError('Все поля обязательны для заполнения');
    exit();
}

if (strlen($password) < 6) {
    $logger->log('FAIL_REGISTER', $username, 'weak_password');
    sendError('Пароль должен быть не менее 6 символов');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $logger->log('FAIL_REGISTER', $username, 'invalid_email');
    sendError('Некорректный email');
    exit();
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    $count = $stmt->fetchColumn();
    
    if ($count > 0) {
        $logger->log('FAIL_REGISTER', $username, 'user_exists');
        sendError('Пользователь с таким именем или email уже существует');
        exit();
    }
    
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("
        INSERT INTO users (username, email, password_hash, created_at) 
        VALUES (?, ?, ?, datetime('now'))
    ");
    $stmt->execute([$username, $email, $passwordHash]);
    
    $userId = $db->lastInsertId();
    
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    
    $logger->log('SUCCESS_REGISTER', $username);
    
    sendSuccess([
        'id' => $userId,
        'username' => $username,
        'email' => $email,
        'message' => 'Регистрация успешна!'
    ]);
    
} catch (PDOException $e) {
    $logger->log('ERROR', $username, $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>