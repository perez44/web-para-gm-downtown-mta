<?php
require_once 'login/auxiliar.php';

$enlace = obtenerEnlaceADBIG();
if ($enlace) {
    $result = mysqli_query($enlace, 'DESCRIBE wcf1_user');
    if ($result) {
        echo "Campos de wcf1_user:\n";
        while ($row = mysqli_fetch_assoc($result)) {
            echo $row['Field'] . " - " . $row['Type'] . "\n";
        }
    } else {
        echo 'Error: ' . mysqli_error($enlace);
    }
    mysqli_close($enlace);
} else {
    echo 'No se pudo conectar';
}
?>
