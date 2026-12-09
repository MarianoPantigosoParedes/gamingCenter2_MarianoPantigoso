<?php
// ELIMINAR SALA DEFINITIVAMENTE (solo si está archivada)
// Borrado manual de hijos a padre, en una transacción: ocupaciones -> puestos_juego -> modulos -> sala
include_once('../includes/sesion.php');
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
    if ($sala['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_modulo IN (SELECT id_modulo FROM modulos WHERE id_sala = ?)", array($id));
    ejecutar($conn, "DELETE FROM puestos_juego WHERE id_modulo IN (SELECT id_modulo FROM modulos WHERE id_sala = ?)", array($id));
    ejecutar($conn, "DELETE FROM modulos WHERE id_sala = ?", array($id));
    ejecutar($conn, "DELETE FROM salas WHERE id_sala = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
