<?php
// Permite que cualquier origen acceda
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
// Permite métodos POST y OPTIONS
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
// Permite los headers necesarios para JSON
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

// Manejo de solicitud OPTIONS (Preflight para CORS)
// Esto evita errores de conexión en algunos navegadores
if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Asegúrate de que el método sea POST
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Método no permitido."]);
    exit();
}

// Recibe los datos enviados en formato JSON
$data = json_decode(file_get_contents("php://input"));

// Validación simple de datos
if (!isset($data->correo) || !isset($data->password)) {
    http_response_code(400);
    echo json_encode(["message" => "Faltan correo o contraseña."]);
    exit();
}

$correo = $data->correo;
$password = $data->password;

try {
    // === MODIFICACIÓN IMPORTANTE ===
    // Agregamos ', foto' a la consulta SELECT para que el JS pueda mostrarla
    $sql = "SELECT id, nombre, correo, foto FROM usuarios WHERE correo = ? AND password = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$correo, $password]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        // Credenciales correctas
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "message" => "Inicio de sesión exitoso.",
            "user" => $usuario // Este objeto ahora contiene {id, nombre, correo, foto}
        ]);
    } else {
        // Credenciales incorrectas
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Correo o contraseña incorrectos."
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error del servidor: " . $e->getMessage()]);
}
?>