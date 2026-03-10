<?php
require_once "auxiliar.php";
require_once "facciones_functions.php";

// Verificar autenticación
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];
$username = $_SESSION['username'];

// Obtener datos del usuario
$datosUsuario = obtenerDatosUsuario($userID);
$personajes = obtenerPersonajesUsuario($userID);
$grupos = obtenerGruposUsuario($userID);
$esDesarrollador = esDesarrollador($userID);
$rolStaff = obtenerRolStaff($userID);

// Calcular estadísticas totales
$totalPersonajes = count($personajes);

// Procesar cambio de nombre si se envió
$mensaje = '';
$tipoMensaje = '';
$huboAccion = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $huboAccion = true;
    if ($_POST['action'] === 'cambiar_nombre') {
        $characterID = intval($_POST['characterID'] ?? 0);
        $nuevoNombre = sanitizarEntrada($_POST['nuevo_nombre'] ?? '');
        
        // Validar que el personaje pertenezca al usuario
        $personajeValido = false;
        foreach ($personajes as $char) {
            if ($char['characterID'] == $characterID) {
                $personajeValido = true;
                break;
            }
        }
        
        if (!$personajeValido) {
            $mensaje = 'Personaje no válido';
            $tipoMensaje = 'error';
        } elseif (!validarNombrePersonaje($nuevoNombre)) {
            $mensaje = 'Nombre inválido (1-22 caracteres, solo letras, números y espacios)';
            $tipoMensaje = 'error';
        } elseif (!puedeCambiarNombre($characterID, $userID) && !$esDesarrollador) {
            $mensaje = 'Solo puedes cambiar el nombre cada 15 días';
            $tipoMensaje = 'error';
        } else {
            // Cambiar nombre en la base de datos
            $enlace = obtenerEnlaceADBIG();
            if ($enlace) {
                $sql = "UPDATE characters SET characterName = ? WHERE characterID = ? AND userID = ?";
                if ($stmt = mysqli_prepare($enlace, $sql)) {
                    mysqli_stmt_bind_param($stmt, "sii", $nuevoNombre, $characterID, $userID);
                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = '¡Nombre cambiado exitosamente!';
                        $tipoMensaje = 'success';
                        registrarLog('CAMBIO_NOMBRE', $userID, "Personaje: $characterID, Nuevo: $nuevoNombre");
                        
                        // Actualizar lista de personajes
                        $personajes = obtenerPersonajesUsuario($userID);
                    } else {
                        $mensaje = 'Error al cambiar el nombre';
                        $tipoMensaje = 'error';
                    }
                    mysqli_stmt_close($stmt);
                }
                mysqli_close($enlace);
            }
        }
    } elseif ($_POST['action'] === 'cambiar_correo') {
        $nuevoCorreo = sanitizarEntrada($_POST['nuevo_correo'] ?? '');
        $codigo = sanitizarEntrada($_POST['codigo'] ?? '');
        
        if (empty($nuevoCorreo) || empty($codigo)) {
            $mensaje = 'Correo o código incompletos';
            $tipoMensaje = 'error';
        } elseif (!filter_var($nuevoCorreo, FILTER_VALIDATE_EMAIL)) {
            $mensaje = 'Correo electrónico inválido';
            $tipoMensaje = 'error';
        } else {
            $resultado = verificarEmailConCodigo($userID, $nuevoCorreo, $codigo);
            if ($resultado['success']) {
                $mensaje = '¡Correo cambiado exitosamente!';
                $tipoMensaje = 'success';
                registrarLog('CAMBIO_CORREO', $userID, "Nuevo correo: $nuevoCorreo");
            } else {
                $mensaje = $resultado['error'];
                $tipoMensaje = 'error';
            }
        }
    } elseif ($_POST['action'] === 'cambiar_contraseña') {
        $codigo = sanitizarEntrada($_POST['codigo'] ?? '');
        $nuevaContraseña = $_POST['nueva_contraseña'] ?? '';
        
        if (empty($codigo) || empty($nuevaContraseña)) {
            $mensaje = 'Código o contraseña incompletos';
            $tipoMensaje = 'error';
        } elseif (strlen($nuevaContraseña) < 6) {
            $mensaje = 'La contraseña debe tener al menos 6 caracteres';
            $tipoMensaje = 'error';
        } else {
            $resultado = cambiarContraseñaConVerificacion($userID, $codigo, $nuevaContraseña);
            if ($resultado['success']) {
                $mensaje = '¡Contraseña cambiada exitosamente!';
                $tipoMensaje = 'success';
                registrarLog('CAMBIO_CONTRASEÑA', $userID, 'Contraseña cambiada exitosamente');
            } else {
                $mensaje = $resultado['error'];
                $tipoMensaje = 'error';
            }
        }
    } elseif ($_POST['action'] === 'pagar_multa') {
        $multaID = intval($_POST['multa_id'] ?? 0);
        $characterID = intval($_POST['character_id'] ?? 0);
        
        // Validar que el personaje pertenezca al usuario
        $personajeValido = false;
        foreach ($personajes as $char) {
            if ($char['characterID'] == $characterID) {
                $personajeValido = true;
                break;
            }
        }
        
        if (!$personajeValido) {
            $mensaje = 'Personaje no válido';
            $tipoMensaje = 'error';
        } else {
            $resultado = pagarMulta($multaID, $characterID, $userID);
            if ($resultado['success']) {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'success';
                // Actualizar lista de multas
                $multas = obtenerMultasUsuario($userID);
            } else {
                $mensaje = $resultado['error'];
                $tipoMensaje = 'error';
            }
        }
    } elseif ($_POST['action'] === 'pagar_prestamo') {
        $prestamoID = intval($_POST['prestamo_id'] ?? 0);
        $characterID = intval($_POST['character_id'] ?? 0);
        $monto = intval($_POST['monto'] ?? 0);
        
        // Validar que el personaje pertenezca al usuario
        $personajeValido = false;
        foreach ($personajes as $char) {
            if ($char['characterID'] == $characterID) {
                $personajeValido = true;
                break;
            }
        }
        
        if (!$personajeValido) {
            $mensaje = 'Personaje no válido';
            $tipoMensaje = 'error';
        } else {
            $resultado = pagarPrestamo($prestamoID, $monto, $characterID, $userID);
            if ($resultado['success']) {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'success';
                // Actualizar lista de préstamos
                foreach ($personajes as $key => $char) {
                    if ($char['characterID'] == $characterID) {
                        $prestamosPorPersonaje[$characterID] = obtenerPrestamosPersonaje($characterID);
                        break;
                    }
                }
            } else {
                $mensaje = $resultado['error'];
                $tipoMensaje = 'error';
            }
        }
    } elseif ($_POST['action'] === 'cambiar_rango_miembro') {
        $characterID = intval($_POST['character_id'] ?? 0);
        $factionID = intval($_POST['faction_id'] ?? 0);
        $nuevoRango = intval($_POST['nuevo_rango'] ?? 0);
        $posicion = intval($_POST['posicion'] ?? 0);
        $nuevoSueldo = isset($_POST['nuevo_sueldo']) ? intval($_POST['nuevo_sueldo']) : null;
        
        // Verificar que el usuario es directivo
        $esDirectivo = false;
        $characterIDDirectivo = null;
        foreach ($personajes as $char) {
            if (esDirectivoFaccion($char['characterID'], $factionID)) {
                $esDirectivo = true;
                $characterIDDirectivo = $char['characterID'];
                break;
            }
        }
        
        if (!$esDirectivo) {
            $mensaje = 'No tienes permisos para cambiar rangos en esta facción';
            $tipoMensaje = 'error';
        } else {
            $resultado = cambiarRangoMiembro($characterID, $factionID, $nuevoRango, $posicion, $nuevoSueldo, $characterIDDirectivo);
            $mensaje = $resultado['message'] ?? $resultado['error'];
            $tipoMensaje = $resultado['success'] ? 'success' : 'error';
        }
    } elseif ($_POST['action'] === 'expulsar_miembro') {
        $characterID = intval($_POST['character_id'] ?? 0);
        $factionID = intval($_POST['faction_id'] ?? 0);
        
        // Verificar que el usuario es directivo
        $esDirectivo = false;
        foreach ($personajes as $char) {
            if (esDirectivoFaccion($char['characterID'], $factionID)) {
                $esDirectivo = true;
                break;
            }
        }
        
        if (!$esDirectivo) {
            $mensaje = 'No tienes permisos para expulsar miembros de esta facción';
            $tipoMensaje = 'error';
        } else {
            $resultado = expulsarMiembroFaccion($characterID, $factionID);
            $mensaje = $resultado['message'] ?? $resultado['error'];
            $tipoMensaje = $resultado['success'] ? 'success' : 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ESTILOS BASE BLANCO/NEGRO */
        :root {
            --negro-puro: #000000;
            --negro-oscuro: #060606;
            --negro-medio: #0c0c0c;
            --gris-oscuro: #141414;
            --gris-medio: #1f1f1f;
            --gris-claro: #9bd7a2;
            --blanco-puro: #eaffea;
            --blanco-humo: #d9ffd9;
            --blanco-hielo: #c8ffcf;
            --verde-exito: #00FF1F;
            --rojo-error: #FF3B30;
            --amarillo-advertencia: #FFD60A;
            --azul-info: #00FF1F;
            --sombra-intensa: 0 16px 40px rgba(0,0,0,0.7);
            --sombra-suave: 0 6px 18px rgba(0,0,0,0.4);
            --azul: var(--verde-exito);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 50%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 3px solid var(--blanco-puro);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .navbar-container {
            max-width: 1400px;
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
            font-size: 2.5rem;
            color: var(--blanco-puro);
            animation: pulseHard 2s infinite;
        }

        .navbar-title {
            font-size: 2rem;
            font-weight: 900;
            color: var(--blanco-puro);
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            text-align: right;
        }

        .username {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .user-status {
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .btn-logout {
            background: transparent;
            border: 2px solid var(--rojo-error);
            color: var(--rojo-error);
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: var(--rojo-error);
            color: var(--blanco-puro);
            transform: scale(1.05);
        }

        .btn-settings {
            background: transparent;
            border: 2px solid var(--azul-info);
            color: var(--azul-info);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 1rem;
        }

        .btn-settings:hover {
            background: var(--azul-info);
            color: var(--blanco-puro);
            transform: scale(1.05);
        }

        /* CONTENIDO PRINCIPAL */
        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* MENSAJES */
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

        /* ESTADÍSTICAS RÁPIDAS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s;
        }

        .stat-card:hover::before {
            left: 100%;
        }

        .stat-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 0.5rem 0;
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* PESTAÑAS */
        .tabs {
            display: flex;
            gap: 0;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--gris-oscuro);
            overflow-x: auto;
        }

        .tab {
            padding: 1rem 2rem;
            background: transparent;
            border: none;
            color: var(--gris-claro);
            font-weight: bold;
            cursor: pointer;
            position: relative;
            white-space: nowrap;
            transition: all 0.3s;
        }

        .tab:hover {
            color: var(--blanco-puro);
        }

        .tab.active {
            color: var(--blanco-puro);
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--blanco-puro);
            animation: slideInLeft 0.3s;
        }

        /* CONTENIDO DE PESTAÑAS */
        .tab-content {
            display: none !important;
            animation: fadeIn 0.5s;
        }

        .tab-content.active {
            display: block !important;
        }

        /* PERSONAJES */
        .characters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .character-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            padding: 2rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .character-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--verde-exito), var(--azul-info));
        }

        .character-card:hover {
            border-color: var(--blanco-puro);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .character-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1.5rem;
        }

        .character-name {
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .character-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .character-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 10px;
        }

        .stat-label-small {
            display: block;
            color: var(--gris-claro);
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
            text-transform: uppercase;
        }

        .stat-value-small {
            display: block;
            font-size: 1.3rem;
            font-weight: bold;
        }

        .character-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .btn-action {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            color: var(--blanco-puro);
        }

        .btn-view {
            background: var(--gris-oscuro);
        }

        .btn-view:hover {
            background: var(--gris-medio);
            transform: scale(1.05);
        }

        .btn-edit {
            background: var(--azul-info);
        }

        .btn-edit:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        /* MODAL */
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
            border: 3px solid var(--blanco-puro);
            border-radius: 20px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            animation: slideInDownHard 0.5s;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 900;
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
            border-color: var(--blanco-puro);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.2), inset 0 0 10px rgba(255, 255, 255, 0.1);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.08));
        }

        /* TABS DEL PERFIL */
        .perfil-tab-btn {
            background: none;
            border: none;
            color: var(--gris-claro);
            padding: 0.8rem 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .perfil-tab-btn:hover {
            color: var(--blanco-puro);
        }

        .perfil-tab-btn.active {
            color: var(--azul-info);
            border-bottom-color: var(--azul-info);
        }

        .perfil-tab-content {
            animation: fadeIn 0.3s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* MEJORAR SELECTORES */
        select.form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.8rem center;
            background-size: 1.2rem;
            padding-right: 2.5rem;
            cursor: pointer;
        }

        select.form-control option {
            background: var(--negro-oscuro);
            color: var(--blanco-puro);
            padding: 0.8rem;
            border-radius: 4px;
            margin: 0.2rem 0;
        }

        select.form-control option:checked {
            background: linear-gradient(var(--blanco-puro), var(--blanco-puro));
            background-color: var(--blanco-puro) !important;
            color: var(--negro-oscuro) !important;
        }

        .modal-footer {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-primary {
            flex: 1;
            padding: 1rem;
            background: var(--azul-info);
            border: none;
            border-radius: 8px;
            color: var(--blanco-puro);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #0066CC;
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

        /* ADMIN PANEL */
        .admin-panel {
            background: rgba(255, 0, 0, 0.1);
            border: 2px solid var(--rojo-error);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 3rem;
        }

        .admin-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1.5rem;
            color: var(--rojo-error);
            font-size: 1.5rem;
        }

        .admin-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .admin-btn {
            padding: 1rem;
            background: rgba(255, 0, 0, 0.2);
            border: 2px solid var(--rojo-error);
            border-radius: 10px;
            color: var(--blanco-puro);
            text-decoration: none;
            text-align: center;
            font-weight: bold;
            transition: all 0.3s;
        }

        .admin-btn:hover {
            background: var(--rojo-error);
            transform: translateY(-3px);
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

        @keyframes slideInLeft {
            from {
                transform: translateX(-100%);
            }
            to {
                transform: translateX(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .navbar-user {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .characters-grid {
                grid-template-columns: 1fr;
            }
            
            .character-stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                flex-direction: column;
            }
        }

        /* TABLAS DE DATOS */
        .table-responsive {
            overflow-x: auto;
            margin: 1.5rem 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--gris-oscuro);
            border-radius: 8px;
            overflow: hidden;
        }

        .data-table thead {
            background: linear-gradient(135deg, var(--gris-oscuro), var(--gris-medio));
            border-bottom: 2px solid var(--blanco-puro);
        }

        .data-table th {
            padding: 1rem;
            text-align: left;
            font-weight: bold;
            color: var(--blanco-puro);
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 1px;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--gris-oscuro);
            color: var(--gris-claro);
        }

        .data-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(3px);
            transition: all 0.3s;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* BARRAS DE SALUD */
        .health-bar {
            background: rgba(0, 0, 0, 0.3);
            height: 20px;
            border-radius: 4px;
            overflow: hidden;
            border: 1px solid var(--gris-oscuro);
        }

        .health-fill {
            height: 100%;
            background: linear-gradient(90deg, #f44336, #ff9800, #4caf50);
            transition: width 0.3s;
        }

        /* BADGES */
        .badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-success {
            background: rgba(76, 175, 80, 0.3);
            color: #4caf50;
            border: 1px solid #4caf50;
        }

        .badge-warning {
            background: rgba(255, 152, 0, 0.3);
            color: #ff9800;
            border: 1px solid #ff9800;
        }

        .badge-error {
            background: rgba(244, 67, 54, 0.3);
            color: #f44336;
            border: 1px solid #f44336;
        }

        .badge-info {
            background: rgba(33, 150, 243, 0.3);
            color: #2196f3;
            border: 1px solid #2196f3;
        }

        .alert-info {
            background: rgba(33, 150, 243, 0.1);
            border-color: #2196f3;
            color: #2196f3;
        }

        /* TARJETA SERIAL */
        .serial-card {
            background: linear-gradient(135deg, rgba(156, 39, 176, 0.15), rgba(103, 58, 183, 0.15));
            border: 2px solid var(--gris-oscuro);
            border-radius: 15px;
            padding: 2rem;
            margin: 2rem 0;
            border-left: 5px solid #9c27b0;
        }

        .serial-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .serial-header i {
            font-size: 1.5rem;
            color: #9c27b0;
        }

        .serial-header h3 {
            margin: 0;
            color: var(--blanco-puro);
            font-size: 1.3rem;
        }

        .serial-value {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--gris-oscuro);
            padding: 1.5rem;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 1.1rem;
            color: #9c27b0;
            word-break: break-all;
            text-align: center;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .serial-info {
            display: block;
            text-align: center;
            color: var(--gris-claro);
            font-size: 0.9rem;
        }

        /* ESTILOS MODAL PAGO PRÉSTAMO */
        .input-money {
            font-size: 1.2rem;
            padding: 0.8rem;
            border: 2px solid var(--blanco-puro);
            border-radius: 10px;
            background: var(--negro-medio);
            color: var(--blanco-puro);
        }

        .input-money:focus {
            outline: none;
            border-color: var(--azul-info);
            box-shadow: 0 0 10px rgba(0, 136, 255, 0.3);
        }

        .prestamo-info {
            background: var(--negro-medio);
            border: 2px solid var(--gris-oscuro);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .prestamo-info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
        }

        .prestamo-info-item:last-child {
            margin-bottom: 0;
        }

        .prestamo-info-label {
            color: var(--gris-claro);
        }

        .prestamo-info-value {
            color: var(--blanco-puro);
            font-weight: bold;
        }

        .btn-group-prestamo {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-group-prestamo button {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .btn-pagar-todo {
            background: var(--verde-exito);
            color: var(--negro-puro);
            border-color: var(--verde-exito);
        }

        .btn-pagar-todo:hover {
            background: rgba(0, 255, 0, 0.8);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 255, 0, 0.3);
        }

        .btn-abonar {
            background: var(--azul-info);
            color: var(--blanco-puro);
            border-color: var(--azul-info);
        }

        .btn-abonar:hover {
            background: rgba(0, 136, 255, 0.8);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 136, 255, 0.3);
        }

        .btn-cancelar-prestamo {
            width: 100%;
            padding: 0.8rem;
            background: var(--gris-oscuro);
            color: var(--blanco-puro);
            border: 2px solid var(--gris-claro);
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }

        .btn-cancelar-prestamo:hover {
            background: var(--rojo-error);
            border-color: var(--rojo-error);
            color: var(--negro-puro);
        }

        .slider-wrapper {
            margin-bottom: 1.5rem;
        }

        .slider-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .slider-label-value {
            color: var(--azul-info);
            font-weight: bold;
        }

        input[type="range"] {
            width: 100%;
            height: 8px;
            border-radius: 5px;
            background: var(--gris-oscuro);
            outline: none;
            -webkit-appearance: none;
            appearance: none;
        }

        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--azul-info);
            cursor: pointer;
            box-shadow: 0 0 10px rgba(0, 136, 255, 0.5);
        }

        input[type="range"]::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--azul-info);
            cursor: pointer;
            border: none;
            box-shadow: 0 0 10px rgba(0, 136, 255, 0.5);
        }

        /* SISTEMA DE NOTIFICACIONES */
        .notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }

        .notification {
            background: rgba(0, 0, 0, 0.9);
            border-left: 4px solid #4caf50;
            border-radius: 8px;
            padding: 16px 20px;
            min-width: 300px;
            max-width: 400px;
            color: #fff;
            font-size: 0.95rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            pointer-events: auto;
        }

        .notification.success {
            border-left-color: #4caf50;
            background: rgba(0, 50, 20, 0.9);
        }

        .notification.error {
            border-left-color: #ff4444;
            background: rgba(50, 0, 0, 0.9);
        }

        .notification.info {
            border-left-color: #2196F3;
            background: rgba(0, 30, 50, 0.9);
        }

        .notification-icon {
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .notification.success .notification-icon {
            color: #4caf50;
        }

        .notification.error .notification-icon {
            color: #ff4444;
        }

        .notification.info .notification-icon {
            color: #2196F3;
        }

        .notification-message {
            flex: 1;
            line-height: 1.4;
        }

        .notification-close {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            font-size: 1.2rem;
            flex-shrink: 0;
            padding: 0;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .notification-close:hover {
            opacity: 1;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(400px) rotateZ(10deg);
            }
            to {
                opacity: 1;
                transform: translateX(0) rotateZ(0);
            }
        }

        @keyframes slideOutRight {
            from {
                opacity: 1;
                transform: translateX(0) rotateZ(0);
            }
            to {
                opacity: 0;
                transform: translateX(400px) rotateZ(-10deg);
            }
        }

        .notification.removing {
            animation: slideOutRight 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* ===== NUEVO TEMA VERDE/NEGRO + ORGANIZACIÓN ===== */
        body {
            background: radial-gradient(1200px 600px at 10% -10%, rgba(0, 255, 31, 0.08) 0%, transparent 60%),
                        radial-gradient(900px 500px at 90% 10%, rgba(0, 255, 31, 0.06) 0%, transparent 55%),
                        linear-gradient(135deg, var(--negro-puro) 0%, var(--negro-oscuro) 45%, var(--negro-medio) 100%);
            color: var(--blanco-puro);
        }

        .navbar {
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 2px solid rgba(0, 255, 31, 0.5);
            box-shadow: var(--sombra-suave);
        }

        .navbar-logo {
            background: rgba(0, 255, 31, 0.15);
            border: 1px solid rgba(0, 255, 31, 0.4);
            color: var(--verde-exito);
        }

        .navbar-title {
            color: var(--blanco-puro);
            letter-spacing: 1px;
        }

        .brand-initials {
            font-weight: 900;
            letter-spacing: 1px;
        }

        .navbar-tabs {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: 1.5rem;
            flex-wrap: wrap;
        }

        .navbar-tabs .tab {
            padding: 0.45rem 0.9rem;
            font-size: 0.85rem;
        }

        .btn-logout {
            background: transparent;
            border: 1px solid rgba(0, 255, 31, 0.6);
            color: var(--verde-exito);
            border-radius: 10px;
        }

        .btn-logout:hover {
            background: rgba(0, 255, 31, 0.12);
            color: var(--blanco-puro);
        }

        .main-container {
            max-width: 1400px;
            margin: 2rem auto 3rem;
            padding: 0 2rem;
        }

        .stats-grid {
            gap: 1.2rem;
        }

        .stat-card {
            background: rgba(0, 0, 0, 0.7);
            border: 1px solid rgba(0, 255, 31, 0.2);
            border-radius: 14px;
            box-shadow: var(--sombra-suave);
        }

        .stat-icon {
            color: var(--verde-exito);
            background: rgba(0, 255, 31, 0.12);
        }

        .stat-value {
            color: var(--blanco-puro);
        }

        .serial-card {
            background: rgba(0, 0, 0, 0.7);
            border: 1px solid rgba(0, 255, 31, 0.2);
            border-radius: 14px;
            box-shadow: var(--sombra-suave);
        }

        .serial-header h3,
        .serial-header i {
            color: var(--verde-exito);
        }

        .tabs {
            background: rgba(0, 0, 0, 0.7);
            border: 1px solid rgba(0, 255, 31, 0.2);
            border-radius: 14px;
            padding: 0.6rem;
            gap: 0.6rem;
        }

        .tab {
            background: transparent;
            border: 1px solid transparent;
            color: var(--blanco-humo);
            border-radius: 10px;
            box-shadow: none;
        }

        .tab:hover {
            background: rgba(0, 255, 31, 0.12);
            color: var(--blanco-puro);
        }

        .tab.active {
            background: rgba(0, 255, 31, 0.18);
            color: var(--blanco-puro);
            border-color: transparent;
            box-shadow: none;
        }

        .tab:focus,
        .tab:focus-visible {
            outline: none;
            box-shadow: none;
        }

        .characters-grid {
            gap: 1.4rem;
        }

        .character-card,
        .admin-panel,
        .table-responsive,
        .perfil-card,
        .perfil-tab-content,
        .modal-content {
            background: rgba(0, 0, 0, 0.7) !important;
            border: 1px solid rgba(0, 255, 31, 0.2);
            border-radius: 14px;
            box-shadow: var(--sombra-suave);
        }

        .character-card::before {
            background: linear-gradient(90deg, var(--verde-exito), rgba(0, 255, 31, 0.2));
        }

        .btn,
        .btn-primary,
        .btn-action,
        .admin-btn,
        .btn-pagar-todo,
        .btn-abonar {
            background: linear-gradient(135deg, var(--verde-exito), #00cc18);
            border: none !important;
            color: #000 !important;
            border-radius: 10px;
        }

        .btn-secondary,
        .btn-cancelar-prestamo,
        .btn-danger {
            background: #1a1a1a !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: var(--blanco-puro) !important;
        }

        .data-table thead {
            background: rgba(0, 255, 31, 0.15);
        }

        .data-table tbody tr:hover {
            background: rgba(0, 255, 31, 0.08);
        }

        .perfil-tab-btn.active {
            color: var(--verde-exito);
            border-bottom-color: var(--verde-exito);
        }
    </style>
</head>
<body>
    <!-- CONTENEDOR DE NOTIFICACIONES -->
    <div id="notificationContainer" class="notification-container"></div>
    
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="navbar-logo">
                    <span class="brand-initials">AR</span>
                </div>
                <div class="navbar-title">ANTIOQUIA RP</div>
            </a>

            <div class="navbar-tabs">
                <button class="tab active" data-tab="personajes">
                    <i class="fas fa-users"></i> Personajes
                </button>
                <?php if ($esDesarrollador || $rolStaff): ?>
                <button class="tab" data-tab="admin">
                    <i class="fas fa-tools"></i> Administración
                </button>
                <?php endif; ?>
                <button class="tab" data-tab="publicaciones">
                    <i class="fas fa-newspaper"></i> Publicaciones
                </button>
                <button class="tab" data-tab="configuracion">
                    <i class="fas fa-cog"></i> Configuración
                </button>
            </div>
            
            <div class="navbar-user">
                <div class="user-info">
                    <div class="username"><?php echo htmlspecialchars($username); ?></div>
                    <div class="user-status">
                        <?php echo $datosUsuario['banned'] ? '🔴 BANEADO' : '🟢 ACTIVO'; ?>
                    </div>
                    <?php if ($rolStaff): ?>
                        <div style="margin-top: 0.5rem; font-size: 0.85rem; color: var(--amarillo-advertencia); font-weight: bold;">
                            <i class="fas fa-crown"></i> <?php echo $rolStaff; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> SALIR
                </a>
            </div>
        </div>
    </nav>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-container">
        <!-- MENSAJES -->
        <?php if ($huboAccion && $mensaje): ?>
            <div class="alert alert-<?php echo $tipoMensaje; ?>" id="alertaMensaje">
                <i class="fas fa-<?php echo $tipoMensaje === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
            <script>
                // Auto-cerrar mensaje de error después de 5 segundos
                if (document.getElementById('alertaMensaje')) {
                    setTimeout(() => {
                        const alerta = document.getElementById('alertaMensaje');
                        if (alerta) {
                            alerta.style.opacity = '0';
                            alerta.style.transition = 'opacity 0.3s ease-out';
                            setTimeout(() => alerta.remove(), 300);
                        }
                    }, 5000);
                }
            </script>
        <?php endif; ?>

        <script>
            let serialVisible = false;
            function toggleSerialVisibility() {
                const serialText = document.getElementById('serialText');
                const icono = document.getElementById('iconoSerialOjo');
                
                serialVisible = !serialVisible;
                
                if (serialVisible) {
                    serialText.style.filter = 'blur(0px)';
                    icono.classList.remove('fa-eye');
                    icono.classList.add('fa-eye-slash');
                } else {
                    serialText.style.filter = 'blur(5px)';
                    icono.classList.remove('fa-eye-slash');
                    icono.classList.add('fa-eye');
                }
            }
        </script>

        <!-- CONTENIDO DE PESTAÑAS -->
        
        <!-- PESTAÑA: PERSONAJES -->
        <div id="personajes" class="tab-content active">
            <!-- SERIAL (SOLO EN PERSONAJES) -->
            <div class="serial-card" style="margin-bottom: 1.2rem;">
                <div class="serial-header">
                    <i class="fas fa-key"></i>
                    <h3>Serial Registrado</h3>
                    <button onclick="toggleSerialVisibility()" style="background: none; border: none; color: var(--azul); cursor: pointer; font-size: 1.2rem; padding: 0; margin-left: auto;">
                        <i class="fas fa-eye" id="iconoSerialOjo"></i>
                    </button>
                </div>
                <div class="serial-value" id="serialValue">
                    <span id="serialText" style="filter: blur(5px); color: var(--verde-exito); font-weight: 700; letter-spacing: 0.5px;">
                        <?php echo $datosUsuario['regSerial'] ? htmlspecialchars($datosUsuario['regSerial']) : 'No disponible'; ?>
                    </span>
                </div>
                <small class="serial-info">Este es el identificador único de tu mta</small>
            </div>

            <?php if ($totalPersonajes > 0): ?>
                <div class="characters-grid">
                    <?php foreach ($personajes as $char): ?>
                        <div class="character-card">
                            <div class="character-header">
                                <div class="character-name"><?php echo $char['characterName']; ?></div>
                                <div class="character-id">ID: <?php echo $char['characterID']; ?></div>
                            </div>
                            
                            <div class="character-actions">
                                <a href="character_info.php?id=<?php echo $char['characterID']; ?>" class="btn btn-primary" style="display: flex; align-items: center; gap: 0.5rem; justify-content: center; text-decoration: none;">
                                    <i class="fas fa-eye"></i> Ver Información
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    No tienes personajes. Conéctate al servidor para crear uno.
                </div>
            <?php endif; ?>
        </div>
        <!-- PESTAÑA: ADMINISTRACIÓN (SOLO DESARROLLADORES Y STAFF) -->
        <?php if ($esDesarrollador || $rolStaff): ?>
        <div id="admin" class="tab-content">
            <div class="admin-panel">
                <div class="admin-header">
                    <i class="fas fa-crown"></i>
                    <h2><?php echo $esDesarrollador ? 'PANEL DE DESARROLLADOR' : 'PANEL DE STAFF'; ?></h2>
                </div>
                
                <p style="margin-bottom: 1.5rem; color: var(--gris-claro);">
                    <i class="fas fa-shield-alt"></i> 
                    <?php echo $esDesarrollador ? 'Acceso total al sistema' : 'funciones de staff'; ?>
                </p>
                
                <div class="admin-actions">
                    <?php if ($esDesarrollador): ?>
                        <!-- OPCIONES SOLO PARA DESARROLLADORES -->
                        <a href="admin_users.php" class="admin-btn">
                            <i class="fas fa-users"></i> Ver Todos los Usuarios
                        </a>
                        <a href="admin_groups.php" class="admin-btn">
                            <i class="fas fa-user-tag"></i> Gestionar Grupos
                        </a>
                        <a href="admin_factions.php" class="admin-btn">
                            <i class="fas fa-flag"></i> Gestionar Facciones
                        </a>
                        <a href="admin_vehicles.php" class="admin-btn">
                            <i class="fas fa-car"></i> Gestionar Vehículos
                        </a>
                        <a href="admin_items.php" class="admin-btn">
                            <i class="fas fa-box"></i> Gestionar Items
                        </a>
                        <a href="admin_logs.php" class="admin-btn">
                            <i class="fas fa-clipboard-list"></i> Ver Logs
                        </a>
                    <?php else: ?>
                        <!-- OPCIONES PARA STAFF (LIMITADAS) -->
                        <a href="admin_users.php" class="admin-btn">
                            <i class="fas fa-users"></i> Ver Usuarios
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- MODAL PARA CAMBIAR NOMBRE -->
    <div id="modalCambioNombre" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Cambiar Nombre del Personaje</h3>
                <button class="modal-close" onclick="cerrarModal()">&times;</button>
            </div>
            
            <form id="formCambioNombre" method="POST">
                <input type="hidden" name="action" value="cambiar_nombre">
                <input type="hidden" name="characterID" id="modalCharacterID">
                
                <div class="form-group">
                    <label class="form-label">Nombre Actual</label>
                    <input type="text" class="form-control" id="modalNombreActual" readonly>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nuevo Nombre (máx. 22 caracteres)</label>
                    <input type="text" class="form-control" name="nuevo_nombre" 
                           maxlength="22" required pattern="[a-zA-Z0-9_ ]+">
                    <small style="color: var(--gris-claro); display: block; margin-top: 0.5rem;">
                        Solo letras, números, espacios y guiones bajos. Puedes cambiar el nombre una vez cada 15 días.
                    </small>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check"></i> Confirmar Cambio
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PARA PAGAR PRÉSTAMO -->
    <div id="modalPagoPrestamo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-handshake"></i> Abonar Préstamo
                </h3>
                <button class="modal-close" onclick="cerrarModalPrestamo()">&times;</button>
            </div>
            
            <input type="hidden" id="prestamoID">
            <input type="hidden" id="characterIDPrestamo">
            
            <!-- INFORMACIÓN DEL PRÉSTAMO -->
            <div class="prestamo-info">
                <div class="prestamo-info-item">
                    <span class="prestamo-info-label"><i class="fas fa-user"></i> Personaje:</span>
                    <span class="prestamo-info-value" id="nombrePersonajePrestamo">-</span>
                </div>
                <div class="prestamo-info-item">
                    <span class="prestamo-info-label"><i class="fas fa-dollar-sign"></i> Monto Restante:</span>
                    <span class="prestamo-info-value">$<span id="montoMaximoPrestamo">0</span></span>
                </div>
            </div>
            
            <!-- SELECTOR DE MONTO -->
            <div class="slider-wrapper">
                <div class="slider-label">
                    <span>Monto a Abonar:</span>
                    <span class="slider-label-value">$<span id="montoValorMostrado">0</span></span>
                </div>
                <input type="range" id="montoPrestamo" min="0" max="0" value="0"
                       oninput="actualizarMontoMostrado(this.value)">
            </div>
            
            <!-- ENTRADA MANUAL DE MONTO -->
            <div class="form-group">
                <label class="form-label">O ingresa el monto manualmente:</label>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 1.2rem;">$</span>
                    <input type="number" id="montoManualPrestamo" class="input-money" 
                           placeholder="0" min="0" 
                           oninput="sincronizarMonto(this.value)">
                </div>
            </div>
            
            <!-- BOTONES DE ACCIÓN -->
            <div class="btn-group-prestamo">
                <button class="btn-pagar-todo" onclick="pagarTodoPrestamo()">
                    <i class="fas fa-check-circle"></i> Pagar Todo
                </button>
                <button class="btn-abonar" onclick="abonarPrestamo()">
                    <i class="fas fa-plus"></i> Abonar
                </button>
            </div>
            
            <button class="btn-cancelar-prestamo" onclick="cerrarModalPrestamo()">
                <i class="fas fa-times"></i> Cancelar
            </button>
        </div>
    </div>

    <!-- MODAL PARA DETALLES DE FACCIÓN -->
    <div id="modalDetallesFaccion" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-flag"></i> Detalles de Facción
                </h3>
                <button class="modal-close" onclick="cerrarModalDetalles()">&times;</button>
            </div>
            
            <input type="hidden" id="factionIDDetalles">
            <input type="hidden" id="esDirectivoDetalles">
            
            <!-- INFORMACIÓN DE FACCIÓN -->
            <div style="background: rgba(0, 136, 255, 0.1); border-left: 4px solid var(--azul-info); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <div style="color: var(--gris-claro); font-size: 0.9rem; margin-bottom: 0.3rem;">Presupuesto de Facción</div>
                <div id="presupuestoFaccion" style="color: var(--verde-exito); font-size: 1.3rem; font-weight: bold;">
                    $0
                </div>
            </div>
            
            <!-- TABLA DE MIEMBROS -->
            <div class="table-responsive">
                <table class="data-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Personaje</th>
                            <th>Rango</th>
                            <th id="encabezadoNivel" style="display: none;">Nivel</th>
                            <th>Sueldo</th>
                            <th>Derechos</th>
                            <th id="encabezadoAcciones" style="display: none; width: 120px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaMiembrosFaccion">
                        <!-- Se llena dinámicamente -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL PARA GESTIONAR MIEMBRO -->
    <div id="modalGestionarMiembro" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-user-cog"></i> Gestionar Miembro
                </h3>
                <button class="modal-close" onclick="cerrarModalGestion()">&times;</button>
            </div>
            
            <input type="hidden" id="characterIDGestion">
            <input type="hidden" id="factionIDGestion">
            
            <div style="background: var(--negro-medio); border: 2px solid var(--gris-oscuro); border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem;">
                <div style="margin-bottom: 0.5rem;">
                    <span style="color: var(--gris-claro);">Personaje:</span>
                    <strong id="nombreMiembroGestion" style="color: var(--blanco-puro);"></strong>
                </div>
            </div>
            
            <!-- CAMBIAR RANGO -->
            <div class="form-group">
                <label class="form-label">Cambiar Rango</label>
                <select id="selectRangoMiembro" class="form-control">
                    <option value="">Selecciona un rango...</option>
                </select>
            </div>
            
            <!-- POSICIÓN DE LIDERAZGO -->
            <div class="form-group">
                <label class="form-label">Posición en la Facción</label>
                <div style="display: flex; gap: 1rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: var(--blanco-puro); cursor: pointer;">
                        <input type="radio" name="posicion" id="posicionMiembro" value="0" checked>
                        <i class="fas fa-user"></i> Miembro
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: var(--blanco-puro); cursor: pointer;">
                        <input type="radio" name="posicion" id="posicionLider" value="1">
                        <i class="fas fa-crown"></i> Líder
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: var(--blanco-puro); cursor: pointer;">
                        <input type="radio" name="posicion" id="posicionDirectivo" value="2">
                        <i class="fas fa-star"></i> Directivo
                    </label>
                </div>
            </div>

            <!-- SUELDO (Solo para Directivo) -->
            <div class="form-group" id="grupoSueldo" style="display: none;">
                <label class="form-label">Sueldo</label>
                <input type="number" id="sueldoMiembro" class="form-control" min="0" value="0" placeholder="Ingresa el sueldo">
                <small style="color: var(--gris-claro); margin-top: 0.25rem; display: block;">Solo el Directivo puede cambiar el sueldo</small>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button class="btn btn-primary" style="flex: 1;" onclick="aplicarGestionMiembro()">
                    <i class="fas fa-check"></i> Aplicar
                </button>
                <button class="btn btn-danger" style="flex: 1;" onclick="expulsarMiembroDesdoModal()">
                    <i class="fas fa-trash"></i> Expulsar
                </button>
                <button class="btn btn-secondary" style="flex: 1;" onclick="cerrarModalGestion()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>
        </div>
    </div>

        <!-- PESTAÑA: CONFIGURACIÓN -->
    <div id="configuracion" class="tab-content">
        <div style="max-width: 700px; margin: 0 auto;">
            <h2 style="color: var(--blanco-puro); margin-bottom: 2rem; display: flex; align-items: center; gap: 0.5rem; font-size: 1.8rem;">
                <i class="fas fa-cog" style="color: var(--verde-neon);"></i> Configuración de Cuenta
            </h2>

            <!-- GRID DE SECCIONES -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                
                <!-- SECCIÓN: CORREO ELECTRÓNICO -->
                <div style="background: linear-gradient(135deg, rgba(0, 150, 136, 0.1), rgba(100, 200, 150, 0.05)); border: 2px solid rgba(0, 150, 136, 0.3); border-radius: 12px; padding: 2rem; transition: all 0.3s ease;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <div style="width: 50px; height: 50px; background: rgba(0, 150, 136, 0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: var(--verde-neon);">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h3 style="color: var(--blanco-puro); margin: 0; font-size: 1.1rem;">Correo Electrónico</h3>
                            <p style="color: var(--gris-claro); margin: 0.25rem 0 0 0; font-size: 0.85rem;">Gestiona tu correo registrado</p>
                        </div>
                    </div>
                    <p style="color: var(--gris-claro); margin-bottom: 1.5rem; font-size: 0.9rem;">Actualiza tu correo electrónico con verificación por código de seguridad.</p>
                    <button class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-weight: 600;" onclick="iniciarCambioCorreo()">
                        <i class="fas fa-edit"></i> Cambiar Correo
                    </button>
                </div>

                <!-- SECCIÓN: CONTRASEÑA -->
                <div style="background: linear-gradient(135deg, rgba(233, 69, 96, 0.1), rgba(255, 100, 120, 0.05)); border: 2px solid rgba(233, 69, 96, 0.3); border-radius: 12px; padding: 2rem; transition: all 0.3s ease;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <div style="width: 50px; height: 50px; background: rgba(233, 69, 96, 0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: var(--warning);">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div>
                            <h3 style="color: var(--blanco-puro); margin: 0; font-size: 1.1rem;">Contraseña</h3>
                            <p style="color: var(--gris-claro); margin: 0.25rem 0 0 0; font-size: 0.85rem;">Cambia tu contraseña de acceso</p>
                        </div>
                    </div>
                    <p style="color: var(--gris-claro); margin-bottom: 1.5rem; font-size: 0.9rem;">Verifica tu identidad antes de cambiar tu contraseña por seguridad.</p>
                    <button class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-weight: 600;" onclick="iniciarCambioContraseña()">
                        <i class="fas fa-key"></i> Cambiar Contraseña
                    </button>
                </div>
            </div>
        </div>
    </div>    <!-- MODAL DE PERFIL -->
    <div id="modalPerfil" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-user-cog"></i> Configuración de Cuenta
                </h3>
                <button class="modal-close" onclick="cerrarModalPerfil()">&times;</button>
            </div>

            <!-- TABS DE NAVEGACIÓN -->
            <div class="perfil-tabs-nav">
                <button class="perfil-tab-btn active" onclick="cambiarTabPerfil('correo')">
                    <i class="fas fa-envelope"></i>
                    <span>Correo</span>
                </button>
                <button class="perfil-tab-btn" onclick="cambiarTabPerfil('password')">
                    <i class="fas fa-lock"></i>
                    <span>Contraseña</span>
                </button>
            </div>

            <!-- TAB: CORREO -->
            <div id="tab-correo" class="perfil-tab-content active">
                <!-- MOSTRAR CORREO ACTUAL -->
                <div id="seccionCorreoActual" class="info-box">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; background: rgba(0, 150, 136, 0.1); border: 2px solid rgba(0, 150, 136, 0.3); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; flex: 1;">
                            <div style="font-size: 2.5rem; color: var(--verde-neon);">
                                <i class="fas fa-envelope-circle-check"></i>
                            </div>
                            <div>
                                <p style="font-size: 0.8rem; color: var(--gris-claro); margin: 0; text-transform: uppercase; letter-spacing: 1px;">Correo Actual</p>
                                <p id="correoActualDisplay" style="font-size: 1.1rem; color: var(--blanco-puro); margin: 0.5rem 0 0 0; word-break: break-all; font-weight: 600;">—</p>
                            </div>
                        </div>
                        <button class="btn btn-sm btn-primary" style="white-space: nowrap; height: fit-content;" onclick="solicitarVerificacionCorreoActual()">
                            <i class="fas fa-edit"></i> Cambiar
                        </button>
                    </div>
                </div>

                <!-- VERIFICACIÓN CORREO ACTUAL (Primer paso) -->
                <div id="seccionVerificacionCorreoActual" style="display: none;">
                    <div class="alert-box" style="background: rgba(100, 149, 237, 0.15); border-left: 4px solid var(--info); padding: 1rem; margin-bottom: 1.5rem; border-radius: 8px;">
                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                            <i class="fas fa-info-circle" style="color: var(--info); margin-top: 0.2rem; flex-shrink: 0;"></i>
                            <div>
                                <p style="color: var(--blanco-puro); margin: 0; font-weight: 600;">Verifica tu identidad</p>
                                <p style="color: var(--gris-claro); margin: 0.5rem 0 0 0; font-size: 0.9rem;">Hemos enviado un código a tu correo actual para verificar que eres tú.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Código de Verificación:</label>
                        <input type="text" id="codigoVerificacionCorreoActual" class="form-control" placeholder="Ej: ABC123" maxlength="8" required>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button class="btn btn-primary" style="flex: 1;" onclick="verificarCodigoCorreoActual()">
                            <i class="fas fa-check"></i> Verificar
                        </button>
                        <button class="btn btn-secondary" style="flex: 1;" onclick="cancelarCambioCorreo()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>

                <!-- FORMULARIO CAMBIO CORREO (Después de verificar) -->
                <div id="seccionNuevoCorreo" style="display: none;">
                    <h4 style="color: var(--highlight); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-edit"></i> Nuevo Correo Electrónico
                    </h4>
                    <div class="form-group">
                        <label class="form-label">Ingresa tu nuevo correo:</label>
                        <input type="email" id="nuevoCorreo" class="form-control" placeholder="ejemplo@gmail.com" required>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button class="btn btn-primary" style="flex: 1;" onclick="solicitarCambioCorreo()">
                            <i class="fas fa-paper-plane"></i> Enviar Código
                        </button>
                        <button class="btn btn-secondary" style="flex: 1;" onclick="ocultarFormularioCambioCorreo()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>

                <!-- VERIFICACIÓN CÓDIGO NUEVO CORREO (Paso final) -->
                <div id="seccionVerificacionCorreo" style="display: none;">
                    <div class="alert-box" style="background: rgba(100, 149, 237, 0.15); border-left: 4px solid var(--info); padding: 1rem; margin-bottom: 1.5rem; border-radius: 8px;">
                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                            <i class="fas fa-info-circle" style="color: var(--info); margin-top: 0.2rem; flex-shrink: 0;"></i>
                            <div>
                                <p style="color: var(--blanco-puro); margin: 0; font-weight: 600;">Se ha enviado un código</p>
                                <p style="color: var(--gris-claro); margin: 0.5rem 0 0 0; font-size: 0.9rem;">Revisa tu nuevo correo electrónico e ingresa el código que recibiste.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Código de Verificación:</label>
                        <input type="text" id="codigoVerificacion" class="form-control" placeholder="Ej: ABC123" maxlength="8" required>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button class="btn btn-success" style="flex: 1;" onclick="verificarCodigoCorreo()">
                            <i class="fas fa-check"></i> Verificar
                        </button>
                        <button class="btn btn-secondary" style="flex: 1;" onclick="regresarFormularioCorreo()">
                            <i class="fas fa-arrow-left"></i> Atrás
                        </button>
                    </div>
                </div>
            </div>

            <!-- TAB: CONTRASEÑA -->
            <div id="tab-contraseña" class="perfil-tab-content" style="display: none;">
                <!-- FORMULARIO SOLICITUD CONTRASEÑA -->
                <div id="seccionContraseña">
                    <div class="alert-box" style="background: rgba(233, 69, 96, 0.1); border-left: 4px solid var(--warning); padding: 1rem; margin-bottom: 1.5rem; border-radius: 8px;">
                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                            <i class="fas fa-lock" style="color: var(--warning); margin-top: 0.2rem; flex-shrink: 0;"></i>
                            <div>
                                <p style="color: var(--blanco-puro); margin: 0; font-weight: 600;">Seguridad de Cuenta</p>
                                <p style="color: var(--gris-claro); margin: 0.5rem 0 0 0; font-size: 0.9rem;">Para cambiar tu contraseña, debes verificar tu identidad primero.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contraseña Actual:</label>
                        <input type="password" id="contraseñaActual" class="form-control" placeholder="Ingresa tu contraseña actual" required>
                    </div>
                    <button class="btn btn-primary" onclick="solicitarCambioContraseña()" style="width: 100%;">
                        <i class="fas fa-key"></i> Continuar
                    </button>
                </div>

                <!-- VERIFICACIÓN Y CAMBIO DE CONTRASEÑA -->
                <div id="seccionVerificacionContraseña" style="display: none;">
                    <div class="alert-box" style="background: rgba(100, 149, 237, 0.15); border-left: 4px solid var(--info); padding: 1rem; margin-bottom: 1.5rem; border-radius: 8px;">
                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                            <i class="fas fa-info-circle" style="color: var(--info); margin-top: 0.2rem; flex-shrink: 0;"></i>
                            <div>
                                <p style="color: var(--blanco-puro); margin: 0; font-weight: 600;">Verifica tu identidad</p>
                                <p style="color: var(--gris-claro); margin: 0.5rem 0 0 0; font-size: 0.9rem;">Hemos enviado un código a tu correo. Ingresa el código y establece tu nueva contraseña.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Código de Verificación:</label>
                        <input type="text" id="codigoVerificacionContraseña" class="form-control" placeholder="Ej: ABC123" maxlength="8" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nueva Contraseña:</label>
                        <input type="password" id="nuevaContraseña" class="form-control" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirmar Contraseña:</label>
                        <input type="password" id="confirmarContraseña" class="form-control" placeholder="Confirma tu nueva contraseña" required>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button class="btn btn-success" style="flex: 1;" onclick="verificarCodigoContraseña()">
                            <i class="fas fa-check"></i> Cambiar Contraseña
                        </button>
                        <button class="btn btn-secondary" style="flex: 1;" onclick="regresarFormularioContraseña()">
                            <i class="fas fa-arrow-left"></i> Atrás
                        </button>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                <button class="btn btn-secondary" onclick="cerrarModalPerfil()" style="flex: 1;">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>

        <!-- PESTAÑA: PUBLICACIONES -->
        <div id="publicaciones" class="tab-content">
            <div style="text-align: center; padding: 2rem;">
                <i class="fas fa-newspaper" style="font-size: 3rem; color: var(--morado-admin); margin-bottom: 1rem;"></i>
                <h2 style="color: var(--blanco-puro); margin-bottom: 1rem;">Publicaciones de Facciones</h2>
                <p style="color: var(--gris-claro); margin-bottom: 2rem;">Aquí verás las solicitudes pendientes y podrás ver todas las publicaciones disponibles.</p>
                <a href="publications.php" class="btn btn-primary" style="display: inline-block; padding: 1rem 2rem; text-decoration: none;">
                    <i class="fas fa-eye"></i> Ver Publicaciones
                </a>
            </div>
        </div>

    <script>
        // FUNCIÓN DE NOTIFICACIONES
        function showNotification(message, type = 'success', duration = 4000) {
            const container = document.getElementById('notificationContainer');
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            let icon = '';
            if (type === 'success') {
                icon = '<i class="fas fa-check-circle notification-icon"></i>';
            } else if (type === 'error') {
                icon = '<i class="fas fa-exclamation-circle notification-icon"></i>';
            } else if (type === 'info') {
                icon = '<i class="fas fa-info-circle notification-icon"></i>';
            }
            
            notification.innerHTML = `
                ${icon}
                <div class="notification-message">${message}</div>
                <button class="notification-close" onclick="this.parentElement.remove()">×</button>
            `;
            
            container.appendChild(notification);
            
            if (duration) {
                setTimeout(() => {
                    if (notification.parentElement) {
                        notification.classList.add('removing');
                        setTimeout(() => notification.remove(), 300);
                    }
                }, duration);
            }
        }

        function actualizarMontoMostrado(valor) {
            document.getElementById('montoValorMostrado').textContent = new Intl.NumberFormat('es-ES').format(valor);
            document.getElementById('montoManualPrestamo').value = valor;
        }

        function sincronizarMonto(valor) {
            const max = parseInt(document.getElementById('montoPrestamo').max);
            let num = parseInt(valor) || 0;
            
            if (num > max) {
                num = max;
                document.getElementById('montoManualPrestamo').value = num;
            }
            
            document.getElementById('montoPrestamo').value = num;
            document.getElementById('montoValorMostrado').textContent = new Intl.NumberFormat('es-ES').format(num);
        }

        // SISTEMA DE PESTAÑAS
        (function() {
            function initTabs() {
                let tabs = document.querySelectorAll('.tabs .tab');
                let contents = document.querySelectorAll('.tab-content');
                
                if (tabs.length === 0) {
                    tabs = document.querySelectorAll('.tab');
                }
                
                if (contents.length === 0) return;
                
                tabs.forEach((tab) => {
                    tab.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const clickedTabName = this.getAttribute('data-tab');
                        
                        tabs.forEach(t => t.classList.remove('active'));
                        contents.forEach(c => c.classList.remove('active'));
                        
                        this.classList.add('active');
                        
                        const content = document.getElementById(clickedTabName);
                        if (content) {
                            content.classList.add('active');
                        }
                    });
                });
            }
            
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTabs);
            } else {
                initTabs();
            }
        })();

        // MODAL FUNCTIONS
        function abrirModalCambioNombre(characterID, nombreActual) {
            document.getElementById('modalCharacterID').value = characterID;
            document.getElementById('modalNombreActual').value = nombreActual;
            document.getElementById('modalCambioNombre').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            document.getElementById('modalCambioNombre').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function verDetallesPersonaje(characterID) {
            // Redirigir a página de detalles
            window.location.href = `character.php?id=${characterID}`;
        }

        // Cerrar modal con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                cerrarModal();
            }
        });

        // PAGAR MULTA
        function abrirConfirmacionPago(multaID, characterName, cantidad, characterID) {
            const confirmed = confirm(`¿Estás seguro de que deseas pagar la multa de $${new Intl.NumberFormat('es-ES').format(cantidad)} del personaje ${characterName}?`);
            if (confirmed) {
                pagarMulta(multaID, characterID);
            }
        }

        function pagarMulta(multaID, characterID) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_multa">
                <input type="hidden" name="multa_id" value="${multaID}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function abrirConfirmacionPagoPrestamo(prestamoID, characterName, restante, characterID) {
            document.getElementById('prestamoID').value = prestamoID;
            document.getElementById('characterIDPrestamo').value = characterID;
            document.getElementById('montoPrestamo').max = restante;
            document.getElementById('montoPrestamo').value = restante;
            document.getElementById('montoMaximoPrestamo').textContent = new Intl.NumberFormat('es-ES').format(restante);
            document.getElementById('nombrePersonajePrestamo').textContent = characterName;
            document.getElementById('modalPagoPrestamo').classList.add('active');
        }

        function cerrarModalPrestamo() {
            document.getElementById('modalPagoPrestamo').classList.remove('active');
        }

        function pagarTodoPrestamo() {
            const prestamoID = document.getElementById('prestamoID').value;
            const characterID = document.getElementById('characterIDPrestamo').value;
            const monto = document.getElementById('montoPrestamo').max;
            
            pagarPrestamo(prestamoID, monto, characterID);
        }

        function abonarPrestamo() {
            const prestamoID = document.getElementById('prestamoID').value;
            const characterID = document.getElementById('characterIDPrestamo').value;
            const monto = parseInt(document.getElementById('montoPrestamo').value);
            
            if (isNaN(monto) || monto <= 0) {
                showNotification('Por favor ingresa un monto válido.', 'error');
                return;
            }
            
            pagarPrestamo(prestamoID, monto, characterID);
        }

        function pagarPrestamo(prestamoID, monto, characterID) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="pagar_prestamo">
                <input type="hidden" name="prestamo_id" value="${prestamoID}">
                <input type="hidden" name="monto" value="${monto}">
                <input type="hidden" name="character_id" value="${characterID}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        // FUNCIONES DE FACCIONES
        function abrirDetallesFaccion(factionID, factionTag, esDirectivo) {
            document.getElementById('factionIDDetalles').value = factionID;
            document.getElementById('esDirectivoDetalles').value = esDirectivo ? '1' : '0';
            
            // Cargar datos de la facción
            fetch(`api/get_faction_details_v2.php?faction_id=${factionID}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    // Mostrar presupuesto
                    const presupuesto = parseInt(data.presupuesto) || 0;
                    document.getElementById('presupuestoFaccion').textContent = '$' + new Intl.NumberFormat('es-ES').format(presupuesto);
                    
                    // Llenar tabla de miembros
                    const tabla = document.getElementById('tablaMiembrosFaccion');
                    tabla.innerHTML = '';
                    
                    if (!data.miembros || data.miembros.length === 0) {
                        const fila = document.createElement('tr');
                        fila.innerHTML = '<td colspan="6" style="text-align: center; color: var(--gris-claro);">No hay miembros en esta facción</td>';
                        tabla.appendChild(fila);
                        return;
                    }
                    
                    // Mostrar/ocultar encabezados según el rol
                    const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';
                    document.getElementById('encabezadoNivel').style.display = esDirectivoActual ? 'table-cell' : 'none';
                    document.getElementById('encabezadoAcciones').style.display = esDirectivoActual ? 'table-cell' : 'none';
                    
                    data.miembros.forEach(miembro => {
                        const fila = document.createElement('tr');
                        let posicion = 'Miembro';
                        let icono = '<i class="fas fa-user"></i>';
                        
                        if (miembro.factionLeader == 1) {
                            posicion = 'Líder';
                            icono = '<i class="fas fa-crown"></i>';
                        } else if (miembro.factionLeader == 2) {
                            posicion = 'Directivo';
                            icono = '<i class="fas fa-star"></i>';
                        }
                        
                        const sueldo = parseInt(miembro.factionSueldo) || 0;
                        // Solo mostrar botón Gestionar si el usuario es Directivo (factionLeader == 2)
                        const puedeGestionar = esDirectivoActual;
                        
                        fila.innerHTML = `
                            <td><strong>${miembro.characterName}</strong></td>
                            <td>${miembro.rankName || 'Sin Rango'}</td>
                            <td style="display: ${esDirectivoActual ? 'table-cell' : 'none'};">${miembro.nivel}</td>
                            <td>$${new Intl.NumberFormat('es-ES').format(sueldo)}</td>
                            <td>${icono} ${posicion}</td>
                            <td style="display: ${esDirectivoActual ? 'table-cell' : 'none'};">
                                ${puedeGestionar ? `<button class="btn btn-sm btn-primary" onclick="abrirGestionMiembro(${miembro.characterID}, ${factionID}, '${miembro.characterName}', ${miembro.factionLeader}, ${miembro.factionRank}, ${sueldo})">
                                    <i class="fas fa-edit"></i> Gestionar
                                </button>` : '-'}
                            </td>
                        `;
                        tabla.appendChild(fila);
                    });
                    
                    // Actualizar contador de miembros en la tarjeta
                    const contadorElement = document.getElementById(`miembroCount_${factionID}`);
                    if (contadorElement) {
                        const totalMiembros = data.total_miembros || data.miembros.length || 0;
                        contadorElement.textContent = totalMiembros + ' miembro' + (totalMiembros != 1 ? 's' : '');
                    }
                })
                .catch(error => {
                    const tabla = document.getElementById('tablaMiembrosFaccion');
                    tabla.innerHTML = '<tr><td colspan="5" style="text-align: center; color: red;">Error al cargar datos: ' + error.message + '</td></tr>';
                });
            
            document.getElementById('modalDetallesFaccion').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalDetalles() {
            document.getElementById('modalDetallesFaccion').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function abrirGestionMiembro(characterID, factionID, characterName, posicionActual, rangoActual, sueldoActual) {
            document.getElementById('characterIDGestion').value = characterID;
            document.getElementById('factionIDGestion').value = factionID;
            document.getElementById('nombreMiembroGestion').textContent = characterName;
            
            // Establecer posición actual
            document.getElementById('posicionMiembro').checked = posicionActual == 0;
            document.getElementById('posicionLider').checked = posicionActual == 1;
            document.getElementById('posicionDirectivo').checked = posicionActual == 2;
            
            // Obtener posición del usuario actual desde el elemento oculto
            const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';
            
            // Mostrar campo de sueldo solo si el usuario actual es Directivo
            const grupoSueldo = document.getElementById('grupoSueldo');
            if (grupoSueldo) {
                grupoSueldo.style.display = esDirectivoActual ? 'block' : 'none';
            }
            
            // Establecer sueldo actual
            const sueldoInput = document.getElementById('sueldoMiembro');
            if (sueldoInput) {
                sueldoInput.value = sueldoActual || 0;
            }
            
            // Cargar rangos de la facción
            fetch(`api/get_faction_ranks_v2.php?faction_id=${factionID}`)
                .then(response => response.json())
                .then(rangos => {
                    const select = document.getElementById('selectRangoMiembro');
                    select.innerHTML = '<option value="">Selecciona un rango...</option>';
                    rangos.forEach(rango => {
                        const option = document.createElement('option');
                        option.value = rango.factionRankID;
                        option.textContent = rango.factionRankName;
                        if (rango.factionRankID == rangoActual) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });
                });
            
            document.getElementById('modalGestionarMiembro').classList.add('active');
            document.getElementById('modalDetallesFaccion').classList.remove('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModalGestion() {
            document.getElementById('modalGestionarMiembro').classList.remove('active');
            document.getElementById('modalDetallesFaccion').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function aplicarGestionMiembro() {
            const characterID = document.getElementById('characterIDGestion').value;
            const factionID = document.getElementById('factionIDGestion').value;
            const nuevoRango = document.getElementById('selectRangoMiembro').value;
            const posicion = document.querySelector('input[name="posicion"]:checked').value;
            const esDirectivoActual = document.getElementById('esDirectivoDetalles').value == '1';
            
            if (!nuevoRango) {
                showNotification('Por favor selecciona un rango', 'error');
                return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            form.innerHTML = `
                <input type="hidden" name="action" value="cambiar_rango_miembro">
                <input type="hidden" name="character_id" value="${characterID}">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="nuevo_rango" value="${nuevoRango}">
                <input type="hidden" name="posicion" value="${posicion}">
            `;
            
            // Agregar sueldo si el usuario es Directivo
            if (esDirectivoActual) {
                const sueldoInput = document.getElementById('sueldoMiembro');
                const nuevoSueldo = parseInt(sueldoInput.value) || 0;
                const inputSueldo = document.createElement('input');
                inputSueldo.type = 'hidden';
                inputSueldo.name = 'nuevo_sueldo';
                inputSueldo.value = nuevoSueldo;
                form.appendChild(inputSueldo);
            }
            
            document.body.appendChild(form);
            form.submit();
        }

        function expulsarMiembroDesdoModal() {
            const characterID = document.getElementById('characterIDGestion').value;
            const factionID = document.getElementById('factionIDGestion').value;
            const nombreMiembro = document.getElementById('nombreMiembroGestion').textContent;
            
            const confirmacion = confirm(`¿Estás seguro de que deseas expulsar a ${nombreMiembro} de la facción?`);
            
            if (confirmacion) {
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
        }

        function confirmarExpulsion(characterID, factionID, characterName) {
            const confirmacion = confirm(`¿Estás seguro de que deseas expulsar a ${characterName} de la facción?`);
            
            if (confirmacion) {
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
        }

        // Cerrar modal haciendo click fuera
        document.getElementById('modalCambioNombre').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalCambioNombre')) {
                cerrarModal();
            }
        });

        // Cerrar modal de préstamo haciendo click fuera
        document.getElementById('modalPagoPrestamo').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalPagoPrestamo')) {
                cerrarModalPrestamo();
            }
        });

        // Validación del formulario de cambio de nombre
        document.getElementById('formCambioNombre').addEventListener('submit', function(e) {
            const nuevoNombre = this.querySelector('[name="nuevo_nombre"]').value.trim();
            const regex = /^[a-zA-Z0-9_ ]+$/;
            
            if (!regex.test(nuevoNombre)) {
                e.preventDefault();
                showNotification('El nombre solo puede contener letras, números, espacios y guiones bajos.', 'error');
                return false;
            }
            
            if (nuevoNombre.length < 1 || nuevoNombre.length > 22) {
                e.preventDefault();
                showNotification('El nombre debe tener entre 1 y 22 caracteres.', 'error');
                return false;
            }
            
            // Mostrar mensaje de carga
            const btn = this.querySelector('.btn-primary');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';
            btn.disabled = true;
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 3000);
        });

        // ANIMACIONES AL CARGAR
        document.addEventListener('DOMContentLoaded', function() {
            // Animar tarjetas de estadísticas
            document.querySelectorAll('.stat-card').forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = 'slideInDownHard 0.5s';
                    setTimeout(() => {
                        card.style.animation = '';
                    }, 500);
                }, index * 100);
            });
            
            // Efecto en logo
            const logo = document.querySelector('.navbar-logo');
            setInterval(() => {
                logo.style.animation = 'pulseHard 2s';
            }, 5000);
        });

        // AUTO-REFRESH DE ESTADÍSTICAS CADA 60 SEGUNDOS
        setInterval(() => {
            if (!document.hidden) {
                const event = new CustomEvent('refreshStats');
                window.dispatchEvent(event);
            }
        }, 60000);

        // EVENTO PARA ACTUALIZAR ESTADÍSTICAS
        window.addEventListener('refreshStats', () => {
            
        });

        // FUNCIONES DE CONFIGURACIÓN - VERSIÓN SIMPLIFICADA
        window.recuperarPorSerial = function() {
            const serial = prompt("Ingresa tu Serial de MTA (ID único):", "");
            
            if (!serial) return;
            
            // Solicitar recuperación por serial
            fetch('api/user_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'request_recovery_serial',
                    serial: serial
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification("Se ha enviado un código de verificación a tu correo registrado", 'success');
                    const codigo = prompt("Ingresa el código que recibiste:", "");
                    
                    if (!codigo) return;
                    
                    const nuevaPassword = prompt("Ingresa tu nueva contraseña (mínimo 6 caracteres):", "");
                    
                    if (!nuevaPassword || nuevaPassword.length < 6) {
                        showNotification("La contraseña debe tener al menos 6 caracteres", 'error');
                        return;
                    }
                    
                    const confirmarPassword = prompt("Confirma tu nueva contraseña:", "");
                    
                    if (nuevaPassword !== confirmarPassword) {
                        showNotification("Las contraseñas no coinciden", 'error');
                        return;
                    }
                    
                    // Verificar código y cambiar contraseña
                    fetch('api/user_data.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'verify_recovery_serial',
                            serial: serial,
                            code: codigo,
                            new_password: nuevaPassword,
                            confirm_password: confirmarPassword
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification("¡Contraseña recuperada exitosamente! Inicia sesión con tu nueva contraseña", 'success');
                            window.location.href = 'logout.php';
                        } else {
                            showNotification("Error: " + (data.error || "Código inválido"), 'error');
                        }
                    })
                    .catch(error => showNotification("Error al verificar: " + error, 'error'));
                } else {
                    showNotification("Error: " + (data.error || "Serial no encontrado"), 'error');
                }
            })
            .catch(error => showNotification("Error al conectar: " + error, 'error'));
        };

        window.recuperarPorEmail = function() {
            const email = prompt("Ingresa tu correo electrónico:", "");
            
            if (!email || !email.includes("@")) {
                showNotification("Por favor ingresa un correo válido", "error");
                return;
            }
            
            // Solicitar recuperación por email
            fetch('api/recuperar_cuenta_email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'request_recovery_email',
                    email: email
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.code) {
                    showNotification("✓ Se ha enviado un código de verificación a " + email, 'success');
                    
                    const codigo = prompt("Ingresa el  que recibiste:", "");
                    if (!codigo) return;
                    
                    const nuevaPassword = prompt("Ingresa tu nueva contraseña (mínimo 6 caracteres):", "");
                    if (!nuevaPassword || nuevaPassword.length < 6) {
                        showNotification("La contraseña debe tener al menos 6 caracteres", 'error');
                        return;
                    }
                    
                    const confirmarPassword = prompt("Confirma tu nueva contraseña:", "");
                    if (nuevaPassword !== confirmarPassword) {
                        showNotification("Las contraseñas no coinciden", 'error');
                        return;
                    }
                    
                    // Verificar código y cambiar contraseña
                    fetch('api/recuperar_cuenta_email.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'verify_recovery_code',
                            email: email,
                            code: codigo,
                            new_password: nuevaPassword,
                            confirm_password: confirmarPassword
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            showNotification("✓ ¡Contraseña recuperada exitosamente! Inicia sesión con tu nueva contraseña", 'success');
                            window.location.href = 'logout.php';
                        } else {
                            showNotification("Error: " + (data.error || "Código inválido o expirado"), 'error');
                        }
                    })
                    .catch(error => showNotification("Error al verificar: " + error.message, 'error'));
                } else {
                    showNotification("Error: " + (data.error || "Este correo no está registrado"), 'error');
                }
            })
            .catch(error => showNotification("Error al conectar: " + error.message, 'error'));
        };

        function iniciarCambioCorreo() {
            document.getElementById('modalPerfil').classList.add('active');
            document.body.style.overflow = 'hidden';
            cambiarTabPerfil('correo');
            setTimeout(() => {
                cargarCorreoActual();
            }, 100);
        }

        function iniciarCambioContraseña() {
            document.getElementById('modalPerfil').classList.add('active');
            document.body.style.overflow = 'hidden';
            cambiarTabPerfil('contraseña');
            document.getElementById('contraseñaActual').focus();
        }

        function cerrarModalPerfil() {
            document.getElementById('modalPerfil').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // FUNCIÓN PARA CAMBIAR TABS DEL MODAL DE PERFIL
        function cambiarTabPerfil(tab) {
            // Ocultar todos los tabs de contenido del modal
            document.querySelectorAll('.perfil-tab-content').forEach(el => {
                el.classList.remove('active');
                el.style.display = 'none';
            });
            // Remover clase active de todos los botones del modal
            document.querySelectorAll('.perfil-tab-btn').forEach(el => el.classList.remove('active'));
            // Mostrar el tab seleccionado
            const tabElement = document.getElementById('tab-' + tab);
            if (tabElement) {
                tabElement.classList.add('active');
                tabElement.style.display = 'block';
            }
            // Activar el botón clickeado
            if (event && event.target && event.target.classList) {
                event.target.classList.add('active');
            }
        }

        // FUNCIÓN PARA CARGAR CORREO ACTUAL
        function cargarCorreoActual() {
            fetch('api/user_data.php?action=get_user_email', {
                method: 'GET',
                headers: { 'Content-Type': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.email) {
                    document.getElementById('correoActualDisplay').textContent = data.email;
                }
            })
            .catch(e => console.error('Error cargando email:', e));
        }

        // Cargar correo al abrir modal
        document.addEventListener('DOMContentLoaded', () => {
            const modalPerfil = document.getElementById('modalPerfil');
            if (modalPerfil) {
                cargarCorreoActual();
            }
        });

        // Cerrar modal con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modalPerfil = document.getElementById('modalPerfil');
                if (modalPerfil && modalPerfil.classList.contains('active')) {
                    cerrarModalPerfil();
                }
            }
        });

        function solicitarVerificacionCorreoActual() {
            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
            btn.disabled = true;

            fetch('api/cambiar_email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'request_verify_current_email'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.code) {
                    document.getElementById('seccionCorreoActual').style.display = 'none';
                    document.getElementById('seccionVerificacionCorreoActual').style.display = 'block';
                    localStorage.setItem('verifyCurrentEmailCode', data.code);
                    showNotification('✓ Código enviado a tu correo actual', 'success');
                    document.getElementById('codigoVerificacionCorreoActual').focus();
                } else {
                    showNotification('Error: ' + (data.error || 'No se pudo enviar el código'), 'error');
                }
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error de conexión: ' + error.message, 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }

        function verificarCodigoCorreoActual() {
            const codigo = document.getElementById('codigoVerificacionCorreoActual').value.trim();
            
            if (!codigo) {
                showNotification('Por favor ingresa el código de verificación', 'error');
                return;
            }

            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
            btn.disabled = true;

            fetch('api/cambiar_email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'verify_current_email',
                    code: codigo
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('seccionVerificacionCorreoActual').style.display = 'none';
                    document.getElementById('seccionNuevoCorreo').style.display = 'block';
                    document.getElementById('codigoVerificacionCorreoActual').value = '';
                    document.getElementById('nuevoCorreo').focus();
                    showNotification('✓ Identidad verificada. Ahora ingresa tu nuevo correo.', 'success');
                } else {
                    showNotification('Error: ' + (data.error || 'Código inválido o expirado'), 'error');
                }
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error de conexión. Por favor intenta nuevamente.', 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }

        function cancelarCambioCorreo() {
            document.getElementById('seccionCorreoActual').style.display = 'block';
            document.getElementById('seccionVerificacionCorreoActual').style.display = 'none';
            document.getElementById('codigoVerificacionCorreoActual').value = '';
        }

        function mostrarFormularioCambioCorreo() {
            document.getElementById('seccionCorreoActual').style.display = 'none';
            document.getElementById('seccionNuevoCorreo').style.display = 'block';
            document.getElementById('nuevoCorreo').focus();
        }

        function ocultarFormularioCambioCorreo() {
            document.getElementById('seccionCorreoActual').style.display = 'block';
            document.getElementById('seccionNuevoCorreo').style.display = 'none';
            document.getElementById('seccionVerificacionCorreoActual').style.display = 'none';
            document.getElementById('nuevoCorreo').value = '';
            document.getElementById('codigoVerificacionCorreoActual').value = '';
        }

        function regresarFormularioCorreo() {
            document.getElementById('seccionNuevoCorreo').style.display = 'block';
            document.getElementById('seccionVerificacionCorreo').style.display = 'none';
            document.getElementById('nuevoCorreo').value = '';
            document.getElementById('codigoVerificacion').value = '';
        }

        function regresarFormularioContraseña() {
            document.getElementById('seccionContraseña').style.display = 'block';
            document.getElementById('seccionVerificacionContraseña').style.display = 'none';
            document.getElementById('contraseñaActual').value = '';
            document.getElementById('codigoVerificacionContraseña').value = '';
            document.getElementById('nuevaContraseña').value = '';
            document.getElementById('confirmarContraseña').value = '';
        }

        function solicitarCambioCorreo() {
            const nuevoCorreo = document.getElementById('nuevoCorreo').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!nuevoCorreo) {
                showNotification('Por favor ingresa un correo electrónico', 'error');
                return;
            }
            
            if (!emailRegex.test(nuevoCorreo)) {
                showNotification('Por favor ingresa un correo válido (ej: usuario@ejemplo.com)', 'error');
                return;
            }

            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
            btn.disabled = true;

            fetch('api/cambiar_email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'request_email_change',
                    email: nuevoCorreo
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.code) {
                    document.getElementById('seccionNuevoCorreo').style.display = 'none';
                    document.getElementById('seccionVerificacionCorreo').style.display = 'block';
                    localStorage.setItem('pendingEmail', nuevoCorreo);
                    showNotification('✓ Código enviado a ' + nuevoCorreo, 'success');
                    document.getElementById('codigoVerificacion').focus();
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                } else {
                    showNotification('Error: ' + (data.error || 'No se pudo generar el código. Intenta nuevamente.'), 'error');
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                showNotification('Error de conexión: ' + error.message, 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }
        function verificarCodigoCorreo() {
            const codigo = document.getElementById('codigoVerificacion').value.trim();
            
            if (!codigo) {
                showNotification('Por favor ingresa el código de verificación', 'error');
                return;
            }
            
            if (codigo.length < 4) {
                showNotification('El código debe tener al menos 4 caracteres', 'error');
                return;
            }

            const nuevoCorreo = localStorage.getItem('pendingEmail');
            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
            btn.disabled = true;

            fetch('api/cambiar_email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'verify_email_code',
                    email: nuevoCorreo,
                    code: codigo
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('✓ ¡Correo cambiado exitosamente!', 'success');
                    localStorage.removeItem('pendingEmail');
                    document.getElementById('nuevoCorreo').value = '';
                    document.getElementById('codigoVerificacion').value = '';
                    document.getElementById('seccionNuevoCorreo').style.display = 'block';
                    document.getElementById('seccionVerificacionCorreo').style.display = 'none';
                    cargarCorreoActual();
                    setTimeout(() => {
                        cerrarModalPerfil();
                    }, 1000);
                } else {
                    showNotification('Error: ' + (data.error || 'Código inválido o expirado'), 'error');
                }
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error de conexión. Por favor intenta nuevamente.', 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }

        function solicitarCambioContraseña() {
            const contraseña = document.getElementById('contraseñaActual').value;
            
            if (!contraseña) {
                showNotification('Por favor ingresa tu contraseña actual', 'error');
                return;
            }
            
            if (contraseña.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }

            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
            btn.disabled = true;

            fetch('api/cambiar_contrasena.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'request_password_change',
                    current_password: contraseña
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.code && data.email) {
                    document.getElementById('seccionContraseña').style.display = 'none';
                    document.getElementById('seccionVerificacionContraseña').style.display = 'block';
                    localStorage.setItem('changePasswordCode', data.code);
                    showNotification('✓ Código enviado a tu correo electrónico', 'success');
                    document.getElementById('codigoVerificacionContraseña').focus();
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                } else {
                    showNotification('Error: ' + (data.error || 'Contraseña incorrecta. Intenta nuevamente.'), 'error');
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error: ' + error.message, 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }

        function verificarCodigoContraseña() {
            const codigo = document.getElementById('codigoVerificacionContraseña').value.trim();
            const nuevaContraseña = document.getElementById('nuevaContraseña').value;
            const confirmarContraseña = document.getElementById('confirmarContraseña').value;

            if (!codigo) {
                showNotification('Por favor ingresa el código de verificación', 'error');
                return;
            }
            if (codigo.length < 4) {
                showNotification('El código debe tener al menos 4 caracteres', 'error');
                return;
            }
            if (!nuevaContraseña || !confirmarContraseña) {
                showNotification('Por favor ingresa la nueva contraseña en ambos campos', 'error');
                return;
            }
            if (nuevaContraseña.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }
            if (nuevaContraseña !== confirmarContraseña) {
                showNotification('Las contraseñas no coinciden. Verifica e intenta nuevamente.', 'error');
                return;
            }

            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            btn.disabled = true;

            fetch('api/cambiar_contrasena.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'verify_and_change_password',
                    code: codigo,
                    new_password: nuevaContraseña,
                    confirm_password: confirmarContraseña
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('✓ ¡Contraseña cambiada exitosamente!', 'success');
                    localStorage.removeItem('changePasswordCode');
                    document.getElementById('contraseñaActual').value = '';
                    document.getElementById('codigoVerificacionContraseña').value = '';
                    document.getElementById('nuevaContraseña').value = '';
                    document.getElementById('confirmarContraseña').value = '';
                    document.getElementById('seccionContraseña').style.display = 'block';
                    document.getElementById('seccionVerificacionContraseña').style.display = 'none';
                    setTimeout(() => {
                        cerrarModalPerfil();
                    }, 1000);
                } else {
                    showNotification('Error: ' + (data.error || 'Código inválido o expirado. Intenta nuevamente.'), 'error');
                }
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error de conexión. Por favor intenta nuevamente.', 'error');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }
    </script>
</body>
</html>