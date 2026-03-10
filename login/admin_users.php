<?php
require_once "auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];

// Verificar si tiene acceso a admin (Rol 1 o Staff)
$esRol1 = esRol1($userID);
$tieneAccesoStaff = tieneAccesoStaff($userID);

if (!$esRol1 && !$tieneAccesoStaff) {
    header('Location: dashboard.php');
    exit();
}

// Procesar acciones de administración
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    switch ($accion) {
        case 'editar_usuario':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $campo = $_POST['campo'] ?? '';
            $valor = $_POST['valor'] ?? '';
            
            if ($targetUserID > 0 && !empty($campo)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Validar campos editables
                    $camposPermitidos = ['username', 'banned', 'vipDays', 'lastIP'];
                    if (in_array($campo, $camposPermitidos)) {
                        $sql = "UPDATE wcf1_user SET $campo = ? WHERE userID = ?";
                        if ($stmt = mysqli_prepare($enlace, $sql)) {
                            mysqli_stmt_bind_param($stmt, "si", $valor, $targetUserID);
                            if (mysqli_stmt_execute($stmt)) {
                                $mensaje = "Usuario actualizado correctamente";
                                $tipoMensaje = "success";
                                registrarLog('ADMIN_EDIT_USER', $userID, "Campo: $campo, Valor: $valor, Target: $targetUserID");
                            } else {
                                $mensaje = "Error al actualizar usuario";
                                $tipoMensaje = "error";
                            }
                            mysqli_stmt_close($stmt);
                        }
                    } else {
                        $mensaje = "Campo no permitido";
                        $tipoMensaje = "error";
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'editar_personaje':
            $characterID = intval($_POST['character_id'] ?? 0);
            $campo = $_POST['campo'] ?? '';
            $valor = $_POST['valor'] ?? '';
            
            if ($characterID > 0 && !empty($campo)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Validar campos editables de personajes
                    $camposPermitidos = ['characterName', 'money', 'banco', 'nivel', 'health', 'horas'];
                    if (in_array($campo, $camposPermitidos)) {
                        $sql = "UPDATE characters SET $campo = ? WHERE characterID = ?";
                        if ($stmt = mysqli_prepare($enlace, $sql)) {
                            mysqli_stmt_bind_param($stmt, "si", $valor, $characterID);
                            if (mysqli_stmt_execute($stmt)) {
                                $mensaje = "Personaje actualizado correctamente";
                                $tipoMensaje = "success";
                                registrarLog('ADMIN_EDIT_CHAR', $userID, "CharacterID: $characterID, Campo: $campo, Valor: $valor");
                            } else {
                                $mensaje = "Error al actualizar personaje";
                                $tipoMensaje = "error";
                            }
                            mysqli_stmt_close($stmt);
                        }
                    } else {
                        $mensaje = "Campo no permitido";
                        $tipoMensaje = "error";
                    }
                    mysqli_close($enlace);
                }
            }
            break;
        
        case 'banear_usuario':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $razon = sanitizarEntrada($_POST['razon'] ?? 'Sin especificar');
            
            if ($targetUserID > 0) {
                if (banearUsuario($targetUserID, $razon, $userID)) {
                    $mensaje = "Usuario baneado correctamente";
                    $tipoMensaje = "success";
                    
                    // Enviar email de notificación de ban
                    $enlace = obtenerEnlaceADBIG();
                    if ($enlace) {
                        // Obtener email del usuario
                        $sqlEmail = "SELECT email FROM user_emails WHERE userID = ? AND isPrimary = 1 LIMIT 1";
                        $userEmail = null;
                        if ($stmtEmail = mysqli_prepare($enlace, $sqlEmail)) {
                            mysqli_stmt_bind_param($stmtEmail, "i", $targetUserID);
                            mysqli_stmt_execute($stmtEmail);
                            mysqli_stmt_bind_result($stmtEmail, $userEmail);
                            mysqli_stmt_fetch($stmtEmail);
                            mysqli_stmt_close($stmtEmail);
                        }
                        
                        // Obtener nombre del usuario baneado
                        $sqlUser = "SELECT username FROM wcf1_user WHERE userID = ? LIMIT 1";
                        $bannedUsername = "Desconocido";
                        if ($stmtUser = mysqli_prepare($enlace, $sqlUser)) {
                            mysqli_stmt_bind_param($stmtUser, "i", $targetUserID);
                            mysqli_stmt_execute($stmtUser);
                            mysqli_stmt_bind_result($stmtUser, $bannedUsername);
                            mysqli_stmt_fetch($stmtUser);
                            mysqli_stmt_close($stmtUser);
                        }
                        
                        // Obtener nombre del admin
                        $sqlAdmin = "SELECT username FROM wcf1_user WHERE userID = ? LIMIT 1";
                        $adminName = "Staff";
                        if ($stmtAdmin = mysqli_prepare($enlace, $sqlAdmin)) {
                            mysqli_stmt_bind_param($stmtAdmin, "i", $userID);
                            mysqli_stmt_execute($stmtAdmin);
                            mysqli_stmt_bind_result($stmtAdmin, $adminName);
                            mysqli_stmt_fetch($stmtAdmin);
                            mysqli_stmt_close($stmtAdmin);
                        }
                        
                        mysqli_close($enlace);
                        
                        // Enviar email si tenemos email válido
                        if ($userEmail && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                            require_once __DIR__ . '/includes/MailHelper.php';
                            $mailHelper = new MailHelper();
                            
                            $asunto = "Tu cuenta ha sido baneada";
                            $cuerpo = "
                                <!DOCTYPE html>
                                <html>
                                <head>
                                    <meta charset='UTF-8'>
                                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                                    <style>
                                        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; background-color: #f5f5f5; margin: 0; padding: 20px; }
                                        .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                                        .header { background: linear-gradient(135deg, #c62828 0%, #b71c1c 100%); color: white; padding: 30px; text-align: center; }
                                        .header h1 { margin: 0; font-size: 28px; font-weight: 600; }
                                        .content { padding: 30px; }
                                        .alert-box { background-color: #ffebee; border-left: 4px solid #c62828; padding: 15px; margin: 20px 0; border-radius: 4px; }
                                        .details { background-color: #fafafa; padding: 20px; border-radius: 4px; margin: 20px 0; }
                                        .detail-row { margin: 12px 0; line-height: 1.6; }
                                        .label { font-weight: 600; color: #333; min-width: 150px; display: inline-block; }
                                        .value { color: #666; font-weight: 500; }
                                        .footer { background-color: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
                                        .footer p { margin: 5px 0; }
                                    </style>
                                </head>
                                <body>
                                    <div class='container'>
                                        <div class='header'>
                                            <h1>🚫 Tu Cuenta Ha Sido Baneada</h1>
                                        </div>
                                        <div class='content'>
                                            <div class='alert-box'>
                                                <strong>⚠️ IMPORTANTE:</strong> Tu cuenta ha sido baneada del servidor.
                                            </div>
                                            <p>Hola " . htmlspecialchars($bannedUsername, ENT_QUOTES, 'UTF-8') . ",</p>
                                            <p>Te informamos que tu cuenta ha sido baneada del servidor. A continuación encontrarás los detalles:</p>
                                            <div class='details'>
                                                <div class='detail-row'>
                                                    <span class='label'>Usuario:</span>
                                                    <span class='value'>" . htmlspecialchars($bannedUsername, ENT_QUOTES, 'UTF-8') . "</span>
                                                </div>
                                                <div class='detail-row'>
                                                    <span class='label'>Razón del Ban:</span>
                                                    <span class='value'>" . htmlspecialchars($razon, ENT_QUOTES, 'UTF-8') . "</span>
                                                </div>
                                                <div class='detail-row'>
                                                    <span class='label'>Fecha y Hora:</span>
                                                    <span class='value'>" . date('d/m/Y H:i:s') . "</span>
                                                </div>
                                            </div>
                                            <p>Si crees que esto ha sido un error o deseas apelar esta decisión, por favor <strong>contacta con el equipo de administración</strong> a través de nuestro sitio web o sistema de soporte.</p>
                                            <p style='margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;'>
                                                Gracias por tu comprensión.<br>
                                                <strong>Equipo de Administración</strong>
                                            </p>
                                        </div>
                                        <div class='footer'>
                                            <p>Este es un mensaje automático de notificación. Por favor, no respondas a este correo.</p>
                                            <p>&copy; " . date('Y') . " Antioquia RP. Todos los derechos reservados.</p>
                                        </div>
                                    </div>
                                </body>
                                </html>
                            ";
                            
                            $resultado = $mailHelper->enviarCorreoCustom($userEmail, $asunto, $cuerpo);
                            
                            if (!$resultado['success']) {
                                error_log("Error enviando email de ban a $userEmail: " . $resultado['error']);
                            }
                        }
                    }
                } else {
                    $mensaje = "Error al banear usuario";
                    $tipoMensaje = "error";
                }
            }
            break;
        
        case 'desbanear_usuario':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            
            if ($targetUserID > 0) {
                if (desbanearUsuario($targetUserID, $userID)) {
                    $mensaje = "Usuario desbaneado correctamente";
                    $tipoMensaje = "success";
                    registrarLog('ADMIN_DESBAN', $userID, "UserID: $targetUserID desbaneado");
                    
                    // ENVIAR EMAIL DE NOTIFICACIÓN DE DESBAN
                    try {
                        $enlace = obtenerEnlaceADBIG();
                        if ($enlace) {
                            // Obtener email del usuario
                            $sqlEmail = "SELECT email FROM user_emails WHERE userID = ? AND isPrimary = 1 LIMIT 1";
                            $userEmail = null;
                            if ($stmtEmail = mysqli_prepare($enlace, $sqlEmail)) {
                                mysqli_stmt_bind_param($stmtEmail, "i", $targetUserID);
                                mysqli_stmt_execute($stmtEmail);
                                mysqli_stmt_bind_result($stmtEmail, $userEmail);
                                mysqli_stmt_fetch($stmtEmail);
                                mysqli_stmt_close($stmtEmail);
                            }
                            
                            // Obtener nombre del usuario desbaneado
                            $sqlUser = "SELECT username FROM wcf1_user WHERE userID = ? LIMIT 1";
                            $unbannedUsername = "Usuario";
                            if ($stmtUser = mysqli_prepare($enlace, $sqlUser)) {
                                mysqli_stmt_bind_param($stmtUser, "i", $targetUserID);
                                mysqli_stmt_execute($stmtUser);
                                mysqli_stmt_bind_result($stmtUser, $unbannedUsername);
                                mysqli_stmt_fetch($stmtUser);
                                mysqli_stmt_close($stmtUser);
                            }
                            
                            mysqli_close($enlace);
                            
                            // Enviar email si tenemos email válido
                            if ($userEmail && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                                require_once __DIR__ . '/includes/MailHelper.php';
                                $mailHelper = new MailHelper();
                                
                                $asunto = "Tu ban ha sido levantado";
                                $htmlEmail = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; background-color: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; font-weight: 600; }
        .content { padding: 30px; }
        .alert-box { background-color: #e8f5e9; border-left: 4px solid #4CAF50; padding: 15px; margin: 20px 0; border-radius: 4px; }
        .details { background-color: #fafafa; padding: 20px; border-radius: 4px; margin: 20px 0; }
        .detail-row { margin: 12px 0; line-height: 1.6; }
        .label { font-weight: 600; color: #333; min-width: 150px; display: inline-block; }
        .value { color: #666; font-weight: 500; }
        .footer { background-color: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        .footer p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>✅ Tu Ban Ha Sido Levantado</h1>
        </div>
        <div class='content'>
            <div class='alert-box'>
                <strong>✅ BUENAS NOTICIAS:</strong> Tu cuenta ha sido desbaneada y puedes volver a jugar.
            </div>
            <p>Hola " . htmlspecialchars($unbannedUsername, ENT_QUOTES, 'UTF-8') . ",</p>
            <p>Nos complace informarte que tu ban ha sido levantado. ¡Ya puedes volver a jugar en el servidor!</p>
            <div class='details'>
                <div class='detail-row'>
                    <span class='label'>Usuario:</span>
                    <span class='value'>" . htmlspecialchars($unbannedUsername, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='label'>Estado:</span>
                    <span class='value'>Desbaneado</span>
                </div>
                <div class='detail-row'>
                    <span class='label'>Fecha y Hora:</span>
                    <span class='value'>" . date('d/m/Y H:i:s') . "</span>
                </div>
            </div>
            <p>Si tienes alguna pregunta o necesitas más información, no dudes en contactar con el equipo de administración.</p>
            <p style='margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;'>
                ¡Bienvenido de vuelta!<br>
                <strong>Equipo de Administración</strong>
            </p>
        </div>
        <div class='footer'>
            <p>Este es un mensaje automático de notificación. Por favor, no respondas a este correo.</p>
            <p>&copy; " . date('Y') . " Tu Servidor. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>";
                                
                                $resultado = $mailHelper->enviarCorreoCustom($userEmail, $asunto, $htmlEmail);
                                
                                if (!$resultado['success']) {
                                    error_log("Error enviando email de desban a $userEmail: " . $resultado['error']);
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Excepción al enviar email de desban: " . $e->getMessage());
                    }
                } else {
                    $mensaje = "Error al desbanear usuario";
                    $tipoMensaje = "error";
                }
            }
            break;
            
        case 'asignar_grupo':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $groupID = intval($_POST['group_id'] ?? 0);
            
            if ($targetUserID > 0 && $groupID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si ya tiene el grupo
                    $sql = "SELECT COUNT(*) FROM wcf1_user_to_groups WHERE userID = ? AND groupID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $targetUserID, $groupID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            // Asignar grupo
                            $sql = "INSERT INTO wcf1_user_to_groups (userID, groupID) VALUES (?, ?)";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "ii", $targetUserID, $groupID);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Grupo asignado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_ASSIGN_GROUP', $userID, "UserID: $targetUserID, GroupID: $groupID");
                                } else {
                                    $mensaje = "Error al asignar grupo";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        } else {
                            $mensaje = "El usuario ya tiene este grupo";
                            $tipoMensaje = "warning";
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;

        case 'cambiar_password':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $nuevaPassword = $_POST['nueva_password'] ?? '';

            if (!$esRol1) {
                $mensaje = "No tienes permisos para cambiar contraseñas";
                $tipoMensaje = "error";
                break;
            }

            if ($targetUserID > 0 && strlen($nuevaPassword) >= 6) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $salt = sha1(mt_rand());
                    $passwordHash = sha1($nuevaPassword);
                    $passwordHash = $salt . $passwordHash;
                    $passwordHash = sha1($passwordHash);
                    $passwordHash = $salt . $passwordHash;
                    $passwordHash = sha1($passwordHash);

                    $sql = "UPDATE wcf1_user SET password = ?, salt = ? WHERE userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ssi", $passwordHash, $salt, $targetUserID);
                        if (mysqli_stmt_execute($stmt)) {
                            $mensaje = "Contraseña actualizada correctamente";
                            $tipoMensaje = "success";
                            registrarLog('ADMIN_CAMBIAR_PASSWORD', $userID, "UserID: $targetUserID");
                        } else {
                            $mensaje = "Error al actualizar contraseña";
                            $tipoMensaje = "error";
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
            } else {
                $mensaje = "Datos inválidos para cambio de contraseña";
                $tipoMensaje = "error";
            }
            break;

        case 'eliminar_usuario':
            $targetUserID = intval($_POST['user_id'] ?? 0);

            if (!$esRol1) {
                $mensaje = "No tienes permisos para eliminar usuarios";
                $tipoMensaje = "error";
                break;
            }

            if ($targetUserID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    mysqli_begin_transaction($enlace);
                    $ok = true;

                    $sqlItems = "DELETE i FROM items i JOIN characters c ON i.owner = c.characterID WHERE c.userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlItems)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    $sqlVehicles = "DELETE v FROM vehicles v JOIN characters c ON v.characterID = c.characterID WHERE c.userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlVehicles)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    $sqlCharacters = "DELETE FROM characters WHERE userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlCharacters)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    $sqlEmails = "DELETE FROM user_emails WHERE userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlEmails)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    $sqlGroups = "DELETE FROM wcf1_user_to_groups WHERE userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlGroups)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    $sqlUser = "DELETE FROM wcf1_user WHERE userID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sqlUser)) {
                        mysqli_stmt_bind_param($stmt, "i", $targetUserID);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else { $ok = false; }

                    if ($ok) {
                        mysqli_commit($enlace);
                        $mensaje = "Usuario eliminado correctamente";
                        $tipoMensaje = "success";
                        registrarLog('ADMIN_ELIMINAR_USUARIO', $userID, "UserID: $targetUserID");
                    } else {
                        mysqli_rollback($enlace);
                        $mensaje = "Error al eliminar usuario";
                        $tipoMensaje = "error";
                    }

                    mysqli_close($enlace);
                }
            }
            break;
        
        case 'sancionar_usuario':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $characterID = intval($_POST['character_id'] ?? 0);
            $regla = intval($_POST['regla'] ?? 0);
            $tjail = intval($_POST['tjail'] ?? 0);
            
            if ($targetUserID > 0 && $characterID > 0 && $regla >= -1 && $tjail >= 5 && $tjail <= 60) {
                if (crearSancion($targetUserID, $regla, $userID, $tjail, $characterID)) {
                    $mensaje = "Usuario sancionado correctamente";
                    $tipoMensaje = "success";
                    registrarLog('ADMIN_SANCION', $userID, "UserID: $targetUserID, CharID: $characterID, Regla: $regla, Tjail: $tjail minutos");
                    
                    // ENVIAR EMAIL DE NOTIFICACIÓN DE SANCIÓN
                    try {
                        $enlace = obtenerEnlaceADBIG();
                        if ($enlace) {
                            // Obtener email del usuario
                            $userEmail = null;
                            $sqlEmail = "SELECT email FROM user_emails WHERE userID = ? AND isPrimary = 1 LIMIT 1";
                            if ($stmtEmail = mysqli_prepare($enlace, $sqlEmail)) {
                                mysqli_stmt_bind_param($stmtEmail, "i", $targetUserID);
                                mysqli_stmt_execute($stmtEmail);
                                mysqli_stmt_bind_result($stmtEmail, $userEmail);
                                mysqli_stmt_fetch($stmtEmail);
                                mysqli_stmt_close($stmtEmail);
                            }
                            
                            // Obtener nombre del personaje
                            $characterName = "Desconocido";
                            $sqlCharacter = "SELECT characterName FROM characters WHERE characterID = ? LIMIT 1";
                            if ($stmtChar = mysqli_prepare($enlace, $sqlCharacter)) {
                                mysqli_stmt_bind_param($stmtChar, "i", $characterID);
                                mysqli_stmt_execute($stmtChar);
                                mysqli_stmt_bind_result($stmtChar, $characterName);
                                mysqli_stmt_fetch($stmtChar);
                                mysqli_stmt_close($stmtChar);
                            }
                            
                            mysqli_close($enlace);
                            
                            // Enviar email si tenemos email válido
                            if ($userEmail && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                                require_once __DIR__ . '/includes/MailHelper.php';
                                $mailHelper = new MailHelper();
                                
                                $reglaTexto = ($regla == -1) ? "Jail/Cárcel" : "Sanción (Regla $regla)";
                                $asunto = "Notificación de Sanción en el Servidor";
                                
                                $htmlEmail = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; background-color: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; font-weight: 600; }
        .content { padding: 30px; }
        .alert-box { background-color: #fff3e0; border-left: 4px solid #f57c00; padding: 15px; margin: 20px 0; border-radius: 4px; }
        .details { background-color: #fafafa; padding: 20px; border-radius: 4px; margin: 20px 0; }
        .detail-row { margin: 12px 0; line-height: 1.6; }
        .label { font-weight: 600; color: #333; min-width: 150px; display: inline-block; }
        .value { color: #666; font-weight: 500; }
        .footer { background-color: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        .footer p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>⚠️ Notificación de Sanción</h1>
        </div>
        <div class='content'>
            <div class='alert-box'>
                <strong>⚠️ IMPORTANTE:</strong> Tu personaje ha recibido una sanción.
            </div>
            <p>Hola,</p>
            <p>Te informamos que tu personaje ha recibido una sanción en el servidor. A continuación encontrarás los detalles:</p>
            <div class='details'>
                <div class='detail-row'>
                    <span class='label'>Personaje:</span>
                    <span class='value'>" . htmlspecialchars($characterName, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='label'>Tipo de Sanción:</span>
                    <span class='value'>" . htmlspecialchars($reglaTexto, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='label'>Duración:</span>
                    <span class='value'>" . intval($tjail) . " minutos</span>
                </div>
                <div class='detail-row'>
                    <span class='label'>Fecha y Hora:</span>
                    <span class='value'>" . date('d/m/Y H:i:s') . "</span>
                </div>
            </div>
            <p>Si crees que esto es un error o deseas apelar esta sanción, por favor <strong>contacta con el equipo de administración</strong> a través de nuestro sitio web o sistema de soporte.</p>
            <p style='margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;'>
                Gracias por tu comprensión.<br>
                <strong>Equipo de Administración</strong>
            </p>
        </div>
        <div class='footer'>
            <p>Este es un mensaje automático de notificación. Por favor, no respondas a este correo.</p>
            <p>&copy; " . date('Y') . " Tu Servidor. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>";
                                
                                $resultado = $mailHelper->enviarCorreoCustom($userEmail, $asunto, $htmlEmail);
                                
                                if (!$resultado['success']) {
                                    error_log("Error enviando email de sanción a $userEmail: " . $resultado['error']);
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Excepción al enviar email de sanción: " . $e->getMessage());
                    }
                } else {
                    $mensaje = "Error al sancionar usuario";
                    $tipoMensaje = "error";
                }
            } else {
                $mensaje = "Datos inválidos. Asegúrate de seleccionar un personaje.";
                $tipoMensaje = "error";
            }
            break;
        
        case 'levantar_sancion':
            $sancionID = intval($_POST['sancion_id'] ?? 0);
            
            if ($sancionID > 0) {
                if (levantarSancion($sancionID, $userID)) {
                    $mensaje = "Sanción levantada correctamente";
                    $tipoMensaje = "success";
                } else {
                    $mensaje = "Error al levantar sanción";
                    $tipoMensaje = "error";
                }
            }
            break;
    }
}

// Obtener lista de usuarios
$enlace = obtenerEnlaceADBIG();
$usuarios = [];
$totalUsuarios = 0;
$buscar = trim($_GET['buscar'] ?? '');

if ($enlace) {
    // Paginación
    $pagina = max(1, intval($_GET['pagina'] ?? 1));
    $porPagina = 20;
    $offset = ($pagina - 1) * $porPagina;
    
    $whereBusqueda = '';
    $paramsBusqueda = [];
    $typesBusqueda = '';
    $buscarUserID = ctype_digit($buscar) ? intval($buscar) : -1;

    if ($buscar !== '') {
        $whereBusqueda = "WHERE (u.username LIKE ? OR u.userID = ? OR u.regSerial LIKE ? OR EXISTS (SELECT 1 FROM characters c WHERE c.userID = u.userID AND c.characterName LIKE ?))";
        $buscarLike = '%' . $buscar . '%';
        $paramsBusqueda = [$buscarLike, $buscarUserID, $buscarLike, $buscarLike];
        $typesBusqueda = 'siss';
    }

    // Contar total de usuarios (con búsqueda)
    $sqlCount = "SELECT COUNT(*) FROM wcf1_user u $whereBusqueda";
    if ($stmtCount = mysqli_prepare($enlace, $sqlCount)) {
        if ($whereBusqueda !== '') {
            mysqli_stmt_bind_param($stmtCount, $typesBusqueda, ...$paramsBusqueda);
        }
        mysqli_stmt_execute($stmtCount);
        mysqli_stmt_bind_result($stmtCount, $totalUsuarios);
        mysqli_stmt_fetch($stmtCount);
        mysqli_stmt_close($stmtCount);
    }

    $totalPaginas = max(1, ceil($totalUsuarios / $porPagina));
    $pagina = min($pagina, $totalPaginas);
    $offset = ($pagina - 1) * $porPagina;

    // Obtener usuarios con paginación (con búsqueda)
    $sql = "SELECT u.userID, u.username, u.banned, u.lastIP,
                   (SELECT COUNT(*) FROM characters c WHERE c.userID = u.userID) as total_personajes,
                   (SELECT GROUP_CONCAT(g.groupName SEPARATOR ', ') 
                    FROM wcf1_user_to_groups ug 
                    JOIN wcf1_group g ON ug.groupID = g.groupID 
                    WHERE ug.userID = u.userID) as grupos
            FROM wcf1_user u
            $whereBusqueda
            ORDER BY u.userID DESC
            LIMIT ? OFFSET ?";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        if ($whereBusqueda !== '') {
            $types = $typesBusqueda . 'ii';
            $params = array_merge($paramsBusqueda, [$porPagina, $offset]);
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        } else {
            mysqli_stmt_bind_param($stmt, "ii", $porPagina, $offset);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $usuarios[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener lista de grupos disponibles
    $grupos = [];
    $sql = "SELECT groupID, groupName FROM wcf1_group ORDER BY priority";
    $result = mysqli_query($enlace, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $grupos[] = $row;
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Administración de Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-medio: #666666;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --morado-admin: #8000FF;
            --sombra-intensa: 0 10px 30px rgba(0,0,0,0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--morado-admin);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1800px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }

        .navbar-logo {
            font-size: 2rem;
            color: var(--morado-admin);
            animation: pulseHard 2s infinite;
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .navbar-title span {
            color: var(--morado-admin);
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
        }

        .nav-link {
            color: var(--blanco-puro);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(128, 0, 255, 0.2);
            border-color: var(--morado-admin);
        }

        .nav-link.active {
            background: var(--morado-admin);
            color: var(--blanco-puro);
        }

        /* CONTENIDO PRINCIPAL */
        .main-container {
            max-width: 1800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* ALERTAS */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            animation: slideInDownHard 0.5s;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 5px solid;
        }

        .alert-success {
            background: rgba(0, 255, 0, 0.1);
            border-color: var(--verde-exito);
            color: var(--verde-exito);
        }

        .alert-error {
            background: rgba(255, 0, 0, 0.1);
            border-color: var(--rojo-error);
            color: var(--rojo-error);
        }

        .alert-warning {
            background: rgba(255, 255, 0, 0.1);
            border-color: var(--amarillo-advertencia);
            color: var(--amarillo-advertencia);
        }

        /* FILTROS Y BÚSQUEDA */
        .admin-tools {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .search-box {
            display: flex;
            gap: 0.5rem;
        }

        .search-input {
            flex: 1;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid var(--gris-medio);
            border-radius: 8px;
            color: var(--blanco-puro);
            font-size: 1rem;
        }

        .search-button {
            padding: 0.8rem 1.5rem;
            background: var(--morado-admin);
            border: none;
            border-radius: 8px;
            color: var(--blanco-puro);
            cursor: pointer;
            font-weight: bold;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(128, 0, 255, 0.1);
            border: 2px solid var(--morado-admin);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 900;
            color: var(--morado-admin);
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        /* TABLA DE USUARIOS */
        .table-container {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--morado-admin);
            padding: 1.2rem 1rem;
            text-align: left;
            color: var(--blanco-puro);
            font-weight: bold;
            position: sticky;
            top: 0;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .data-table tr:hover {
            background: rgba(128, 0, 255, 0.1);
        }

        /* BADGES */
        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }

        .badge-success {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
            border: 1px solid var(--verde-exito);
        }

        .badge-error {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
            border: 1px solid var(--rojo-error);
        }

        .badge-warning {
            background: rgba(255, 255, 0, 0.2);
            color: var(--amarillo-advertencia);
            border: 1px solid var(--amarillo-advertencia);
        }

        .badge-info {
            background: rgba(0, 136, 255, 0.2);
            color: var(--azul-info);
            border: 1px solid var(--azul-info);
        }

        .badge-admin {
            background: rgba(128, 0, 255, 0.2);
            color: var(--morado-admin);
            border: 1px solid var(--morado-admin);
        }

        /* IP TOGGLE */
        .ip-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'Courier New', monospace;
        }

        .ip-text {
            color: #00FF00;
            font-weight: bold;
            user-select: all;
        }

        .ip-hidden {
            color: #888;
            font-weight: bold;
        }

        .btn-toggle-ip {
            background: linear-gradient(135deg, rgba(255,255,255,0.08), rgba(255,255,255,0.03));
            border: 1px solid rgba(255,255,255,0.1);
            color: #00FF00;
            padding: 0.4rem 0.6rem;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.85rem;
        }

        .btn-toggle-ip:hover {
            background: rgba(0,255,0,0.15);
            border-color: rgba(0,255,0,0.3);
            box-shadow: 0 0 10px rgba(0,255,0,0.3);
        }

        /* ACCIONES */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.5rem 0.8rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: bold;
            transition: all 0.3s;
            color: var(--blanco-puro);
        }

        .btn-view {
            background: var(--azul-info);
        }

        .btn-view:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        .btn-items {
            background: #00B8D4;
        }

        .btn-items:hover {
            background: #0097A7;
            transform: scale(1.05);
        }

        .btn-password {
            background: #6A00FF;
        }

        .btn-password:hover {
            background: #4E00C2;
            transform: scale(1.05);
        }

        .btn-edit {
            background: var(--amarillo-advertencia);
            color: #000;
        }

        .btn-edit:hover {
            background: #CCCC00;
            transform: scale(1.05);
        }

        .btn-delete {
            background: var(--rojo-error);
        }

        .btn-delete:hover {
            background: #CC0000;
            transform: scale(1.05);
        }

        .btn-group {
            background: var(--morado-admin);
        }

        .btn-group:hover {
            background: #6600CC;
            transform: scale(1.05);
        }

        .btn-success {
            background: #4CAF50;
        }

        .btn-success:hover {
            background: #45a049;
            transform: scale(1.05);
        }

        .btn-danger {
            background: #f44336;
        }

        .btn-danger:hover {
            background: #da190b;
            transform: scale(1.05);
        }

        .btn-info {
            background: #2196F3;
        }

        .btn-info:hover {
            background: #0b7dda;
            transform: scale(1.05);
        }

        .btn-warning {
            background: #ff9800;
        }

        .btn-warning:hover {
            background: #e68900;
            transform: scale(1.05);
        }

        /* MODALES */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--negro-oscuro);
            border: 3px solid var(--morado-admin);
            border-radius: 20px;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            animation: slideInDownHard 0.5s;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gris-oscuro);
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--morado-admin);
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--gris-claro);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: var(--rojo-error);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: var(--blanco-puro);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.03));
            border: 2px solid var(--gris-medio);
            border-radius: 8px;
            color: var(--blanco-puro);
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.06));
            border-color: var(--gris-claro);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--morado-admin);
            box-shadow: 0 0 0 3px rgba(128, 0, 255, 0.3), inset 0 0 10px rgba(128, 0, 255, 0.1);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.08));
        }

        /* MEJORAR SELECTORES */
        select.form-control,
        .form-select {
            width: 100%;
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.03)) !important;
            border: 2px solid var(--gris-medio) !important;
            border-radius: 8px;
            color: var(--blanco-puro) !important;
            font-size: 1rem;
            cursor: pointer;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.8rem center;
            background-size: 1.2rem;
            padding-right: 2.5rem;
            transition: all 0.3s ease;
        }

        select.form-control:hover,
        .form-select:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.06)) !important;
            border-color: var(--gris-claro) !important;
        }

        select.form-control:focus,
        .form-select:focus {
            outline: none !important;
            border-color: var(--morado-admin) !important;
            box-shadow: 0 0 0 3px rgba(128, 0, 255, 0.3), inset 0 0 10px rgba(128, 0, 255, 0.1) !important;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.08)) !important;
        }

        select.form-control option,
        .form-select option {
            background: var(--negro-oscuro);
            color: var(--blanco-puro);
            padding: 0.8rem;
            border-radius: 4px;
            margin: 0.2rem 0;
        }

        select.form-control option:checked,
        .form-select option:checked {
            background: linear-gradient(var(--morado-admin), var(--morado-admin));
            background-color: var(--morado-admin) !important;
            color: var(--blanco-puro);
        }

        .form-select {
            width: 100%;
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.03));
            border: 2px solid var(--gris-medio);
            border-radius: 8px;
            color: var(--blanco-puro);
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .form-select:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.06));
            border-color: var(--gris-claro);
        }

        .form-select:focus {
            outline: none;
            border-color: var(--morado-admin);
            box-shadow: 0 0 0 3px rgba(128, 0, 255, 0.3);
        }

        .modal-footer {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-primary {
            flex: 1;
            padding: 1rem;
            background: var(--morado-admin);
            border: none;
            border-radius: 8px;
            color: var(--blanco-puro);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #6600CC;
            transform: scale(1.05);
        }

        .btn-secondary {
            flex: 1;
            padding: 1rem;
            background: var(--gris-oscuro);
            border: none;
            border-radius: 8px;
            color: var(--blanco-puro);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: var(--gris-medio);
        }

        /* PAGINACIÓN */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 0.8rem 1.2rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 8px;
            color: var(--blanco-puro);
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .page-link:hover {
            background: var(--morado-admin);
            border-color: var(--morado-admin);
        }

        .page-link.active {
            background: var(--morado-admin);
            border-color: var(--morado-admin);
        }

        /* ANIMACIONES */
        @keyframes pulseHard {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        @keyframes slideInDownHard {
            0% {
                opacity: 0;
                transform: translateY(-50px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* RESPONSIVE */
        @media (max-width: 1200px) {
            .table-container {
                overflow-x: auto;
            }
            
            .data-table {
                min-width: 1000px;
            }
        }

        /* TEMA VERDE/NEGRO */
        body {
            background: linear-gradient(135deg, #000 0%, #0a0a0a 50%, #111 100%);
            color: #eaffea;
        }

        .navbar {
            border-bottom-color: #00FF1F;
        }

        .navbar-title,
        .navbar-logo {
            color: #00FF1F;
        }

        .search-button,
        .btn-action,
        .btn-primary {
            background: linear-gradient(135deg, #00FF1F, #00CC18);
            color: #000;
            border: none;
        }

        .btn-secondary {
            background: #111;
            border: 1px solid rgba(255,255,255,0.15);
            color: #eaffea;
        }

        .table-container,
        .data-table,
        .modal-content,
        .stat-card {
            background: rgba(0, 0, 0, 0.75);
            border-color: rgba(0, 255, 31, 0.3);
        }

        .stat-value,
        .badge-info {
            color: #00FF1F;
        }

        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .admin-tools {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="navbar-title">ANTIOQUIA RP <span>ADMIN</span></div>
            </a>
            
            <div class="nav-links">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="admin_users.php" class="nav-link active">
                    <i class="fas fa-users"></i> Usuarios
                </a>
                <?php if ($esRol1): ?>
                <a href="admin_groups.php" class="nav-link">
                    <i class="fas fa-user-tag"></i> Grupos
                </a>
                <a href="admin_factions.php" class="nav-link">
                    <i class="fas fa-flag"></i> Facciones
                </a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link" style="background: var(--rojo-error);">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </a>
            </div>
        </div>
    </nav>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- ALERTAS -->
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipoMensaje; ?>">
                <i class="fas fa-<?php echo $tipoMensaje === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- HERRAMIENTAS DE ADMINISTRACIÓN -->
        <div class="admin-tools">
            <div class="search-box">
                <input type="text" class="search-input" placeholder="Buscar usuario, serial o personaje..." id="searchInput" value="<?php echo htmlspecialchars($buscar); ?>">
                <button class="search-button" onclick="buscarUsuario()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            
            <button class="search-button" onclick="exportarCSV()">
                <i class="fas fa-download"></i> Exportar CSV
            </button>
            
            <button class="search-button" onclick="actualizarEstadisticas()">
                <i class="fas fa-sync-alt"></i> Actualizar
            </button>
        </div>

        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalUsuarios; ?></div>
                <div class="stat-label">Usuarios Totales</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                        $activos = 0;
                        foreach ($usuarios as $usuario) {
                            if (!$usuario['banned']) $activos++;
                        }
                        echo $activos;
                    ?>
                </div>
                <div class="stat-label">Usuarios Activos</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                        $baneados = 0;
                        foreach ($usuarios as $usuario) {
                            if ($usuario['banned']) $baneados++;
                        }
                        echo $baneados;
                    ?>
                </div>
                <div class="stat-label">Usuarios Baneados</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                        $totalPersonajes = 0;
                        foreach ($usuarios as $usuario) {
                            $totalPersonajes += $usuario['total_personajes'];
                        }
                        echo $totalPersonajes;
                    ?>
                </div>
                <div class="stat-label">Personajes Totales</div>
            </div>
        </div>

        <!-- TABLA DE USUARIOS -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Estado</th>
                        <th>Personajes</th>
                        <th>Grupos</th>
                        <th>Última IP</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?php echo $usuario['userID']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($usuario['username']); ?></strong>
                            </td>
                            <td>
                                <span class="badge <?php echo $usuario['banned'] ? 'badge-error' : 'badge-success'; ?>">
                                    <?php echo $usuario['banned'] ? 'BANEADO' : 'ACTIVO'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo $usuario['total_personajes']; ?> pers.
                                </span>
                            </td>
                            <td>
                                <?php if ($usuario['grupos']): ?>
                                    <span class="badge badge-admin" title="<?php echo htmlspecialchars($usuario['grupos']); ?>">
                                        <?php 
                                            $gruposArray = explode(', ', $usuario['grupos']);
                                            echo count($gruposArray) . ' grupos';
                                        ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Sin grupos</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="ip-container">
                                    <span class="ip-text" id="ip-<?php echo $usuario['userID']; ?>" style="display: none;">
                                        <?php echo $usuario['lastIP'] ?: 'N/A'; ?>
                                    </span>
                                    <span class="ip-hidden" id="ip-hidden-<?php echo $usuario['userID']; ?>">
                                        ••••••••••••••••
                                    </span>
                                    <button class="btn-toggle-ip" onclick="toggleIP(<?php echo $usuario['userID']; ?>, this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($esRol1): ?>
                                        <!-- BOTONES PARA ROL 1 (Desarrollador) -->
                                        <button class="btn-action btn-edit" 
                                                onclick="editarUsuario(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <button class="btn-action btn-group" 
                                                onclick="asignarGrupo(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-user-tag"></i>
                                        </button>
                                        
                                        <button class="btn-action btn-view" 
                                                onclick="verPersonajes(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-users"></i>
                                        </button>

                                        <button class="btn-action btn-password" 
                                                onclick="abrirModalCambiarPassword(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-key"></i> Cambiar
                                        </button>
                                        
                                        <?php if ($usuario['banned']): ?>
                                            <button class="btn-action btn-success" 
                                                    onclick="desbanearUsuario(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                                <i class="fas fa-unlock"></i> Desbanear
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-action btn-danger" 
                                                    onclick="abrirBanModal(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                                <i class="fas fa-ban"></i> Banear
                                            </button>
                                        <?php endif; ?>
                                        
                                        <button class="btn-action btn-info" 
                                                onclick="verSerialUsuario(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-key"></i> Serial
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn-action btn-items" 
                                            onclick="verItemsUsuario(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                        <i class="fas fa-boxes-stacked"></i> Items
                                    </button>

                                    <!-- BOTÓN SANCIONAR (TODOS LOS STAFF) -->
                                    <button class="btn-action btn-warning" 
                                            onclick="abrirModalSancionar(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                        <i class="fas fa-gavel"></i> Sancionar
                                    </button>

                                    <?php if ($esRol1): ?>
                                        <button class="btn-action btn-delete" 
                                                onclick="eliminarUsuario(<?php echo $usuario['userID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINACIÓN -->
        <?php if ($totalPaginas > 1): ?>
        <?php $queryBase = $buscar !== '' ? 'buscar=' . urlencode($buscar) . '&' : ''; ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?>
                <a href="?<?php echo $queryBase; ?>pagina=1" class="page-link">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <a href="?<?php echo $queryBase; ?>pagina=<?php echo $pagina - 1; ?>" class="page-link">
                    <i class="fas fa-angle-left"></i>
                </a>
            <?php endif; ?>
            
            <?php
            $inicio = max(1, $pagina - 2);
            $fin = min($totalPaginas, $pagina + 2);
            
            for ($i = $inicio; $i <= $fin; $i++):
            ?>
                <a href="?<?php echo $queryBase; ?>pagina=<?php echo $i; ?>" 
                   class="page-link <?php echo $i == $pagina ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($pagina < $totalPaginas): ?>
                <a href="?<?php echo $queryBase; ?>pagina=<?php echo $pagina + 1; ?>" class="page-link">
                    <i class="fas fa-angle-right"></i>
                </a>
                <a href="?<?php echo $queryBase; ?>pagina=<?php echo $totalPaginas; ?>" class="page-link">
                    <i class="fas fa-angle-double-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- MODAL EDITAR USUARIO -->
    <div id="modalEditarUsuario" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Editar Usuario</h3>
                <button class="modal-close" onclick="cerrarModal('modalEditarUsuario')">&times;</button>
            </div>
            
            <form method="POST" onsubmit="return validarEdicionUsuario()">
                <input type="hidden" name="accion" value="editar_usuario">
                <input type="hidden" name="user_id" id="editUserID">
                
                <div class="form-group">
                    <label class="form-label">Nombre de Usuario</label>
                    <input type="text" class="form-control" id="editUsername" name="valor" required>
                    <input type="hidden" name="campo" value="username">
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalEditarUsuario')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ASIGNAR GRUPO -->
    <div id="modalAsignarGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Asignar Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalAsignarGrupo')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="asignar_grupo">
                <input type="hidden" name="user_id" id="groupUserID">
                
                <div class="form-group">
                    <label class="form-label">Usuario</label>
                    <input type="text" class="form-control" id="groupUsername" readonly>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Seleccionar Grupo</label>
                    <select class="form-select" name="group_id" required>
                        <option value="">Selecciona un grupo</option>
                        <?php foreach ($grupos as $grupo): ?>
                            <option value="<?php echo $grupo['groupID']; ?>">
                                [<?php echo $grupo['groupID']; ?>] <?php echo htmlspecialchars($grupo['groupName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalAsignarGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-user-tag"></i> Asignar Grupo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VER PERSONAJES -->
    <div id="modalVerPersonajes" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Personajes del Usuario</h3>
                <button class="modal-close" onclick="cerrarModal('modalVerPersonajes')">&times;</button>
            </div>
            
            <div class="form-group">
                <label class="form-label">Usuario: <span id="personajesUsername"></span></label>
                <div id="personajesLista" style="max-height: 400px; overflow-y: auto;">
                    <!-- Los personajes se cargarán aquí via AJAX -->
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModal('modalVerPersonajes')">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL DETALLES DEL PERSONAJE -->
    <div id="modalDetallesPersonaje" class="modal">
        <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h3 class="modal-title">Detalles del Personaje</h3>
                <button class="modal-close" onclick="cerrarModal('modalDetallesPersonaje')">&times;</button>
            </div>
            
            <div id="detallesContenido" style="padding: 1.5rem;">
                <!-- Los detalles se cargarán aquí via AJAX -->
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModal('modalDetallesPersonaje')">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL BANEAR USUARIO -->
    <div id="modalBanear" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Banear Usuario</h3>
                <button class="modal-close" onclick="cerrarModal('modalBanear')">&times;</button>
            </div>
            
            <form method="POST" id="formBanear">
                <input type="hidden" name="accion" value="banear_usuario">
                <input type="hidden" name="user_id" id="banUserID">
                
                <div class="form-group">
                    <label class="form-label">Usuario: <span id="banUsername"></span></label>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Razón del Ban</label>
                    <textarea name="razon" class="form-control" rows="4" required 
                              placeholder="Explica la razón del ban..."></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalBanear')">Cancelar</button>
                    <button type="submit" class="btn-danger">
                        <i class="fas fa-ban"></i> Banear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VER SERIAL -->
    <div id="modalSerial" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Serial del Usuario</h3>
                <button class="modal-close" onclick="cerrarModal('modalSerial')">&times;</button>
            </div>
            
            <div class="form-group">
                <label class="form-label">Usuario: <span id="serialUsername"></span></label>
            </div>
            
            <div class="form-group">
                <label class="form-label">Serial Registrado</label>
                <input type="text" id="serialValue" class="form-control" readonly>
                <small style="color: var(--gris-claro); display: block; margin-top: 0.5rem;">
                    <i class="fas fa-info-circle"></i> Este es el serial único de la computadora registrada
                </small>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModal('modalSerial')">Cerrar</button>
                <button type="button" class="btn-primary" onclick="copiarSerial()">
                    <i class="fas fa-copy"></i> Copiar
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL ITEMS DEL USUARIO -->
    <div id="modalItemsUsuario" class="modal">
        <div class="modal-content" style="max-width: 1000px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h3 class="modal-title">Items del Usuario</h3>
                <button class="modal-close" onclick="cerrarModal('modalItemsUsuario')">&times;</button>
            </div>

            <div class="form-group">
                <label class="form-label">Usuario: <span id="itemsUsername"></span></label>
            </div>

            <div id="itemsContenido" style="max-height: 65vh; overflow-y: auto;">
                <!-- Items se cargan aquí via AJAX -->
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModal('modalItemsUsuario')">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL CAMBIAR CONTRASEÑA -->
    <div id="modalCambiarPassword" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">Cambiar Contraseña</h3>
                <button class="modal-close" onclick="cerrarModal('modalCambiarPassword')">&times;</button>
            </div>

            <form method="POST" onsubmit="return validarCambioPassword()">
                <input type="hidden" name="accion" value="cambiar_password">
                <input type="hidden" name="user_id" id="passwordUserID">

                <div class="form-group">
                    <label class="form-label">Usuario: <span id="passwordUsername"></span></label>
                </div>

                <div class="form-group">
                    <label class="form-label">Nueva Contraseña</label>
                    <input type="password" class="form-control" name="nueva_password" id="nuevaPassword" minlength="6" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirmar Contraseña</label>
                    <input type="password" class="form-control" id="confirmarPassword" minlength="6" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalCambiarPassword')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-key"></i> Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SANCIONAR USUARIO -->
    <div id="modalSancionar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Sancionar Usuario</h3>
                <button type="button" class="modal-close" onclick="cerrarModal('modalSancionar')">&times;</button>
            </div>

            <div class="form-group">
                <label class="form-label">Usuario</label>
                <input type="text" id="sancionarUsuario" class="form-control" readonly>
            </div>

            <div class="form-group">
                <label class="form-label">Seleccionar Personaje</label>
                <select id="sancionarPersonaje" class="form-control" onchange="actualizarInfoPersonaje()">
                    <option value="">-- Cargando personajes --</option>
                </select>
                <small style="color: var(--gris-claro); display: block; margin-top: 0.5rem;">
                    <i class="fas fa-info-circle"></i> Selecciona el personaje a sancionar
                </small>
            </div>

            <div class="form-group">
                <label class="form-label">Tipo de Sanción</label>
                <select id="tipoSancion" class="form-control">
                    <option value="">-- Selecciona una sanción --</option>
                    <option value="1">#1 DM</option>
                    <option value="2">#2 PG / Forzar Rol</option>
                    <option value="3">#3 MG</option>
                    <option value="4">#4 RK</option>
                    <option value="5">#5 Flamming / IOOC / Mentir o ignorar Staff</option>
                    <option value="6">#6 Abuso Canal OOC / Cortar Rol</option>
                    <option value="7">#7 Troll / BD / CJ</option>
                    <option value="8">#8 SPAM (Publicidad)</option>
                    <option value="9">#9 BA</option>
                    <option value="10">#10 Multicuentas</option>
                    <option value="11">#11 NRE / NRH / NRC</option>
                    <option value="12">#12 Evasión De Rol</option>
                    <option value="13">#13 Reporte Innecesario (Reportante)</option>
                    <option value="14">#14 NA</option>
                    <option value="15">#15 Mal Uso /AD</option>
                    <option value="16">#16 Tener 2 PJ en una facción</option>
                    <option value="17">#17 Fuera de Zona de Rol</option>
                    <option value="18">#18 Buen rol / buena actuación</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Tiempo de Jail (minutos)</label>
                <input type="number" 
                       id="tiempoJail" 
                       class="form-control" 
                       min="5" 
                       max="60" 
                       placeholder="Ingresa tiempo entre 5 y 60 minutos"
                       value="5">
                <small style="color: var(--gris-claro); display: block; margin-top: 0.5rem;">
                    <i class="fas fa-info-circle"></i> Mínimo 5 minutos, máximo 60 minutos
                </small>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModal('modalSancionar')">Cancelar</button>
                <button type="button" class="btn-primary" onclick="confirmarSancion()">
                    <i class="fas fa-gavel"></i> Aplicar Sanción
                </button>
            </div>
        </div>
    </div>

    <script>
        // VARIABLES GLOBALES
        let usuarioActual = null;

        // FUNCIÓN DE NOTIFICACIONES
        function showNotification(message, type = 'success', duration = 4000) {
            const container = document.getElementById('notificationContainer');
            if (!container) {
                // Si no existe el contenedor, crearlo
                const newContainer = document.createElement('div');
                newContainer.id = 'notificationContainer';
                newContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; font-family: Arial, sans-serif;';
                document.body.appendChild(newContainer);
            }
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.style.cssText = `
                margin-bottom: 10px;
                padding: 15px 20px;
                border-radius: 5px;
                font-weight: 500;
                animation: slideInRight 0.3s ease;
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-width: 300px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            
            let bgColor = '#4CAF50'; // success
            let icon = '✓';
            
            if (type === 'error') {
                bgColor = '#f44336';
                icon = '✕';
            } else if (type === 'info') {
                bgColor = '#2196F3';
                icon = 'ℹ';
            }
            
            notification.style.backgroundColor = bgColor;
            notification.style.color = 'white';
            
            notification.innerHTML = `
                <span style="display: flex; align-items: center; gap: 10px;">
                    <strong style="font-size: 18px;">${icon}</strong>
                    <span>${message}</span>
                </span>
                <button onclick="this.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; font-size: 20px; padding: 0;">×</button>
            `;
            
            const container2 = document.getElementById('notificationContainer') || (() => {
                const newContainer = document.createElement('div');
                newContainer.id = 'notificationContainer';
                newContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                document.body.appendChild(newContainer);
                return newContainer;
            })();
            
            container2.appendChild(notification);
            
            if (duration) {
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, duration);
            }
        }

        // FUNCIONES DE MODALES
        function abrirModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // EDITAR USUARIO
        function editarUsuario(userID, username) {
            document.getElementById('editUserID').value = userID;
            document.getElementById('editUsername').value = username;
            abrirModal('modalEditarUsuario');
        }

        // ASIGNAR GRUPO
        function asignarGrupo(userID, username) {
            document.getElementById('groupUserID').value = userID;
            document.getElementById('groupUsername').value = username;
            abrirModal('modalAsignarGrupo');
        }

        // VER PERSONAJES
        function verPersonajes(userID, username) {
            document.getElementById('personajesUsername').textContent = username;
            document.getElementById('personajesLista').innerHTML = 
                '<div style="text-align: center; padding: 2rem;">' +
                '<i class="fas fa-spinner fa-spin"></i> Cargando personajes...' +
                '</div>';
            
            abrirModal('modalVerPersonajes');
            
            // Cargar personajes via AJAX
            fetch(`api/get_characters.php?userID=${userID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.personajes.length > 0) {
                        let html = '<table style="width: 100%; border-collapse: collapse;">';
                        html += '<thead><tr>' +
                                '<th style="padding: 0.5rem; background: var(--gris-oscuro);">ID</th>' +
                                '<th style="padding: 0.5rem; background: var(--gris-oscuro);">Nombre</th>' +
                                '<th style="padding: 0.5rem; background: var(--gris-oscuro);">Dinero</th>' +
                                '<th style="padding: 0.5rem; background: var(--gris-oscuro);">Nivel</th>' +
                                '<th style="padding: 0.5rem; background: var(--gris-oscuro);">Acciones</th>' +
                                '</tr></thead><tbody>';
                        
                        data.personajes.forEach(personaje => {
                            html += `<tr>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--gris-oscuro);">${personaje.characterID}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--gris-oscuro);">${personaje.characterName}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--gris-oscuro);">$${personaje.money.toLocaleString()}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--gris-oscuro);">${personaje.nivel}</td>
                                <td style="padding: 0.5rem; border-bottom: 1px solid var(--gris-oscuro);">
                                    <button onclick="verDetallesPersonaje(${personaje.characterID}, '${personaje.characterName}')" 
                                            style="background: var(--azul-info); border: none; padding: 0.3rem 0.6rem; margin-right: 0.3rem; border-radius: 3px; cursor: pointer; color: white;">
                                        <i class="fas fa-eye"></i> Ver
                                    </button>
                                    <button onclick="editarPersonaje(${personaje.characterID}, '${personaje.characterName}')" 
                                            style="background: var(--amarillo-advertencia); border: none; padding: 0.3rem 0.6rem; border-radius: 3px; cursor: pointer;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>`;
                        });
                        
                        html += '</tbody></table>';
                        document.getElementById('personajesLista').innerHTML = html;
                    } else {
                        document.getElementById('personajesLista').innerHTML = 
                            '<p style="text-align: center; padding: 2rem; color: var(--gris-claro);">' +
                            '<i class="fas fa-user-times"></i> No tiene personajes' +
                            '</p>';
                    }
                })
                .catch(error => {
                    document.getElementById('personajesLista').innerHTML = 
                        '<p style="text-align: center; padding: 2rem; color: var(--rojo-error);">' +
                        '<i class="fas fa-exclamation-triangle"></i> Error al cargar personajes' +
                        '</p>';
                });
        }

        // EDITAR PERSONAJE
        function editarPersonaje(characterID, characterName) {
            cerrarModal('modalVerPersonajes');
            
            const campos = [
                {value: 'characterName', label: 'Nombre', type: 'text'},
                {value: 'money', label: 'Dinero', type: 'number'},
                {value: 'banco', label: 'Dinero en Banco', type: 'number'},
                {value: 'nivel', label: 'Nivel', type: 'number'},
                {value: 'health', label: 'Salud', type: 'number'},
                {value: 'horas', label: 'Horas', type: 'number'}
            ];
            
            let html = `<div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Editar Personaje</h3>
                    <button class="modal-close" onclick="cerrarModal('modalEditarPersonaje')">&times;</button>
                </div>
                <form method="POST" id="formEditarPersonaje">
                    <input type="hidden" name="accion" value="editar_personaje">
                    <input type="hidden" name="character_id" value="${characterID}">
                    <input type="hidden" name="campo" id="campoPersonaje">`;
            
            html += `<div class="form-group">
                <label class="form-label">Personaje: ${characterName}</label>
                <select class="form-select" id="selectCampoPersonaje" onchange="cambiarCampoPersonaje()">
                    <option value="">Selecciona qué editar</option>`;
            
            campos.forEach(campo => {
                html += `<option value="${campo.value}">${campo.label}</option>`;
            });
            
            html += `</select>
                </div>
                <div class="form-group" id="campoValorContainer" style="display: none;">
                    <label class="form-label" id="labelValorPersonaje"></label>
                    <input type="text" class="form-control" name="valor" id="valorPersonaje" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalEditarPersonaje')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
                </form>
            </div>`;
            
            // Crear modal dinámico
            let modal = document.getElementById('modalEditarPersonaje');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'modalEditarPersonaje';
                modal.className = 'modal';
                document.body.appendChild(modal);
            }
            
            modal.innerHTML = html;
            abrirModal('modalEditarPersonaje');
        }

        function cambiarCampoPersonaje() {
            const select = document.getElementById('selectCampoPersonaje');
            const campo = select.value;
            const container = document.getElementById('campoValorContainer');
            const label = document.getElementById('labelValorPersonaje');
            const input = document.getElementById('valorPersonaje');
            const campoHidden = document.getElementById('campoPersonaje');
            
            if (campo) {
                campoHidden.value = campo;
                label.textContent = 'Nuevo valor para ' + select.options[select.selectedIndex].text;
                input.type = ['money', 'banco', 'nivel', 'health', 'horas'].includes(campo) ? 'number' : 'text';
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
            }
        }

        // VER USUARIO
        function verUsuario(userID) {
            window.open(`admin_user_detail.php?id=${userID}`, '_blank');
        }

        // BÚSQUEDA
        function buscarUsuario() {
            const query = document.getElementById('searchInput').value.trim();
            if (query) {
                window.location.href = `admin_users.php?buscar=${encodeURIComponent(query)}`;
            } else {
                window.location.href = 'admin_users.php';
            }
        }

        // EXPORTAR CSV
        function exportarCSV() {
            showNotification('Exportando datos a CSV...', 'info');
            // Implementar exportación a CSV
        }

        // ACTUALIZAR ESTADÍSTICAS
        function actualizarEstadisticas() {
            location.reload();
        }

        // VALIDACIÓN
        function validarEdicionUsuario() {
            const username = document.getElementById('editUsername').value.trim();
            if (username.length < 3 || username.length > 255) {
                showNotification('El nombre de usuario debe tener entre 3 y 255 caracteres', 'error');
                return false;
            }
            return true;
        }

        // CERRAR MODALES CON ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal.active');
                modals.forEach(modal => {
                    modal.classList.remove('active');
                });
                document.body.style.overflow = 'auto';
            }
        });

        // CERRAR MODALES HACIENDO CLICK FUERA
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = 'auto';
                }
            });
        });

        // ANIMACIONES AL CARGAR
        document.addEventListener('DOMContentLoaded', function() {
            // Animar filas de la tabla
            const rows = document.querySelectorAll('.data-table tbody tr');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    row.style.transition = 'all 0.5s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, index * 50);
            });
            
            // Efecto en logo
            const logo = document.querySelector('.navbar-logo');
            setInterval(() => {
                logo.style.animation = 'pulseHard 2s';
                setTimeout(() => {
                    logo.style.animation = '';
                }, 2000);
            }, 10000);
        });

        // AUTO-REFRESH CADA 60 SEGUNDOS
        setInterval(() => {
            if (!document.hidden && Math.random() > 0.8) {
                actualizarEstadisticas();
            }
        }, 60000);

        // FUNCIONES DE BAN/UNBAN
        function abrirBanModal(userID, username) {
            document.getElementById('banUserID').value = userID;
            document.getElementById('banUsername').textContent = username;
            abrirModal('modalBanear');
        }

        function desbanearUsuario(userID, username) {
            if (confirm(`¿Estás seguro de que deseas desbanear a ${username}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="accion" value="desbanear_usuario">
                    <input type="hidden" name="user_id" value="${userID}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // VER SERIAL DEL USUARIO
        function verSerialUsuario(userID, username) {
            document.getElementById('serialUsername').textContent = username;
            
            // Obtener serial via AJAX
            fetch(`api/get_user_serial.php?userID=${userID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('serialValue').value = data.serial || 'No disponible';
                    } else {
                        document.getElementById('serialValue').value = 'Error al obtener serial';
                    }
                    abrirModal('modalSerial');
                })
                .catch(error => {
                    document.getElementById('serialValue').value = 'Error de conexión';
                    abrirModal('modalSerial');
                });
        }

        // VER ITEMS DEL USUARIO
        function verItemsUsuario(userID, username) {
            document.getElementById('itemsUsername').textContent = username;
            document.getElementById('itemsContenido').innerHTML =
                '<div style="text-align: center; padding: 2rem;">' +
                '<i class="fas fa-spinner fa-spin"></i> Cargando items...' +
                '</div>';

            abrirModal('modalItemsUsuario');

            fetch(`api/get_user_items.php?userID=${userID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.personajes.length > 0) {
                        let html = '';
                        data.personajes.forEach(personaje => {
                            html += `<div style="margin-bottom: 1.5rem; background: var(--gris-oscuro); padding: 1rem; border-radius: 6px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.8rem;">
                                    <strong style="color: var(--azul-info);">${personaje.characterName} (ID: ${personaje.characterID})</strong>
                                    <span class="badge badge-info">${personaje.items.length} items</span>
                                </div>`;

                            if (personaje.items.length > 0) {
                                html += '<div style="overflow-x:auto;">';
                                html += '<table style="width: 100%; border-collapse: collapse;">';
                                html += '<thead><tr>' +
                                        '<th style="padding: 0.5rem; background: var(--negro-medio);">ID</th>' +
                                        '<th style="padding: 0.5rem; background: var(--negro-medio);">Item</th>' +
                                        '<th style="padding: 0.5rem; background: var(--negro-medio);">Nombre</th>' +
                                        '<th style="padding: 0.5rem; background: var(--negro-medio);">Valor</th>' +
                                        '<th style="padding: 0.5rem; background: var(--negro-medio);">Valor 2</th>' +
                                        '</tr></thead><tbody>';

                                personaje.items.forEach(item => {
                                    html += `<tr>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid var(--negro-medio);">${item.index}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid var(--negro-medio);">${item.item}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid var(--negro-medio);">${item.name || 'Sin nombre'}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid var(--negro-medio);">${item.value ?? ''}</td>
                                        <td style="padding: 0.5rem; border-bottom: 1px solid var(--negro-medio);">${item.value2 ?? ''}</td>
                                    </tr>`;
                                });

                                html += '</tbody></table></div>';
                            } else {
                                html += '<p style="color: var(--gris-claro); margin: 0;">Sin items en inventario.</p>';
                            }

                            html += '</div>';
                        });

                        document.getElementById('itemsContenido').innerHTML = html;
                    } else {
                        document.getElementById('itemsContenido').innerHTML =
                            '<p style="text-align: center; padding: 2rem; color: var(--gris-claro);">' +
                            '<i class="fas fa-box-open"></i> No se encontraron personajes o items' +
                            '</p>';
                    }
                })
                .catch(() => {
                    document.getElementById('itemsContenido').innerHTML =
                        '<p style="text-align: center; padding: 2rem; color: var(--rojo-error);">' +
                        '<i class="fas fa-exclamation-triangle"></i> Error al cargar items' +
                        '</p>';
                });
        }

        // CAMBIAR CONTRASEÑA
        function abrirModalCambiarPassword(userID, username) {
            document.getElementById('passwordUserID').value = userID;
            document.getElementById('passwordUsername').textContent = username;
            document.getElementById('nuevaPassword').value = '';
            document.getElementById('confirmarPassword').value = '';
            abrirModal('modalCambiarPassword');
        }

        function validarCambioPassword() {
            const pass = document.getElementById('nuevaPassword').value;
            const confirm = document.getElementById('confirmarPassword').value;

            if (pass.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return false;
            }

            if (pass !== confirm) {
                showNotification('Las contraseñas no coinciden', 'error');
                return false;
            }

            return true;
        }

        function copiarSerial() {
            const serialValue = document.getElementById('serialValue');
            serialValue.select();
            document.execCommand('copy');
            showNotification('Serial copiado al portapapeles', 'success');
        }

        function eliminarUsuario(userID, username) {
            if (confirm(`¿Estás seguro de eliminar al usuario ${username}? Esta acción es irreversible.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="accion" value="eliminar_usuario">
                    <input type="hidden" name="user_id" value="${userID}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function toggleIP(userID, btn) {
            const ipText = document.getElementById(`ip-${userID}`);
            const ipHidden = document.getElementById(`ip-hidden-${userID}`);
            const icon = btn.querySelector('i');
            
            if (ipText.style.display === 'none') {
                // Mostrar IP
                ipText.style.display = 'inline';
                ipHidden.style.display = 'none';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                // Ocultar IP
                ipText.style.display = 'none';
                ipHidden.style.display = 'inline';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // FUNCIONES DE SANCIONES
        let sancionUserID = null;
        let sancionCharacterID = null;

        function abrirModalSancionar(userID, username) {
            sancionUserID = userID;
            sancionCharacterID = null;
            document.getElementById('sancionarUsuario').value = username;
            document.getElementById('tipoSancion').value = '';
            document.getElementById('sancionarPersonaje').value = '';
            document.getElementById('tiempoJail').value = 5;
            
            // Cargar personajes del usuario
            fetch(`api/get_characters.php?userID=${userID}`)
                .then(response => response.json())
                .then(data => {
                    const selectPersonaje = document.getElementById('sancionarPersonaje');
                    selectPersonaje.innerHTML = '<option value="">-- Selecciona un personaje --</option>';
                    
                    if (data.success && data.personajes.length > 0) {
                        data.personajes.forEach(personaje => {
                            const option = document.createElement('option');
                            option.value = personaje.characterID;
                            option.textContent = `${personaje.characterName} (ID: ${personaje.characterID})`;
                            selectPersonaje.appendChild(option);
                        });
                    } else {
                        selectPersonaje.innerHTML = '<option value="">No tiene personajes</option>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('sancionarPersonaje').innerHTML = '<option value="">Error al cargar</option>';
                });
            
            abrirModal('modalSancionar');
        }

        function actualizarInfoPersonaje() {
            const characterID = document.getElementById('sancionarPersonaje').value;
            sancionCharacterID = characterID ? parseInt(characterID) : null;
        }

        function confirmarSancion() {
            const tipoSancion = document.getElementById('tipoSancion').value;
            const tiempoJail = parseInt(document.getElementById('tiempoJail').value);
            const characterID = document.getElementById('sancionarPersonaje').value;

            if (!tipoSancion || tipoSancion === '') {
                showNotification('Por favor selecciona un tipo de sanción', 'error');
                return;
            }

            if (!characterID || characterID === '') {
                showNotification('Por favor selecciona un personaje', 'error');
                return;
            }

            if (isNaN(tiempoJail) || tiempoJail < 5 || tiempoJail > 60) {
                showNotification('El tiempo de jail debe estar entre 5 y 60 minutos', 'error');
                return;
            }

            if (!sancionUserID) {
                showNotification('Error: Usuario no identificado', 'error');
                return;
            }

            // Crear formulario y enviar
            const formData = new FormData();
            formData.append('accion', 'sancionar_usuario');
            formData.append('user_id', sancionUserID);
            formData.append('character_id', parseInt(characterID));
            formData.append('regla', tipoSancion);
            formData.append('tjail', tiempoJail);

            const btn = event.target;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aplicando...';
            btn.disabled = true;

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                btn.innerHTML = '<i class="fas fa-gavel"></i> Aplicar Sanción';
                btn.disabled = false;
                cerrarModal('modalSancionar');
                // Mostrar alerta de éxito
                showNotification('Sanción aplicada correctamente', 'success');
                // Recargar después de 1 segundo
                setTimeout(() => {
                    location.reload();
                }, 1000);
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al aplicar sanción', 'error');
                btn.innerHTML = '<i class="fas fa-gavel"></i> Aplicar Sanción';
                btn.disabled = false;
            });
        }

        // VER DETALLES DEL PERSONAJE
        function verDetallesPersonaje(characterID, characterName) {
            cerrarModal('modalVerPersonajes');
            
            // Mostrar modal con carga
            const modal = document.getElementById('modalDetallesPersonaje');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            document.getElementById('detallesContenido').innerHTML = 
                '<div style="text-align: center; padding: 2rem;">' +
                '<i class="fas fa-spinner fa-spin"></i> Cargando detalles del personaje...' +
                '</div>';
            
            // Cargar detalles via AJAX
            fetch(`api/get_character_details.php?characterID=${characterID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.personaje;
                        let html = '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">';
                        
                        // Columna izquierda: Información básica
                        html += '<div>';
                        html += '<h3 style="margin-bottom: 1rem; color: var(--azul-info);">Información Básica</h3>';
                        html += '<div style="background: var(--gris-oscuro); padding: 1rem; border-radius: 5px;">';
                        html += '<p><strong>ID:</strong> ' + p.characterID + '</p>';
                        html += '<p><strong>Nombre:</strong> ' + p.characterName + '</p>';
                        html += '<p><strong>Género:</strong> ' + p.genero + '</p>';
                        html += '<p><strong>Edad:</strong> ' + p.edad + '</p>';
                        html += '<p><strong>DNI:</strong> ' + p.dni + '</p>';
                        html += '<p><strong>Trabajo:</strong> ' + p.job + '</p>';
                        html += '<p><strong>Nivel:</strong> ' + p.nivel + '</p>';
                        html += '<p><strong>Horas Jugadas:</strong> ' + p.horas + 'h</p>';
                        html += '<p><strong>Salud:</strong> ' + p.health + '/100</p>';
                        html += '<p><strong>Armadura:</strong> ' + p.armor + '</p>';
                        html += '<p><strong>Registrado:</strong> ' + p.created + '</p>';
                        html += '<p><strong>Último Login:</strong> ' + (p.lastLogin ? p.lastLogin : 'Nunca') + '</p>';
                        html += '</div>';
                        html += '</div>';
                        
                        // Columna derecha: Dinero e inventario
                        html += '<div>';
                        html += '<h3 style="margin-bottom: 1rem; color: var(--verde-exito);">Dinero e Inventario</h3>';
                        html += '<div style="background: var(--gris-oscuro); padding: 1rem; border-radius: 5px;">';
                        html += '<p><strong>Dinero en Mano:</strong> <span style="color: var(--amarillo-advertencia);">$' + p.money.toLocaleString() + '</span></p>';
                        html += '<p><strong>Dinero en Banco:</strong> <span style="color: var(--verde-exito);">$' + p.banco.toLocaleString() + '</span></p>';
                        html += '<p><strong>Total:</strong> <span style="color: var(--azul-info);">$' + (p.money + p.banco).toLocaleString() + '</span></p>';
                        html += '<hr style="border: 1px solid var(--gris-medio); margin: 1rem 0;">';
                        html += '<p><strong>Vehículos:</strong> ' + p.total_vehiculos + '</p>';
                        html += '<p><strong>Multas Pendientes:</strong> <span style="color: var(--rojo-error);">' + p.total_multas + '</span></p>';
                        html += '</div>';
                        html += '</div>';
                        
                        html += '</div>';
                        
                        // Biografía
                        if (p.yo) {
                            html += '<div style="margin-top: 2rem; background: var(--gris-oscuro); padding: 1rem; border-left: 4px solid var(--azul-info); border-radius: 5px;">';
                            html += '<h3 style="margin-bottom: 0.5rem; color: var(--azul-info);">El eyo es</h3>';
                            html += '<p style="font-style: italic; color: var(--gris-claro);">' + (p.yo ? p.yo : 'Sin especificar') + '</p>';
                            html += '</div>';
                        }
                        
                        // Sanciones
                        if (p.sanciones && p.sanciones.length > 0) {
                            html += '<div style="margin-top: 2rem; background: rgba(255, 0, 0, 0.15); padding: 1rem; border-left: 4px solid var(--rojo-error); border-radius: 5px;">';
                            html += '<h3 style="margin-bottom: 0.5rem; color: var(--rojo-error);">Sanciones Activas (' + p.sanciones.length + ')</h3>';
                            p.sanciones.forEach(sancion => {
                                html += '<div style="background: var(--negro-medio); padding: 0.5rem; margin-bottom: 0.5rem; border-radius: 3px;">';
                                html += '<strong>' + sancion.regla_nombre + '</strong><br>';
                                html += '<small style="color: var(--gris-claro);">Fecha: ' + sancion.fecha + '</small>';
                                if (sancion.tjail > 0) {
                                    html += '<br><small style="color: var(--amarillo-advertencia);">Jail: ' + sancion.tjail + ' min</small>';
                                }
                                html += '</div>';
                            });
                            html += '</div>';
                        } else if (p.sanciones) {
                            html += '<div style="margin-top: 2rem; background: rgba(0, 255, 0, 0.15); padding: 1rem; border-left: 4px solid var(--verde-exito); border-radius: 5px;">';
                            html += '<p style="color: var(--verde-exito);"><i class="fas fa-check-circle"></i> Sin sanciones activas</p>';
                            html += '</div>';
                        }
                        
                        document.getElementById('detallesContenido').innerHTML = html;
                    } else {
                        document.getElementById('detallesContenido').innerHTML = 
                            '<p style="text-align: center; padding: 2rem; color: var(--rojo-error);">' +
                            '<i class="fas fa-exclamation-triangle"></i> ' + (data.error || 'Error al cargar detalles') +
                            '</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('detallesContenido').innerHTML = 
                        '<p style="text-align: center; padding: 2rem; color: var(--rojo-error);">' +
                        '<i class="fas fa-exclamation-triangle"></i> Error al cargar detalles del personaje' +
                        '</p>';
                });
        }
    </script>
</body>
</html>