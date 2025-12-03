<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/../conexion.php";

$sql = "SELECT id, nombre, apellido, telefono, correo, direccion, imagen
        FROM contactos";
$res = $conexion->query($sql);

$contactos = [];
while ($row = $res->fetch_assoc()) {
    $contactos[] = $row;
}

echo json_encode($contactos);
?>
