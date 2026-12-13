<?php
// ARCHIVAR / RESTAURAR ZONA (solo admin)
// - Archivar: la zona, sus salas y sus módulos pasan a activo = 0.
//   No se puede si hay módulos ocupados o reservas pendientes en la zona.
// - Restaurar: solo la zona (sus salas y módulos se restauran por separado).
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_zonas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

// Subconsulta con los módulos de todas las salas de la zona
$modulosDeLaZona = "SELECT modulos.id_modulo FROM modulos
                    INNER JOIN salas ON salas.id_sala = modulos.id_sala WHERE salas.id_zona = ?";

try {
    $zona = obtenerZona($conn, $id);
    if (!$zona) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($zona['activo'] == 0) {
        ejecutar($conn, "UPDATE zonas SET activo = 1 WHERE id_zona = ?", array($id));
        redirigir("$pagina?ok=estado");
    }

    if (consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE fecha_fin IS NULL AND id_modulo IN ($modulosDeLaZona)", array($id))) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }
    if (consultarUno($conn, "SELECT id_reserva FROM reservas WHERE fecha_fin > NOW() AND id_modulo IN ($modulosDeLaZona)", array($id))) {
        redirigir("$pagina?error=reservas_pendientes");
    }

    // Varias escrituras: transacción (o se hacen todas o ninguna)
    $conn->beginTransaction();
    ejecutar($conn, "UPDATE modulos SET activo = 0 WHERE id_sala IN (SELECT id_sala FROM salas WHERE id_zona = ?)", array($id));
    ejecutar($conn, "UPDATE salas SET activo = 0 WHERE id_zona = ?", array($id));
    ejecutar($conn, "UPDATE zonas SET activo = 0 WHERE id_zona = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
