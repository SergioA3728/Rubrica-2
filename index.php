<?php
/**
 * Web App de Prueba - Conexión a Azure MySQL
 * Para Azure App Service con integración VNet
 */

// Configuración de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuración de la base de datos Azure MySQL
define('DB_HOST', 'mysql-forrubrica1.mysql.database.azure.com');
define('DB_PORT', '3306');
define('DB_USER', 'AzureAdmin');
define('DB_PASS', 'Dragonfury3728');
define('DB_NAME', 'testdb'); // Cambia según tu base de datos

$connection = null;
$message = '';
$messageType = '';

// Función para conectar a la base de datos
function connectToDatabase() {
    try {
        $dsn = sprintf(
            "mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4",
            DB_HOST,
            DB_PORT,
            DB_NAME
        );
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_SSL_CA => true,
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Error de conexión: " . $e->getMessage());
    }
}

// Procesar acciones del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $connection = connectToDatabase();
        
        switch ($action) {
            case 'test_connection':
                $message = "✅ Conexión exitosa a MySQL en Azure!";
                $messageType = 'success';
                break;
                
            case 'create_table':
                $sql = "CREATE TABLE IF NOT EXISTS test_users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    nombre VARCHAR(100) NOT NULL,
                    email VARCHAR(100) NOT NULL,
                    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )";
                $connection->exec($sql);
                $message = "✅ Tabla 'test_users' creada correctamente!";
                $messageType = 'success';
                break;
                
            case 'insert_data':
                $nombre = $_POST['nombre'] ?? 'Usuario Test';
                $email = $_POST['email'] ?? 'test@example.com';
                
                $stmt = $connection->prepare(
                    "INSERT INTO test_users (nombre, email) VALUES (:nombre, :email)"
                );
                $stmt->execute(['nombre' => $nombre, 'email' => $email]);
                
                $message = "✅ Datos insertados correctamente! ID: " . $connection->lastInsertId();
                $messageType = 'success';
                break;
                
            case 'query_data':
                $stmt = $connection->query("SELECT * FROM test_users ORDER BY id DESC LIMIT 10");
                $results = $stmt->fetchAll();
                
                $message = "✅ Consulta ejecutada. Registros encontrados: " . count($results);
                $messageType = 'success';
                break;
        }
        
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Obtener información del servidor
$serverInfo = [
    'PHP Version' => phpversion(),
    'Server Software' => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
    'Server Name' => $_SERVER['SERVER_NAME'] ?? 'N/A',
    'Server IP' => $_SERVER['SERVER_ADDR'] ?? 'N/A',
    'Client IP' => $_SERVER['REMOTE_ADDR'] ?? 'N/A',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Azure Web App - Prueba de Conexión DB</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.3em;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        .info-item strong {
            color: #667eea;
            display: block;
            margin-bottom: 5px;
        }
        
        .btn-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 600;
        }
        
        input[type="text"],
        input[type="email"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .db-config {
            background: #2d3748;
            color: #e2e8f0;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            overflow-x: auto;
        }
        
        .db-config div {
            margin: 5px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #667eea;
            color: white;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            border-top: 1px solid #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Azure Web App - DMZ VNet</h1>
            <p>Prueba de Integración con Azure MySQL Database</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Información del Servidor -->
            <div class="card">
                <h2>📊 Información del Servidor</h2>
                <div class="info-grid">
                    <?php foreach ($serverInfo as $key => $value): ?>
                        <div class="info-item">
                            <strong><?php echo htmlspecialchars($key); ?></strong>
                            <span><?php echo htmlspecialchars($value); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Configuración de Base de Datos -->
            <div class="card">
                <h2>🔧 Configuración de Base de Datos</h2>
                <div class="db-config">
                    <div><strong>Host:</strong> <?php echo DB_HOST; ?></div>
                    <div><strong>Port:</strong> <?php echo DB_PORT; ?></div>
                    <div><strong>Usuario:</strong> <?php echo DB_USER; ?></div>
                    <div><strong>SSL Mode:</strong> Required</div>
                    <div><strong>Red:</strong> DMZ Subnet → PRD (Port 3306)</div>
                </div>
            </div>
            
            <!-- Pruebas de Conexión -->
            <div class="card">
                <h2>🔌 Pruebas de Conexión</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="test_connection">
                    <button type="submit">Probar Conexión a MySQL</button>
                </form>
            </div>
            
            <!-- Crear Tabla -->
            <div class="card">
                <h2>📋 Crear Tabla de Prueba</h2>
                <p style="margin-bottom: 15px; color: #666;">Crea una tabla 'test_users' para realizar pruebas.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="create_table">
                    <button type="submit">Crear Tabla</button>
                </form>
            </div>
            
            <!-- Insertar Datos -->
            <div class="card">
                <h2>➕ Insertar Datos</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="insert_data">
                    <div class="form-group">
                        <label for="nombre">Nombre:</label>
                        <input type="text" id="nombre" name="nombre" required placeholder="Ingresa un nombre">
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required placeholder="correo@ejemplo.com">
                    </div>
                    <button type="submit">Insertar Registro</button>
                </form>
            </div>
            
            <!-- Consultar Datos -->
            <div class="card">
                <h2>📖 Consultar Datos</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="query_data">
                    <button type="submit">Ver Últimos 10 Registros</button>
                </form>
                
                <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'query_data' && $connection):
                    try {
                        $stmt = $connection->query("SELECT * FROM test_users ORDER BY id DESC LIMIT 10");
                        $results = $stmt->fetchAll();
                        
                        if (count($results) > 0):
                ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Fecha Registro</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['fecha_registro']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php
                        else:
                            echo "<p style='margin-top: 15px; color: #666;'>No hay registros en la tabla.</p>";
                        endif;
                    } catch (Exception $e) {
                        echo "<p style='margin-top: 15px; color: #721c24;'>Error al consultar: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                endif;
                ?>
            </div>
            
            <!-- Información de Red -->
            <div class="card">
                <h2>🌐 Configuración de Red (NSG)</h2>
                <div class="db-config">
                    <div><strong>Subred Origen:</strong> DMZ Subnet</div>
                    <div><strong>Tráfico Permitido:</strong></div>
                    <div style="margin-left: 20px;">→ PRD Subnet (MySQL: 3306)</div>
                    <div style="margin-left: 20px;">→ PRD Subnet (PostgreSQL: 5432)</div>
                    <div><strong>Tráfico Denegado:</strong></div>
                    <div style="margin-left: 20px;">✗ CTG Subnet</div>
                    <div style="margin-left: 20px;">✗ LAN Subnet</div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>Azure App Service Plan (Linux) | Integración VNet | Rúbrica 2</p>
            <p style="margin-top: 5px; font-size: 0.9em;">
                © <?php echo date('Y'); ?> - Prueba de Conectividad MySQL en Azure
            </p>
        </div>
    </div>
</body>
</html>
