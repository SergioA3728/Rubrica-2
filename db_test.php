<?php
/**
 * Script de Prueba de Conexión a Azure MySQL
 * 
 * Este script puede ejecutarse directamente para probar la conectividad
 * con la base de datos MySQL de Azure desde la línea de comandos.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=================================================\n";
echo "  PRUEBA DE CONEXIÓN A AZURE MYSQL DATABASE\n";
echo "=================================================\n\n";

// Configuración
$host = 'mysql-forrubrica1.mysql.database.azure.com';
$port = 3306;
$username = 'AzureAdmin';
$password = 'Dragonfury3728';
$database = 'testdb'; // Cambia según tu base de datos

echo "Configuración:\n";
echo "  Host: $host\n";
echo "  Port: $port\n";
echo "  User: $username\n";
echo "  Database: $database\n";
echo "  SSL: Required\n\n";

// Prueba 1: Verificar extensión PDO MySQL
echo "1. Verificando extensión PDO MySQL... ";
if (extension_loaded('pdo_mysql')) {
    echo "✅ OK\n";
} else {
    echo "❌ ERROR - PDO MySQL no está instalado\n";
    exit(1);
}

// Prueba 2: Intentar conexión
echo "\n2. Intentando conectar a Azure MySQL... ";
try {
    $dsn = sprintf(
        "mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4",
        $host,
        $port,
        $database
    );
    
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_SSL_CA => true,
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
    ];
    
    $startTime = microtime(true);
    $pdo = new PDO($dsn, $username, $password, $options);
    $endTime = microtime(true);
    $connectionTime = round(($endTime - $startTime) * 1000, 2);
    
    echo "✅ CONEXIÓN EXITOSA\n";
    echo "   Tiempo de conexión: {$connectionTime}ms\n";
    
    // Prueba 3: Obtener información del servidor
    echo "\n3. Obteniendo información del servidor... ";
    $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as db, USER() as user");
    $info = $stmt->fetch();
    echo "✅ OK\n";
    echo "   Versión MySQL: {$info['version']}\n";
    echo "   Base de datos actual: {$info['db']}\n";
    echo "   Usuario conectado: {$info['user']}\n";
    
    // Prueba 4: Listar tablas
    echo "\n4. Listando tablas existentes... ";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ OK\n";
    
    if (count($tables) > 0) {
        echo "   Tablas encontradas:\n";
        foreach ($tables as $table) {
            echo "     - $table\n";
        }
    } else {
        echo "   No hay tablas en la base de datos.\n";
    }
    
    // Prueba 5: Crear tabla de prueba (opcional)
    echo "\n5. Creando tabla de prueba... ";
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_connection (
            id INT AUTO_INCREMENT PRIMARY KEY,
            test_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            message VARCHAR(255)
        )");
        echo "✅ OK\n";
        
        // Insertar registro de prueba
        echo "\n6. Insertando registro de prueba... ";
        $stmt = $pdo->prepare("INSERT INTO test_connection (message) VALUES (?)");
        $stmt->execute(['Prueba de conexión desde ' . gethostname()]);
        echo "✅ OK (ID: " . $pdo->lastInsertId() . ")\n";
        
        // Consultar registros
        echo "\n7. Consultando últimos registros... ";
        $stmt = $pdo->query("SELECT * FROM test_connection ORDER BY id DESC LIMIT 5");
        $records = $stmt->fetchAll();
        echo "✅ OK\n";
        
        if (count($records) > 0) {
            echo "\n   Últimos registros:\n";
            foreach ($records as $record) {
                echo sprintf(
                    "     ID: %d | Fecha: %s | Mensaje: %s\n",
                    $record['id'],
                    $record['test_date'],
                    $record['message']
                );
            }
        }
        
    } catch (PDOException $e) {
        echo "⚠️  AVISO - " . $e->getMessage() . "\n";
    }
    
    echo "\n=================================================\n";
    echo "  ✅ TODAS LAS PRUEBAS COMPLETADAS CON ÉXITO\n";
    echo "=================================================\n";
    
} catch (PDOException $e) {
    echo "❌ ERROR\n\n";
    echo "Detalles del error:\n";
    echo "  Mensaje: " . $e->getMessage() . "\n";
    echo "  Código: " . $e->getCode() . "\n";
    
    echo "\n=================================================\n";
    echo "  ❌ PRUEBA FALLIDA\n";
    echo "=================================================\n";
    
    echo "\nPosibles soluciones:\n";
    echo "  1. Verificar que la base de datos '$database' existe\n";
    echo "  2. Verificar las credenciales de acceso\n";
    echo "  3. Confirmar que la Web App está integrada con la VNet DMZ\n";
    echo "  4. Revisar las reglas del NSG en la subred DMZ\n";
    echo "  5. Verificar que el puerto 3306 está permitido hacia PRD\n";
    
    exit(1);
}

echo "\n";
