<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/../conexion.php";

$id        = $_POST["id"];
$nombre    = $_POST["nombre"];
$apellido  = $_POST["apellido"];
$telefono  = $_POST["telefono"];
$correo    = $_POST["correo"];
$direccion = $_POST["direccion"];

$imgName = null;

// Verificar si subieron nueva imagen
if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] == 0) {
    if (!is_dir(__DIR__ . "/uploads")) mkdir(__DIR__ . "/uploads");

    $imgName = time() . "_" . basename($_FILES["imagen"]["name"]);
    move_uploaded_file($_FILES["imagen"]["tmp_name"], __DIR__ . "/uploads/" . $imgName);
}

// Si subió nueva imagen → actualizar imagen también
if ($imgName) {
    $sql = $conexion->prepare("UPDATE contactos SET
        nombre=?, apellido=?, telefono=?, correo=?, direccion=?, imagen=?
        WHERE id=?");
    $sql->bind_param("ssssssi", $nombre, $apellido, $telefono, $correo, $direccion, $imgName, $id);
} else {
    $sql = $conexion->prepare("UPDATE contactos SET
        nombre=?, apellido=?, telefono=?, correo=?, direccion=?
        WHERE id=?");
    $sql->bind_param("sssssi", $nombre, $apellido, $telefono, $correo, $direccion, $id);
}

$ok = $sql->execute();

echo json_encode(["success" => $ok]);
?>
