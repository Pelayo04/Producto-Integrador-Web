<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Carpeta de subidas (la misma que contactos)
$uploadDir = '../uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($method == 'POST') {
    // Ya no usamos json_decode, usamos $_POST y $_FILES
    $id = $_POST['id'] ?? null;
    $nombre = $_POST['nombre'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!$id || empty($nombre) || empty($correo)) {
        http_response_code(400);
        echo json_encode(["message" => "Faltan datos requeridos."]);
        exit();
    }

    try {
        // 1. Manejo de la imagen
        $rutaImagen = null;
        if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
            $nombreArchivo = "user_" . $id . "_" . time() . "." . $ext; // Nombre único por usuario y tiempo
            $rutaDestino = $uploadDir . $nombreArchivo;
            
            if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $rutaDestino)) {
                $rutaImagen = 'uploads/' . $nombreArchivo;
            }
        }

        // 2. Construcción dinámica de la consulta SQL
        $sql = "UPDATE usuarios SET nombre = ?, correo = ?";
        $params = [$nombre, $correo];

        // Si hay contraseña nueva
        if (!empty($password)) {
             // NOTA: Por seguridad, deberías usar password_hash($password, PASSWORD_DEFAULT) aquí.
             // Si no lo usas en el login, usa la variable directa: $password
            $sql .= ", password = ?";
            $params[] = $password;
        }

        // Si hay foto nueva
        if ($rutaImagen) {
            $sql .= ", foto = ?";
            $params[] = $rutaImagen;
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        // 3. Ejecutar consulta
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // 4. Obtener la foto actual de la BD para devolverla al cliente
        // Esto es necesario porque si no se subió foto nueva, debemos devolver la que ya estaba.
        $stmtFoto = $pdo->prepare("SELECT foto FROM usuarios WHERE id = ?");
        $stmtFoto->execute([$id]);
        $fotoActual = $stmtFoto->fetchColumn();

        echo json_encode([
            "success" => true,
            "message" => "Perfil actualizado correctamente.",
            "user" => [
                "nombre" => $nombre,
                "correo" => $correo,
                "foto" => $fotoActual // Devolvemos la ruta de la foto (nueva o vieja)
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error BD: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Método no permitido"]);
}
?>