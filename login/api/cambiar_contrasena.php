<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once "../auxiliar.php";

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$userID = $_SESSION['userID'];
$action = $data['action'] ?? '';

// Acción 1: Solicitar cambio de contraseña (verifica contraseña actual y genera código)
if ($action === 'request_password_change') {
    $contraseñaActual = $data['current_password'] ?? '';
    
    if (empty($contraseñaActual)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Contraseña actual requerida']);
        exit;
    }
    
    // Verificar que la contraseña actual sea correcta
    if (!verificarContraseñaUsuario($userID, $contraseñaActual)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Contraseña actual incorrecta']);
        exit;
    }
    
    // Obtener email del usuario
    $email = obtenerCorreoUserID($userID);
    
    if (!$email) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No hay correo electrónico registrado. Por favor configúralo primero.']);
        exit;
    }
    
    // Generar código de verificación
    $resultado = enviarCodigoVerificacionEmail($userID, $email, 'password_change');
    
    if (is_array($resultado) && isset($resultado['success']) && $resultado['success']) {
        echo json_encode(['success' => true, 'message' => 'Código de verificación enviado a tu correo', 'code' => $resultado['code'], 'email' => $email]);
    } else {
        http_response_code(500);
        $error_msg = (is_array($resultado) && isset($resultado['error'])) ? $resultado['error'] : 'Error desconocido al enviar email';
        echo json_encode(['success' => false, 'error' => $error_msg]);
    }
    exit;
}

// Acción 2: Verificar código y cambiar contraseña
if ($action === 'verify_and_change_password') {
    $codigo = sanitizarEntrada($data['code'] ?? '');
    $nuevaPassword = $data['new_password'] ?? '';
    $confirmarPassword = $data['confirm_password'] ?? '';
    
    if (empty($codigo) || empty($nuevaPassword) || empty($confirmarPassword)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
        exit;
    }
    
    if ($nuevaPassword !== $confirmarPassword) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Las contraseñas no coinciden']);
        exit;
    }
    
    if (strlen($nuevaPassword) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres']);
        exit;
    }
    
    // Cambiar contraseña con verificación
    $resultado = cambiarContraseñaConVerificacion($userID, $codigo, $nuevaPassword);
    
    if ($resultado['success']) {
        echo json_encode(['success' => true, 'message' => $resultado['message']]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $resultado['error']]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Acción no válida']);
?>
