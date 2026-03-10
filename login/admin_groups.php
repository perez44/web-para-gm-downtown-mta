<?php
require_once "auxiliar.php";

// Verificar autenticación y permisos
if (!verificarSesion()) {
    header('Location: index.php');
    exit();
}

$userID = $_SESSION['userID'];

// Verificar si es desarrollador
if (!esDesarrollador($userID)) {
    header('Location: dashboard.php');
    exit();
}

// Procesar acciones
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    switch ($accion) {
        case 'crear_grupo':
            $groupName = trim($_POST['group_name'] ?? '');
            $groupIDForo = intval($_POST['group_id_foro'] ?? 0);
            $canBeFactioned = isset($_POST['can_be_factioned']) ? 1 : 0;
            $priority = intval($_POST['priority'] ?? 5);
            
            if (!empty($groupName)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si ya existe
                    $sql = "SELECT COUNT(*) FROM wcf1_group WHERE groupName = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "s", $groupName);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            // Crear grupo
                            $sql = "INSERT INTO wcf1_group (groupName, groupIDForo, canBeFactioned, priority) VALUES (?, ?, ?, ?)";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "siii", $groupName, $groupIDForo, $canBeFactioned, $priority);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Grupo creado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_CREATE_GROUP', $userID, "Grupo: $groupName");
                                } else {
                                    $mensaje = "Error al crear grupo";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        } else {
                            $mensaje = "Ya existe un grupo con ese nombre";
                            $tipoMensaje = "error";
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'editar_grupo':
            $groupID = intval($_POST['group_id'] ?? 0);
            $groupName = trim($_POST['group_name'] ?? '');
            $groupIDForo = intval($_POST['group_id_foro'] ?? 0);
            $canBeFactioned = isset($_POST['can_be_factioned']) ? 1 : 0;
            $priority = intval($_POST['priority'] ?? 5);
            
            if ($groupID > 0 && !empty($groupName)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $sql = "UPDATE wcf1_group SET groupName = ?, groupIDForo = ?, canBeFactioned = ?, priority = ? WHERE groupID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "siiii", $groupName, $groupIDForo, $canBeFactioned, $priority, $groupID);
                        if (mysqli_stmt_execute($stmt)) {
                            $mensaje = "Grupo actualizado correctamente";
                            $tipoMensaje = "success";
                            registrarLog('ADMIN_UPDATE_GROUP', $userID, "GroupID: $groupID, Nuevo nombre: $groupName");
                        } else {
                            $mensaje = "Error al actualizar grupo";
                            $tipoMensaje = "error";
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'eliminar_grupo':
            $groupID = intval($_POST['group_id'] ?? 0);
            
            if ($groupID > 0 && $groupID > 12) { // No permitir eliminar grupos del sistema
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si hay usuarios en el grupo
                    $sql = "SELECT COUNT(*) FROM wcf1_user_to_groups WHERE groupID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "i", $groupID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            // Eliminar grupo
                            $sql = "DELETE FROM wcf1_group WHERE groupID = ?";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "i", $groupID);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Grupo eliminado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_DELETE_GROUP', $userID, "GroupID: $groupID");
                                } else {
                                    $mensaje = "Error al eliminar grupo";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        } else {
                            $mensaje = "No se puede eliminar: hay usuarios en este grupo";
                            $tipoMensaje = "error";
                        }
                    }
                    mysqli_close($enlace);
                }
            } else {
                $mensaje = "No se pueden eliminar los grupos del sistema";
                $tipoMensaje = "error";
            }
            break;
            
        case 'asignar_usuario_grupo':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $serial = trim($_POST['serial'] ?? '');
            $groupID = intval($_POST['group_id'] ?? 0);
            
            // Si se proporcionó serial, buscar el userID
            if (!empty($serial) && $targetUserID == 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $sql = "SELECT userID FROM wcf1_user WHERE regSerial = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "s", $serial);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $foundUserID);
                        if (mysqli_stmt_fetch($stmt)) {
                            $targetUserID = $foundUserID;
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
                
                if ($targetUserID == 0) {
                    $mensaje = "No se encontró ningún usuario con ese serial";
                    $tipoMensaje = "error";
                    break;
                }
            }
            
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
                                    $mensaje = "Usuario asignado al grupo correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_ASSIGN_USER_GROUP', $userID, "UserID: $targetUserID, GroupID: $groupID");
                                } else {
                                    $mensaje = "Error al asignar usuario al grupo";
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
            
        case 'remover_usuario_grupo':
            $targetUserID = intval($_POST['user_id'] ?? 0);
            $groupID = intval($_POST['group_id'] ?? 0);
            
            if ($targetUserID > 0 && $groupID > 0 && $groupID > 1) { // No permitir remover del grupo 1 (Developers)
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $sql = "DELETE FROM wcf1_user_to_groups WHERE userID = ? AND groupID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $targetUserID, $groupID);
                        if (mysqli_stmt_execute($stmt)) {
                            $mensaje = "Usuario removido del grupo correctamente";
                            $tipoMensaje = "success";
                            registrarLog('ADMIN_REMOVE_USER_GROUP', $userID, "UserID: $targetUserID, GroupID: $groupID");
                        } else {
                            $mensaje = "Error al remover usuario del grupo";
                            $tipoMensaje = "error";
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
            } else {
                $mensaje = "No se puede remover del grupo Developers";
                $tipoMensaje = "error";
            }
            break;
    }
}

// Obtener lista de grupos
$enlace = obtenerEnlaceADBIG();
$grupos = [];
$usuariosPorGrupo = [];

if ($enlace) {
    // Obtener todos los grupos
    $sql = "SELECT g.*, 
                   (SELECT COUNT(*) FROM wcf1_user_to_groups ug WHERE ug.groupID = g.groupID) as total_usuarios
            FROM wcf1_group g
            ORDER BY g.priority, g.groupID";
    
    $result = mysqli_query($enlace, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $grupos[] = $row;
    }
    
    // Obtener usuarios por grupo
    foreach ($grupos as $grupo) {
        $groupID = $grupo['groupID'];
        $sql = "SELECT u.userID, u.username, u.banned, u.regSerial 
                FROM wcf1_user_to_groups ug
                JOIN wcf1_user u ON ug.userID = u.userID
                WHERE ug.groupID = ?
                ORDER BY u.username";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $groupID);
            mysqli_stmt_execute($stmt);
            $resultUsers = mysqli_stmt_get_result($stmt);
            $usuarios = [];
            
            while ($user = mysqli_fetch_assoc($resultUsers)) {
                $usuarios[] = $user;
            }
            
            $usuariosPorGrupo[$groupID] = $usuarios;
            mysqli_stmt_close($stmt);
        }
    }
    
    // Obtener todos los usuarios para asignar
    $sql = "SELECT userID, username, banned FROM wcf1_user ORDER BY username";
    $result = mysqli_query($enlace, $sql);
    $todosUsuarios = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $todosUsuarios[] = $row;
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Administración de Grupos</title>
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
            --naranja-faccion: #FF6600;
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

        /* ESTADÍSTICAS */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(128, 0, 255, 0.1);
            border: 2px solid var(--morado-admin);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .stat-card.faction {
            border-color: var(--naranja-faccion);
            background: rgba(255, 102, 0, 0.1);
        }

        .stat-card.system {
            border-color: var(--azul-info);
            background: rgba(0, 136, 255, 0.1);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--morado-admin);
        }

        .stat-card.faction .stat-value {
            color: var(--naranja-faccion);
        }

        .stat-card.system .stat-value {
            color: var(--azul-info);
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        /* GRID DE GRUPOS */
        .groups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .group-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .group-card:hover {
            border-color: var(--morado-admin);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .group-card.faction {
            border-color: var(--naranja-faccion);
        }

        .group-card.system {
            border-color: var(--azul-info);
        }

        .group-header {
            background: rgba(128, 0, 255, 0.2);
            padding: 1.5rem;
            border-bottom: 2px solid var(--morado-admin);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .group-card.faction .group-header {
            background: rgba(255, 102, 0, 0.2);
            border-color: var(--naranja-faccion);
        }

        .group-card.system .group-header {
            background: rgba(0, 136, 255, 0.2);
            border-color: var(--azul-info);
        }

        .group-title {
            font-size: 1.3rem;
            font-weight: 900;
        }

        .group-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .group-info {
            padding: 1.5rem;
        }

        .group-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 0.8rem;
            border-radius: 8px;
        }

        .detail-label {
            color: var(--gris-claro);
            font-size: 0.8rem;
            text-transform: uppercase;
            margin-bottom: 0.3rem;
        }

        .detail-value {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .group-users {
            margin-top: 1rem;
            max-height: 200px;
            overflow-y: auto;
        }

        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            margin-bottom: 0.5rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .user-item:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(5px);
        }

        .user-name {
            font-weight: bold;
            word-break: break-all;
        }

        .user-status {
            font-size: 0.8rem;
            color: var(--gris-claro);
        }

        /* Estilos para búsqueda resaltada */
        .user-item.highlighted {
            background: rgba(0, 255, 0, 0.2);
            border: 2px solid var(--verde-exito);
            box-shadow: 0 0 15px rgba(0, 255, 0, 0.5);
        }

        .group-actions {
            padding: 1.5rem;
            border-top: 2px solid var(--gris-oscuro);
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            color: var(--blanco-puro);
            font-size: 0.9rem;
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

        .btn-assign {
            background: var(--verde-exito);
            color: #000;
        }

        .btn-assign:hover {
            background: #00CC00;
            transform: scale(1.05);
        }

        .btn-users {
            background: var(--azul-info);
        }

        .btn-users:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        /* BOTONES PRINCIPALES */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .btn-main {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-create {
            background: var(--verde-exito);
            color: #000;
        }

        .btn-create:hover {
            background: #00CC00;
            transform: translateY(-3px);
        }

        .btn-refresh {
            background: var(--azul-info);
            color: var(--blanco-puro);
        }

        .btn-refresh:hover {
            background: #0066CC;
            transform: translateY(-3px);
        }

        .btn-export {
            background: var(--naranja-faccion);
            color: var(--blanco-puro);
        }

        .btn-export:hover {
            background: #CC5500;
            transform: translateY(-3px);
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
            max-height: 90vh;
            overflow-y: auto;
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

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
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
            .groups-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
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
            
            .groups-grid {
                grid-template-columns: 1fr;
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

        .btn-main,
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

        .stat-card,
        .group-card,
        .modal-content,
        .table-responsive {
            border-color: rgba(0, 255, 31, 0.3);
            background: rgba(0, 0, 0, 0.75);
        }

        .stat-value,
        .detail-value {
            color: #00FF1F;
        }
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-main {
                width: 100%;
                justify-content: center;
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
                <a href="admin_users.php" class="nav-link">
                    <i class="fas fa-users"></i> Usuarios
                </a>
                <a href="admin_groups.php" class="nav-link active">
                    <i class="fas fa-user-tag"></i> Grupos
                </a>
                <a href="admin_factions.php" class="nav-link">
                    <i class="fas fa-flag"></i> Facciones
                </a>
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

        <!-- BOTONES DE ACCIÓN PRINCIPALES -->
        <div class="action-buttons">
            <button class="btn-main btn-create" onclick="abrirModal('modalCrearGrupo')">
                <i class="fas fa-plus-circle"></i> Crear Nuevo Grupo
            </button>
            <button class="btn-main btn-refresh" onclick="actualizarDatos()">
                <i class="fas fa-sync-alt"></i> Actualizar Datos
            </button>
            <button class="btn-main btn-export" onclick="exportarGrupos()">
                <i class="fas fa-download"></i> Exportar Grupos
            </button>
        </div>

        <!-- BUSCADORES -->
        <div style="max-width: 900px; margin: 2rem auto;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <!-- Buscador de Grupos -->
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">
                        <i class="fas fa-search"></i> Buscar Grupos
                    </label>
                    <input type="text" 
                           id="searchGroups" 
                           class="form-control" 
                           placeholder="Ingresa el nombre del grupo..." 
                           onkeyup="filtrarGrupos()">
                </div>

                <!-- Buscador de Usuarios en Grupos -->
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">
                        <i class="fas fa-user-search"></i> Buscar Usuario en Grupos
                    </label>
                    <div style="display: flex; gap: 5px;">
                        <select id="searchType" class="form-select" style="width: 120px;">
                            <option value="username">Nombre</option>
                            <option value="serial">Serial</option>
                        </select>
                        <input type="text" 
                               id="searchUser" 
                               class="form-control" 
                               placeholder="Buscar usuario por nombre o serial..." 
                               onkeyup="buscarUsuarioEnGrupos()">
                    </div>
                </div>
            </div>
            <div id="searchResults" style="display: none; padding: 1rem; background: rgba(0,136,255,0.1); border: 2px solid var(--azul-info); border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <strong><i class="fas fa-info-circle"></i> Resultados de búsqueda:</strong>
                    <button onclick="limpiarBusquedaUsuarios()" style="background: none; border: none; color: var(--gris-claro); cursor: pointer; font-size: 1.2rem;">&times;</button>
                </div>
                <div id="searchResultsContent"></div>
            </div>
        </div>

        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <?php
            $totalGrupos = count($grupos);
            $gruposFaccion = 0;
            $gruposSistema = 0;
            $totalUsuariosGrupos = 0;
            
            foreach ($grupos as $grupo) {
                if ($grupo['canBeFactioned'] == 1) $gruposFaccion++;
                if ($grupo['groupID'] <= 3) $gruposSistema++;
                $totalUsuariosGrupos += $grupo['total_usuarios'];
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalGrupos; ?></div>
                <div class="stat-label">Total Grupos</div>
            </div>
            
            <div class="stat-card faction">
                <div class="stat-value"><?php echo $gruposFaccion; ?></div>
                <div class="stat-label">Grupos Faccionables</div>
            </div>
            
            <div class="stat-card system">
                <div class="stat-value"><?php echo $gruposSistema; ?></div>
                <div class="stat-label">Grupos del Sistema</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalUsuariosGrupos; ?></div>
                <div class="stat-label">Usuarios en Grupos</div>
            </div>
        </div>

        <!-- GRID DE GRUPOS -->
        <div class="groups-grid">
            <?php foreach ($grupos as $grupo): 
                $esFaccion = $grupo['canBeFactioned'] == 1;
                $esSistema = $grupo['groupID'] <= 3;
                $claseGrupo = $esFaccion ? 'faction' : ($esSistema ? 'system' : '');
            ?>
                <div class="group-card <?php echo $claseGrupo; ?>">
                    <div class="group-header">
                        <div class="group-title"><?php echo htmlspecialchars($grupo['groupName']); ?></div>
                        <div class="group-id">ID: <?php echo $grupo['groupID']; ?></div>
                    </div>
                    
                    <div class="group-info">
                        <div class="group-details">
                            <div class="detail-item">
                                <div class="detail-label">ID Foro</div>
                                <div class="detail-value"><?php echo $grupo['groupIDForo'] ?: 'N/A'; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Prioridad</div>
                                <div class="detail-value"><?php echo $grupo['priority']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Faccionable</div>
                                <div class="detail-value">
                                    <?php echo $esFaccion ? '✅ Sí' : '❌ No'; ?>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Usuarios</div>
                                <div class="detail-value"><?php echo $grupo['total_usuarios']; ?></div>
                            </div>
                        </div>
                        
                        <?php if (!empty($usuariosPorGrupo[$grupo['groupID']])): ?>
                            <div class="group-users">
                                <div class="detail-label" style="margin-bottom: 0.5rem;">Usuarios en este grupo:</div>
                                <?php foreach ($usuariosPorGrupo[$grupo['groupID']] as $usuario): ?>
                                    <div class="user-item" data-username="<?php echo htmlspecialchars($usuario['username']); ?>" data-serial="<?php echo htmlspecialchars($usuario['regSerial'] ?? ''); ?>" data-userid="<?php echo $usuario['userID']; ?>">
                                        <div>
                                            <div class="user-name">
                                                <?php echo htmlspecialchars($usuario['username']); ?>
                                                <?php if (!empty($usuario['regSerial'])): ?>
                                                    <span style="color: var(--gris-claro); font-size: 0.8rem; margin-left: 5px;">
                                                        <i class="fas fa-fingerprint"></i> <?php echo htmlspecialchars($usuario['regSerial']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-status">
                                                <?php echo $usuario['banned'] ? '🔴 BANEADO' : '🟢 ACTIVO'; ?>
                                            </div>
                                        </div>
                                        <?php if ($grupo['groupID'] > 1): // No permitir remover del grupo 1 ?>
                                        <button class="btn-action btn-delete" 
                                                style="padding: 0.3rem 0.6rem; font-size: 0.8rem;"
                                                onclick="removerUsuarioGrupo(<?php echo $usuario['userID']; ?>, <?php echo $grupo['groupID']; ?>, '<?php echo htmlspecialchars($usuario['username']); ?>', '<?php echo htmlspecialchars($grupo['groupName']); ?>')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="group-actions">
                        <button class="btn-action btn-edit" 
                                onclick="editarGrupo(<?php echo $grupo['groupID']; ?>, '<?php echo htmlspecialchars($grupo['groupName']); ?>', <?php echo $grupo['groupIDForo']; ?>, <?php echo $grupo['canBeFactioned']; ?>, <?php echo $grupo['priority']; ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        
                        <button class="btn-action btn-assign" 
                                onclick="asignarUsuarioGrupo(<?php echo $grupo['groupID']; ?>, '<?php echo htmlspecialchars($grupo['groupName']); ?>')">
                            <i class="fas fa-user-plus"></i> Asignar Usuario
                        </button>
                        
                        <?php if ($grupo['groupID'] > 12): // Solo grupos personalizados ?>
                        <button class="btn-action btn-delete" 
                                onclick="eliminarGrupo(<?php echo $grupo['groupID']; ?>, '<?php echo htmlspecialchars($grupo['groupName']); ?>')">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                        <?php endif; ?>
                        
                        <button class="btn-action btn-users" 
                                onclick="verUsuariosGrupo(<?php echo $grupo['groupID']; ?>, '<?php echo htmlspecialchars($grupo['groupName']); ?>')">
                            <i class="fas fa-users"></i> Ver Usuarios
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MODAL CREAR GRUPO -->
    <div id="modalCrearGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Crear Nuevo Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalCrearGrupo')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="crear_grupo">
                
                <div class="form-group">
                    <label class="form-label">Nombre del Grupo</label>
                    <input type="text" class="form-control" name="group_name" required maxlength="255">
                </div>
                
                <div class="form-group">
                    <label class="form-label">ID Foro (Opcional)</label>
                    <input type="number" class="form-control" name="group_id_foro" min="0">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="can_be_factioned" id="canBeFactioned" value="1">
                        <label for="canBeFactioned" class="form-label">¿Es faccionable?</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Prioridad (1-10)</label>
                    <input type="number" class="form-control" name="priority" min="1" max="10" value="5" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalCrearGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-plus-circle"></i> Crear Grupo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR GRUPO -->
    <div id="modalEditarGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Editar Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalEditarGrupo')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="editar_grupo">
                <input type="hidden" name="group_id" id="editGroupID">
                
                <div class="form-group">
                    <label class="form-label">Nombre del Grupo</label>
                    <input type="text" class="form-control" name="group_name" id="editGroupName" required maxlength="255">
                </div>
                
                <div class="form-group">
                    <label class="form-label">ID Foro (Opcional)</label>
                    <input type="number" class="form-control" name="group_id_foro" id="editGroupIDForo" min="0">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="can_be_factioned" id="editCanBeFactioned" value="1">
                        <label for="editCanBeFactioned" class="form-label">¿Es faccionable?</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Prioridad (1-10)</label>
                    <input type="number" class="form-control" name="priority" id="editPriority" min="1" max="10" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalEditarGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ASIGNAR USUARIO A GRUPO -->
    <div id="modalAsignarUsuarioGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Asignar Usuario a Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalAsignarUsuarioGrupo')">&times;</button>
            </div>
            
            <form method="POST" id="formAsignarUsuario">
                <input type="hidden" name="accion" value="asignar_usuario_grupo">
                <input type="hidden" name="group_id" id="assignGroupID">
                <input type="hidden" name="user_id" id="hiddenUserID">
                
                <div class="form-group">
                    <label class="form-label">Grupo</label>
                    <input type="text" class="form-control" id="assignGroupName" readonly>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-fingerprint"></i> Buscar por Serial
                    </label>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" 
                               class="form-control" 
                               id="searchSerial" 
                               name="serial"
                               placeholder="Ingresa el serial del usuario...">
                        <button type="button" 
                                class="btn-primary" 
                                onclick="buscarPorSerial()" 
                                style="flex-shrink: 0; width: auto; padding: 0 1.5rem;">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                    <div id="serialResult" style="margin-top: 10px; padding: 10px; border-radius: 5px; display: none;"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">O Seleccionar Usuario de la Lista</label>
                    <select class="form-select" id="selectUser" onchange="seleccionarUsuario()">
                        <option value="">Selecciona un usuario</option>
                        <?php foreach ($todosUsuarios as $usuario): ?>
                            <option value="<?php echo $usuario['userID']; ?>">
                                <?php echo htmlspecialchars($usuario['username']); ?>
                                <?php echo $usuario['banned'] ? ' (BANEADO)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalAsignarUsuarioGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-user-plus"></i> Asignar al Grupo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ELIMINAR GRUPO -->
    <div id="modalEliminarGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Eliminar Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalEliminarGrupo')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="eliminar_grupo">
                <input type="hidden" name="group_id" id="deleteGroupID">
                
                <div class="form-group">
                    <p style="color: var(--rojo-error); font-size: 1.2rem; text-align: center; margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-triangle"></i> ¿ESTÁS SEGURO?
                    </p>
                    <p>Vas a eliminar el grupo: <strong id="deleteGroupName"></strong></p>
                    <p style="color: var(--gris-claro); font-size: 0.9rem; margin-top: 1rem;">
                        <i class="fas fa-info-circle"></i> Esta acción no se puede deshacer. 
                        Solo se pueden eliminar grupos personalizados (ID mayor a 12).
                    </p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalEliminarGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary" style="background: var(--rojo-error);">
                        <i class="fas fa-trash"></i> Sí, Eliminar Grupo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL REMOVER USUARIO DE GRUPO -->
    <div id="modalRemoverUsuarioGrupo" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Remover Usuario de Grupo</h3>
                <button class="modal-close" onclick="cerrarModal('modalRemoverUsuarioGrupo')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="remover_usuario_grupo">
                <input type="hidden" name="user_id" id="removeUserID">
                <input type="hidden" name="group_id" id="removeGroupID">
                
                <div class="form-group">
                    <p>¿Remover al usuario <strong id="removeUserName"></strong> del grupo <strong id="removeUserGroupName"></strong>?</p>
                    <p style="color: var(--gris-claro); font-size: 0.9rem; margin-top: 1rem;">
                        <i class="fas fa-info-circle"></i> No se pueden remover usuarios del grupo Developers (ID 1).
                    </p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalRemoverUsuarioGrupo')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-user-minus"></i> Sí, Remover
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // FUNCIÓN DE NOTIFICACIONES
        function showNotification(message, type = 'success', duration = 4000) {
            const container = document.getElementById('notificationContainer');
            if (!container) {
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
            
            let bgColor = '#4CAF50';
            let icon = '✓';
            
            if (type === 'error') {
                bgColor = '#f44336';
                icon = '✕';
            } else if (type === 'info') {
                bgColor = '#2196F3';
                icon = 'ℹ';
            } else if (type === 'warning') {
                bgColor = '#ff9800';
                icon = '⚠';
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

        // CREAR GRUPO
        function abrirModalCrearGrupo() {
            abrirModal('modalCrearGrupo');
        }

        // EDITAR GRUPO
        function editarGrupo(groupID, groupName, groupIDForo, canBeFactioned, priority) {
            document.getElementById('editGroupID').value = groupID;
            document.getElementById('editGroupName').value = groupName;
            document.getElementById('editGroupIDForo').value = groupIDForo;
            document.getElementById('editCanBeFactioned').checked = canBeFactioned == 1;
            document.getElementById('editPriority').value = priority;
            abrirModal('modalEditarGrupo');
        }

        // ELIMINAR GRUPO
        function eliminarGrupo(groupID, groupName) {
            if (groupID <= 12) {
                showNotification('No se pueden eliminar los grupos del sistema (ID 1-12)', 'error');
                return;
            }
            
            document.getElementById('deleteGroupID').value = groupID;
            document.getElementById('deleteGroupName').textContent = groupName;
            abrirModal('modalEliminarGrupo');
        }

        // ASIGNAR USUARIO A GRUPO
        function asignarUsuarioGrupo(groupID, groupName) {
            document.getElementById('assignGroupID').value = groupID;
            document.getElementById('assignGroupName').value = groupName;
            document.getElementById('searchSerial').value = '';
            document.getElementById('hiddenUserID').value = '';
            document.getElementById('selectUser').value = '';
            document.getElementById('serialResult').style.display = 'none';
            abrirModal('modalAsignarUsuarioGrupo');
        }

        // BUSCAR USUARIO POR SERIAL
        async function buscarPorSerial() {
            const serial = document.getElementById('searchSerial').value.trim();
            const resultDiv = document.getElementById('serialResult');
            
            if (!serial) {
                resultDiv.style.display = 'block';
                resultDiv.style.background = 'rgba(255, 0, 0, 0.2)';
                resultDiv.style.border = '1px solid var(--rojo-error)';
                resultDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Por favor ingresa un serial';
                return;
            }
            
            resultDiv.style.display = 'block';
            resultDiv.style.background = 'rgba(255, 255, 255, 0.1)';
            resultDiv.style.border = '1px solid var(--gris-medio)';
            resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando...';
            
            try {
                const response = await fetch('api/get_user_by_serial.php?serial=' + encodeURIComponent(serial));
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.style.background = 'rgba(0, 255, 0, 0.2)';
                    resultDiv.style.border = '1px solid var(--verde-exito)';
                    resultDiv.innerHTML = `
                        <i class="fas fa-check-circle"></i> 
                        <strong>Usuario encontrado:</strong> ${data.username}
                        ${data.banned ? ' <span style="color: var(--rojo-error);">(BANEADO)</span>' : ''}
                    `;
                    document.getElementById('hiddenUserID').value = data.userID;
                    document.getElementById('selectUser').value = '';
                } else {
                    resultDiv.style.background = 'rgba(255, 0, 0, 0.2)';
                    resultDiv.style.border = '1px solid var(--rojo-error)';
                    resultDiv.innerHTML = '<i class="fas fa-times-circle"></i> ' + data.mensaje;
                    document.getElementById('hiddenUserID').value = '';
                }
            } catch (error) {
                resultDiv.style.background = 'rgba(255, 0, 0, 0.2)';
                resultDiv.style.border = '1px solid var(--rojo-error)';
                resultDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error al buscar el usuario';
                console.error('Error:', error);
            }
        }

        // SELECCIONAR USUARIO DEL DROPDOWN
        function seleccionarUsuario() {
            const selectUser = document.getElementById('selectUser');
            const hiddenUserID = document.getElementById('hiddenUserID');
            const serialResult = document.getElementById('serialResult');
            
            if (selectUser.value) {
                hiddenUserID.value = selectUser.value;
                document.getElementById('searchSerial').value = '';
                serialResult.style.display = 'block';
                serialResult.style.background = 'rgba(0, 255, 0, 0.2)';
                serialResult.style.border = '1px solid var(--verde-exito)';
                const selectedOption = selectUser.options[selectUser.selectedIndex];
                serialResult.innerHTML = '<i class="fas fa-check-circle"></i> Usuario seleccionado: <strong>' + selectedOption.text + '</strong>';
            } else {
                serialResult.style.display = 'none';
            }
        }

        // FILTRAR GRUPOS
        function filtrarGrupos() {
            const searchTerm = document.getElementById('searchGroups').value.toLowerCase();
            const cards = document.querySelectorAll('.group-card');
            let encontrado = false;
            
            cards.forEach(card => {
                const groupName = card.querySelector('.group-title').textContent.toLowerCase();
                
                if (groupName.includes(searchTerm)) {
                    card.style.display = 'block';
                    encontrado = true;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Si no hay término de búsqueda, mostrar todos
            if (searchTerm === '') {
                cards.forEach(card => card.style.display = 'block');
            }
        }

        // BUSCAR USUARIO EN GRUPOS
        function buscarUsuarioEnGrupos() {
            const searchTerm = document.getElementById('searchUser').value.trim().toLowerCase();
            const searchType = document.getElementById('searchType').value;
            const resultsDiv = document.getElementById('searchResults');
            const resultsContent = document.getElementById('searchResultsContent');
            
            // Limpiar resaltados anteriores
            document.querySelectorAll('.user-item').forEach(item => {
                item.style.background = '';
                item.style.border = '';
                item.style.boxShadow = '';
            });
            
            document.querySelectorAll('.group-card').forEach(card => {
                card.style.display = 'block';
            });
            
            if (!searchTerm) {
                resultsDiv.style.display = 'none';
                return;
            }
            
            let resultados = [];
            const cards = document.querySelectorAll('.group-card');
            
            cards.forEach(card => {
                const groupName = card.querySelector('.group-title').textContent;
                const userItems = card.querySelectorAll('.user-item');
                let encontradoEnGrupo = false;
                
                userItems.forEach(item => {
                    const username = item.getAttribute('data-username').toLowerCase();
                    const serial = item.getAttribute('data-serial').toLowerCase();
                    let match = false;
                    
                    if (searchType === 'username' && username.includes(searchTerm)) {
                        match = true;
                    } else if (searchType === 'serial' && serial.includes(searchTerm)) {
                        match = true;
                    }
                    
                    if (match) {
                        // Resaltar el usuario encontrado
                        item.style.background = 'rgba(0, 255, 0, 0.2)';
                        item.style.border = '2px solid var(--verde-exito)';
                        item.style.boxShadow = '0 0 15px rgba(0, 255, 0, 0.5)';
                        
                        resultados.push({
                            username: item.getAttribute('data-username'),
                            serial: item.getAttribute('data-serial'),
                            grupo: groupName,
                            card: card
                        });
                        encontradoEnGrupo = true;
                    }
                });
                
                // Ocultar grupos sin resultados
                if (!encontradoEnGrupo) {
                    card.style.display = 'none';
                }
            });
            
            // Mostrar resultados
            if (resultados.length > 0) {
                resultsDiv.style.display = 'block';
                let html = `<div style="color: var(--verde-exito); margin-bottom: 0.5rem;"><i class="fas fa-check-circle"></i> Se encontraron <strong>${resultados.length}</strong> coincidencia(s):</div>`;
                
                resultados.forEach((resultado, index) => {
                    html += `
                        <div style="padding: 0.5rem; background: rgba(255,255,255,0.05); border-left: 3px solid var(--verde-exito); margin-bottom: 0.5rem; border-radius: 5px; cursor: pointer;" onclick="scrollToUser('${resultado.username}', '${resultado.grupo}')">
                            <strong style="color: var(--blanco-puro);">${resultado.username}</strong>
                            ${resultado.serial ? `<span style="color: var(--gris-claro); font-size: 0.85rem;"> | Serial: ${resultado.serial}</span>` : ''}
                            <div style="color: var(--gris-claro); font-size: 0.85rem; margin-top: 0.2rem;">
                                <i class="fas fa-users"></i> En grupo: ${resultado.grupo}
                            </div>
                        </div>
                    `;
                });
                
                resultsContent.innerHTML = html;
            } else {
                resultsDiv.style.display = 'block';
                resultsContent.innerHTML = '<div style="color: var(--amarillo-advertencia);"><i class="fas fa-exclamation-triangle"></i> No se encontraron coincidencias</div>';
                
                // Restaurar todos los grupos
                cards.forEach(card => card.style.display = 'block');
            }
        }

        // SCROLL A USUARIO ESPECÍFICO
        function scrollToUser(username, groupName) {
            const cards = document.querySelectorAll('.group-card');
            
            cards.forEach(card => {
                const cardGroupName = card.querySelector('.group-title').textContent;
                
                if (cardGroupName === groupName) {
                    const userItems = card.querySelectorAll('.user-item');
                    
                    userItems.forEach(item => {
                        if (item.getAttribute('data-username') === username) {
                            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            
                            // Efecto de pulso adicional
                            item.style.animation = 'pulseHard 1s';
                            setTimeout(() => {
                                item.style.animation = '';
                            }, 1000);
                        }
                    });
                }
            });
        }

        // LIMPIAR BÚSQUEDA DE USUARIOS
        function limpiarBusquedaUsuarios() {
            document.getElementById('searchUser').value = '';
            document.getElementById('searchResults').style.display = 'none';
            
            // Limpiar resaltados
            document.querySelectorAll('.user-item').forEach(item => {
                item.style.background = '';
                item.style.border = '';
                item.style.boxShadow = '';
            });
            
            // Mostrar todos los grupos
            document.querySelectorAll('.group-card').forEach(card => {
                card.style.display = 'block';
            });
        }

        // REMOVER USUARIO DE GRUPO
        function removerUsuarioGrupo(userID, groupID, userName, groupName) {
            if (groupID == 1) {
                showNotification('No se pueden remover usuarios del grupo Developers', 'error');
                return;
            }
            
            document.getElementById('removeUserID').value = userID;
            document.getElementById('removeGroupID').value = groupID;
            document.getElementById('removeUserName').textContent = userName;
            document.getElementById('removeUserGroupName').textContent = groupName;
            abrirModal('modalRemoverUsuarioGrupo');
        }

        // VER USUARIOS DEL GRUPO
        function verUsuariosGrupo(groupID, groupName) {
            // Aquí podrías implementar una vista más detallada
            showNotification('Mostrando usuarios del grupo: ' + groupName, 'info');
        }

        // ACTUALIZAR DATOS
        function actualizarDatos() {
            location.reload();
        }

        // EXPORTAR GRUPOS
        function exportarGrupos() {
            showNotification('Exportando grupos a CSV...', 'info');
            // Implementar exportación a CSV
        }

        // VALIDACIÓN DE FORMULARIOS
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                // Mostrar estado de carga
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';
                submitBtn.disabled = true;
                
                // Restaurar después de 5 segundos por si hay error
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            });
        });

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
            // Animar tarjetas de grupos
            const cards = document.querySelectorAll('.group-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Efecto en logo
            const logo = document.querySelector('.navbar-logo');
            setInterval(() => {
                logo.style.animation = 'pulseHard 2s';
                setTimeout(() => {
                    logo.style.animation = '';
                }, 2000);
            }, 10000);
            
            // Ordenar grupos por prioridad al hacer clic en encabezados
            const groupHeaders = document.querySelectorAll('.group-header');
            groupHeaders.forEach(header => {
                header.addEventListener('click', function() {
                    const card = this.parentElement;
                    card.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        card.style.transform = '';
                    }, 300);
                });
            });
        });

        // AUTO-REFRESH CADA 2 MINUTOS
        setInterval(() => {
            if (!document.hidden && Math.random() > 0.7) {
                actualizarDatos();
            }
        }, 120000);

        // BUSCAR GRUPOS
        function buscarGrupos() {
            const searchTerm = prompt('Ingresa el nombre del grupo a buscar:');
            if (searchTerm) {
                const cards = document.querySelectorAll('.group-card');
                let encontrado = false;
                
                cards.forEach(card => {
                    const groupName = card.querySelector('.group-title').textContent.toLowerCase();
                    if (groupName.includes(searchTerm.toLowerCase())) {
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        card.style.animation = 'pulseHard 1s';
                        setTimeout(() => {
                            card.style.animation = '';
                        }, 1000);
                        encontrado = true;
                    }
                });
                
                if (!encontrado) {
                    showNotification('No se encontraron grupos con ese nombre', 'warning');
                }
            }
        }

        // Atajo de teclado para buscar (Ctrl+F)
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                buscarGrupos();
            }
        });
    </script>
</body>
</html>