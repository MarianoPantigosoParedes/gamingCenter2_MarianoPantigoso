<?php
// ELIMINAR USUARIO (solo admin). Es un borrado real: los usuarios no se deshabilitan.
// Borrado manual en una transacción: reservas -> ocupaciones -> usuario
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_usuarios.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}
// El admin no puede borrarse a sí mismo (se quedaría sin poder entrar)
if ($id == $_SESSION['id_usuario']) {
    redirigir("$pagina?error=propio_usuario");
}

try {
    if (!obtenerUsuario($conn, $id)) {
        redirigir("$pagina?error=no_encontrado");
    }
    // Si tiene un módulo ocupado sin liberar, primero hay que liberarlo
    if (consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE id_gamemaster = ? AND fecha_fin IS NULL", array($id))) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM reservas WHERE id_gamemaster = ?", array($id));
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_gamemaster = ?", array($id));
    ejecutar($conn, "DELETE FROM usuarios WHERE id_usuario = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
