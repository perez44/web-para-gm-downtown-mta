<?php
header('Content-Type: application/json');
require_once "../auxiliar.php";
require_once __DIR__ . '/../includes/MailHelper.php';

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// Acción 1: Solicitar recuperación por email
if ($action === 'request_recovery_email') {
    $email = sanitizarEntrada($data['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Correo electrónico inválido']);
        exit;
    }
    
    // Generar código
    $codigo = strtoupper(bin2hex(random_bytes(3)));
    
    // Guardar código en BD
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error de conexión']);
        exit;
    }
    
    // Buscar usuario por email - PRIMERO en user_emails, si no encuentra LUEGO en wcf1_user
    $sql = "SELECT ue.userID FROM user_emails ue 
            WHERE ue.email = ? AND ue.isPrimary = 1 LIMIT 1";
    
    $userID = null;
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $userID);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
    
    // Si no encuentra en user_emails, buscar en wcf1_user (tabla antigua)
    if (!$userID) {
        $sql = "SELECT userID FROM wcf1_user WHERE email = ? LIMIT 1";
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $userID);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    
    if (!$userID) {
        mysqli_close($enlace);
        // No revelar si el email existe o no por seguridad
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Si el correo está registrado, recibirás un código', 'code' => $codigo, 'email' => $email]);
        exit;
    }
    
    // Guardar código de recuperación
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));
    $sql = "INSERT INTO verification_codes (userID, code, codeType, email, expiresAt) 
            VALUES (?, ?, 'account_recovery', ?, ?)";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "isss", $userID, $codigo, $email, $expiresAt);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            
            // Enviar email con código
            try {
                $mailHelper = new MailHelper();
                $resultadoMail = $mailHelper->enviarCodigoVerificacion($email, $codigo, 'account_recovery');
                
                mysqli_close($enlace);
                
                if (!$resultadoMail['success']) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Error al enviar el código: ' . $resultadoMail['error']]);
                    exit;
                }
                
                registrarLog('RECUPERACION_SOLICITADA_EMAIL', $userID, "Email: $email");
                echo json_encode(['success' => true, 'message' => 'Código de recuperación enviado a tu correo', 'code' => $codigo, 'email' => $email]);
                exit;
            } catch (Throwable $e) {
                mysqli_close($enlace);
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error al enviar email: ' . $e->getMessage()]);
                exit;
            }
        }
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al procesar solicitud']);
    exit;
}

// Acción 2: Verificar código (solo verificación, sin cambiar contraseña)
if ($action === 'verify_recovery_code') {
    $email = sanitizarEntrada($data['email'] ?? '');
    $codigo = sanitizarEntrada($data['code'] ?? '');
    
    if (empty($email) || empty($codigo)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Código o email faltante']);
        exit;
    }
    
    // Verificar código en base de datos
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error de conexión']);
        exit;
    }
    
    // Buscar código válido exacto (DEBE coincidir el código)
    $sql = "SELECT vc.codeID, vc.userID FROM verification_codes vc
            WHERE vc.email = ? AND vc.code = ? AND vc.codeType = 'account_recovery' 
            AND vc.expiresAt > NOW() AND vc.isUsed = 0
            LIMIT 1";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ss", $email, $codigo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $codeID, $userID);
        
        if (mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            
            // Código es válido, guardar en sesión para después
            $_SESSION['recovery_email_valid'] = true;
            $_SESSION['recovery_email_userID'] = $userID;
            $_SESSION['recovery_email_codeID'] = $codeID;
            $_SESSION['recovery_email_time'] = time();
            
            registrarLog('CODIGO_RECUPERACION_VERIFICADO', $userID, "Email: $email");
            echo json_encode(['success' => true, 'message' => 'Código verificado correctamente']);
            exit;
        }
        
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Código de verificación inválido o expirado']);
    exit;
}

// Acción 3: Cambiar contraseña después de código verificado
if ($action === 'change_recovery_password') {
    // Verificar que el código fue validado en esta sesión (max 30 minutos)
    if (!isset($_SESSION['recovery_email_valid']) || !isset($_SESSION['recovery_email_userID']) || !isset($_SESSION['recovery_email_codeID'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Sesión de recuperación inválida']);
        exit;
    }
    
    // Verificar que no haya pasado mucho tiempo
    if (time() - $_SESSION['recovery_email_time'] > 1800) { // 30 minutos
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Sesión de recuperación expirada']);
        exit;
    }
    
    $nuevaPassword = $data['new_password'] ?? '';
    $confirmarPassword = $data['confirm_password'] ?? '';
    
    if (empty($nuevaPassword) || empty($confirmarPassword)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Contraseña incompleta']);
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
    
    $userID = $_SESSION['recovery_email_userID'];
    $codeID = $_SESSION['recovery_email_codeID'];
    
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error de conexión']);
        exit;
    }
    
    // Marcar código como usado
    $sql = "UPDATE verification_codes SET isUsed = 1 WHERE codeID = ?";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $codeID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    // Cambiar contraseña
    $salt = sha1(mt_rand());
    $password = sha1($nuevaPassword);
    $password = $salt . $password;
    $password = sha1($password);
    $password = $salt . $password;
    $password = sha1($password);
    
    $sqlUpdate = "UPDATE wcf1_user SET password = ?, salt = ? WHERE userID = ?";
    if ($stmtUpdate = mysqli_prepare($enlace, $sqlUpdate)) {
        mysqli_stmt_bind_param($stmtUpdate, "ssi", $password, $salt, $userID);
        
        if (mysqli_stmt_execute($stmtUpdate)) {
            mysqli_stmt_close($stmtUpdate);
            mysqli_close($enlace);
            
            // Limpiar sesión de recuperación
            unset($_SESSION['recovery_email_valid']);
            unset($_SESSION['recovery_email_userID']);
            unset($_SESSION['recovery_email_codeID']);
            unset($_SESSION['recovery_email_time']);
            
            registrarLog('CONTRASEÑA_RECUPERADA_EMAIL', $userID, "Contraseña cambiada por recuperación de email");
            echo json_encode(['success' => true, 'message' => 'Contraseña cambiada exitosamente']);
            exit;
        }
        mysqli_stmt_close($stmtUpdate);
    }
    
    mysqli_close($enlace);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al cambiar la contraseña']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Acción no válida']);
?>
