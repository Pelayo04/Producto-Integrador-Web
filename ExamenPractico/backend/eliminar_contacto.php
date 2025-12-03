<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/../conexion.php";

$id = $_POST["id"] ?? 0;

$sql = $conexion->prepare("DELETE FROM contactos WHERE id=?");
$sql->bind_param("i", $id);
$ok = $sql->execute();

echo json_encode(["success" => $ok]);
?>
