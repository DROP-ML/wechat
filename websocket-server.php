<?php
/**
 * WebSocket Server Startup Script
 * Developed by: Isuru Sampath (sona.lk)
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/WebSocket/ChatServer.php';
require_once __DIR__ . '/config/websocket.php';

// Explicitly include Ratchet classes to resolve linter issues
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

// Load configuration
$config = WebSocketConfig::getInstance();

echo "Starting WebSocket Chat Server...\n";
echo "Host: {$config->getHost()}\n";
echo "Port: {$config->getPort()}\n";
echo "Max Connections: {$config->getMaxConnections()}\n";
echo "Heartbeat Interval: {$config->getHeartbeatInterval()}s\n";
echo "Press Ctrl+C to stop the server\n\n";

try {
    // Create the WebSocket server
    /** @var \Ratchet\Server\IoServer $server */
    $server = IoServer::factory(
        new HttpServer(
            new WsServer(
                new ChatServer()
            )
        ),
        $config->getPort(),
        $config->getHost()
    );
    
    echo "WebSocket server started successfully!\n";
    echo "Listening on ws://{$config->getHost()}:{$config->getPort()}\n\n";
    
    // Run the server
    $server->run();
    
} catch (Exception $e) {
    echo "Error starting WebSocket server: " . $e->getMessage() . "\n";
    exit(1);
}
