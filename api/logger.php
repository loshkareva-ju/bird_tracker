<?php
class Logger {
    private $logFile;
    
    public function __construct($type = 'auth') {
        $logDir = __DIR__ . '/../logs/';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $this->logFile = $logDir . $type . '.log';
    }
    
    public function log($action, $login, $details = null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $timestamp = date('Y-m-d H:i:s');
        
        $logLine = sprintf(
            "%s | ip=%s | login=%s | action=%s",
            $timestamp,
            $ip,
            $login,
            $action
        );
        
        if ($details) {
            $logLine .= " | details=" . $details;
        }
        
        file_put_contents($this->logFile, $logLine . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

$logger = new Logger();
?>