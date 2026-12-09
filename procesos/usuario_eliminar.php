<?php
// ELIMINAR USUARIO GAMEMASTER DEFINITIVAMENTE (solo admin y solo cuentas desactivadas)
// Borrado manual en una transacción: ocupaciones del usuario -> usuario
include_once('../includes/sesion.php');
comprobarRol('admin');
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_usuarios.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $usuario = obtenerGamemaster($conn, $id);
    if (!$usuario) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($usuario['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_gamemaster = ?", array($id));
    ejecutar($conn, "DELETE FROM gamemasters WHERE id_gamemaster = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
