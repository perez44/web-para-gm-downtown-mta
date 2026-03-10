<?php
require_once "../auxiliar.php";

header('Content-Type: application/json');

if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Contraseña requerida']);
    exit;
}

$userID = $_SESSION['userID'];
$password = $data['password'];

// Obtener contraseña del usuario
$enlace = obtenerEnlaceADBIG();
if (!$enlace) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de conexión']);
    exit;
}

$sql = "SELECT password FROM users WHERE userID = ?";
$stmt = mysqli_prepare($enlace, $sql);
mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $hashedPassword);

if (mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    
    if (password_verify($password, $hashedPassword)) {
        // Generar código de verificación
        $correo = obtenerCorreoUsuario($userID);
        if ($correo) {
            $resultado = generarCodigoVerificacion($userID, $correo, 'password_change');
            if ($resultado['success']) {
                // Enviar correo (se haría desde el cliente con EmailJS)
                echo json_encode(['success' => true, 'code' => $resultado['code']]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error al generar código']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'No hay correo registrado']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Contraseña incorrecta']);
    }
} else {
    mysqli_stmt_close($stmt);
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
}

mysqli_close($enlace);
?>
