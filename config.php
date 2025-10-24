<?php
/**
 * Archivo de Configuración para Azure MySQL Database
 * 
 * Este archivo contiene todas las credenciales y configuraciones
 * necesarias para conectarse a la base de datos MySQL en Azure.
 */

// Configuración de Base de Datos Azure MySQL
return [
    'database' => [
        'host' => 'mysql-forrubrica1.mysql.database.azure.com',
        'port' => 3306,
        'username' => 'AzureAdmin',
        'password' => 'Dragonfury3728',
        'database' => 'testdb', // Cambia esto al nombre de tu base de datos
        'charset' => 'utf8mb4',
        'ssl' => [
            'enabled' => true,
            'verify_server_cert' => false
        ]
    ],
    
    // Configuración de Red Virtual
    'network' => [
        'subnet' => 'DMZ',
        'vnet' => 'DMZ VNet',
        'allowed_ports' => [
            'mysql' => 3306,
            'postgresql' => 5432
        ]
    ],
    
    // Configuración de la Aplicación
    'app' => [
        'name' => 'Azure Web App - Prueba DB',
        'environment' => 'production',
        'debug' => false
    ]
];
