<?php
/**
 * Controlador para publicaciones de facciones
 * Gestiona creación, edición, visualización y solicitudes
 */

require_once "auxiliar.php";

// Verificar autenticación
if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$userID = $_SESSION['userID'];
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

// ============================================
// CREAR PUBLICACIÓN (Solo directivos)
// ============================================
if ($accion === 'crear_publicacion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $factionID = intval($_POST['faction_id'] ?? 0);
    $characterID = intval($_POST['character_id'] ?? 0);
    $titulo = sanitizarEntrada($_POST['titulo'] ?? '');
    $descripcion = sanitizarEntrada($_POST['descripcion'] ?? '');
    $requisitos = sanitizarEntrada($_POST['requisitos'] ?? '');
    $remuneracion = sanitizarEntrada($_POST['remuneracion'] ?? '');
    
    if (!$factionID || !$characterID || !$titulo || !$descripcion) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit();
    }
    
    // Verificar que el usuario es directivo de la facción
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        $sql = "SELECT factionLeader FROM character_to_factions 
                WHERE characterID = ? AND factionID = ? AND factionLeader = 1 LIMIT 1";
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $esDirectivo);
            $esDirectivo = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            
            if (!$esDirectivo) {
                mysqli_close($enlace);
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'No tienes permisos para crear publicaciones']);
                exit();
            }
            
            // Crear publicación
            $sql = "INSERT INTO faction_publications 
                    (factionID, characterID, titulo, descripcion, requisitos, remuneracion, estado) 
                    VALUES (?, ?, ?, ?, ?, ?, 'activa')";
            
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "iissss", $factionID, $characterID, $titulo, $descripcion, $requisitos, $remuneracion);
                
                if (mysqli_stmt_execute($stmt)) {
                    $publicationID = mysqli_insert_id($enlace);
                    mysqli_stmt_close($stmt);
                    mysqli_close($enlace);
                    
                    echo json_encode(['success' => true, 'publicationID' => $publicationID, 'message' => 'Publicación creada correctamente']);
                } else {
                    mysqli_stmt_close($stmt);
                    mysqli_close($enlace);
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Error al crear la publicación']);
                }
            }
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a BD']);
    }
    exit();
}

// ============================================
// OBTENER PUBLICACIONES DE FACCIÓN
// ============================================
if ($accion === 'obtener_publicaciones' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $factionID = intval($_GET['faction_id'] ?? 0);
    
    if (!$factionID) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Facción no especificada']);
        exit();
    }
    
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        $sql = "SELECT fp.publicationID, fp.titulo, fp.descripcion, fp.requisitos, fp.remuneracion, 
                       fp.fechaCreacion, c.characterName, f.factionTag,
                       (SELECT COUNT(*) FROM faction_join_requests WHERE publicationID = fp.publicationID AND estado = 'pendiente') as solicitudes_pendientes
                FROM faction_publications fp
                JOIN characters c ON fp.characterID = c.characterID
                JOIN factions f ON fp.factionID = f.factionID
                WHERE fp.factionID = ? AND fp.estado = 'activa'
                ORDER BY fp.fechaCreacion DESC";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $publicaciones = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $publicaciones[] = $row;
            }
            
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            
            echo json_encode(['success' => true, 'publicaciones' => $publicaciones]);
        }
    }
    exit();
}

// ============================================
// SOLICITAR UNIRSE A FACCIÓN
// ============================================
if ($accion === 'solicitar_unirse' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $publicationID = intval($_POST['publication_id'] ?? 0);
    $characterID = intval($_POST['character_id'] ?? 0);
    
    if (!$publicationID || !$characterID) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit();
    }
    
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        // Obtener info de facción y personaje
        $sql = "SELECT fp.factionID, c.edad FROM faction_publications fp
                JOIN characters c ON c.characterID = ?
                WHERE fp.publicationID = ? LIMIT 1";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "ii", $characterID, $publicationID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $factionID, $edad);
            
            if (!mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Publicación o personaje no encontrado']);
                exit();
            }
            mysqli_stmt_close($stmt);
            
            // Validar edad (mínimo 18 años)
            if ($edad < 18) {
                mysqli_close($enlace);
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'El personaje debe tener mínimo 18 años para solicitar unirse']);
                exit();
            }
            
            // Validar que no esté en otra facción
            $sql = "SELECT COUNT(*) as count FROM character_to_factions WHERE characterID = ?";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $characterID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $count);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
                
                if ($count > 0) {
                    mysqli_close($enlace);
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'El personaje ya pertenece a una facción']);
                    exit();
                }
            }
            
            // Validar que no haya una solicitud pendiente
            $sql = "SELECT COUNT(*) as count FROM faction_join_requests 
                    WHERE characterID = ? AND factionID = ? AND estado = 'pendiente'";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $count);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
                
                if ($count > 0) {
                    mysqli_close($enlace);
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Ya existe una solicitud pendiente para este personaje']);
                    exit();
                }
            }
            
            // Crear solicitud
            $sql = "INSERT INTO faction_join_requests 
                    (publicationID, factionID, characterID, userID, estado) 
                    VALUES (?, ?, ?, ?, 'pendiente')";
            
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "iiii", $publicationID, $factionID, $characterID, $userID);
                
                if (mysqli_stmt_execute($stmt)) {
                    $requestID = mysqli_insert_id($enlace);
                    mysqli_stmt_close($stmt);
                    
                    // Crear notificación para la facción
                    $sql = "INSERT INTO faction_notifications (factionID, requestID, tipo) VALUES (?, ?, 'nueva_solicitud')";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $factionID, $requestID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                    
                    mysqli_close($enlace);
                    echo json_encode(['success' => true, 'message' => 'Solicitud enviada correctamente']);
                } else {
                    mysqli_stmt_close($stmt);
                    mysqli_close($enlace);
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Error al enviar la solicitud']);
                }
            }
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a BD']);
    }
    exit();
}

// ============================================
// OBTENER SOLICITUDES PENDIENTES (Panel Directivo)
// ============================================
if ($accion === 'obtener_solicitudes' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $factionID = intval($_GET['faction_id'] ?? 0);
    
    if (!$factionID) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Facción no especificada']);
        exit();
    }
    
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        $sql = "SELECT fjr.requestID, fjr.publicationID, fjr.characterID, fjr.userID, fjr.estado, fjr.fechaSolicitud,
                       c.characterName, c.edad, c.nivel, c.skin,
                       (SELECT COUNT(*) FROM character_to_factions WHERE characterID = c.characterID) as facciones_count,
                       fp.titulo as publication_title
                FROM faction_join_requests fjr
                JOIN characters c ON fjr.characterID = c.characterID
                JOIN faction_publications fp ON fjr.publicationID = fp.publicationID
                WHERE fjr.factionID = ? AND fjr.estado = 'pendiente'
                ORDER BY fjr.fechaSolicitud ASC";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $solicitudes = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $solicitudes[] = $row;
            }
            
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            
            echo json_encode(['success' => true, 'solicitudes' => $solicitudes]);
        }
    }
    exit();
}

// ============================================
// ACEPTAR SOLICITUD (Panel Directivo)
// ============================================
if ($accion === 'aceptar_solicitud' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestID = intval($_POST['request_id'] ?? 0);
    
    if (!$requestID) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Solicitud no especificada']);
        exit();
    }
    
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        // Obtener datos de la solicitud
        $sql = "SELECT fjr.factionID, fjr.characterID, fjr.userID, f.factionTag, c.characterName, ue.email
                FROM faction_join_requests fjr
                JOIN factions f ON fjr.factionID = f.factionID
                JOIN characters c ON fjr.characterID = c.characterID
                JOIN wcf1_user u ON fjr.userID = u.userID
                LEFT JOIN user_emails ue ON u.userID = ue.userID AND ue.isPrimary = 1
                WHERE fjr.requestID = ? LIMIT 1";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $requestID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $factionID, $characterID, $requestUserID, $factionTag, $characterName, $userEmail);
            
            if (!mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Solicitud no encontrada']);
                exit();
            }
            mysqli_stmt_close($stmt);
            
            // Actualizar solicitud a aceptada
            $sql = "UPDATE faction_join_requests SET estado = 'aceptada', fechaRespuesta = NOW(), respondidoPor = ? 
                    WHERE requestID = ?";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $userID, $requestID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            
            // Añadir personaje a la facción (rank 1)
            $sql = "INSERT INTO character_to_factions (characterID, factionID, factionLeader, factionRank, factionSueldo) 
                    VALUES (?, ?, 0, 1, 0)";
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
                
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    
                    // Enviar email de aceptación con diseño mejorado
                    if ($userEmail && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                        require_once __DIR__ . '/../includes/MailHelper.php';
                        $mailHelper = new MailHelper();
                        
                        $asunto = "✅ ¡Tu solicitud ha sido aceptada! - $factionTag";
                        $htmlEmail = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            color: #333; 
            background-color: #f5f5f5; 
            line-height: 1.6;
        }
        .container { 
            max-width: 600px; 
            margin: 20px auto; 
            background-color: #ffffff; 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-top: 4px solid #4CAF50;
        }
        .header { 
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); 
            color: white; 
            padding: 40px 30px; 
            text-align: center;
        }
        .header h1 { 
            font-size: 32px; 
            font-weight: 700; 
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .header p {
            font-size: 16px;
            opacity: 0.95;
        }
        .content { 
            padding: 40px 30px;
        }
        .welcome-msg {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-left: 5px solid #4CAF50;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            font-size: 16px;
            color: #2e7d32;
            font-weight: 500;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 25px 0 15px 0;
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 10px;
        }
        .details-box {
            background-color: #fafafa;
            border: 1px solid #e0e0e0;
            padding: 20px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #555;
            min-width: 150px;
        }
        .detail-value {
            color: #4CAF50;
            font-weight: 500;
            text-align: right;
        }
        .message-text {
            color: #666;
            margin: 15px 0;
            font-size: 15px;
        }
        .action-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: 1px solid #90caf9;
            padding: 20px;
            border-radius: 5px;
            margin: 25px 0;
            text-align: center;
            color: #1565c0;
            font-weight: 500;
        }
        .footer {
            background-color: #f9f9f9;
            border-top: 1px solid #e0e0e0;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #999;
        }
        .footer p {
            margin: 5px 0;
        }
        .divider {
            height: 1px;
            background: #e0e0e0;
            margin: 20px 0;
        }
        ul { margin-left: 20px; color: #666; }
        li { margin: 8px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>✅ ¡Bienvenido!</h1>
            <p>Tu solicitud ha sido aceptada</p>
        </div>
        <div class='content'>
            <div class='welcome-msg'>
                <strong>¡FELICIDADES!</strong> Tu solicitud para unirte a la facción <strong>" . htmlspecialchars($factionTag, ENT_QUOTES, 'UTF-8') . "</strong> ha sido <strong style='color: #1b5e20;'>ACEPTADA</strong>.
            </div>
            
            <p class='message-text'>
                Hola " . htmlspecialchars($characterName, ENT_QUOTES, 'UTF-8') . ",
            </p>
            
            <p class='message-text'>
                Nos complace informarte que tu solicitud para unirte a nuestra facción ha sido aprobada. ¡Eres oficialmente parte de la familia de <strong>" . htmlspecialchars($factionTag, ENT_QUOTES, 'UTF-8') . "</strong>!
            </p>
            
            <h3 class='section-title'>📋 Detalles de tu incorporación</h3>
            <div class='details-box'>
                <div class='detail-row'>
                    <span class='detail-label'>Personaje:</span>
                    <span class='detail-value'>" . htmlspecialchars($characterName, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Facción:</span>
                    <span class='detail-value'>" . htmlspecialchars($factionTag, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Rango Inicial:</span>
                    <span class='detail-value'>Miembro Nuevo</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Fecha de Incorporación:</span>
                    <span class='detail-value'>" . date('d/m/Y H:i') . "</span>
                </div>
            </div>
            
            <div class='action-box'>
                🎮 Conéctate al servidor y disfruta de tu nuevo rol dentro de la facción. ¡Esperamos verte en el juego!
            </div>
            
            <h3 class='section-title'>💡 Próximos pasos</h3>
            <ul>
                <li>Conéctate al servidor con tu personaje</li>
                <li>Dirígete al territorio de la facción</li>
                <li>Contacta con un directivo para tu inducción formal</li>
                <li>Familiarízate con las reglas y jerarquía de la facción</li>
            </ul>
            
            <div class='divider'></div>
            
            <p style='margin-top: 20px; color: #888; font-size: 14px;'>
                Si tienes preguntas o problemas, no dudes en contactar con los administradores del servidor.
            </p>
        </div>
        <div class='footer'>
            <p><strong>Equipo de Administración del Servidor</strong></p>
            <p>Este es un mensaje automático. Por favor, no respondas a este correo.</p>
            <p>&copy; " . date('Y') . " - Todos los derechos reservados</p>
        </div>
    </div>
</body>
</html>";
                        
                        $resultado = $mailHelper->enviarCorreoCustom($userEmail, $asunto, $htmlEmail);
                    }
                    
                    mysqli_close($enlace);
                    echo json_encode(['success' => true, 'message' => 'Solicitud aceptada y personaje añadido a la facción']);
                } else {
                    mysqli_stmt_close($stmt);
                    mysqli_close($enlace);
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Error al aceptar la solicitud']);
                }
            }
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a BD']);
    }
    exit();
}

// ============================================
// RECHAZAR SOLICITUD (Panel Directivo)
// ============================================
if ($accion === 'rechazar_solicitud' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestID = intval($_POST['request_id'] ?? 0);
    $razon = sanitizarEntrada($_POST['razon'] ?? 'Sin especificar');
    
    if (!$requestID) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Solicitud no especificada']);
        exit();
    }
    
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        // Actualizar solicitud a rechazada
        $sql = "UPDATE faction_join_requests SET estado = 'rechazada', fechaRespuesta = NOW(), 
                razonRechazo = ?, respondidoPor = ? WHERE requestID = ?";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "sii", $razon, $userID, $requestID);
            
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                echo json_encode(['success' => true, 'message' => 'Solicitud rechazada']);
            } else {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Error al rechazar la solicitud']);
            }
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a BD']);
    }
    exit();
}

// ============================================
// OBTENER TODAS LAS PUBLICACIONES
// ============================================
if ($accion === 'obtener_todas_publicaciones' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $enlace = obtenerEnlaceADBIG();
    if ($enlace) {
        $sql = "SELECT fp.publicationID, fp.titulo, fp.descripcion, fp.requisitos, fp.remuneracion, 
                       fp.fechaCreacion, c.characterName, f.factionTag, f.factionID,
                       (SELECT COUNT(*) FROM faction_join_requests WHERE publicationID = fp.publicationID AND estado = 'pendiente') as solicitudes_pendientes
                FROM faction_publications fp
                JOIN characters c ON fp.characterID = c.characterID
                JOIN factions f ON fp.factionID = f.factionID
                WHERE fp.estado = 'activa'
                ORDER BY fp.fechaCreacion DESC";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $publicaciones = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $publicaciones[] = $row;
            }
            
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            
            echo json_encode(['success' => true, 'publicaciones' => $publicaciones]);
        }
    }
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Acción no válida']);
?>
