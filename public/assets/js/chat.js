/**
 * Chat Application JavaScript
 * Developed by: Isuru Sampath (sona.lk)
 */

class ChatApp {
    constructor() {
        this.currentUser = null;
        this.currentChat = null;
        this.messages = [];
        this.users = [];
        this.rooms = [];
        this.websocket = null;
        this.typingTimeout = null;
        this.init();
    }
    
    async init() {
        await this.loadCurrentUser();
        this.bindEvents();
        this.loadInitialData();
        this.initWebSocket();
    }
    
    async loadCurrentUser() {
        try {
            const response = await this.apiCall('/api/auth/profile');
            if (response.success) {
                this.currentUser = response.user;
                this.updateUserInterface();
            } else {
                window.location.href = '/login.html';
            }
        } catch (error) {
            console.error('Failed to load user:', error);
            window.location.href = '/login.html';
        }
    }
    
    bindEvents() {
        // Navigation tabs
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.addEventListener('click', (e) => this.switchTab(e.target.dataset.tab));
        });
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => this.handleSearch(e.target.value));
        }
        
        // Message input
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('input', (e) => this.handleMessageInput(e));
            messageInput.addEventListener('keydown', (e) => this.handleMessageKeydown(e));
        }
        
        // Send button
        const sendBtn = document.getElementById('sendBtn');
        if (sendBtn) {
            sendBtn.addEventListener('click', () => this.sendMessage());
        }
        
        // File attachment
        const attachBtn = document.getElementById('attachBtn');
        const fileInput = document.getElementById('fileInput');
        if (attachBtn && fileInput) {
            attachBtn.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', (e) => this.handleFileUpload(e));
        }
        
        // Profile and logout
        const profileBtn = document.getElementById('profileBtn');
        const logoutBtn = document.getElementById('logoutBtn');
        if (profileBtn) profileBtn.addEventListener('click', () => this.showProfileModal());
        if (logoutBtn) logoutBtn.addEventListener('click', () => this.logout());
        
        // Modal events
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => this.closeModals());
        });
        
        // New chat button
        const newChatBtn = document.getElementById('newChatBtn');
        if (newChatBtn) {
            newChatBtn.addEventListener('click', () => this.showNewChatModal());
        }
        
        // Profile form
        const profileForm = document.getElementById('profileForm');
        if (profileForm) {
            profileForm.addEventListener('submit', (e) => this.handleProfileUpdate(e));
        }
    }
    
    async loadInitialData() {
        try {
            // Load recent chats
            const chatsResponse = await this.apiCall('/api/chat/recent');
            if (chatsResponse.success) {
                this.renderChatsList(chatsResponse.chats);
            }
            
            // Load online users
            const usersResponse = await this.apiCall('/api/users/online');
            if (usersResponse.success) {
                this.renderUsersList(usersResponse.users);
            }
            
            // Load user rooms
            const roomsResponse = await this.apiCall('/api/rooms/user');
            if (roomsResponse.success) {
                this.renderRoomsList(roomsResponse.rooms);
            }
        } catch (error) {
            console.error('Failed to load initial data:', error);
        }
    }
    
    switchTab(tabName) {
        // Update tab buttons
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        
        // Update content lists
        document.querySelectorAll('.content-list').forEach(list => {
            list.classList.remove('active');
        });
        document.getElementById(`${tabName}List`).classList.add('active');
    }
    
    async handleSearch(query) {
        if (!query.trim()) {
            this.loadInitialData();
            return;
        }
        
        try {
            const response = await this.apiCall(`/api/users/search?query=${encodeURIComponent(query)}`);
            if (response.success) {
                this.renderUsersList(response.users);
            }
        } catch (error) {
            console.error('Search error:', error);
        }
    }
    
    handleMessageInput(e) {
        const textarea = e.target;
        
        // Auto-resize textarea
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
        
        // Send typing indicator
        if (this.currentChat && this.websocket) {
            this.websocket.send(JSON.stringify({
                type: 'typing',
                receiver_id: this.currentChat.type === 'user' ? this.currentChat.id : null,
                room_id: this.currentChat.type === 'room' ? this.currentChat.id : null,
                is_typing: true
            }));
            
            // Clear typing indicator after delay
            clearTimeout(this.typingTimeout);
            this.typingTimeout = setTimeout(() => {
                if (this.websocket) {
                    this.websocket.send(JSON.stringify({
                        type: 'typing',
                        receiver_id: this.currentChat.type === 'user' ? this.currentChat.id : null,
                        room_id: this.currentChat.type === 'room' ? this.currentChat.id : null,
                        is_typing: false
                    }));
                }
            }, 2000);
        }
    }
    
    handleMessageKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            this.sendMessage();
        }
    }
    
    async sendMessage() {
        const messageInput = document.getElementById('messageInput');
        const message = messageInput.value.trim();
        
        if (!message || !this.currentChat) return;
        
        const messageData = {
            message: message,
            message_type: 'text'
        };
        
        if (this.currentChat.type === 'user') {
            messageData.receiver_id = this.currentChat.id;
        } else {
            messageData.room_id = this.currentChat.id;
        }
        
        try {
            const response = await this.apiCall('/api/chat/send', {
                method: 'POST',
                body: JSON.stringify(messageData),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.success) {
                messageInput.value = '';
                messageInput.style.height = 'auto';
                this.addMessage(response.message, true);
            }
        } catch (error) {
            console.error('Failed to send message:', error);
        }
    }
    
    async handleFileUpload(e) {
        const files = e.target.files;
        if (!files.length || !this.currentChat) return;
        
        for (let file of files) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('message', `Sent: ${file.name}`);
            
            if (this.currentChat.type === 'user') {
                formData.append('receiver_id', this.currentChat.id);
            } else {
                formData.append('room_id', this.currentChat.id);
            }
            
            try {
                const response = await this.apiCall('/api/chat/send', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.success) {
                    this.addMessage(response.message, true);
                }
            } catch (error) {
                console.error('Failed to upload file:', error);
            }
        }
        
        // Clear file input
        e.target.value = '';
    }
    
    async loadChat(chatId, chatType) {
        this.currentChat = { id: chatId, type: chatType };
        this.messages = [];
        
        // Update UI
        this.updateChatHeader();
        this.clearMessages();
        
        try {
            const params = chatType === 'user' ? `receiver_id=${chatId}` : `room_id=${chatId}`;
            const response = await this.apiCall(`/api/chat/history?${params}`);
            
            if (response.success) {
                this.messages = response.messages;
                this.renderMessages();
                this.scrollToBottom();
            }
        } catch (error) {
            console.error('Failed to load chat:', error);
        }
    }
    
    addMessage(message, isOwn = false) {
        this.messages.push(message);
        this.renderMessage(message, isOwn);
        this.scrollToBottom();
    }
    
    renderMessages() {
        const messagesList = document.getElementById('messagesList');
        messagesList.innerHTML = '';
        
        this.messages.forEach(message => {
            const isOwn = message.sender_id == this.currentUser.id;
            this.renderMessage(message, isOwn);
        });
    }
    
    renderMessage(message, isOwn) {
        const messagesList = document.getElementById('messagesList');
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${isOwn ? 'sent' : 'received'}`;
        
        const time = new Date(message.created_at).toLocaleTimeString([], { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
        
        let messageContent = '';
        if (message.message_type === 'image') {
            messageContent = `<img src="${message.file_url}" alt="Image" style="max-width: 200px; border-radius: 8px;">`;
        } else if (message.message_type === 'file') {
            messageContent = `
                <div class="file-message">
                    <i class="fas fa-file"></i>
                    <span>${message.file_name}</span>
                    <a href="${message.file_url}" target="_blank">Download</a>
                </div>
            `;
        } else {
            messageContent = `<div class="message-text">${this.escapeHtml(message.message)}</div>`;
        }
        
        messageDiv.innerHTML = `
            <div class="message-content">
                ${messageContent}
                <div class="message-meta">
                    <span class="message-time">${time}</span>
                    ${isOwn ? '<span class="message-status">✓</span>' : ''}
                </div>
            </div>
        `;
        
        messagesList.appendChild(messageDiv);
    }
    
    renderChatsList(chats) {
        const container = document.getElementById('chatsItems');
        container.innerHTML = '';
        
        chats.forEach(chat => {
            const chatDiv = document.createElement('div');
            chatDiv.className = 'list-item';
            chatDiv.addEventListener('click', () => this.loadChat(chat.chat_user_id, 'user'));
            
            const time = new Date(chat.created_at).toLocaleTimeString([], { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            chatDiv.innerHTML = `
                <div class="list-item-avatar">
                    <img src="${chat.avatar || 'assets/images/default-avatar.png'}" alt="${chat.username}">
                    ${chat.is_online ? '<div class="online-indicator"></div>' : ''}
                </div>
                <div class="list-item-content">
                    <div class="list-item-name">${chat.first_name} ${chat.last_name}</div>
                    <div class="list-item-message">${this.escapeHtml(chat.message)}</div>
                </div>
                <div class="list-item-meta">
                    <div class="list-item-time">${time}</div>
                    ${chat.unread_count > 0 ? `<div class="unread-badge">${chat.unread_count}</div>` : ''}
                </div>
            `;
            
            container.appendChild(chatDiv);
        });
    }
    
    renderUsersList(users) {
        const container = document.getElementById('usersItems');
        container.innerHTML = '';
        
        users.forEach(user => {
            const userDiv = document.createElement('div');
            userDiv.className = 'list-item';
            userDiv.addEventListener('click', () => this.loadChat(user.id, 'user'));
            
            userDiv.innerHTML = `
                <div class="list-item-avatar">
                    <img src="${user.avatar || 'assets/images/default-avatar.png'}" alt="${user.username}">
                    ${user.is_online ? '<div class="online-indicator"></div>' : ''}
                </div>
                <div class="list-item-content">
                    <div class="list-item-name">${user.first_name} ${user.last_name}</div>
                    <div class="list-item-message">${user.status}</div>
                </div>
            `;
            
            container.appendChild(userDiv);
        });
    }
    
    renderRoomsList(rooms) {
        const container = document.getElementById('roomsItems');
        container.innerHTML = '';
        
        rooms.forEach(room => {
            const roomDiv = document.createElement('div');
            roomDiv.className = 'list-item';
            roomDiv.addEventListener('click', () => this.loadChat(room.id, 'room'));
            
            roomDiv.innerHTML = `
                <div class="list-item-avatar">
                    <img src="${room.avatar || 'assets/images/default-avatar.png'}" alt="${room.name}">
                </div>
                <div class="list-item-content">
                    <div class="list-item-name">${room.name}</div>
                    <div class="list-item-message">${room.description || ''}</div>
                </div>
            `;
            
            container.appendChild(roomDiv);
        });
    }
    
    updateUserInterface() {
        if (!this.currentUser) return;
        
        // Update user avatar and name
        const userAvatar = document.getElementById('userAvatar');
        const userName = document.getElementById('userName');
        
        if (userAvatar) {
            userAvatar.src = this.currentUser.avatar || 'assets/images/default-avatar.png';
        }
        if (userName) {
            userName.textContent = `${this.currentUser.first_name} ${this.currentUser.last_name}`;
        }
    }
    
    updateChatHeader() {
        if (!this.currentChat) return;
        
        const chatName = document.getElementById('chatName');
        const chatStatus = document.getElementById('chatStatus');
        
        if (this.currentChat.type === 'user') {
            // Find user info
            const user = this.users.find(u => u.id == this.currentChat.id);
            if (user) {
                chatName.textContent = `${user.first_name} ${user.last_name}`;
                chatStatus.textContent = user.is_online ? 'Online' : 'Offline';
            }
        } else {
            // Find room info
            const room = this.rooms.find(r => r.id == this.currentChat.id);
            if (room) {
                chatName.textContent = room.name;
                chatStatus.textContent = room.description || 'Group chat';
            }
        }
    }
    
    clearMessages() {
        const messagesList = document.getElementById('messagesList');
        messagesList.innerHTML = '';
    }
    
    scrollToBottom() {
        const messagesList = document.getElementById('messagesList');
        messagesList.scrollTop = messagesList.scrollHeight;
    }
    
    showProfileModal() {
        const modal = document.getElementById('profileModal');
        if (modal && this.currentUser) {
            // Populate form fields
            document.getElementById('profileFirstName').value = this.currentUser.first_name || '';
            document.getElementById('profileLastName').value = this.currentUser.last_name || '';
            document.getElementById('profileBio').value = this.currentUser.bio || '';
            document.getElementById('profileAvatar').src = this.currentUser.avatar || 'assets/images/default-avatar.png';
            
            modal.classList.add('active');
        }
    }
    
    showNewChatModal() {
        const modal = document.getElementById('newChatModal');
        if (modal) {
            modal.classList.add('active');
            this.loadUsersForNewChat();
        }
    }
    
    closeModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.remove('active');
        });
    }
    
    async handleProfileUpdate(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData.entries());
        
        try {
            const response = await this.apiCall('/api/auth/profile', {
                method: 'PUT',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.success) {
                this.currentUser = response.user;
                this.updateUserInterface();
                this.closeModals();
                this.showNotification('Profile updated successfully');
            }
        } catch (error) {
            console.error('Profile update failed:', error);
        }
    }
    
    async loadUsersForNewChat() {
        try {
            const response = await this.apiCall('/api/users/search?query=');
            if (response.success) {
                this.renderNewChatUsers(response.users);
            }
        } catch (error) {
            console.error('Failed to load users:', error);
        }
    }
    
    renderNewChatUsers(users) {
        const container = document.getElementById('newChatUsersList');
        container.innerHTML = '';
        
        users.forEach(user => {
            if (user.id == this.currentUser.id) return; // Skip current user
            
            const userDiv = document.createElement('div');
            userDiv.className = 'list-item';
            userDiv.addEventListener('click', () => {
                this.loadChat(user.id, 'user');
                this.closeModals();
            });
            
            userDiv.innerHTML = `
                <div class="list-item-avatar">
                    <img src="${user.avatar || 'assets/images/default-avatar.png'}" alt="${user.username}">
                    ${user.is_online ? '<div class="online-indicator"></div>' : ''}
                </div>
                <div class="list-item-content">
                    <div class="list-item-name">${user.first_name} ${user.last_name}</div>
                    <div class="list-item-message">@${user.username}</div>
                </div>
            `;
            
            container.appendChild(userDiv);
        });
    }
    
    initWebSocket() {
        const wsUrl = `ws://${window.location.hostname}:8080`;
        this.websocket = new WebSocket(wsUrl);
        
        this.websocket.onopen = () => {
            console.log('WebSocket connected');
            // Authenticate with WebSocket
            this.websocket.send(JSON.stringify({
                type: 'auth',
                user_id: this.currentUser.id,
                token: 'session_token' // In real app, use proper token
            }));
        };
        
        this.websocket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            this.handleWebSocketMessage(data);
        };
        
        this.websocket.onclose = () => {
            console.log('WebSocket disconnected');
            // Reconnect after delay
            setTimeout(() => this.initWebSocket(), 5000);
        };
        
        this.websocket.onerror = (error) => {
            console.error('WebSocket error:', error);
        };
    }
    
    handleWebSocketMessage(data) {
        switch (data.type) {
            case 'message':
                if (this.currentChat && 
                    ((data.message.receiver_id == this.currentChat.id && this.currentChat.type === 'user') ||
                     (data.message.room_id == this.currentChat.id && this.currentChat.type === 'room'))) {
                    this.addMessage(data.message, false);
                }
                break;
                
            case 'typing':
                this.showTypingIndicator(data.is_typing);
                break;
                
            case 'user_status':
                this.updateUserStatus(data.user_id, data.status);
                break;
        }
    }
    
    showTypingIndicator(isTyping) {
        const indicator = document.getElementById('typingIndicator');
        if (indicator) {
            indicator.style.display = isTyping ? 'flex' : 'none';
        }
    }
    
    updateUserStatus(userId, status) {
        // Update user status in lists
        const userElements = document.querySelectorAll(`[data-user-id="${userId}"]`);
        userElements.forEach(el => {
            const statusEl = el.querySelector('.user-status');
            if (statusEl) {
                statusEl.textContent = status;
            }
        });
    }
    
    logout() {
        this.apiCall('/api/auth/logout', { method: 'POST' })
            .then(() => {
                window.location.href = '/login.html';
            })
            .catch(() => {
                window.location.href = '/login.html';
            });
    }
    
    showNotification(message) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: var(--success-color);
            color: white;
            padding: 1rem;
            border-radius: 0.5rem;
            z-index: 3000;
            animation: slideIn 0.3s ease-out;
        `;
        
        document.body.appendChild(notification);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    async apiCall(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            credentials: 'same-origin'
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    }
}

// Initialize chat app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.chatApp = new ChatApp();
});

// Add CSS animation for notifications
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
