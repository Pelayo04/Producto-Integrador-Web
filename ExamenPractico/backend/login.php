<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

require_once __DIR__ . "/../conexion.php";

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(["success" => false, "msg" => "Faltan datos"]);
    exit;
}

$stmt = $conexion->prepare("SELECT * FROM usuarios WHERE correo = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode(["success" => false, "msg" => "Usuario no encontrado"]);
    exit;
}

$user = $res->fetch_assoc();

if ($password !== $user['password']) {
    echo json_encode(["success" => false, "msg" => "Contraseña incorrecta"]);
    exit;
}

echo json_encode([
    "success" => true,
    "user" => [
        "nombre" => $user['nombre'],
        "correo" => $user['correo']
    ]
]);
