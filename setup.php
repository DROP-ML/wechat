<?php
/**
 * Setup Script for Real-Time Chat Application
 * Developed by: Isuru Sampath (sona.lk)
 */

echo "=== Real-Time Chat Application Setup ===\n";
echo "Developed by: Isuru Sampath (sona.lk)\n\n";

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    echo "❌ Error: PHP 7.4 or higher is required. Current version: " . PHP_VERSION . "\n";
    exit(1);
}

echo "✅ PHP version: " . PHP_VERSION . "\n";

// Check required extensions
$required_extensions = ['pdo', 'pdo_mysql', 'openssl', 'json', 'mbstring', 'fileinfo'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    echo "❌ Error: Missing required PHP extensions: " . implode(', ', $missing_extensions) . "\n";
    echo "Please install these extensions and try again.\n";
    exit(1);
}

echo "✅ All required PHP extensions are installed\n";

// Check if composer is available
if (!file_exists('vendor/autoload.php')) {
    echo "⚠️  Warning: Composer dependencies not installed.\n";
    echo "Please run: composer install\n\n";
}

// Check if .env exists
if (!file_exists('.env')) {
    echo "📝 Creating .env file from template...\n";
    if (file_exists('env.example')) {
        copy('env.example', '.env');
        echo "✅ .env file created. Please edit it with your configuration.\n\n";
    } else {
        echo "❌ Error: env.example file not found.\n";
        exit(1);
    }
} else {
    echo "✅ .env file already exists\n";
}

// Create directories
$directories = [
    'public/uploads/avatars',
    'public/uploads/files',
    'logs'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Created directory: $dir\n";
        } else {
            echo "❌ Error: Failed to create directory: $dir\n";
        }
    } else {
        echo "✅ Directory exists: $dir\n";
    }
}

// Test database connection
echo "\n🔍 Testing database connection...\n";

// Load environment
$env_file = '.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $env[trim($key)] = trim($value);
        }
    }
    
    $db_host = $env['DB_HOST'] ?? 'localhost';
    $db_name = $env['DB_NAME'] ?? 'chat_app';
    $db_user = $env['DB_USER'] ?? 'root';
    $db_pass = $env['DB_PASS'] ?? '';
    
    try {
        $pdo = new PDO(
            "mysql:host=$db_host;charset=utf8mb4",
            $db_user,
            $db_pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        // Check if database exists
        $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'");
        if ($stmt->rowCount() == 0) {
            echo "📝 Creating database: $db_name\n";
            $pdo->exec("CREATE DATABASE `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "✅ Database created successfully\n";
        } else {
            echo "✅ Database exists: $db_name\n";
        }
        
        // Import schema if database is empty
        $pdo = new PDO(
            "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
            $db_user,
            $db_pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        $stmt = $pdo->query("SHOW TABLES");
        if ($stmt->rowCount() == 0) {
            echo "📝 Importing database schema...\n";
            $schema_file = 'database/schema.sql';
            if (file_exists($schema_file)) {
                $sql = file_get_contents($schema_file);
                $pdo->exec($sql);
                echo "✅ Database schema imported successfully\n";
            } else {
                echo "❌ Error: Schema file not found: $schema_file\n";
            }
        } else {
            echo "✅ Database schema already exists\n";
        }
        
    } catch (PDOException $e) {
        echo "❌ Database connection failed: " . $e->getMessage() . "\n";
        echo "Please check your database configuration in .env file\n";
    }
} else {
    echo "❌ Error: .env file not found\n";
}

echo "\n🎉 Setup completed!\n\n";

echo "Next steps:\n";
echo "1. Edit .env file with your configuration\n";
echo "2. Run: composer install (if not already done)\n";
echo "3. Start the WebSocket server: php websocket-server.php\n";
echo "4. Start the web server: php -S localhost:8000 -t public\n";
echo "5. Open http://localhost:8000 in your browser\n\n";

echo "Default admin credentials:\n";
echo "Username: admin\n";
echo "Password: password\n\n";

echo "For more information, see README.md\n";
