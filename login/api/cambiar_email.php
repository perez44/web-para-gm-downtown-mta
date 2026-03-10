<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/error_api.log');

require_once "../auxiliar.php";
require_once __DIR__ . '/../includes/MailHelper.php';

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

// Acción NUEVA: Solicitar verificación del correo actual
if ($action === 'request_verify_current_email') {
    try {
        $enlace = obtenerEnlaceADBIG();
        if (!$enlace) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error de conexión a base de datos']);
            exit;
        }
        
        // Obtener correo actual del usuario desde tabla user_emails (isPrimary = 1)
        $sql = "SELECT email FROM user_emails WHERE userID = ? AND isPrimary = 1 LIMIT 1";
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $userID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $emailActual);
            
            if (!mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No se encontró correo registrado']);
                exit;
            }
            mysqli_stmt_close($stmt);
        }
        
        if (empty($emailActual)) {
            mysqli_close($enlace);
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'No se encontró correo registrado']);
            exit;
        }
        
        // Generar código de verificación
        $codigo = strtoupper(bin2hex(random_bytes(3)));
        
        // Guardar código en variable de sesión
        $_SESSION['verify_email_code'] = [
            'code' => $codigo,
            'timestamp' => time(),
            'expires' => time() + 1800 // 30 minutos
        ];
        
        // Enviar código al correo actual
        $mailHelper = new MailHelper();
        $resultadoMail = $mailHelper->enviarCodigoVerificacion($emailActual, $codigo, 'email_change');
        
        mysqli_close($enlace);
        
        if (!$resultadoMail['success']) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al enviar email: ' . $resultadoMail['error']]);
            exit;
        }
        
        echo json_encode(['success' => true, 'message' => 'Código enviado', 'code' => $codigo]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Acción NUEVA: Verificar código del correo actual
if ($action === 'verify_current_email') {
    $codigo = sanitizarEntrada($data['code'] ?? '');
    
    if (empty($codigo)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Código no proporcionado']);
        exit;
    }
    
    // Verificar código en sesión
    if (!isset($_SESSION['verify_email_code'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No hay solicitud de verificación activa']);
        exit;
    }
    
    $sessionData = $_SESSION['verify_email_code'];
    
    // Verificar expiración
    if (time() > $sessionData['expires']) {
        unset($_SESSION['verify_email_code']);
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Código expirado. Por favor intenta nuevamente.']);
        exit;
    }
    
    // Verificar código
    if ($codigo !== $sessionData['code']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Código incorrecto']);
        exit;
    }
    
    // Código verificado - marcar en sesión
    $_SESSION['email_identity_verified'] = true;
    unset($_SESSION['verify_email_code']);
    
    registrarLog('EMAIL_VERIFICATION_REQUESTED', $userID, 'Usuario verificó su identidad para cambiar correo');
    echo json_encode(['success' => true, 'message' => 'Identidad verificada']);
    exit;
}

// Acción 1: Solicitar cambio de email (genera código)
if ($action === 'request_email_change') {
    // Verificar que el usuario haya verificado su identidad
    if (!isset($_SESSION['email_identity_verified']) || $_SESSION['email_identity_verified'] !== true) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Debes verificar tu identidad primero']);
        exit;
    }
    
    $nuevoEmail = sanitizarEntrada($data['email'] ?? '');
    
    if (empty($nuevoEmail) || !filter_var($nuevoEmail, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Correo electrónico inválido']);
        exit;
    }
    
    // Generar código de verificación
    $resultado = enviarCodigoVerificacionEmail($userID, $nuevoEmail, 'email_change');
    
    if (is_array($resultado) && isset($resultado['success']) && $resultado['success']) {
        // Guardar el email temporal sin verificar
        try {
            guardarNuevoEmail($userID, $nuevoEmail, $resultado['code']);
            // Limpiar flag de verificación después de completar el cambio
            unset($_SESSION['email_identity_verified']);
            echo json_encode(['success' => true, 'message' => 'Código de verificación enviado', 'code' => $resultado['code']]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        http_response_code(500);
        $error_msg = (is_array($resultado) && isset($resultado['error'])) ? $resultado['error'] : 'Error desconocido al enviar email';
        echo json_encode(['success' => false, 'error' => $error_msg]);
    }
    exit;
}

// Acción 2: Verificar código y confirmar cambio de email
if ($action === 'verify_email_code') {
    $email = sanitizarEntrada($data['email'] ?? '');
    $codigo = sanitizarEntrada($data['code'] ?? '');
    
    if (empty($email) || empty($codigo)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
        exit;
    }
    
    $resultado = verificarEmailConCodigo($userID, $email, $codigo);
    
    if ($resultado['success']) {
        echo json_encode(['success' => true, 'message' => $resultado['message']]);
        registrarLog('EMAIL_CAMBIADO', $userID, "Email cambiado a: $email");
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $resultado['error']]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Acción no válida']);
?>
