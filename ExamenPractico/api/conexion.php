<?php
// Define los parámetros de conexión
$host = 'localhost'; // El servidor de XAMPP
$db   = 'agenda';    // Nombre de la BD
$user = 'root';      // Usuario por defecto de XAMPP
$pass = '';          // Contraseña por defecto de XAMPP (vacía)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Si la conexión falla, se detiene la ejecución y se muestra el error
     http_response_code(500);
     die("Error de conexión a la BD: " . $e->getMessage());
}
?>