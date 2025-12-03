<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS"); // Quitamos PUT de aquí
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

// Carpeta donde se guardarán las fotos (sube un nivel y busca uploads)
$uploadDir = '../uploads/'; 

// Crear carpeta si no existe
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

try {
    switch ($method) {
        case 'GET':
            // ==========================================
            // 1. OBTENER CONTACTOS (GET) - Sin cambios
            // ==========================================
            $filtro = $_GET['filtro'] ?? '';

            $sql = "SELECT id, nombre, apellido, telefono, correo, direccion, imagen FROM contactos";

            if ($filtro) {
                $sql .= " WHERE nombre LIKE ? OR apellido LIKE ?";
                $filtro = "%" . $filtro . "%";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$filtro, $filtro]);
            } else {
                $stmt = $pdo->query($sql);
            }

            $contactos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode($contactos);
            break;

        case 'POST':
            // ==========================================
            // 2. AGREGAR Y EDITAR (POST) - CAMBIO IMPORTANTE
            // ==========================================
            // Ya no usamos json_decode porque llegan datos de formulario (FormData)
            
            $accion = $_POST['accion'] ?? 'crear'; // 'crear' o 'editar'
            $nombre = $_POST['nombre'] ?? '';
            $apellido = $_POST['apellido'] ?? '';
            $telefono = $_POST['telefono'] ?? '';
            $correo = $_POST['correo'] ?? '';
            $direccion = $_POST['direccion'] ?? '';

            // Validación básica
            if (empty($nombre) || empty($apellido) || empty($telefono) || empty($correo)) {
                http_response_code(400);
                echo json_encode(["message" => "Faltan datos requeridos."]);
                break;
            }

            // --- LÓGICA DE SUBIDA DE IMAGEN ---
            $rutaImagen = null;
            
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                // Generar nombre único para evitar duplicados
                $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                $nombreArchivo = uniqid() . "_" . time() . "." . $ext;
                $rutaDestino = $uploadDir . $nombreArchivo;
                
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
                    // Guardamos la ruta relativa para la BD (ej: uploads/foto.jpg)
                    $rutaImagen = 'uploads/' . $nombreArchivo;
                }
            }

            // --- CASO 1: CREAR NUEVO ---
            if ($accion === 'crear') {
                // Si no subió foto, ponemos la default
                $imgFinal = $rutaImagen ? $rutaImagen : 'default-user.jpg';

                $sql = "INSERT INTO contactos (nombre, apellido, telefono, correo, direccion, imagen) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $apellido, $telefono, $correo, $direccion, $imgFinal]);

                http_response_code(201);
                echo json_encode(["message" => "Contacto creado exitosamente.", "id" => $pdo->lastInsertId()]);
            
            // --- CASO 2: EDITAR EXISTENTE ---
            } elseif ($accion === 'editar') {
                $id = $_POST['id'] ?? null;
                
                if (!$id) {
                    http_response_code(400);
                    echo json_encode(["message" => "Falta el ID para editar."]);
                    break;
                }

                if ($rutaImagen) {
                    // Si el usuario subió una imagen NUEVA, actualizamos todo INCLUYENDO la imagen
                    $sql = "UPDATE contactos SET nombre=?, apellido=?, telefono=?, correo=?, direccion=?, imagen=? WHERE id=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $apellido, $telefono, $correo, $direccion, $rutaImagen, $id]);
                } else {
                    // Si NO subió imagen, actualizamos todo EXCEPTO la imagen (conserva la anterior)
                    $sql = "UPDATE contactos SET nombre=?, apellido=?, telefono=?, correo=?, direccion=? WHERE id=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $apellido, $telefono, $correo, $direccion, $id]);
                }

                http_response_code(200);
                echo json_encode(["message" => "Contacto actualizado correctamente."]);
            }
            break;

        case 'DELETE':
            // ==========================================
            // 3. ELIMINAR CONTACTO (DELETE) - Sin cambios
            // ==========================================
            $id = $_GET['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(["message" => "Falta el ID para eliminar."]);
                break;
            }

            // Opcional: Podrías buscar la imagen antes de borrar para eliminar el archivo de la carpeta uploads
            // pero para mantenerlo simple, solo borramos de la base de datos por ahora.

            $sql = "DELETE FROM contactos WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(["message" => "Contacto eliminado."]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Contacto no encontrado."]);
            }
            break;

        case 'OPTIONS':
            http_response_code(200);
            exit();

        default:
            http_response_code(405);
            echo json_encode(["message" => "Método no permitido."]);
            break;
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error del servidor: " . $e->getMessage()]);
}
?>