<?php
/**
 * Página de Información Completa del Personaje
 * Muestra todos los detalles del personaje con todas sus propiedades
 */

require_once "auxiliar.php";
require_once "facciones_functions.php";

// Verificar autenticación
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$characterID = intval($_GET['id'] ?? 0);

if (!$characterID) {
    header('Location: dashboard.php');
    exit();
}

// Función para obtener nombre de regla de sanción
function obtenerNombreSancion($regla) {
    $reglas = [
        -1 => "Liberación de Jail",
        1 => "#1 DM",
        2 => "#2 PG / Forzar Rol",
        3 => "#3 MG",
        4 => "#4 RK",
        5 => "#5 Flamming / IOOC / Mentir o ignorar Staff",
        6 => "#6 Abuso Canal OOC / Cortar Rol",
        7 => "#7 Troll / BD / CJ",
        8 => "#8 SPAM (Publicidad)",
        9 => "#9 BA",
        10 => "#10 Multicuentas",
        11 => "#11 NRE / NRH / NRC",
        12 => "#12 Evasión De Rol",
        13 => "#13 Reporte Innecesario (Reportante)",
        14 => "#14 NA",
        15 => "#15 Mal Uso /AD",
        16 => "#16 Tener 2 PJ en una facción",
        17 => "#17 Fuera de Zona de Rol",
        18 => "#18 Buen rol / buena actuación"
    ];
    
    $reglaNum = intval($regla);
    
    return $reglas[$reglaNum] ?? "Sanción (Regla $reglaNum)";
}

// Manejar peticiones AJAX
if (isset($_GET['action']) && $_GET['action'] === 'get_faction_members') {
    header('Content-Type: application/json');
    
    $factionID = intval($_GET['factionID'] ?? 0);
    if ($factionID <= 0) {
        echo json_encode(['error' => 'ID de facción inválido']);
        exit();
    }
    
    $enlaceAjax = obtenerEnlaceADBIG();
    if (!$enlaceAjax) {
        echo json_encode(['error' => 'Error de conexión']);
        exit();
    }
    
    // Verificar que el usuario está autenticado
    if (!isset($_SESSION['userID']) || !isset($_GET['id'])) {
        echo json_encode(['error' => 'No autorizado']);
        mysqli_close($enlaceAjax);
        exit();
    }
    
    $currentCharacterID = intval($_GET['id'] ?? 0);
    $currentUserID = $_SESSION['userID'];
    
    // Verificar si el usuario es directivo
    $esDirectivo = false;
    $sqlDir = "SELECT factionLeader FROM character_to_factions WHERE characterID = ? AND factionID = ?";
    if ($stmt = mysqli_prepare($enlaceAjax, $sqlDir)) {
        mysqli_stmt_bind_param($stmt, "ii", $currentCharacterID, $factionID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $esDirectivo = ($row['factionLeader'] > 0);
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener miembros
    $sql = "SELECT c.characterID, c.characterName, ctf.factionRank, ctf.factionLeader, ctf.factionSueldo
            FROM character_to_factions ctf
            JOIN characters c ON ctf.characterID = c.characterID
            WHERE ctf.factionID = ?
            ORDER BY ctf.factionLeader DESC, c.characterName ASC";
    
    $members = [];
    if ($stmt = mysqli_prepare($enlaceAjax, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $factionID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $members[] = [
                'characterID' => $row['characterID'],
                'characterName' => $row['characterName'],
                'rango' => obtenerNombreRango($factionID, $row['factionRank']),
                'posicion' => $row['factionLeader'] == 1 ? 'Líder' : ($row['factionLeader'] == 2 ? 'Directivo' : 'Miembro'),
                'sueldo' => intval($row['factionSueldo'])
            ];
        }
        mysqli_stmt_close($stmt);
    }
    
    echo json_encode([
        'members' => $members,
        'esDirectivo' => $esDirectivo
    ]);
    mysqli_close($enlaceAjax);
    exit();
}

// Obtener rangos de una facción
if (isset($_GET['action']) && $_GET['action'] === 'get_faction_ranks') {
    header('Content-Type: application/json');
    
    $factionID = intval($_GET['factionID'] ?? 0);
    if ($factionID <= 0) {
        echo json_encode(['error' => 'ID de facción inválido']);
        exit();
    }
    
    $enlaceAjax = obtenerEnlaceADBIG();
    if (!$enlaceAjax) {
        echo json_encode(['error' => 'Error de conexión']);
        exit();
    }
    
    $rangos = [];
    $sql = "SELECT factionRankID, factionRankName FROM faction_ranks WHERE factionID = ? ORDER BY factionRankID ASC";
    
    if ($stmt = mysqli_prepare($enlaceAjax, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $factionID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $rangos[] = [
                'factionRankID' => $row['factionRankID'],
                'factionRankName' => $row['factionRankName']
            ];
        }
        mysqli_stmt_close($stmt);
    }
    
    echo json_encode(['rangos' => $rangos]);
    mysqli_close($enlaceAjax);
    exit();
}

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enlacePost = obtenerEnlaceADBIG();
    if ($enlacePost) {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'pagar_multa') {
            $multaID = intval($_POST['multa_id'] ?? 0);
            $cantidadAbono = intval($_POST['cantidad_abono'] ?? 0);
            $charID = intval($_POST['character_id'] ?? 0);
            
            if ($multaID > 0 && $cantidadAbono > 0 && $charID == $characterID) {
                // Obtener cantidad total de la multa
                $sql = "SELECT cantidad, pagado FROM multas WHERE ind = ?";
                $cantidadTotal = 0;
                $pagadoActual = 0;
                if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                    mysqli_stmt_bind_param($stmt, "i", $multaID);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    if ($row = mysqli_fetch_assoc($result)) {
                        $cantidadTotal = $row['cantidad'];
                        $pagadoActual = $row['pagado'];
                    }
                    mysqli_stmt_close($stmt);
                }
                
                // Calcular nuevo total pagado
                $nuevoPagado = $pagadoActual + $cantidadAbono;
                
                // Si el nuevo total es >= cantidad total, marcar como pagada (estado = 0)
                if ($nuevoPagado >= $cantidadTotal) {
                    $sql = "UPDATE multas SET estado = 0, pagado = ? WHERE ind = ?";
                } else {
                    $sql = "UPDATE multas SET pagado = pagado + ? WHERE ind = ?";
                }
                
                if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ii", $cantidadAbono, $multaID);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    
                    // Actualizar dinero del personaje
                    $sql = "UPDATE characters SET money = money - ? WHERE characterID = ?";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $cantidadAbono, $charID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                    
                    // NUEVO: Registrar pago en tabla de sincronización para que el servidor MTA lo notifique
                    $caracterNombre = $personaje['characterName'] ?? 'Unknown';
                    $sql = "INSERT INTO sync_payments (characterID, userID, type, itemID, amount, character_name, status) 
                            VALUES (?, ?, 'fine', ?, ?, ?, 'pending')";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "iiiss", $charID, $userID, $multaID, $cantidadAbono, $caracterNombre);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
        elseif ($action === 'pagar_prestamo') {
            $prestamoID = intval($_POST['prestamo_id'] ?? 0);
            $cantidadAbono = intval($_POST['cantidad_abono'] ?? 0);
            $charID = intval($_POST['character_id'] ?? 0);
            
            if ($prestamoID > 0 && $cantidadAbono > 0 && $charID == $characterID) {
                $sql = "UPDATE prestamos SET pagado = pagado + ? WHERE prestamoID = ?";
                if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ii", $cantidadAbono, $prestamoID);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    
                    // Actualizar dinero del personaje
                    $sql = "UPDATE characters SET money = money - ? WHERE characterID = ?";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $cantidadAbono, $charID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                    
                    // NUEVO: Registrar pago en tabla de sincronización para que el servidor MTA lo notifique
                    $caracterNombre = $personaje['characterName'] ?? 'Unknown';
                    $sql = "INSERT INTO sync_payments (characterID, userID, type, itemID, amount, character_name, status) 
                            VALUES (?, ?, 'loan', ?, ?, ?, 'pending')";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "iiiss", $charID, $userID, $prestamoID, $cantidadAbono, $caracterNombre);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
        elseif ($action === 'cerrar_propiedad') {
            $interiorID = intval($_POST['interior_id'] ?? 0);
            
            if ($interiorID > 0) {
                $sql = "UPDATE interiors SET locked = 1 WHERE interiorID = ? AND characterID = ?";
                if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ii", $interiorID, $characterID);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
        elseif ($action === 'aceptar_solicitud') {
            $requestID = intval($_POST['requestID'] ?? 0);
            $characterID_solicitud = intval($_POST['characterID'] ?? 0);
            $factionID = intval($_POST['factionID'] ?? 0);
            
            // Actualizar estado de solicitud
            $sql = "UPDATE faction_join_requests SET estado = 'aceptada', fechaRespuesta = NOW(), respondidoPor = ? WHERE requestID = ?";
            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $characterID, $requestID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            
            // Agregar a la facción si no existe
            $sql = "SELECT * FROM character_to_factions WHERE characterID = ? AND factionID = ?";
            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                mysqli_stmt_bind_param($stmt, "ii", $characterID_solicitud, $factionID);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($result) == 0) {
                    $factionRank = 1;
                    $factionSueldo = 0;
                    $factionLeader = 0;
                    $sql2 = "INSERT INTO character_to_factions (characterID, factionID, factionRank, factionSueldo, factionLeader) VALUES (?, ?, ?, ?, ?)";
                    if ($stmt2 = mysqli_prepare($enlacePost, $sql2)) {
                        mysqli_stmt_bind_param($stmt2, "iiiii", $characterID_solicitud, $factionID, $factionRank, $factionSueldo, $factionLeader);
                        mysqli_stmt_execute($stmt2);
                        mysqli_stmt_close($stmt2);
                    }
                }
                mysqli_stmt_close($stmt);
            }
            
            // Enviar correo de aceptación (si tiene email)
            $sql = "SELECT ue.email FROM user_emails ue JOIN characters c ON ue.userID = c.userID WHERE c.characterID = ? AND ue.isPrimary = 1";
            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $characterID_solicitud);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $userEmail = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                
                if ($userEmail && !empty($userEmail['email'])) {
                    $factionTag = '';
                    $sql = "SELECT factionTag FROM factions WHERE factionID = ?";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "i", $factionID);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        $faction = mysqli_fetch_assoc($result);
                        $factionTag = $faction['factionTag'] ?? '';
                        mysqli_stmt_close($stmt);
                    }
                    
                    // Usar la clase MailHelper para enviar correo con diseño HTML
                    require_once __DIR__ . '/includes/MailHelper.php';
                    $mail = new MailHelper();
                    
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
            <ul style='margin-left: 20px; color: #666;'>
                <li style='margin: 8px 0;'>Conéctate al servidor con tu personaje</li>
                <li style='margin: 8px 0;'>Dirígete al territorio de la facción</li>
                <li style='margin: 8px 0;'>Contacta con un directivo para tu inducción formal</li>
                <li style='margin: 8px 0;'>Familiarízate con las reglas y jerarquía de la facción</li>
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
                    
                    $mail->enviarCorreoCustom(
                        $userEmail['email'],
                        '✅ ¡Solicitud Aceptada! - ' . htmlspecialchars($factionTag),
                        $htmlEmail
                    );
                }
            }
            
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        elseif ($action === 'rechazar_solicitud') {
            $requestID = intval($_POST['requestID'] ?? 0);
            $razonRechazo = $_POST['razonRechazo'] ?? '';
            
            // Actualizar estado de solicitud
            $sql = "UPDATE faction_join_requests SET estado = 'rechazada', fechaRespuesta = NOW(), respondidoPor = ?, razonRechazo = ? WHERE requestID = ?";
            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                mysqli_stmt_bind_param($stmt, "isi", $characterID, $razonRechazo, $requestID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            
            // Obtener datos para enviar correo
            $sql = "SELECT fjr.*, c.characterName FROM faction_join_requests fjr JOIN characters c ON fjr.characterID = c.characterID WHERE fjr.requestID = ?";
            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $requestID);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $solicitud = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                
                if ($solicitud) {
                    // Enviar correo de rechazo
                    $sql = "SELECT email FROM user_emails WHERE userID = ? AND isPrimary = 1";
                    if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                        mysqli_stmt_bind_param($stmt, "i", $solicitud['userID']);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        $userEmail = mysqli_fetch_assoc($result);
                        mysqli_stmt_close($stmt);
                        
                        if ($userEmail && !empty($userEmail['email'])) {
                            $factionTag = '';
                            $sql = "SELECT factionTag FROM factions WHERE factionID = ?";
                            if ($stmt = mysqli_prepare($enlacePost, $sql)) {
                                mysqli_stmt_bind_param($stmt, "i", $solicitud['factionID']);
                                mysqli_stmt_execute($stmt);
                                $result = mysqli_stmt_get_result($stmt);
                                $faction = mysqli_fetch_assoc($result);
                                $factionTag = $faction['factionTag'] ?? '';
                                mysqli_stmt_close($stmt);
                            }
                            
                            // Usar la clase MailHelper para enviar correo con diseño HTML
                            require_once __DIR__ . '/includes/MailHelper.php';
                            $mail = new MailHelper();
                            
                            $razonHTML = '';
                            if (!empty($razonRechazo)) {
                                $razonHTML = "
                            <h3 class='section-title' style='color: #d32f2f;'>📌 Motivo del Rechazo</h3>
                            <div class='alert-box-rejection'>
                                " . htmlspecialchars($razonRechazo, ENT_QUOTES, 'UTF-8') . "
                            </div>";
                            }
                            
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
            border-top: 4px solid #d32f2f;
        }
        .header { 
            background: linear-gradient(135deg, #d32f2f 0%, #c62828 100%); 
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
        .notice-msg {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border-left: 5px solid #d32f2f;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            font-size: 16px;
            color: #b71c1c;
            font-weight: 500;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 25px 0 15px 0;
            border-bottom: 2px solid #d32f2f;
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
            color: #d32f2f;
            font-weight: 500;
            text-align: right;
        }
        .alert-box-rejection {
            background-color: #fff3e0;
            border: 2px solid #ff9800;
            padding: 15px;
            border-radius: 5px;
            color: #e65100;
            font-weight: 500;
            margin: 10px 0;
        }
        .message-text {
            color: #666;
            margin: 15px 0;
            font-size: 15px;
        }
        .retry-box {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border: 1px solid #ff9800;
            padding: 20px;
            border-radius: 5px;
            margin: 25px 0;
            text-align: center;
            color: #e65100;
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
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>ℹ️ Actualización sobre tu Solicitud</h1>
            <p>Tu solicitud ha sido revisada</p>
        </div>
        <div class='content'>
            <div class='notice-msg'>
                Lamentamos informarte que tu solicitud para unirte a <strong>" . htmlspecialchars($factionTag, ENT_QUOTES, 'UTF-8') . "</strong> ha sido <strong style='color: #8b0000;'>RECHAZADA</strong>.
            </div>
            
            <p class='message-text'>
                Hola " . htmlspecialchars($solicitud['characterName'], ENT_QUOTES, 'UTF-8') . ",
            </p>
            
            <p class='message-text'>
                Después de revisar tu solicitud, hemos decidido no procesarla en este momento. Esto no significa que no puedas intentarlo de nuevo en el futuro.
            </p>
            
            <h3 class='section-title'>📋 Información de tu Solicitud</h3>
            <div class='details-box'>
                <div class='detail-row'>
                    <span class='detail-label'>Personaje:</span>
                    <span class='detail-value'>" . htmlspecialchars($solicitud['characterName'], ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Facción:</span>
                    <span class='detail-value'>" . htmlspecialchars($factionTag, ENT_QUOTES, 'UTF-8') . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Fecha de Rechazo:</span>
                    <span class='detail-value'>" . date('d/m/Y H:i') . "</span>
                </div>
            </div>
            " . $razonHTML . "
            
            <div class='retry-box'>
                💭 No te desanimes. Puedes mejorar tu solicitud y volver a intentarlo más adelante. Revisa los requisitos de la facción y prepárate mejor para el siguiente intento.
            </div>
            
            <h3 class='section-title'>💪 ¿Qué hacer ahora?</h3>
            <ul style='margin-left: 20px; color: #666;'>
                <li style='margin: 8px 0;'>Lee cuidadosamente los requisitos de la facción</li>
                <li style='margin: 8px 0;'>Mejora tu currículum en el servidor</li>
                <li style='margin: 8px 0;'>Acumula experiencia en el roleplay</li>
                <li style='margin: 8px 0;'>Intenta de nuevo cuando consideres que reúnes los requisitos</li>
                <li style='margin: 8px 0;'>Contacta con directivos de la facción para obtener retroalimentación</li>
            </ul>
            
            <div class='divider'></div>
            
            <p style='margin-top: 20px; color: #888; font-size: 14px;'>
                Si crees que esto es un error o tienes preguntas, contacta con los administradores del servidor.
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
                            
                            $mail->enviarCorreoCustom(
                                $userEmail['email'],
                                '❌ Solicitud Rechazada - ' . htmlspecialchars($factionTag),
                                $htmlEmail
                            );
                        }
                    }
                }
            }
            
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        mysqli_close($enlacePost);
    }
}

$character = [];
$enlace = obtenerEnlaceADBIG();
$vehiculos = [];
$multas = [];
$prestamos = [];
$sanciones = [];
$interiors = [];
$faccionesPorID = [];

if ($enlace) {
    // Verificar que el personaje pertenece al usuario
    $sql = "SELECT * FROM characters WHERE characterID = ? AND userID = ? LIMIT 1";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $characterID, $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $character = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
    
    if (!$character) {
        mysqli_close($enlace);
        header('Location: dashboard.php');
        exit();
    }
    
    // Obtener vehículos
    $sql = "SELECT * FROM vehicles WHERE characterID = ? ORDER BY vehicleID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $vehiculos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener multas
    $sql = "SELECT * FROM multas WHERE characterID = ? ORDER BY fecha DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $multas[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener préstamos
    $sql = "SELECT * FROM prestamos WHERE characterID = ? ORDER BY prestamoID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $prestamos[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener sanciones
    $sql = "SELECT * FROM sanciones WHERE userID = ? ORDER BY fecha DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $sanciones[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener propiedades
    $sql = "SELECT * FROM interiors WHERE characterID = ? ORDER BY interiorID DESC";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $interiors[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener info de facciones
    $sql = "SELECT ctf.*, f.factionTag, f.factionType, f.factionID, f.factionPresupuesto
            FROM character_to_factions ctf
            JOIN factions f ON ctf.factionID = f.factionID
            WHERE ctf.characterID = ?";
    
    $factions = [];
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $factions[] = $row;
            
            // Agrupar por factionID
            if (!isset($faccionesPorID[$row['factionID']])) {
                $faccionesPorID[$row['factionID']] = [
                    'factionTag' => $row['factionTag'],
                    'factionID' => $row['factionID'],
                    'factionType' => $row['factionType'],
                    'factionPresupuesto' => $row['factionPresupuesto'],
                    'esDirectivo' => $row['factionLeader'] > 0,
                    'posicion' => $row['factionLeader'] == 1 ? 'Líder' : ($row['factionLeader'] == 2 ? 'Directivo' : 'Miembro'),
                    'rango' => obtenerNombreRango($row['factionID'], $row['factionRank']),
                    'sueldo' => $row['factionSueldo']
                ];
            }
        }
        mysqli_stmt_close($stmt);
    }
    
    // Obtener licencias
    $character['licenses'] = [];
    if ($character['car_license']) $character['licenses'][] = 'Conducir';
    if ($character['gun_license']) $character['licenses'][] = 'Armas';
    if ($character['boat_license']) $character['licenses'][] = 'Barcos';
    if ($character['camion_license']) $character['licenses'][] = 'Camión';
    
    // Obtener solicitudes pendientes para el usuario (si es directivo)
    $solicitudesPendientes = [];
    if (!empty($faccionesPorID)) {
        $factionIDsDirectivo = [];
        foreach ($faccionesPorID as $factionID => $faction) {
            if ($faction['esDirectivo']) {
                $factionIDsDirectivo[] = $factionID;
            }
        }
        
        if (!empty($factionIDsDirectivo)) {
            $placeholders = implode(',', array_fill(0, count($factionIDsDirectivo), '?'));
            $sql = "SELECT fjr.*, c.characterName, c.edad
                    FROM faction_join_requests fjr
                    JOIN characters c ON fjr.characterID = c.characterID
                    WHERE fjr.factionID IN ($placeholders) AND fjr.estado = 'pendiente'
                    ORDER BY fjr.fechaSolicitud DESC";
            
            if ($stmt = mysqli_prepare($enlace, $sql)) {
                mysqli_stmt_bind_param($stmt, str_repeat('i', count($factionIDsDirectivo)), ...$factionIDsDirectivo);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    // Obtener facciones del solicitante
                    $charID = $row['characterID'];
                    $sqlFacciones = "SELECT f.factionTag, ctf.factionLeader
                        FROM character_to_factions ctf
                        JOIN factions f ON ctf.factionID = f.factionID
                        WHERE ctf.characterID = ?";
                    
                    if ($stmtFac = mysqli_prepare($enlace, $sqlFacciones)) {
                        mysqli_stmt_bind_param($stmtFac, "i", $charID);
                        mysqli_stmt_execute($stmtFac);
                        $resultFac = mysqli_stmt_get_result($stmtFac);
                        $facciones = [];
                        while ($facRow = mysqli_fetch_assoc($resultFac)) {
                            $posicion = 'Miembro';
                            if ($facRow['factionLeader'] == 1) {
                                $posicion = 'Líder';
                            } elseif ($facRow['factionLeader'] == 2) {
                                $posicion = 'Directivo';
                            }
                            $facciones[] = $facRow['factionTag'] . ' - ' . $posicion;
                        }
                        $row['facciones'] = !empty($facciones) ? implode(', ', $facciones) : 'Sin facciones';
                        mysqli_stmt_close($stmtFac);
                    }
                    
                    $solicitudesPendientes[] = $row;
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP PERSONAJE | <?php echo htmlspecialchars($character['characterName'] ?? 'Personaje'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #111111;
            --negro-medio: #222222;
            --gris-oscuro: #333333;
            --gris-claro: #888888;
            --blanco-puro: #FFFFFF;
            --verde-exito: #00FF00;
            --rojo-error: #FF0000;
            --amarillo-advertencia: #FFFF00;
            --azul-info: #0088FF;
            --morado-admin: #8000FF;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--morado-admin);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1200px;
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
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .navbar-title span {
            color: var(--morado-admin);
        }

        .nav-link {
            color: var(--blanco-puro);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .nav-link:hover {
            background: rgba(128, 0, 255, 0.2);
        }

        .char-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .char-header {
            background: linear-gradient(135deg, rgba(128, 0, 255, 0.3), rgba(0, 136, 255, 0.2));
            border: 2px solid var(--morado-admin);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 2rem;
        }

        .char-avatar {
            width: 160px;
            height: 240px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--morado-admin);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            color: var(--morado-admin);
        }

        .char-header-info h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--morado-admin);
        }

        .char-badges {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .char-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.85rem;
        }

        .char-badge.level {
            background: var(--azul-info);
            color: white;
        }

        .char-badge.age {
            background: var(--verde-exito);
            color: #000;
        }

        .char-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }

        .char-stat {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 0.8rem;
            text-align: center;
        }

        .char-stat-val {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--morado-admin);
        }

        .char-stat-lbl {
            font-size: 0.75rem;
            color: var(--gris-claro);
            margin-top: 0.3rem;
            text-transform: uppercase;
        }

        .char-info-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(128, 0, 255, 0.2);
        }

        .char-info-stat {
            background: rgba(0, 0, 0, 0.2);
            padding: 0.8rem;
            border-radius: 8px;
        }

        .char-info-stat-label {
            color: var(--gris-claro);
            font-size: 0.75rem;
            text-transform: uppercase;
            margin-bottom: 0.3rem;
        }

        .char-info-stat-value {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--blanco-puro);
        }

        .tabs {
            margin-bottom: 2rem;
        }

        .tab-btns {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid rgba(128, 0, 255, 0.2);
            padding-bottom: 0.5rem;
        }

        .tab-btn {
            background: rgba(0, 0, 0, 0.3);
            color: white;
            border: 2px solid rgba(128, 0, 255, 0.3);
            padding: 0.6rem 1.2rem;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .tab-btn:hover {
            border-color: var(--morado-admin);
            background: rgba(128, 0, 255, 0.1);
        }

        .tab-btn.active {
            background: linear-gradient(135deg, rgba(128, 0, 255, 0.5), rgba(0, 136, 255, 0.3));
            border-color: var(--morado-admin);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        table.data-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        table.data-tbl thead {
            background: rgba(128, 0, 255, 0.2);
            border-bottom: 2px solid var(--morado-admin);
        }

        table.data-tbl th {
            padding: 0.8rem;
            text-align: left;
            color: var(--morado-admin);
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        table.data-tbl td {
            padding: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        table.data-tbl tr:hover {
            background: rgba(128, 0, 255, 0.1);
        }

        .badge-status {
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }

        .badge-pagado {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
        }

        .badge-nopagado {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
        }

        .badge-cumplida {
            background: rgba(0, 255, 0, 0.2);
            color: var(--verde-exito);
        }

        .badge-sin-cumplir {
            background: rgba(255, 0, 0, 0.2);
            color: var(--rojo-error);
        }

        .empty {
            text-align: center;
            padding: 2rem;
            color: var(--gris-claro);
        }

        .empty i {
            font-size: 2.5rem;
            opacity: 0.5;
            margin-bottom: 0.5rem;
        }

        .btn-pagar {
            background: var(--verde-exito);
            color: #000;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.8rem;
            transition: all 0.3s;
        }

        .btn-pagar:hover {
            background: #00DD00;
            transform: scale(1.05);
        }

        .faction-card {
            background: rgba(0, 0, 0, 0.3);
            border-left: 4px solid var(--morado-admin);
            border-radius: 8px;
            padding: 1.2rem;
            margin-bottom: 1rem;
        }

        .faction-tag {
            display: inline-block;
            background: var(--morado-admin);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .license-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .license {
            background: rgba(0, 255, 0, 0.2);
            border: 2px solid var(--verde-exito);
            color: var(--verde-exito);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
        }

        .vehicle-health-bar {
            width: 100%;
            height: 20px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .vehicle-health-fill {
            height: 100%;
            background: var(--azul-info);
            transition: width 0.3s;
        }

        .vehicle-fuel-bar {
            width: 100%;
            height: 20px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .vehicle-fuel-fill {
            height: 100%;
            background: var(--verde-exito);
            transition: width 0.3s;
        }

        .btn-detalles {
            background: var(--azul-info);
            color: white;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.8rem;
            transition: all 0.3s;
            margin-right: 0.5rem;
        }

        .btn-detalles:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        .btn-cerrar {
            background: var(--rojo-error);
            color: white;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.8rem;
            transition: all 0.3s;
        }

        .btn-cerrar:hover {
            background: #CC0000;
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .char-header {
                grid-template-columns: 1fr;
            }

            .char-avatar {
                margin: 0 auto;
            }

            .char-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .tab-btns {
                flex-direction: column;
            }

            .tab-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <script>
        // Todas las funciones JavaScript ANTES de renderizar HTML
        function cambiarTab(btnElement, tabName) {
            const panes = document.querySelectorAll('.tab-pane');
            panes.forEach(pane => pane.classList.remove('active'));

            const btns = document.querySelectorAll('.tab-btn');
            btns.forEach(btn => btn.classList.remove('active'));

            const tabElement = document.getElementById(tabName);
            if (tabElement) {
                tabElement.classList.add('active');
            }

            if (btnElement) {
                btnElement.classList.add('active');
            }
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            const colors = {
                success: { bg: '#00FF00', border: '#00CC00', color: '#000' },
                error: { bg: '#FF0000', border: '#CC0000', color: '#fff' },
                info: { bg: '#0088FF', border: '#0066CC', color: '#fff' },
                warning: { bg: '#FFFF00', border: '#CCCC00', color: '#000' }
            };
            const col = colors[type] || colors.info;
            
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                min-width: 300px;
                z-index: 9999;
                padding: 1rem;
                border-radius: 8px;
                background: ${col.bg};
                color: ${col.color};
                border: 2px solid ${col.border};
                font-weight: bold;
                animation: slideIn 0.3s ease;
            `;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i> ${message}`;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        function abrirModalPagarMulta(multaID, cantidad, pagado, characterID) {
            const faltante = cantidad - pagado;
            
            const modal = document.createElement('div');
            modal.id = 'modalPagarMulta';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
            
            modal.innerHTML = `
                <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 500px; color: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                        <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-gavel"></i> Pagar Multa</h2>
                        <button onclick="cerrarModalPagarMulta()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Cantidad Total:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(cantidad)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #0088FF; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Ya Pagado:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(pagado)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #00FF00; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Faltante:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(faltante)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #FF6B6B; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Cantidad a Abonar:</label>
                        <input type="number" id="cantidadAbonarMulta" min="0" max="${faltante}" value="${faltante}" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                        <small style="color: #888; display: block; margin-top: 0.3rem;">Máximo: $${new Intl.NumberFormat('es-ES').format(faltante)}</small>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button onclick="procesarPagoMulta(${multaID}, ${faltante}, ${characterID})" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-check"></i> Abonar
                        </button>
                        <button onclick="cerrarModalPagarMulta()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalPagarMulta() {
            const modal = document.getElementById('modalPagarMulta');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function procesarPagoMulta(multaID, cantidadTotal, characterID) {
            const cantidadAbono = parseInt(document.getElementById('cantidadAbonarMulta').value) || 0;
            
            if (cantidadAbono <= 0) {
                showNotification('La cantidad a abonar debe ser mayor a 0', 'error');
                return;
            }
            
            if (cantidadAbono > cantidadTotal) {
                showNotification('No puedes abonar más de lo que cuesta la multa', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_multa">
                <input type="hidden" name="multa_id" value="${multaID}">
                <input type="hidden" name="cantidad_abono" value="${cantidadAbono}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function abrirModalPagarPrestamo(prestamoID, cantidadTotal, pagado, characterID) {
            const faltante = cantidadTotal - pagado;
            
            const modal = document.createElement('div');
            modal.id = 'modalPagarPrestamo';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
            
            modal.innerHTML = `
                <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 500px; color: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                        <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-money-bill"></i> Pagar Préstamo</h2>
                        <button onclick="cerrarModalPagarPrestamo()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Total del Préstamo:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(cantidadTotal)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #0088FF; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Ya Pagado:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(pagado)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #00FF00; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.3rem; color: #888; font-size: 0.9rem;">Faltante:</label>
                        <input type="text" value="$${new Intl.NumberFormat('es-ES').format(faltante)}" disabled style="width: 100%; padding: 0.8rem; background: #333; color: #FF6B6B; border: 1px solid #8000FF; border-radius: 5px; font-weight: bold;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Cantidad a Abonar:</label>
                        <input type="number" id="cantidadAbonarPrestamo" min="0" max="${faltante}" value="${faltante}" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                        <small style="color: #888; display: block; margin-top: 0.3rem;">Máximo: $${new Intl.NumberFormat('es-ES').format(faltante)}</small>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button onclick="procesarPagoPrestamo(${prestamoID}, ${faltante}, ${characterID})" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-check"></i> Abonar
                        </button>
                        <button onclick="cerrarModalPagarPrestamo()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalPagarPrestamo() {
            const modal = document.getElementById('modalPagarPrestamo');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function procesarPagoPrestamo(prestamoID, faltante, characterID) {
            const cantidadAbono = parseInt(document.getElementById('cantidadAbonarPrestamo').value) || 0;
            
            if (cantidadAbono <= 0) {
                showNotification('La cantidad a abonar debe ser mayor a 0', 'error');
                return;
            }
            
            if (cantidadAbono > faltante) {
                showNotification('No puedes abonar más de lo que falta', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_prestamo">
                <input type="hidden" name="prestamo_id" value="${prestamoID}">
                <input type="hidden" name="cantidad_abono" value="${cantidadAbono}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function cerrarPropiedad(interiorID) {
            if (!confirm('¿Está seguro de que desea cerrar esta propiedad?')) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="cerrar_propiedad">
                <input type="hidden" name="interior_id" value="${interiorID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function abrirDetallesFaccion(factionID, factionTag) {
            // Obtener el characterID de la URL
            const urlParams = new URLSearchParams(window.location.search);
            const characterID = urlParams.get('id');
            
            const params = new URLSearchParams();
            params.append('action', 'get_faction_members');
            params.append('factionID', factionID);
            params.append('id', characterID);
            
            fetch(window.location.pathname + '?' + params.toString())
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        showNotification(data.error, 'error');
                        return;
                    }
                    
                    const modal = document.createElement('div');
                    modal.id = 'modalDetallesFaccion';
                    modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
                    
                    let tablaHTML = `
                        <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 1000px; color: #fff;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                                <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-flag"></i> Miembros de ${factionTag}</h2>
                                <button onclick="cerrarModalDetallesFaccion()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                            </div>

                            <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem;">
                                <thead>
                                    <tr style="background: rgba(128,0,255,0.2); border-bottom: 2px solid #8000FF;">
                                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Nombre</th>
                                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Rango</th>
                                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Posición</th>
                                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Sueldo</th>
                                        <th style="padding: 0.8rem; text-align: left; color: #8000FF; font-weight: bold; text-transform: uppercase;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;
                    
                    data.members.forEach(member => {
                        tablaHTML += `
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                <td style="padding: 0.8rem;">${member.characterName}</td>
                                <td style="padding: 0.8rem;">${member.rango}</td>
                                <td style="padding: 0.8rem;">${member.posicion}</td>
                                <td style="padding: 0.8rem; color: #00FF00;">$${member.sueldo.toLocaleString()}</td>
                                <td style="padding: 0.8rem;">
                                    ${data.esDirectivo ? `
                                        <button onclick="abrirEditarMiembro(${member.characterID}, ${factionID}, '${member.characterName}')" style="background: #0088FF; color: white; border: none; padding: 0.3rem 0.6rem; border-radius: 3px; cursor: pointer; margin-right: 0.3rem;">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <button onclick="expulsarMiembro(${member.characterID}, ${factionID}, '${member.characterName}')" style="background: #FF0000; color: white; border: none; padding: 0.3rem 0.6rem; border-radius: 3px; cursor: pointer;">
                                            <i class="fas fa-trash"></i> Expulsar
                                        </button>
                                    ` : '-'}
                                </td>
                            </tr>
                        `;
                    });
                    
                    tablaHTML += `
                                </tbody>
                            </table>
                        </div>
                    `;
                    
                    modal.innerHTML = tablaHTML;
                    document.body.appendChild(modal);
                    document.body.style.overflow = 'hidden';
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error al cargar los detalles: ' + error.message, 'error');
                });
        }

        function cerrarModalDetallesFaccion() {
            const modal = document.getElementById('modalDetallesFaccion');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function expulsarMiembro(characterID, factionID, memberName) {
            if (!confirm(`¿Está seguro de que desea expulsar a ${memberName}?`)) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="expulsar_miembro">
                <input type="hidden" name="character_id" value="${characterID}">
                <input type="hidden" name="faction_id" value="${factionID}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function abrirEditarMiembro(characterID, factionID, memberName) {
            // Obtener rangos de la facción
            const urlParams = new URLSearchParams(window.location.search);
            const currentCharacterID = urlParams.get('id');
            
            fetch(window.location.pathname + '?action=get_faction_ranks&factionID=' + factionID + '&id=' + currentCharacterID)
                .then(response => response.json())
                .then(data => {
                    const modal = document.createElement('div');
                    modal.id = 'modalEditarMiembro';
                    modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; overflow-y: auto;';
                    
                    let rangosOptions = '';
                    if (data.rangos && data.rangos.length > 0) {
                        data.rangos.forEach(rango => {
                            rangosOptions += `<option value="${rango.factionRankID}">${rango.factionRankName}</option>`;
                        });
                    }
                    
                    modal.innerHTML = `
                        <div style="background: linear-gradient(135deg, #111111, #222222); border: 2px solid #8000FF; border-radius: 15px; padding: 2rem; margin: 2rem auto; max-width: 500px; color: #fff;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid rgba(128,0,255,0.3); padding-bottom: 1rem;">
                                <h2 style="color: #8000FF; margin: 0;"><i class="fas fa-edit"></i> Editar ${memberName}</h2>
                                <button onclick="cerrarModalEditarMiembro()" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">×</button>
                            </div>

                            <div style="margin-bottom: 1.5rem;">
                                <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Rango:</label>
                                <select id="nuevoRango" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                                    ${rangosOptions}
                                </select>
                            </div>

                            <div style="margin-bottom: 1.5rem;">
                                <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Posición:</label>
                                <select id="nuevaPosicion" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                                    <option value="0">Miembro</option>
                                    <option value="2">Directivo</option>
                                    <option value="1">Líder</option>
                                </select>
                            </div>

                            <div style="margin-bottom: 1.5rem;">
                                <label style="display: block; margin-bottom: 0.5rem; color: #8000FF; font-weight: bold;">Sueldo (Máximo: $5,000,000):</label>
                                <input type="number" id="nuevoSueldo" value="" placeholder="Ingrese nuevo sueldo" max="5000000" style="width: 100%; padding: 0.8rem; background: #333; color: #fff; border: 1px solid #8000FF; border-radius: 5px;">
                            </div>

                            <div style="display: flex; gap: 1rem;">
                                <button onclick="guardarEditarMiembro(${characterID}, ${factionID})" style="flex: 1; padding: 0.8rem; background: #00FF00; color: #000; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                                    <i class="fas fa-check"></i> Guardar
                                </button>
                                <button onclick="cerrarModalEditarMiembro()" style="flex: 1; padding: 0.8rem; background: #FF0000; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                            </div>
                        </div>
                    `;
                    
                    document.body.appendChild(modal);
                    document.body.style.overflow = 'hidden';
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error al cargar los rangos', 'error');
                });
        }

        function cerrarModalEditarMiembro() {
            const modal = document.getElementById('modalEditarMiembro');
            if (modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        }

        function guardarEditarMiembro(characterID, factionID) {
            const rango = document.getElementById('nuevoRango').value;
            const posicion = document.getElementById('nuevaPosicion').value;
            const sueldo = parseInt(document.getElementById('nuevoSueldo').value);

            if (!rango || !sueldo) {
                showNotification('Todos los campos son requeridos', 'error');
                return;
            }

            if (sueldo > 5000000) {
                showNotification('El sueldo máximo permitido es $5,000,000', 'error');
                return;
            }

            if (sueldo < 0) {
                showNotification('El sueldo no puede ser negativo', 'error');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="editar_miembro">
                <input type="hidden" name="character_id" value="${characterID}">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="rango" value="${rango}">
                <input type="hidden" name="posicion" value="${posicion}">
                <input type="hidden" name="sueldo" value="${sueldo}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function aceptarSolicitud(requestID, characterID, factionID, characterName) {
            if (confirm(`¿Aceptar la solicitud de ${characterName}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                form.innerHTML = `
                    <input type="hidden" name="action" value="aceptar_solicitud">
                    <input type="hidden" name="requestID" value="${requestID}">
                    <input type="hidden" name="characterID" value="${characterID}">
                    <input type="hidden" name="factionID" value="${factionID}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function rechazarSolicitud(requestID, characterID, characterName) {
            const razon = prompt(`¿Razón para rechazar a ${characterName}? (Opcional)`);
            if (razon !== null) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                form.innerHTML = `
                    <input type="hidden" name="action" value="rechazar_solicitud">
                    <input type="hidden" name="requestID" value="${requestID}">
                    <input type="hidden" name="razonRechazo" value="${razon.replace(/"/g, '&quot;')}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Mostrar tab de solicitudes solo si es directivo
        window.addEventListener('load', function() {
            <?php 
            $esDirectivoDeFaccion = false;
            foreach ($faccionesPorID as $faction) {
                if ($faction['esDirectivo']) {
                    $esDirectivoDeFaccion = true;
                    break;
                }
            }
            ?>
            if (<?php echo $esDirectivoDeFaccion ? 'true' : 'false'; ?>) {
                document.getElementById('btnSolicitudes').style.display = 'block';
            }
        });
    </script>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo"><i class="fas fa-crown"></i></div>
                <div class="navbar-title">ANTIOQUIA RP <span>PERSONAJE</span></div>
            </a>
            <div>
                <a href="characters.php" class="nav-link"><i class="fas fa-arrow-left"></i> Atrás</a>
            </div>
        </div>
    </nav>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="char-container">
        <!-- HEADER -->
        <div class="char-header">
            <div class="char-avatar">
                <i class="fas fa-user"></i>
            </div>
            
            <div class="char-header-info">
                <h1><?php echo htmlspecialchars($character['characterName']); ?></h1>
                
                <div class="char-badges">
                    <span class="char-badge level">
                        <i class="fas fa-star"></i> Nivel <?php echo $character['nivel']; ?>
                    </span>
                    <span class="char-badge age">
                        <i class="fas fa-birthday-cake"></i> <?php echo $character['edad']; ?> años
                    </span>
                </div>

                <div class="char-stats">
                    <div class="char-stat">
                        <div class="char-stat-val"><?php echo $character['health']; ?></div>
                        <div class="char-stat-lbl">Salud</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val">$<?php echo number_format($character['money']); ?></div>
                        <div class="char-stat-lbl">En Mano</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val">$<?php echo number_format($character['banco']); ?></div>
                        <div class="char-stat-lbl">Banco</div>
                    </div>
                    <div class="char-stat">
                        <div class="char-stat-val">$<?php echo number_format($character['money'] + $character['banco']); ?></div>
                        <div class="char-stat-lbl">Total</div>
                    </div>
                </div>

                <div class="char-info-stats">
                    <div class="char-info-stat">
                        <div class="char-info-stat-label">Hambre</div>
                        <div class="char-info-stat-value"><?php echo $character['hambre']; ?></div>
                    </div>
                    <div class="char-info-stat">
                        <div class="char-info-stat-label">Sed</div>
                        <div class="char-info-stat-value"><?php echo $character['sed']; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABS -->
        <div class="tabs">
            <div class="tab-btns">
                <button class="tab-btn active" onclick="cambiarTab(this, 'info')">
                    <i class="fas fa-info-circle"></i> Información
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'vehiculos')">
                    <i class="fas fa-car"></i> Vehículos
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'multas')">
                    <i class="fas fa-gavel"></i> Multas
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'prestamos')">
                    <i class="fas fa-money-bill"></i> Préstamos
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'sanciones')">
                    <i class="fas fa-ban"></i> Sanciones
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'facciones')">
                    <i class="fas fa-flag"></i> Facciones
                </button>
                <button class="tab-btn" id="btnSolicitudes" onclick="cambiarTab(this, 'solicitudes')" style="display: none;">
                    <i class="fas fa-envelope"></i> Solicitudes
                </button>
                <button class="tab-btn" onclick="cambiarTab(this, 'propiedades')">
                    <i class="fas fa-home"></i> Propiedades
                </button>
            </div>

            <!-- TAB: Información -->
            <div class="tab-pane active" id="info">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-id-card"></i> Datos Personales</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Nombre</div>
                        <div style="font-size: 1.1rem;"><?php echo htmlspecialchars($character['characterName']); ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Edad</div>
                        <div style="font-size: 1.1rem;"><?php echo $character['edad']; ?> años</div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Nivel</div>
                        <div style="font-size: 1.1rem;"><?php echo $character['nivel']; ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Género</div>
                        <div style="font-size: 1.1rem;"><?php echo ($character['genero'] == 1 ? 'Hombre' : 'Mujer'); ?></div>
                    </div>
                    <div style="background: rgba(0,0,0,0.3); padding: 1rem; border-radius: 8px;">
                        <div style="color: var(--gris-claro); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.3rem;">Tu Yo</div>
                        <div style="font-size: 0.9rem;"><?php echo htmlspecialchars($character['yo'] ?? 'Sin descripción'); ?></div>
                    </div>
                </div>

                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;">
                    <i class="fas fa-certificate"></i> Licencias
                </h3>
                <?php if (!empty($character['licenses'])): ?>
                    <div class="license-grid">
                        <?php foreach ($character['licenses'] as $lic): ?>
                            <div class="license">
                                <i class="fas fa-check-circle"></i><br><?php echo $lic; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-certificate"></i><p>Sin licencias</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Vehículos -->
            <div class="tab-pane" id="vehiculos">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-car"></i> Vehículos del Personaje</h3>
                <?php if (!empty($vehiculos)): ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                        <?php foreach ($vehiculos as $veh):
                            $healthPercent = min(100, max(0, ($veh['health'] / 1000) * 100));
                            $fuelPercent = min(100, max(0, $veh['fuel']));
                            $tieneCepo = ($veh['cepo'] == 1) ? 'Sí' : 'No';
                        ?>
                            <div style="background: rgba(0,0,0,0.3); border: 1px solid rgba(128,0,255,0.3); border-radius: 8px; padding: 1rem;">
                                <div style="color: var(--morado-admin); font-weight: bold; margin-bottom: 0.5rem;">
                                    <i class="fas fa-car"></i> <?php echo htmlspecialchars($veh['model']); ?>
                                </div>
                                <div style="font-size: 0.9rem; margin-bottom: 0.5rem;">
                                    <strong>Placa:</strong> <?php echo htmlspecialchars($veh['numberplate']); ?>
                                </div>
                                <div style="font-size: 0.9rem; margin-bottom: 0.5rem;">
                                    <strong>Cepo:</strong> <?php echo $tieneCepo; ?>
                                </div>
                                <div style="margin-bottom: 1rem;">
                                    <div style="font-size: 0.85rem; margin-bottom: 0.3rem; color: var(--gris-claro);">Salud: <?php echo round($healthPercent); ?>%</div>
                                    <div class="vehicle-health-bar">
                                        <div class="vehicle-health-fill" style="width: <?php echo $healthPercent; ?>%"></div>
                                    </div>
                                </div>
                                <div style="margin-bottom: 0;">
                                    <div style="font-size: 0.85rem; margin-bottom: 0.3rem; color: var(--gris-claro);">Gasolina: <?php echo round($fuelPercent); ?>%</div>
                                    <div class="vehicle-fuel-bar">
                                        <div class="vehicle-fuel-fill" style="width: <?php echo $fuelPercent; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-car"></i><p>Sin vehículos</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Multas -->
            <div class="tab-pane" id="multas">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-gavel"></i> Multas</h3>
                <?php if (!empty($multas)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Razón</th>
                                <th>Cantidad</th>
                                <th>Pagado</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($multas as $multa): 
                                $estaPagada = ($multa['estado'] == 0);
                                $faltante = max(0, $multa['cantidad'] - $multa['pagado']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($multa['razon']); ?></td>
                                    <td>$<?php echo number_format($multa['cantidad']); ?></td>
                                    <td>$<?php echo number_format($multa['pagado']); ?></td>
                                    <td>
                                        <?php if ($estaPagada): ?>
                                            <span class="badge-status badge-pagado">Pagada</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-nopagado">Por Pagar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $multa['fecha']; ?></td>
                                    <td>
                                        <?php if (!$estaPagada): ?>
                                            <button class="btn-pagar" onclick="abrirModalPagarMulta(<?php echo $multa['ind']; ?>, <?php echo $multa['cantidad']; ?>, <?php echo $multa['pagado']; ?>, <?php echo $characterID; ?>)">
                                                <i class="fas fa-dollar-sign"></i> Pagar
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--verde-exito); font-weight: bold;">✓ Pagada</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-gavel"></i><p>Sin multas</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Préstamos -->
            <div class="tab-pane" id="prestamos">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-money-bill"></i> Préstamos</h3>
                <?php if (!empty($prestamos)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Cantidad Total</th>
                                <th>Pagado</th>
                                <th>Faltante</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prestamos as $prest): ?>
                                <tr>
                                    <td>$<?php echo number_format($prest['cantidad']); ?></td>
                                    <td>$<?php echo number_format($prest['pagado']); ?></td>
                                    <td>$<?php echo number_format($prest['cantidad'] - $prest['pagado']); ?></td>
                                    <td>
                                        <button class="btn-pagar" onclick="abrirModalPagarPrestamo(<?php echo $prest['prestamoID']; ?>, <?php echo $prest['cantidad']; ?>, <?php echo $prest['pagado']; ?>, <?php echo $characterID; ?>)">
                                            <i class="fas fa-dollar-sign"></i> Abonar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-money-bill"></i><p>Sin préstamos</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Sanciones -->
            <div class="tab-pane" id="sanciones">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-ban"></i> Sanciones</h3>
                <?php if (!empty($sanciones)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Tipo de Sanción</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sanciones as $sanc): ?>
                                <tr>
                                    <td><?php echo obtenerNombreSancion($sanc['regla']); ?></td>
                                    <td>
                                        <?php if ($sanc['validez'] == 1): ?>
                                            <span class="badge-status badge-sin-cumplir">Sin cumplir</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-cumplida">Cumplida</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $sanc['fecha']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-ban"></i><p>Sin sanciones</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Facciones -->
            <div class="tab-pane" id="facciones">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-flag"></i> Facciones</h3>
                <?php if (!empty($faccionesPorID)): ?>
                    <?php foreach ($faccionesPorID as $faccion): ?>
                        <div class="faction-card">
                            <span class="faction-tag"><?php echo htmlspecialchars($faccion['factionTag']); ?></span>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-top: 1rem;">
                                <div>
                                    <div style="color: var(--gris-claro); font-size: 0.75rem; text-transform: uppercase;">Posición</div>
                                    <div style="font-weight: bold; color: var(--azul-info);"><?php echo $faccion['posicion']; ?></div>
                                </div>
                                <div>
                                    <div style="color: var(--gris-claro); font-size: 0.75rem; text-transform: uppercase;">Rango</div>
                                    <div style="font-weight: bold; color: var(--azul-info);"><?php echo $faccion['rango']; ?></div>
                                </div>
                                <div>
                                    <div style="color: var(--gris-claro); font-size: 0.75rem; text-transform: uppercase;">Sueldo</div>
                                    <div style="font-weight: bold; color: var(--verde-exito);">$<?php echo number_format($faccion['sueldo']); ?></div>
                                </div>
                            </div>
                            <button class="btn-detalles" style="margin-top: 1rem;" onclick="abrirDetallesFaccion(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>')">
                                <i class="fas fa-eye"></i> Ver Detalles
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-flag"></i><p>Sin facciones</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Solicitudes -->
            <div class="tab-pane" id="solicitudes">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-envelope"></i> Solicitudes de Reclutamiento</h3>
                
                <?php if (!empty($solicitudesPendientes)): ?>
                    <table class="data-tbl" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: rgba(128,0,255,0.2); border-bottom: 2px solid var(--morado-admin);">
                                <th style="padding: 0.8rem; text-align: left; color: var(--morado-admin); font-weight: bold;">Personaje</th>
                                <th style="padding: 0.8rem; text-align: left; color: var(--morado-admin); font-weight: bold;">Edad</th>
                                <th style="padding: 0.8rem; text-align: left; color: var(--morado-admin); font-weight: bold;">Facciones</th>
                                <th style="padding: 0.8rem; text-align: left; color: var(--morado-admin); font-weight: bold;">Fecha de Solicitud</th>
                                <th style="padding: 0.8rem; text-align: center; color: var(--morado-admin); font-weight: bold;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($solicitudesPendientes as $solicitud): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                    <td style="padding: 0.8rem; color: #fff;"><?php echo htmlspecialchars($solicitud['characterName']); ?></td>
                                    <td style="padding: 0.8rem; color: #fff;"><?php echo htmlspecialchars($solicitud['edad'] ?? 'N/A'); ?> años</td>
                                    <td style="padding: 0.8rem; color: #ccc; font-size: 0.9rem;"><?php echo htmlspecialchars($solicitud['facciones'] ?? 'Sin facciones'); ?></td>
                                    <td style="padding: 0.8rem; color: #888; font-size: 0.9rem;"><?php echo date('d/m/Y H:i', strtotime($solicitud['fechaSolicitud'])); ?></td>
                                    <td style="padding: 0.8rem; text-align: center;">
                                        <button onclick="aceptarSolicitud(<?php echo $solicitud['requestID']; ?>, <?php echo $solicitud['characterID']; ?>, <?php echo $solicitud['factionID']; ?>, '<?php echo htmlspecialchars($solicitud['characterName']); ?>')" style="background: var(--verde-exito); color: #000; border: none; padding: 0.4rem 0.8rem; border-radius: 3px; cursor: pointer; font-weight: bold; margin-right: 0.3rem;">
                                            <i class="fas fa-check"></i> Aceptar
                                        </button>
                                        <button onclick="rechazarSolicitud(<?php echo $solicitud['requestID']; ?>, <?php echo $solicitud['characterID']; ?>, '<?php echo htmlspecialchars($solicitud['characterName']); ?>')" style="background: var(--rojo-error); color: #fff; border: none; padding: 0.4rem 0.8rem; border-radius: 3px; cursor: pointer; font-weight: bold;">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-envelope"></i><p>No hay solicitudes pendientes</p></div>
                <?php endif; ?>
            </div>

            <!-- TAB: Propiedades -->
            <div class="tab-pane" id="propiedades">
                <h3 style="color: var(--morado-admin); margin-bottom: 1rem;"><i class="fas fa-home"></i> Propiedades</h3>
                <?php if (!empty($interiors)): ?>
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($interiors as $interior):
                                $nombreInterior = htmlspecialchars($interior['interiorName']);
                                
                                // Mapeo de tipos: 0=Genérico, 1=Casa, 2=Negocio, 3=Alquiler
                                $tipos = [
                                    0 => 'Genérico',
                                    1 => 'Casa',
                                    2 => 'Negocio',
                                    3 => 'Alquiler'
                                ];
                                $tipo = $tipos[$interior['interiorType']] ?? 'Desconocido';
                                
                                $precio = number_format($interior['interiorPrice']);
                                $estado = ($interior['locked'] == 1) ? 'Cerrada' : 'Abierta';
                                $claseEstado = ($interior['locked'] == 1) ? 'badge-nopagado' : 'badge-pagado';
                            ?>
                                <tr>
                                    <td><strong><?php echo $nombreInterior; ?></strong></td>
                                    <td><?php echo $tipo; ?></td>
                                    <td>$<?php echo $precio; ?></td>
                                    <td><span class="badge-status <?php echo $claseEstado; ?>"><?php echo $estado; ?></span></td>
                                    <td>
                                        <?php if ($interior['locked'] == 0): ?>
                                            <button class="btn-cerrar" onclick="cerrarPropiedad(<?php echo $interior['interiorID']; ?>)">
                                                <i class="fas fa-lock"></i> Cerrar
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--gris-claro);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty"><i class="fas fa-home"></i><p>Sin propiedades</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(400px); opacity: 0; }
        }
    </style>
</body>
</html>
