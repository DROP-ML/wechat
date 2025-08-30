<?php
/**
 * WebSocket Configuration
 * Developed by: Isuru Sampath (sona.lk)
 */

class WebSocketConfig {
    private static $instance = null;
    private $config;
    
    private function __construct() {
        $this->loadEnvironment();
        $this->loadConfig();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function loadEnvironment() {
        if (file_exists(__DIR__ . '/../.env')) {
            $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[trim($key)] = trim($value);
                }
            }
        }
    }
    
    private function loadConfig() {
        $this->config = [
            'host' => $_ENV['WS_HOST'] ?? '0.0.0.0',
            'port' => (int)($_ENV['WS_PORT'] ?? 8080),
            'max_connections' => 1000,
            'heartbeat_interval' => 30,
            'connection_timeout' => 300,
            'max_message_size' => 65536,
            'allowed_origins' => [
                'http://localhost:8000',
                'http://127.0.0.1:8000',
                'https://localhost:8000',
                'https://127.0.0.1:8000'
            ],
            'ssl' => [
                'enabled' => false,
                'cert_file' => null,
                'key_file' => null,
                'passphrase' => null
            ],
            'logging' => [
                'enabled' => true,
                'level' => 'info',
                'file' => __DIR__ . '/../logs/websocket.log'
            ]
        ];
    }
    
    public function get($key = null) {
        if ($key === null) {
            return $this->config;
        }
        return $this->config[$key] ?? null;
    }
    
    public function getHost() {
        return $this->config['host'];
    }
    
    public function getPort() {
        return $this->config['port'];
    }
    
    public function getMaxConnections() {
        return $this->config['max_connections'];
    }
    
    public function getHeartbeatInterval() {
        return $this->config['heartbeat_interval'];
    }
    
    public function getConnectionTimeout() {
        return $this->config['connection_timeout'];
    }
    
    public function getMaxMessageSize() {
        return $this->config['max_message_size'];
    }
    
    public function getAllowedOrigins() {
        return $this->config['allowed_origins'];
    }
    
    public function isOriginAllowed($origin) {
        return in_array($origin, $this->config['allowed_origins']);
    }
    
    public function isSSLEnabled() {
        return $this->config['ssl']['enabled'];
    }
    
    public function getSSLConfig() {
        return $this->config['ssl'];
    }
    
    public function isLoggingEnabled() {
        return $this->config['logging']['enabled'];
    }
    
    public function getLogLevel() {
        return $this->config['logging']['level'];
    }
    
    public function getLogFile() {
        return $this->config['logging']['file'];
    }
}
