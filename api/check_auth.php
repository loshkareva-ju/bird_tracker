<?php
require_once 'config.php';

if (isAuthenticated()) {
    sendSuccess([
        'authenticated' => true,
        'user' => getCurrentUser()
    ]);
} else {
    sendSuccess([
        'authenticated' => false
    ]);
}
?>