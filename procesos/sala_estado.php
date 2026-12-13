<?php
// ARCHIVAR / RESTAURAR SALA (solo admin)
// - Archivar: la sala y sus módulos pasan a activo = 0 (si no hay módulos ocupados ni reservas pendientes).
// - Restaurar: solo la sala, y solo si su zona está activa.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_salas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $sala = obtenerSala($conn, $id);
    if (!$sala) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($sala['activo'] == 0) {
        if ($sala['zona_activa'] == 0) {
            redirigir("$pagina?error=padre_archivado");
        }
        ejecutar($conn, "UPDATE salas SET activo = 1 WHERE id_sala = ?", array($id));
        redirigir("$pagina?ok=estado");
    }

    $modulosDeLaSala = "SELECT id_modulo FROM modulos WHERE id_sala = ?";
    if (consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE fecha_fin IS NULL AND id_modulo IN ($modulosDeLaSala)", array($id))) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }
    if (consultarUno($conn, "SELECT id_reserva FROM reservas WHERE fecha_fin > NOW() AND id_modulo IN ($modulosDeLaSala)", array($id))) {
        redirigir("$pagina?error=reservas_pendientes");
    }

    $conn->beginTransaction();
    ejecutar($conn, "UPDATE modulos SET activo = 0 WHERE id_sala = ?", array($id));
    ejecutar($conn, "UPDATE salas SET activo = 0 WHERE id_sala = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
