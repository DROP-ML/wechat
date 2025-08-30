/**
 * WebSocket Communication JavaScript
 * Developed by: Isuru Sampath (sona.lk)
 */

class WebSocketManager {
    constructor() {
        this.websocket = null;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 5000;
        this.heartbeatInterval = null;
        this.isConnected = false;
        this.messageQueue = [];
    }
    
    connect(userId) {
        if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
            return;
        }
        
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const wsUrl = `${protocol}//${window.location.hostname}:8080`;
        
        try {
            this.websocket = new WebSocket(wsUrl);
            this.setupEventHandlers(userId);
        } catch (error) {
            console.error('WebSocket connection failed:', error);
            this.scheduleReconnect();
        }
    }
    
    setupEventHandlers(userId) {
        this.websocket.onopen = () => {
            console.log('WebSocket connected');
            this.isConnected = true;
            this.reconnectAttempts = 0;
            this.startHeartbeat();
            this.authenticate(userId);
            this.processMessageQueue();
        };
        
        this.websocket.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                this.handleMessage(data);
            } catch (error) {
                console.error('Failed to parse WebSocket message:', error);
            }
        };
        
        this.websocket.onclose = (event) => {
            console.log('WebSocket disconnected:', event.code, event.reason);
            this.isConnected = false;
            this.stopHeartbeat();
            
            if (!event.wasClean && this.reconnectAttempts < this.maxReconnectAttempts) {
                this.scheduleReconnect();
            }
        };
        
        this.websocket.onerror = (error) => {
            console.error('WebSocket error:', error);
        };
    }
    
    authenticate(userId) {
        if (this.isConnected) {
            this.send({
                type: 'auth',
                user_id: userId,
                token: 'session_token' // In production, use proper JWT token
            });
        }
    }
    
    send(data) {
        if (this.isConnected && this.websocket.readyState === WebSocket.OPEN) {
            this.websocket.send(JSON.stringify(data));
        } else {
            // Queue message for later
            this.messageQueue.push(data);
        }
    }
    
    processMessageQueue() {
        while (this.messageQueue.length > 0) {
            const message = this.messageQueue.shift();
            this.send(message);
        }
    }
    
    handleMessage(data) {
        // Dispatch message to appropriate handler
        switch (data.type) {
            case 'auth_success':
                console.log('WebSocket authentication successful');
                break;
                
            case 'auth_error':
                console.error('WebSocket authentication failed:', data.message);
                break;
                
            case 'message':
                this.handleChatMessage(data);
                break;
                
            case 'typing':
                this.handleTypingIndicator(data);
                break;
                
            case 'user_status':
                this.handleUserStatus(data);
                break;
                
            case 'user_joined_room':
                this.handleUserJoinedRoom(data);
                break;
                
            case 'user_left_room':
                this.handleUserLeftRoom(data);
                break;
                
            case 'read_receipt':
                this.handleReadReceipt(data);
                break;
                
            case 'pong':
                // Heartbeat response
                break;
                
            default:
                console.log('Unknown WebSocket message type:', data.type);
        }
    }
    
    handleChatMessage(data) {
        // Emit custom event for chat app to handle
        const event = new CustomEvent('websocket:message', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    handleTypingIndicator(data) {
        const event = new CustomEvent('websocket:typing', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    handleUserStatus(data) {
        const event = new CustomEvent('websocket:user_status', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    handleUserJoinedRoom(data) {
        const event = new CustomEvent('websocket:user_joined_room', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    handleUserLeftRoom(data) {
        const event = new CustomEvent('websocket:user_left_room', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    handleReadReceipt(data) {
        const event = new CustomEvent('websocket:read_receipt', {
            detail: data
        });
        document.dispatchEvent(event);
    }
    
    sendMessage(message, receiverId = null, roomId = null) {
        this.send({
            type: 'message',
            message: message,
            receiver_id: receiverId,
            room_id: roomId,
            message_type: 'text'
        });
    }
    
    sendTypingIndicator(isTyping, receiverId = null, roomId = null) {
        this.send({
            type: 'typing',
            is_typing: isTyping,
            receiver_id: receiverId,
            room_id: roomId
        });
    }
    
    joinRoom(roomId) {
        this.send({
            type: 'join_room',
            room_id: roomId
        });
    }
    
    leaveRoom(roomId) {
        this.send({
            type: 'leave_room',
            room_id: roomId
        });
    }
    
    updateUserStatus(status) {
        this.send({
            type: 'user_status',
            status: status
        });
    }
    
    sendReadReceipt(messageId) {
        this.send({
            type: 'read_receipt',
            message_id: messageId
        });
    }
    
    startHeartbeat() {
        this.heartbeatInterval = setInterval(() => {
            if (this.isConnected) {
                this.send({ type: 'ping' });
            }
        }, 30000); // Send ping every 30 seconds
    }
    
    stopHeartbeat() {
        if (this.heartbeatInterval) {
            clearInterval(this.heartbeatInterval);
            this.heartbeatInterval = null;
        }
    }
    
    scheduleReconnect() {
        this.reconnectAttempts++;
        const delay = this.reconnectDelay * Math.pow(2, this.reconnectAttempts - 1);
        
        console.log(`Scheduling WebSocket reconnect attempt ${this.reconnectAttempts} in ${delay}ms`);
        
        setTimeout(() => {
            if (window.chatApp && window.chatApp.currentUser) {
                this.connect(window.chatApp.currentUser.id);
            }
        }, delay);
    }
    
    disconnect() {
        this.isConnected = false;
        this.stopHeartbeat();
        
        if (this.websocket) {
            this.websocket.close(1000, 'User logout');
            this.websocket = null;
        }
    }
    
    getConnectionStatus() {
        if (!this.websocket) return 'disconnected';
        
        switch (this.websocket.readyState) {
            case WebSocket.CONNECTING:
                return 'connecting';
            case WebSocket.OPEN:
                return 'connected';
            case WebSocket.CLOSING:
                return 'closing';
            case WebSocket.CLOSED:
                return 'disconnected';
            default:
                return 'unknown';
        }
    }
}

// Initialize WebSocket manager
const wsManager = new WebSocketManager();

// Export for use in other scripts
window.wsManager = wsManager;

// Listen for chat app initialization
document.addEventListener('DOMContentLoaded', () => {
    // Wait for chat app to be ready
    const checkChatApp = setInterval(() => {
        if (window.chatApp && window.chatApp.currentUser) {
            clearInterval(checkChatApp);
            wsManager.connect(window.chatApp.currentUser.id);
        }
    }, 100);
});

// Handle page visibility changes
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        // Page is hidden, update status to away
        if (wsManager.isConnected && window.chatApp && window.chatApp.currentUser) {
            wsManager.updateUserStatus('away');
        }
    } else {
        // Page is visible, update status to online
        if (wsManager.isConnected && window.chatApp && window.chatApp.currentUser) {
            wsManager.updateUserStatus('online');
        }
    }
});

// Handle beforeunload event
window.addEventListener('beforeunload', () => {
    if (wsManager.isConnected) {
        wsManager.updateUserStatus('offline');
        wsManager.disconnect();
    }
});
