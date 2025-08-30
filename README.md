# Real-Time Chat Application

A fully functional real-time chat application built with PHP backend, WebSocket integration, and modern responsive frontend.

**Developed by**: Isuru Sampath  
**Company**: sona.lk  
**Project**: Real-Time Chat Application

## Features

### Core Features
- ✅ Real-time messaging with WebSocket integration
- ✅ User authentication and registration
- ✅ One-on-one private messaging
- ✅ Group chat rooms
- ✅ File and image sharing
- ✅ Typing indicators
- ✅ Message read receipts
- ✅ Online/offline status
- ✅ Message history and search
- ✅ Responsive design (mobile, tablet, desktop)
- ✅ Modern UI with smooth animations

### Technical Features
- ✅ MVC architecture with clean separation of concerns
- ✅ Secure session-based authentication
- ✅ Database-driven message storage
- ✅ Real-time WebSocket communication
- ✅ File upload handling
- ✅ Cross-browser compatibility
- ✅ Mobile-optimized interface
- ✅ Error handling and logging

## Technology Stack

### Backend
- **PHP 7.4+** - Core application logic
- **MySQL/MariaDB** - Database storage
- **Ratchet WebSocket** - Real-time communication
- **PDO** - Database abstraction layer

### Frontend
- **Vanilla JavaScript** - No heavy frameworks
- **HTML5 & CSS3** - Modern markup and styling
- **WebSocket API** - Real-time communication
- **Font Awesome** - Icons
- **Inter Font** - Typography

### Development Tools
- **Composer** - Dependency management
- **Git** - Version control

## Installation

### Prerequisites

1. **PHP 7.4 or higher** with the following extensions:
   - PDO
   - PDO_MySQL
   - OpenSSL
   - JSON
   - Mbstring
   - Fileinfo

2. **MySQL 5.7+ or MariaDB 10.2+**

3. **Composer** - PHP dependency manager

4. **Web Server** (Apache/Nginx) or PHP built-in server

### Step 1: Clone the Repository

```bash
git clone <repository-url>
cd chat-app
```

### Step 2: Install Dependencies

```bash
composer install
```

### Step 3: Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE chat_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u your_username -p chat_app < database/schema.sql
```

### Step 4: Configuration

1. Copy the environment template:
```bash
cp env.example .env
```

2. Edit `.env` file with your configuration:
```env
# Database Configuration
DB_HOST=localhost
DB_NAME=chat_app
DB_USER=your_db_username
DB_PASS=your_db_password

# WebSocket Configuration
WS_HOST=0.0.0.0
WS_PORT=8080

# Application Configuration
APP_NAME="Real-Time Chat"
APP_URL=http://localhost:8000
APP_ENV=development
APP_DEBUG=true

# JWT Configuration
JWT_SECRET=your-super-secret-jwt-key-change-this-in-production
JWT_EXPIRE=3600

# File Upload Configuration
UPLOAD_MAX_SIZE=5242880
ALLOWED_FILE_TYPES=jpg,jpeg,png,gif,pdf,doc,docx,txt

# Security Configuration
SESSION_SECRET=your-session-secret-key
CSRF_SECRET=your-csrf-secret-key
```

### Step 5: Set Permissions

```bash
# Create upload directories
mkdir -p public/uploads/avatars
mkdir -p public/uploads/files
mkdir -p logs

# Set proper permissions
chmod 755 public/uploads/avatars
chmod 755 public/uploads/files
chmod 755 logs
```

### Step 6: Start the Application

#### Option 1: Using PHP Built-in Server

1. Start the WebSocket server:
```bash
php websocket-server.php
```

2. In a new terminal, start the web server:
```bash
php -S localhost:8000 -t public
```

#### Option 2: Using Apache/Nginx

1. Configure your web server to point to the `public` directory
2. Start the WebSocket server:
```bash
php websocket-server.php
```

### Step 7: Access the Application

Open your browser and navigate to:
- **Main Application**: http://localhost:8000
- **Login Page**: http://localhost:8000/login.html
- **Registration Page**: http://localhost:8000/register.html

## Default Credentials

The application comes with a default admin user:
- **Username**: admin
- **Password**: password
- **Email**: admin@sona.lk

## Usage

### User Registration
1. Navigate to the registration page
2. Fill in your details (username, email, password)
3. Click "Create Account"
4. You'll be automatically logged in and redirected to the chat

### User Login
1. Navigate to the login page
2. Enter your username/email and password
3. Click "Sign In"
4. You'll be redirected to the main chat interface

### Chat Features

#### Private Messaging
1. Click on a user from the "Users" tab
2. Start typing your message
3. Press Enter or click the send button
4. Messages are delivered in real-time

#### Group Chats
1. Navigate to the "Rooms" tab
2. Click on a room to join
3. Send messages to all room members
4. See who's currently in the room

#### File Sharing
1. Click the paperclip icon in the message input
2. Select files to upload
3. Files are automatically shared with the current chat

#### Profile Management
1. Click your profile picture in the sidebar
2. Update your information
3. Change your avatar
4. Modify your password

## API Endpoints

### Authentication
- `POST /api/auth/login` - User login
- `POST /api/auth/register` - User registration
- `POST /api/auth/logout` - User logout
- `GET /api/auth/profile` - Get user profile
- `PUT /api/auth/profile` - Update user profile
- `POST /api/auth/avatar` - Upload avatar

### Chat
- `POST /api/chat/send` - Send message
- `GET /api/chat/history` - Get chat history
- `GET /api/chat/unread` - Get unread messages
- `POST /api/chat/mark-read` - Mark messages as read
- `GET /api/chat/search` - Search messages
- `GET /api/chat/recent` - Get recent chats

### Users
- `GET /api/users/online` - Get online users
- `GET /api/users/search` - Search users

### Rooms
- `GET /api/rooms/user` - Get user's rooms

### Messages
- `PUT /api/message/edit` - Edit message
- `DELETE /api/message/delete` - Delete message

## WebSocket Events

### Client to Server
- `auth` - Authenticate user
- `message` - Send message
- `typing` - Typing indicator
- `join_room` - Join chat room
- `leave_room` - Leave chat room
- `user_status` - Update user status
- `read_receipt` - Mark message as read
- `ping` - Heartbeat

### Server to Client
- `auth_success` - Authentication successful
- `auth_error` - Authentication failed
- `message` - New message received
- `typing` - User typing indicator
- `user_status` - User status update
- `user_joined_room` - User joined room
- `user_left_room` - User left room
- `read_receipt` - Message read receipt
- `pong` - Heartbeat response

## File Structure

```
chat-app/
├── composer.json              # PHP dependencies
├── env.example               # Environment template
├── websocket-server.php      # WebSocket server startup
├── database/
│   └── schema.sql           # Database schema
├── config/
│   ├── database.php         # Database configuration
│   └── websocket.php        # WebSocket configuration
├── src/
│   ├── Models/
│   │   ├── User.php         # User model
│   │   └── Message.php      # Message model
│   ├── Controllers/
│   │   ├── AuthController.php # Authentication controller
│   │   └── ChatController.php # Chat controller
│   └── WebSocket/
│       └── ChatServer.php   # WebSocket server
├── public/
│   ├── index.php            # Main entry point
│   ├── login.html           # Login page
│   ├── register.html        # Registration page
│   ├── chat.html            # Main chat interface
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css    # Main stylesheet
│   │   └── js/
│   │       ├── auth.js      # Authentication logic
│   │       ├── chat.js      # Chat application logic
│   │       └── websocket.js # WebSocket communication
│   └── uploads/
│       ├── avatars/         # User avatars
│       └── files/           # Shared files
└── logs/                    # Application logs
```

## Security Features

- **Input Validation** - All user inputs are validated and sanitized
- **SQL Injection Prevention** - Using prepared statements with PDO
- **XSS Protection** - Output escaping and content security
- **CSRF Protection** - Cross-site request forgery prevention
- **Session Security** - Secure session handling
- **File Upload Security** - File type and size validation
- **Password Hashing** - Secure password storage with bcrypt

## Performance Optimizations

- **Database Indexing** - Optimized database queries
- **Message Pagination** - Efficient message loading
- **WebSocket Connection Pooling** - Connection management
- **Asset Optimization** - Minified CSS/JS (in production)
- **Caching** - Session and data caching

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Common Issues

1. **WebSocket Connection Failed**
   - Ensure the WebSocket server is running on port 8080
   - Check firewall settings
   - Verify WebSocket URL in browser console

2. **Database Connection Error**
   - Verify database credentials in `.env` file
   - Ensure MySQL service is running
   - Check database permissions

3. **File Upload Issues**
   - Verify upload directory permissions
   - Check PHP upload limits in `php.ini`
   - Ensure file types are allowed

4. **Session Issues**
   - Check session directory permissions
   - Verify session configuration
   - Clear browser cookies

### Debug Mode

Enable debug mode in `.env`:
```env
APP_DEBUG=true
```

Check browser console and server logs for detailed error information.

## Development

### Adding New Features

1. **Backend Changes**
   - Add models in `src/Models/`
   - Add controllers in `src/Controllers/`
   - Update database schema if needed

2. **Frontend Changes**
   - Modify JavaScript files in `public/assets/js/`
   - Update CSS in `public/assets/css/style.css`
   - Add new HTML pages in `public/`

3. **WebSocket Changes**
   - Update `src/WebSocket/ChatServer.php`
   - Modify WebSocket event handling

### Code Style

- Follow PSR-4 autoloading standards
- Use meaningful variable and function names
- Add comments for complex logic
- Maintain consistent indentation

## Deployment

### Production Setup

1. **Environment Configuration**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```

2. **Security**
   - Change all default passwords
   - Use strong JWT and session secrets
   - Enable HTTPS
   - Configure proper file permissions

3. **Performance**
   - Enable OPcache
   - Use Redis for session storage
   - Configure proper caching
   - Optimize database queries

4. **Monitoring**
   - Set up error logging
   - Monitor WebSocket connections
   - Track application performance

## License

This project is developed by Isuru Sampath for sona.lk. All rights reserved.

## Support

For support and questions:
- **Developer**: Isuru Sampath
- **Company**: sona.lk
- **Email**: dev@sona.lk

## Changelog

### Version 1.0.0
- Initial release
- Real-time messaging
- User authentication
- File sharing
- Responsive design
- WebSocket integration
