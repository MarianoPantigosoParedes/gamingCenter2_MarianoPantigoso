<?php
// ELIMINAR SALA DEFINITIVAMENTE (solo admin y solo si está archivada)
// Borrado manual de hijos a padre, en una transacción. Los puestos vuelven al almacén.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_salas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

$modulosDeLaSala = "SELECT id_modulo FROM modulos WHERE id_sala = ?";

try {
    $sala = obtenerSala($conn, $id);
    if (!$sala) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($sala['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM reservas WHERE id_modulo IN ($modulosDeLaSala)", array($id));
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_modulo IN ($modulosDeLaSala)", array($id));
    ejecutar($conn, "UPDATE puestos_juego SET id_modulo = NULL WHERE id_modulo IN ($modulosDeLaSala)", array($id));
    ejecutar($conn, "DELETE FROM modulos WHERE id_sala = ?", array($id));
    ejecutar($conn, "DELETE FROM salas WHERE id_sala = ?", array($id));
    $conn->commit();

    // Borramos del disco la imagen de la sala
    if ($sala['imagen'] != null && file_exists('../img/salas/' . $sala['imagen'])) {
        unlink('../img/salas/' . $sala['imagen']);
    }
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
