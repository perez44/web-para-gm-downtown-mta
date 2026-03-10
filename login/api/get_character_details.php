<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once "../auxiliar.php";

// Verificar autenticación
if (!verificarSesion()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit();
}

// Verificar si es desarrollador
if (!esDesarrollador($_SESSION['userID'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No tienes permisos']);
    exit();
}

$characterID = intval($_GET['characterID'] ?? 0);

if ($characterID <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID de personaje inválido']);
    exit();
}

try {
    $enlace = obtenerEnlaceADBIG();
    if (!$enlace) {
        echo json_encode(['success' => false, 'error' => 'Error de conexión']);
        exit();
    }

    // Obtener detalles del personaje
    $sql = "SELECT * FROM characters WHERE characterID = ?";
    if ($stmt = mysqli_prepare($enlace, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $characterID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $personaje = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$personaje) {
            echo json_encode(['success' => false, 'error' => 'Personaje no encontrado']);
            mysqli_close($enlace);
            exit();
        }
        
        // Obtener sanciones del personaje
        $sanciones = obtenerSancionesPersonaje($characterID);
        
        // Formatear sanciones con nombre de regla
        $sancionesFormateadas = [];
        if (is_array($sanciones)) {
            foreach ($sanciones as $sancion) {
                $sancionesFormateadas[] = [
                    'sancionID' => $sancion['sancionID'],
                    'regla_nombre' => obtenerNombreRegla($sancion['regla']),
                    'fecha' => $sancion['fecha'],
                    'tjail' => intval($sancion['tjail'] ?? 0)
                ];
            }
        }
        
        // Obtener vehículos
        $total_vehiculos = 0;
        $sql_vehiculos = "SELECT COUNT(*) as total FROM vehicles WHERE characterID = ?";
        if ($stmt_v = mysqli_prepare($enlace, $sql_vehiculos)) {
            mysqli_stmt_bind_param($stmt_v, "i", $characterID);
            mysqli_stmt_execute($stmt_v);
            $result_v = mysqli_stmt_get_result($stmt_v);
            $veh_row = mysqli_fetch_assoc($result_v);
            $total_vehiculos = intval($veh_row['total'] ?? 0);
            mysqli_stmt_close($stmt_v);
        }
        
        // Obtener multas pendientes
        $total_multas = 0;
        $sql_multas = "SELECT COUNT(*) as total FROM multas WHERE characterID = ? AND estado = 1";
        if ($stmt_m = mysqli_prepare($enlace, $sql_multas)) {
            mysqli_stmt_bind_param($stmt_m, "i", $characterID);
            mysqli_stmt_execute($stmt_m);
            $result_m = mysqli_stmt_get_result($stmt_m);
            $mult_row = mysqli_fetch_assoc($result_m);
            $total_multas = intval($mult_row['total'] ?? 0);
            mysqli_stmt_close($stmt_m);
        }
        
        // Obtener items (desde el inventario del servidor si existe)
        $total_items = 0;
        
        // Respuesta exitosa
        $respuesta = [
            'success' => true,
            'personaje' => [
                'characterID' => intval($personaje['characterID']),
                'characterName' => $personaje['characterName'],
                'money' => intval($personaje['money']),
                'banco' => intval($personaje['banco']),
                'nivel' => intval($personaje['nivel']),
                'horas' => intval($personaje['horas']),
                'health' => intval($personaje['health']),
                'armor' => intval($personaje['armor']),
                'genero' => $personaje['genero'] == 0 ? 'Masculino' : 'Femenino',
                'edad' => intval($personaje['edad']),
                'job' => $personaje['job'] ?: 'Desempleado',
                'yo' => $personaje['yo'] ?: '',
                'created' => $personaje['created'],
                'lastLogin' => $personaje['lastLogin'],
                'dni' => intval($personaje['dni']),
                'total_vehiculos' => $total_vehiculos,
                'total_items' => $total_items,
                'total_multas' => $total_multas,
                'sanciones' => $sancionesFormateadas
            ]
        ];
        
        echo json_encode($respuesta);
        mysqli_close($enlace);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error en la consulta']);
        mysqli_close($enlace);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>
