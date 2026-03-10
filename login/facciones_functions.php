<?php
require_once 'auxiliar.php';

// FUNCIONES DE FACCIONES PARA EL DASHBOARD

function obtenerMiembrosFaccion($factionID) {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        error_log("Error: No se pudo conectar a la base de datos en obtenerMiembrosFaccion");
        return [];
    }
    
    // Query simplificada - NO usar LEFT JOIN con faction_ranks
    $sql = "SELECT 
                c.characterID,
                c.characterName,
                c.genero,
                c.nivel,
                c.job,
                ctf.factionLeader,
                ctf.factionRank,
                ctf.factionSueldo
            FROM characters c
            INNER JOIN character_to_factions ctf ON c.characterID = ctf.characterID
            WHERE ctf.factionID = ?
            ORDER BY ctf.factionLeader DESC, ctf.factionRank DESC";
    
    $miembros = [];
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $factionID);
        
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    // Obtener nombre del rango en una query separada
                    $rankName = obtenerNombreRango($factionID, $row['factionRank']);
                    
                    $miembros[] = [
                        'characterID' => (int)$row['characterID'],
                        'characterName' => htmlspecialchars($row['characterName']),
                        'genero' => (int)$row['genero'],
                        'nivel' => (int)$row['nivel'],
                        'job' => htmlspecialchars($row['job'] ?? ''),
                        'factionLeader' => (int)$row['factionLeader'],
                        'factionRank' => (int)$row['factionRank'],
                        'factionSueldo' => (int)$row['factionSueldo'],
                        'rankName' => htmlspecialchars($rankName)
                    ];
                }
            }
        } else {
            error_log("Error ejecutando query en obtenerMiembrosFaccion: " . mysqli_error($enlace));
        }
        
        mysqli_stmt_close($stmt);
    } else {
        error_log("Error preparando statement en obtenerMiembrosFaccion: " . mysqli_error($enlace));
    }
    
    mysqli_close($enlace);
    return $miembros;
}

function obtenerNombreRango($factionID, $rankID) {
    if (!$rankID) {
        return 'Sin Rango';
    }
    
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        return 'Sin Rango';
    }
    
    $sql = "SELECT factionRankName FROM faction_ranks WHERE factionID = ? AND factionRankID = ?";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $factionID, $rankID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $rankName);
        
        if (mysqli_stmt_fetch($stmt)) {
            $result = $rankName ? $rankName : 'Sin Rango';
        } else {
            $result = 'Sin Rango';
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $result = 'Sin Rango';
    }
    
    mysqli_close($enlace);
    return $result;
}


function obtenerRangosFaccion($factionID) {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        return [];
    }
    
    $sql = "SELECT factionRankID, factionRankName 
            FROM faction_ranks 
            WHERE factionID = ? 
            ORDER BY factionRankID ASC";
    
    $rangos = [];
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $factionID);
        
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            
            while ($row = mysqli_fetch_assoc($result)) {
                $rangos[] = [
                    'factionRankID' => (int)$row['factionRankID'],
                    'factionRankName' => htmlspecialchars($row['factionRankName'])
                ];
            }
        }
        
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($enlace);
    return $rangos;
}

function esDirectivoFaccion($characterID, $factionID) {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) return false;
    
    $sql = "SELECT factionLeader FROM character_to_factions 
            WHERE characterID = ? AND factionID = ? AND factionLeader > 0";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $esDirectivo = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
    } else {
        $esDirectivo = false;
    }
    
    mysqli_close($enlace);
    return $esDirectivo;
}

function cambiarRangoMiembro($characterID, $factionID, $nuevoRango, $posicion = 0, $nuevoSueldo = null, $userCharacterID = null) {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) return ['success' => false, 'error' => 'Error de conexión'];
    
    // Verificar que es un rango válido
    $sql = "SELECT factionRankID FROM faction_ranks WHERE factionID = ? AND factionRankID = ?";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $factionID, $nuevoRango);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) == 0) {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            return ['success' => false, 'error' => 'Rango inválido'];
        }
        mysqli_stmt_close($stmt);
    }
    
    // Si se intenta cambiar el sueldo, verificar que el usuario es Directivo (factionLeader = 2)
    if ($nuevoSueldo !== null && $userCharacterID !== null) {
        $sql = "SELECT factionLeader FROM character_to_factions WHERE characterID = ? AND factionID = ?";
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "ii", $userCharacterID, $factionID);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $fila = mysqli_fetch_assoc($result);
            
            if (!$fila || $fila['factionLeader'] != 2) {
                mysqli_stmt_close($stmt);
                mysqli_close($enlace);
                return ['success' => false, 'error' => 'Solo los Directivos pueden cambiar el sueldo'];
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    // Actualizar rango, posición y opcionalmente sueldo
    if ($nuevoSueldo !== null) {
        $sql = "UPDATE character_to_factions SET factionRank = ?, factionLeader = ?, factionSueldo = ? 
                WHERE characterID = ? AND factionID = ?";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            $nuevoSueldo = intval($nuevoSueldo);
            mysqli_stmt_bind_param($stmt, "iiiii", $nuevoRango, $posicion, $nuevoSueldo, $characterID, $factionID);
        }
    } else {
        $sql = "UPDATE character_to_factions SET factionRank = ?, factionLeader = ? 
                WHERE characterID = ? AND factionID = ?";
        
        if ($stmt = mysqli_prepare($enlace, $sql)) {
            mysqli_stmt_bind_param($stmt, "iiii", $nuevoRango, $posicion, $characterID, $factionID);
        }
    }
    
    if (isset($stmt)) {
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            return ['success' => true, 'message' => 'Información del miembro actualizada exitosamente'];
        } else {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            return ['success' => false, 'error' => 'Error al actualizar información'];
        }
    } else {
        mysqli_close($enlace);
        return ['success' => false, 'error' => 'Error en la consulta'];
    }
}

function expulsarMiembroFaccion($characterID, $factionID) {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) return ['success' => false, 'error' => 'Error de conexión'];
    
    $sql = "DELETE FROM character_to_factions WHERE characterID = ? AND factionID = ?";
    
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $characterID, $factionID);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            return ['success' => true, 'message' => 'Miembro expulsado de la facción'];
        } else {
            mysqli_stmt_close($stmt);
            mysqli_close($enlace);
            return ['success' => false, 'error' => 'Error al expulsar miembro'];
        }
    } else {
        mysqli_close($enlace);
        return ['success' => false, 'error' => 'Error en la consulta'];
    }
}

?>
