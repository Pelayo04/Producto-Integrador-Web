<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/../conexion.php";

// Datos
$nombre    = $_POST["nombre"]    ?? "";
$apellido  = $_POST["apellido"]  ?? "";
$telefono  = $_POST["telefono"]  ?? "";
$correo    = $_POST["correo"]    ?? "";
$direccion = $_POST["direccion"] ?? "";

// Imagen
$imgName = "default-user.jpg";

if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] == 0) {
    if (!is_dir(__DIR__ . "/uploads")) mkdir(__DIR__ . "/uploads");


    $imgName = time() . "_" . basename($_FILES["imagen"]["name"]);
    move_uploaded_file($_FILES["imagen"]["tmp_name"], __DIR__ . "/uploads/" . $imgName);
}

// Insertar
$sql = $conexion->prepare("INSERT INTO contactos 
    (nombre, apellido, telefono, correo, direccion, imagen)
    VALUES (?, ?, ?, ?, ?, ?)");

$ok = $sql->bind_param("ssssss", $nombre, $apellido, $telefono, $correo, $direccion, $imgName)
   && $sql->execute();

echo json_encode(["success" => $ok]);
?>
