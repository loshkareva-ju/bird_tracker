<?php
require_once 'config.php';
require_once 'logger.php';

global $logger;
$method = $_SERVER['REQUEST_METHOD'];
$path = isset($_GET['id']) ? $_GET['id'] : null;

if ($method === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (!isAuthenticated()) {
    $logger->log('UNAUTHORIZED_ACCESS', 'unknown', 'tried_to_access_users_api');
    sendError('Неавторизован', 401);
    exit();
}

try {
    $db = getDB();
    
    if ($method === 'GET') {
        if ($path) {
            $stmt = $db->prepare("SELECT id, username, email, created_at, last_login FROM users WHERE id = ?");
            $stmt->execute([$path]);
            $user = $stmt->fetch();
            
            if ($user) {
                $logger->log('GET_USER', $_SESSION['username'], 'user_id=' . $path);
                sendSuccess($user);
            } else {
                $logger->log('USER_NOT_FOUND', $_SESSION['username'], 'user_id=' . $path);
                sendError('Пользователь не найден', 404);
            }
        } else {
            $stmt = $db->query("SELECT id, username, email, created_at, last_login FROM users ORDER BY id");
            $users = $stmt->fetchAll();
            
            $logger->log('GET_USERS_LIST', $_SESSION['username'], 'count=' . count($users));
            sendSuccess($users);
        }
    }
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $username = trim($data['name'] ?? $data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($username) || empty($email) || empty($password)) {
            $logger->log('FAIL_CREATE_USER', $_SESSION['username'], 'empty_fields');
            sendError('Все поля обязательны: name, email, password');
            exit();
        }
        
        if (strlen($password) < 6) {
            $logger->log('FAIL_CREATE_USER', $_SESSION['username'], 'weak_password');
            sendError('Пароль должен быть не менее 6 символов');
            exit();
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $logger->log('FAIL_CREATE_USER', $_SESSION['username'], 'invalid_email');
            sendError('Некорректный email');
            exit();
        }
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $logger->log('FAIL_CREATE_USER', $_SESSION['username'], 'user_exists');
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
        
        $logger->log('CREATE_USER', $_SESSION['username'], 'new_user=' . $username);
        
        sendSuccess([
            'id' => $userId,
            'name' => $username,
            'email' => $email,
            'message' => 'Пользователь создан успешно'
        ]);
    }
    else {
        sendError('Method not allowed', 405);
    }
} catch (PDOException $e) {
    $logger->log('ERROR', $_SESSION['username'] ?? 'unknown', $e->getMessage());
    sendError('Ошибка базы данных: ' . $e->getMessage(), 500);
}
?>