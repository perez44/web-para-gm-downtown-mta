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
        case 'crear_faccion':
            $factionTag = trim($_POST['faction_tag'] ?? '');
            $factionName = trim($_POST['faction_name'] ?? '');
            $factionType = intval($_POST['faction_type'] ?? 0);
            $factionPresupuesto = intval($_POST['faction_presupuesto'] ?? 0);
            
            if (!empty($factionTag) && !empty($factionName)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si ya existe
                    $sql = "SELECT COUNT(*) FROM factions WHERE factionTag = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "s", $factionTag);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            mysqli_begin_transaction($enlace);
                            try {
                                // Crear grupo asociado
                                $sqlGroup = "INSERT INTO wcf1_group (groupIDForo, groupName, canBeFactioned, priority) VALUES (NULL, ?, 1, 5)";
                                if ($stmtGroup = mysqli_prepare($enlace, $sqlGroup)) {
                                    mysqli_stmt_bind_param($stmtGroup, "s", $factionName);
                                    if (!mysqli_stmt_execute($stmtGroup)) {
                                        throw new Exception('Error al crear grupo');
                                    }
                                    $groupID = mysqli_insert_id($enlace);
                                    mysqli_stmt_close($stmtGroup);
                                } else {
                                    throw new Exception('Error en consulta de grupo');
                                }

                                // Crear facción
                                $sqlFaction = "INSERT INTO factions (groupID, factionType, factionTag, factionPresupuesto) VALUES (?, ?, ?, ?)";
                                if ($stmtFaction = mysqli_prepare($enlace, $sqlFaction)) {
                                    mysqli_stmt_bind_param($stmtFaction, "iisi", $groupID, $factionType, $factionTag, $factionPresupuesto);
                                    if (!mysqli_stmt_execute($stmtFaction)) {
                                        throw new Exception('Error al crear facción');
                                    }
                                    $factionID = mysqli_insert_id($enlace);
                                    mysqli_stmt_close($stmtFaction);
                                } else {
                                    throw new Exception('Error en consulta de facción');
                                }

                                mysqli_commit($enlace);
                                $mensaje = "Facción creada correctamente (ID: $factionID)";
                                $tipoMensaje = "success";
                                registrarLog('ADMIN_CREATE_FACTION', $userID, "Facción: $factionTag, Nombre: $factionName, Tipo: $factionType");
                            } catch (Exception $e) {
                                mysqli_rollback($enlace);
                                $mensaje = $e->getMessage();
                                $tipoMensaje = "error";
                            }
                        } else {
                            $mensaje = "Ya existe una facción con ese tag";
                            $tipoMensaje = "error";
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'editar_faccion':
            $factionID = intval($_POST['faction_id'] ?? 0);
            $factionTag = trim($_POST['faction_tag'] ?? '');
            $factionName = trim($_POST['faction_name'] ?? '');
            $factionType = intval($_POST['faction_type'] ?? 0);
            $factionPresupuesto = intval($_POST['faction_presupuesto'] ?? 0);
            
            if ($factionID > 0 && !empty($factionTag) && !empty($factionName)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    mysqli_begin_transaction($enlace);
                    try {
                        // Obtener groupID asociado
                        $sqlGroup = "SELECT groupID FROM factions WHERE factionID = ?";
                        if ($stmtGroup = mysqli_prepare($enlace, $sqlGroup)) {
                            mysqli_stmt_bind_param($stmtGroup, "i", $factionID);
                            mysqli_stmt_execute($stmtGroup);
                            mysqli_stmt_bind_result($stmtGroup, $groupID);
                            mysqli_stmt_fetch($stmtGroup);
                            mysqli_stmt_close($stmtGroup);
                        }

                        // Actualizar facción
                        $sql = "UPDATE factions SET factionTag = ?, factionType = ?, factionPresupuesto = ? WHERE factionID = ?";
                        if ($stmt = mysqli_prepare($enlace, $sql)) {
                            mysqli_stmt_bind_param($stmt, "siii", $factionTag, $factionType, $factionPresupuesto, $factionID);
                            if (!mysqli_stmt_execute($stmt)) {
                                throw new Exception('Error al actualizar facción');
                            }
                            mysqli_stmt_close($stmt);
                        }

                        // Actualizar nombre del grupo
                        if (!empty($groupID)) {
                            $sqlName = "UPDATE wcf1_group SET groupName = ? WHERE groupID = ?";
                            if ($stmtName = mysqli_prepare($enlace, $sqlName)) {
                                mysqli_stmt_bind_param($stmtName, "si", $factionName, $groupID);
                                if (!mysqli_stmt_execute($stmtName)) {
                                    throw new Exception('Error al actualizar nombre de facción');
                                }
                                mysqli_stmt_close($stmtName);
                            }
                        }

                        mysqli_commit($enlace);
                        $mensaje = "Facción actualizada correctamente";
                        $tipoMensaje = "success";
                        registrarLog('ADMIN_UPDATE_FACTION', $userID, "FactionID: $factionID, Tag: $factionTag, Nombre: $factionName");
                    } catch (Exception $e) {
                        mysqli_rollback($enlace);
                        $mensaje = $e->getMessage();
                        $tipoMensaje = "error";
                    }

                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'eliminar_faccion':
            $factionID = intval($_POST['faction_id'] ?? 0);
            
            if ($factionID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si hay miembros en la facción
                    $sql = "SELECT COUNT(*) FROM character_to_factions WHERE factionID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "i", $factionID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            // Eliminar facción y sus rangos
                            mysqli_begin_transaction($enlace);
                            try {
                                // Eliminar rangos
                                $sql = "DELETE FROM faction_ranks WHERE factionID = ?";
                                if ($stmt = mysqli_prepare($enlace, $sql)) {
                                    mysqli_stmt_bind_param($stmt, "i", $factionID);
                                    mysqli_stmt_execute($stmt);
                                    mysqli_stmt_close($stmt);
                                }
                                
                                // Eliminar facción
                                $sql = "DELETE FROM factions WHERE factionID = ?";
                                if ($stmt = mysqli_prepare($enlace, $sql)) {
                                    mysqli_stmt_bind_param($stmt, "i", $factionID);
                                    mysqli_stmt_execute($stmt);
                                    mysqli_stmt_close($stmt);
                                }
                                
                                mysqli_commit($enlace);
                                $mensaje = "Facción eliminada correctamente";
                                $tipoMensaje = "success";
                                registrarLog('ADMIN_DELETE_FACTION', $userID, "FactionID: $factionID");
                            } catch (Exception $e) {
                                mysqli_rollback($enlace);
                                $mensaje = "Error al eliminar facción";
                                $tipoMensaje = "error";
                            }
                        } else {
                            $mensaje = "No se puede eliminar: hay miembros en esta facción";
                            $tipoMensaje = "error";
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'editar_rango':
            $factionID = intval($_POST['faction_id'] ?? 0);
            $factionRankID = intval($_POST['faction_rank_id'] ?? 0);
            $factionRankName = trim($_POST['faction_rank_name'] ?? '');
            
            if ($factionID > 0 && $factionRankID > 0 && !empty($factionRankName)) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si el rango existe
                    $sql = "SELECT COUNT(*) FROM faction_ranks WHERE factionID = ? AND factionRankID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $factionID, $factionRankID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count > 0) {
                            // Actualizar rango
                            $sql = "UPDATE faction_ranks SET factionRankName = ? WHERE factionID = ? AND factionRankID = ?";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "sii", $factionRankName, $factionID, $factionRankID);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Rango actualizado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_UPDATE_RANK', $userID, "FactionID: $factionID, RankID: $factionRankID, Nuevo: $factionRankName");
                                } else {
                                    $mensaje = "Error al actualizar rango";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        } else {
                            // Crear nuevo rango
                            $sql = "INSERT INTO faction_ranks (factionID, factionRankID, factionRankName) VALUES (?, ?, ?)";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "iis", $factionID, $factionRankID, $factionRankName);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Rango creado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_CREATE_RANK', $userID, "FactionID: $factionID, RankID: $factionRankID, Nombre: $factionRankName");
                                } else {
                                    $mensaje = "Error al crear rango";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'eliminar_rango':
            $factionID = intval($_POST['faction_id'] ?? 0);
            $factionRankID = intval($_POST['faction_rank_id'] ?? 0);
            
            if ($factionID > 0 && $factionRankID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $sql = "DELETE FROM faction_ranks WHERE factionID = ? AND factionRankID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $factionID, $factionRankID);
                        if (mysqli_stmt_execute($stmt)) {
                            $mensaje = "Rango eliminado correctamente";
                            $tipoMensaje = "success";
                            registrarLog('ADMIN_DELETE_RANK', $userID, "FactionID: $factionID, RankID: $factionRankID");
                        } else {
                            $mensaje = "Error al eliminar rango";
                            $tipoMensaje = "error";
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'asignar_miembro':
            $characterID = intval($_POST['character_id'] ?? 0);
            $factionID = intval($_POST['faction_id'] ?? 0);
            $factionRank = intval($_POST['faction_rank'] ?? 1);
            $factionLeader = isset($_POST['faction_leader']) ? 1 : 0;
            $factionSueldo = intval($_POST['faction_sueldo'] ?? 0);
            
            if ($characterID > 0 && $factionID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    // Verificar si ya está en la facción
                    $sql = "SELECT COUNT(*) FROM character_to_factions WHERE characterID = ? AND factionID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_bind_result($stmt, $count);
                        mysqli_stmt_fetch($stmt);
                        mysqli_stmt_close($stmt);
                        
                        if ($count == 0) {
                            // Asignar miembro
                            $sql = "INSERT INTO character_to_factions (characterID, factionID, factionRank, factionLeader, factionSueldo) VALUES (?, ?, ?, ?, ?)";
                            if ($stmt = mysqli_prepare($enlace, $sql)) {
                                mysqli_stmt_bind_param($stmt, "iiiii", $characterID, $factionID, $factionRank, $factionLeader, $factionSueldo);
                                if (mysqli_stmt_execute($stmt)) {
                                    $mensaje = "Miembro asignado correctamente";
                                    $tipoMensaje = "success";
                                    registrarLog('ADMIN_ASSIGN_MEMBER', $userID, "CharacterID: $characterID, FactionID: $factionID, Rank: $factionRank");
                                } else {
                                    $mensaje = "Error al asignar miembro";
                                    $tipoMensaje = "error";
                                }
                                mysqli_stmt_close($stmt);
                            }
                        } else {
                            $mensaje = "El personaje ya está en esta facción";
                            $tipoMensaje = "warning";
                        }
                    }
                    mysqli_close($enlace);
                }
            }
            break;
            
        case 'remover_miembro':
            $characterID = intval($_POST['character_id'] ?? 0);
            $factionID = intval($_POST['faction_id'] ?? 0);
            
            if ($characterID > 0 && $factionID > 0) {
                $enlace = obtenerEnlaceADBIG();
                if ($enlace) {
                    $sql = "DELETE FROM character_to_factions WHERE characterID = ? AND factionID = ?";
                    if ($stmt = mysqli_prepare($enlace, $sql)) {
                        mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
                        if (mysqli_stmt_execute($stmt)) {
                            $mensaje = "Miembro removido correctamente";
                            $tipoMensaje = "success";
                            registrarLog('ADMIN_REMOVE_MEMBER', $userID, "CharacterID: $characterID, FactionID: $factionID");
                        } else {
                            $mensaje = "Error al remover miembro";
                            $tipoMensaje = "error";
                        }
                        mysqli_stmt_close($stmt);
                    }
                    mysqli_close($enlace);
                }
            }
            break;
    }
}

// Obtener datos
$enlace = obtenerEnlaceADBIG();
$facciones = [];
$rangosPorFaccion = [];
$miembrosPorFaccion = [];
$gruposFaccionables = [];

if ($enlace) {
    // Obtener todas las facciones
    $sql = "SELECT f.*, g.groupName,
                   (SELECT COUNT(*) FROM character_to_factions ctf WHERE ctf.factionID = f.factionID) as total_miembros,
                   (SELECT COUNT(*) FROM faction_ranks fr WHERE fr.factionID = f.factionID) as total_rangos
            FROM factions f
            JOIN wcf1_group g ON f.groupID = g.groupID
            ORDER BY f.factionType, f.factionID";
    
    $result = mysqli_query($enlace, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $facciones[] = $row;
    }
    
    // Obtener rangos por facción
    foreach ($facciones as $faccion) {
        $factionID = $faccion['factionID'];
        $sql = "SELECT factionRankID, factionRankName 
                FROM faction_ranks 
                WHERE factionID = ? 
                ORDER BY factionRankID";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            $resultRanks = mysqli_stmt_get_result($stmt);
            $rangos = [];
            
            while ($rango = mysqli_fetch_assoc($resultRanks)) {
                $rangos[] = $rango;
            }
            
            $rangosPorFaccion[$factionID] = $rangos;
            mysqli_stmt_close($stmt);
        }
    }
    
    // Obtener miembros por facción
    foreach ($facciones as $faccion) {
        $factionID = $faccion['factionID'];
        $sql = "SELECT ctf.*, c.characterName, c.nivel, c.horas,
                       fr.factionRankName
                FROM character_to_factions ctf
                JOIN characters c ON ctf.characterID = c.characterID
                LEFT JOIN faction_ranks fr ON ctf.factionID = fr.factionID AND ctf.factionRank = fr.factionRankID
                WHERE ctf.factionID = ?
                ORDER BY ctf.factionLeader DESC, ctf.factionRank DESC";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $factionID);
            mysqli_stmt_execute($stmt);
            $resultMembers = mysqli_stmt_get_result($stmt);
            $miembros = [];
            
            while ($miembro = mysqli_fetch_assoc($resultMembers)) {
                $miembros[] = $miembro;
            }
            
            $miembrosPorFaccion[$factionID] = $miembros;
            mysqli_stmt_close($stmt);
        }
    }
    
    // Obtener grupos faccionables
    $sql = "SELECT groupID, groupName FROM wcf1_group WHERE canBeFactioned = 1 ORDER BY groupName";
    $result = mysqli_query($enlace, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $gruposFaccionables[] = $row;
    }
    
    // Obtener personajes para asignar
    $sql = "SELECT characterID, characterName, nivel, userID FROM characters ORDER BY characterName LIMIT 1000";
    $result = mysqli_query($enlace, $sql);
    $personajes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $personajes[] = $row;
    }
    
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ANTIOQUIA RP | Administración de Facciones</title>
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
            --verde-faccion: #00CC66;
            --rojo-faccion: #FF3366;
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
            border-bottom: 3px solid var(--naranja-faccion);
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
            color: var(--naranja-faccion);
            animation: pulseHard 2s infinite;
        }

        .navbar-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--blanco-puro);
        }

        .navbar-title span {
            color: var(--naranja-faccion);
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
            background: rgba(255, 102, 0, 0.2);
            border-color: var(--naranja-faccion);
        }

        .nav-link.active {
            background: var(--naranja-faccion);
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
            background: rgba(255, 102, 0, 0.1);
            border: 2px solid var(--naranja-faccion);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .stat-card.type-1 {
            border-color: var(--verde-faccion);
            background: rgba(0, 204, 102, 0.1);
        }

        .stat-card.type-2 {
            border-color: var(--rojo-faccion);
            background: rgba(255, 51, 102, 0.1);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--naranja-faccion);
        }

        .stat-card.type-1 .stat-value {
            color: var(--verde-faccion);
        }

        .stat-card.type-2 .stat-value {
            color: var(--rojo-faccion);
        }

        .stat-label {
            color: var(--gris-claro);
            font-size: 0.9rem;
            text-transform: uppercase;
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
            background: var(--verde-faccion);
            color: #000;
        }

        .btn-create:hover {
            background: #00B359;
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
            background: var(--rojo-faccion);
            color: var(--blanco-puro);
        }

        .btn-export:hover {
            background: #CC2952;
            transform: translateY(-3px);
        }

        /* GRID DE FACCIONES */
        .factions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .faction-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--gris-medio);
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .faction-card:hover {
            border-color: var(--naranja-faccion);
            transform: translateY(-5px);
            box-shadow: var(--sombra-intensa);
        }

        .faction-header {
            background: rgba(255, 102, 0, 0.2);
            padding: 1.5rem;
            border-bottom: 2px solid var(--naranja-faccion);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faction-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .faction-tag {
            font-size: 2rem;
            font-weight: 900;
            color: var(--naranja-faccion);
            text-shadow: 0 0 10px rgba(255, 102, 0, 0.5);
        }

        .faction-name {
            font-size: 1.1rem;
            color: var(--gris-claro);
        }

        .faction-id {
            background: var(--gris-oscuro);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--gris-claro);
        }

        .faction-info {
            padding: 1.5rem;
        }

        .faction-details {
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

        .faction-type-1 .detail-value {
            color: var(--verde-faccion);
        }

        .faction-type-2 .detail-value {
            color: var(--rojo-faccion);
        }

        .faction-members {
            margin-top: 1rem;
            max-height: 200px;
            overflow-y: auto;
        }

        .member-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            margin-bottom: 0.5rem;
            border-radius: 5px;
        }

        .member-name {
            font-weight: bold;
        }

        .member-rank {
            font-size: 0.8rem;
            color: var(--gris-claro);
        }

        .member-leader {
            color: var(--amarillo-advertencia);
            font-weight: bold;
        }

        .faction-actions {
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

        .btn-members {
            background: var(--verde-faccion);
            color: #000;
        }

        .btn-members:hover {
            background: #00B359;
            transform: scale(1.05);
        }

        .btn-ranks {
            background: var(--azul-info);
        }

        .btn-ranks:hover {
            background: #0066CC;
            transform: scale(1.05);
        }

        .btn-presupuesto {
            background: var(--morado-admin);
        }

        .btn-presupuesto:hover {
            background: #6600CC;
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
            border: 3px solid var(--naranja-faccion);
            border-radius: 20px;
            padding: 2rem;
            max-width: 700px;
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
            color: var(--naranja-faccion);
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
            border-color: var(--naranja-faccion);
            box-shadow: 0 0 0 3px rgba(255, 102, 0, 0.3), inset 0 0 10px rgba(255, 102, 0, 0.1);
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
            border-color: var(--naranja-faccion) !important;
            box-shadow: 0 0 0 3px rgba(255, 102, 0, 0.3), inset 0 0 10px rgba(255, 102, 0, 0.1) !important;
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
            background: linear-gradient(var(--naranja-faccion), var(--naranja-faccion));
            background-color: var(--naranja-faccion) !important;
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
            background: var(--naranja-faccion);
            border: none;
            border-radius: 8px;
            color: var(--blanco-puro);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #CC5500;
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

        /* TABLAS DENTRO DE MODALES */
        .table-container {
            max-height: 300px;
            overflow-y: auto;
            margin-top: 1rem;
            border: 1px solid var(--gris-oscuro);
            border-radius: 8px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: var(--gris-oscuro);
            padding: 0.8rem;
            text-align: left;
            color: var(--blanco-puro);
            position: sticky;
            top: 0;
        }

        .table td {
            padding: 0.5rem 0.8rem;
            border-bottom: 1px solid var(--gris-oscuro);
        }

        .table tr:hover {
            background: rgba(255, 255, 255, 0.05);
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
            .factions-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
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
            
            .factions-grid {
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
        .faction-card,
        .modal-content {
            border-color: rgba(0, 255, 31, 0.3);
            background: rgba(0, 0, 0, 0.75);
        }

        .faction-tag,
        .detail-value,
        .stat-value {
            color: #00FF1F;
        }
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-main {
                width: 100%;
                justify-content: center;
            }
            
            .faction-details {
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
                    <i class="fas fa-flag"></i>
                </div>
                <div class="navbar-title">ANTIOQUIA RP <span>FACCIONES</span></div>
            </a>
            
            <div class="nav-links">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="admin_users.php" class="nav-link">
                    <i class="fas fa-users"></i> Usuarios
                </a>
                <a href="admin_groups.php" class="nav-link">
                    <i class="fas fa-user-tag"></i> Grupos
                </a>
                <a href="admin_factions.php" class="nav-link active">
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
            <button class="btn-main btn-create" onclick="abrirModal('modalCrearFaccion')">
                <i class="fas fa-plus-circle"></i> Crear Nueva Facción
            </button>
            <button class="btn-main btn-refresh" onclick="actualizarDatos()">
                <i class="fas fa-sync-alt"></i> Actualizar Datos
            </button>
            <button class="btn-main btn-export" onclick="exportarFacciones()">
                <i class="fas fa-download"></i> Exportar Facciones
            </button>
        </div>

        <!-- ESTADÍSTICAS -->
        <div class="stats-summary">
            <?php
            $totalFacciones = count($facciones);
            $tipo1 = 0;
            $tipo2 = 0;
            $totalMiembros = 0;
            $totalPresupuesto = 0;
            
            foreach ($facciones as $faccion) {
                if ($faccion['factionType'] == 1) $tipo1++;
                if ($faccion['factionType'] == 2) $tipo2++;
                $totalMiembros += $faccion['total_miembros'];
                $totalPresupuesto += $faccion['factionPresupuesto'];
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalFacciones; ?></div>
                <div class="stat-label">Total Facciones</div>
            </div>
            
            <div class="stat-card type-1">
                <div class="stat-value"><?php echo $tipo1; ?></div>
                <div class="stat-label">Facciones Tipo 1</div>
            </div>
            
            <div class="stat-card type-2">
                <div class="stat-value"><?php echo $tipo2; ?></div>
                <div class="stat-label">Facciones Tipo 2</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalMiembros; ?></div>
                <div class="stat-label">Total Miembros</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value">$<?php echo number_format($totalPresupuesto); ?></div>
                <div class="stat-label">Presupuesto Total</div>
            </div>
        </div>

        <!-- GRID DE FACCIONES -->
        <div class="factions-grid">
            <?php foreach ($facciones as $faccion): 
                $tipoClase = $faccion['factionType'] == 1 ? 'type-1' : 'type-2';
            ?>
                <div class="faction-card">
                    <div class="faction-header">
                        <div class="faction-title">
                            <div class="faction-tag"><?php echo htmlspecialchars($faccion['factionTag']); ?></div>
                            <div class="faction-name">
                                <?php echo htmlspecialchars($faccion['groupName']); ?>
                            </div>
                        </div>
                        <div class="faction-id">ID: <?php echo $faccion['factionID']; ?></div>
                    </div>
                    
                    <div class="faction-info">
                        <div class="faction-details">
                            <div class="detail-item">
                                <div class="detail-label">Tipo</div>
                                <div class="detail-value <?php echo $tipoClase; ?>">
                                    <?php echo $faccion['factionType'] == 1 ? 'Gubernamental' : 'Civil'; ?>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Grupo ID</div>
                                <div class="detail-value"><?php echo $faccion['groupID']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Miembros</div>
                                <div class="detail-value"><?php echo $faccion['total_miembros']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Rangos</div>
                                <div class="detail-value"><?php echo $faccion['total_rangos']; ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Presupuesto</div>
                                <div class="detail-value">$<?php echo number_format($faccion['factionPresupuesto']); ?></div>
                            </div>
                        </div>
                        
                        <?php if (!empty($miembrosPorFaccion[$faccion['factionID']])): ?>
                            <div class="faction-members">
                                <div class="detail-label" style="margin-bottom: 0.5rem;">Miembros destacados:</div>
                                <?php 
                                $miembrosMostrar = array_slice($miembrosPorFaccion[$faccion['factionID']], 0, 5);
                                foreach ($miembrosMostrar as $miembro): 
                                ?>
                                    <div class="member-item">
                                        <div>
                                            <div class="member-name">
                                                <?php echo htmlspecialchars($miembro['characterName']); ?>
                                                <?php if ($miembro['factionLeader'] == 1): ?>
                                                    <span class="member-leader">👑</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="member-rank">
                                                <?php echo $miembro['factionRankName'] ?: 'Rango ' . $miembro['factionRank']; ?>
                                            </div>
                                        </div>
                                        <button class="btn-action btn-delete" 
                                                style="padding: 0.3rem 0.6rem; font-size: 0.8rem;"
                                                onclick="removerMiembro(<?php echo $miembro['characterID']; ?>, <?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($miembro['characterName']); ?>', '<?php echo htmlspecialchars($faccion['factionTag']); ?>')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if ($faccion['total_miembros'] > 5): ?>
                                    <div style="text-align: center; padding: 0.5rem; color: var(--gris-claro);">
                                        ... y <?php echo ($faccion['total_miembros'] - 5); ?> más
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="faction-actions">
                        <button class="btn-action btn-edit" 
                            onclick="editarFaccion(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>', '<?php echo htmlspecialchars($faccion['groupName']); ?>', <?php echo $faccion['factionType']; ?>, <?php echo $faccion['factionPresupuesto']; ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        
                        <button class="btn-action btn-members" 
                                onclick="gestionarMiembros(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>')">
                            <i class="fas fa-users"></i> Miembros
                        </button>
                        
                        <button class="btn-action btn-ranks" 
                                onclick="gestionarRangos(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>')">
                            <i class="fas fa-list-ol"></i> Rangos
                        </button>
                        
                        <button class="btn-action btn-presupuesto" 
                                onclick="editarPresupuesto(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>', <?php echo $faccion['factionType']; ?>, <?php echo $faccion['factionPresupuesto']; ?>)">
                            <i class="fas fa-money-bill-wave"></i> Presupuesto
                        </button>
                        
                        <button class="btn-action btn-delete" 
                                onclick="eliminarFaccion(<?php echo $faccion['factionID']; ?>, '<?php echo htmlspecialchars($faccion['factionTag']); ?>')">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MODAL CREAR FACCIÓN -->
    <div id="modalCrearFaccion" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Crear Nueva Facción</h3>
                <button class="modal-close" onclick="cerrarModal('modalCrearFaccion')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="accion" value="crear_faccion">

                <div class="form-group">
                    <label class="form-label">Nombre de la Facción</label>
                    <input type="text" class="form-control" name="faction_name" required maxlength="255">
                    <small style="color: var(--gris-claro);">Este nombre se guarda en el grupo (groupName)</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tag de la Facción (ej: PD, MD, FM)</label>
                    <input type="text" class="form-control" name="faction_tag" required maxlength="10" pattern="[A-Z0-9]+" style="text-transform: uppercase;">
                    <small style="color: var(--gris-claro);">Máximo 10 caracteres, solo letras mayúsculas y números</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tipo de Facción</label>
                    <select class="form-select" name="faction_type" required>
                        <option value="1">1 - Gubernamental (Policía, Gobierno, Justicia)</option>
                        <option value="2">2 - Civil (Empresas, Talleres, Medios)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Presupuesto Inicial</label>
                    <input type="number" class="form-control" name="faction_presupuesto" value="0" min="0" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalCrearFaccion')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-plus-circle"></i> Crear Facción
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR FACCIÓN -->
    <div id="modalEditarFaccion" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Editar Facción</h3>
                <button class="modal-close" onclick="cerrarModal('modalEditarFaccion')">&times;</button>
            </div>

            <form method="POST" id="formEditarFaccion">
                <input type="hidden" name="accion" value="editar_faccion">
                <input type="hidden" name="faction_id" id="editFactionId">

                <div class="form-group">
                    <label class="form-label">Nombre de la Facción</label>
                    <input type="text" class="form-control" name="faction_name" id="editFactionName" required maxlength="255">
                </div>

                <div class="form-group">
                    <label class="form-label">Tag de la Facción</label>
                    <input type="text" class="form-control" name="faction_tag" id="editFactionTag" required maxlength="10" pattern="[A-Z0-9]+" style="text-transform: uppercase;">
                </div>

                <div class="form-group">
                    <label class="form-label">Tipo de Facción</label>
                    <select class="form-select" name="faction_type" id="editFactionType" required>
                        <option value="1">1 - Gubernamental</option>
                        <option value="2">2 - Civil</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Presupuesto</label>
                    <input type="number" class="form-control" name="faction_presupuesto" id="editFactionPresupuesto" min="0" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalEditarFaccion')">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR FACCIÓN Y ACCIONES (JS) -->

    <script>
        function abrirModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function cerrarModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        function actualizarDatos() {
            location.reload();
        }

        function exportarFacciones() {
            alert('Exportación en progreso.');
        }

        function editarFaccion(factionID, factionTag, factionName, factionType, factionPresupuesto) {
            document.getElementById('editFactionId').value = factionID;
            document.getElementById('editFactionName').value = factionName;
            document.getElementById('editFactionTag').value = factionTag;
            document.getElementById('editFactionType').value = factionType;
            document.getElementById('editFactionPresupuesto').value = factionPresupuesto;
            abrirModal('modalEditarFaccion');
        }

        function editarPresupuesto(factionID, factionTag, factionType, factionPresupuesto) {
            const nuevoPresupuesto = prompt('Nuevo presupuesto:', factionPresupuesto);
            if (nuevoPresupuesto === null) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="accion" value="editar_faccion">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="faction_tag" value="${factionTag}">
                <input type="hidden" name="faction_type" value="${parseInt(factionType, 10)}">
                <input type="hidden" name="faction_presupuesto" value="${parseInt(nuevoPresupuesto, 10)}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function gestionarMiembros(factionID, factionTag) {
            const characterID = prompt(`ID de personaje para agregar a ${factionTag}:`);
            if (!characterID) return;
            const factionRank = prompt('Rango (número):', 1);
            if (!factionRank) return;
            const isLeader = confirm('¿Es líder?');
            const sueldo = prompt('Sueldo:', 0);
            if (sueldo === null) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="accion" value="asignar_miembro">
                <input type="hidden" name="character_id" value="${parseInt(characterID, 10)}">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="faction_rank" value="${parseInt(factionRank, 10)}">
                <input type="hidden" name="faction_leader" value="${isLeader ? 1 : 0}">
                <input type="hidden" name="faction_sueldo" value="${parseInt(sueldo, 10)}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function gestionarRangos(factionID, factionTag) {
            const rankID = prompt(`ID de rango para ${factionTag}:`);
            if (!rankID) return;
            const rankName = prompt('Nombre del rango:');
            if (!rankName) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="accion" value="editar_rango">
                <input type="hidden" name="faction_id" value="${factionID}">
                <input type="hidden" name="faction_rank_id" value="${parseInt(rankID, 10)}">
                <input type="hidden" name="faction_rank_name" value="${rankName}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function eliminarFaccion(factionID, factionTag) {
            if (!confirm(`¿Eliminar facción ${factionTag}?`)) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="accion" value="eliminar_faccion">
                <input type="hidden" name="faction_id" value="${factionID}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function removerMiembro(characterID, factionID, characterName, factionTag) {
            if (!confirm(`¿Remover a ${characterName} de ${factionTag}?`)) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="accion" value="remover_miembro">
                <input type="hidden" name="character_id" value="${characterID}">
                <input type="hidden" name="faction_id" value="${factionID}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>

</body>
</html>