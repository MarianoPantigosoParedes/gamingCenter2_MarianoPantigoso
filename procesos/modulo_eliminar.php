<?php
// ELIMINAR MÓDULO DEFINITIVAMENTE (solo admin y solo si está archivado)
// Borrado manual en una transacción: reservas -> ocupaciones -> módulo.
// Sus puestos de juego no se borran: vuelven al almacén (id_modulo = NULL).
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_modulos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $modulo = obtenerModulo($conn, $id);
    if (!$modulo) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($modulo['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM reservas WHERE id_modulo = ?", array($id));
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_modulo = ?", array($id));
    ejecutar($conn, "UPDATE puestos_juego SET id_modulo = NULL WHERE id_modulo = ?", array($id));
    ejecutar($conn, "DELETE FROM modulos WHERE id_modulo = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
