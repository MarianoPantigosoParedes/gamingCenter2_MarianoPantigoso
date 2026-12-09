<?php
// DESACTIVAR / REACTIVAR USUARIO GAMEMASTER (solo admin)
// Una cuenta desactivada no puede hacer login. No se desactiva si tiene módulos sin liberar.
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
        if (consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE id_gamemaster = ? AND fecha_fin IS NULL", array($id))) {
            redirigir("$pagina?error=ocupaciones_abiertas");
        }
        $nuevoEstado = 0;
    } else {
        $nuevoEstado = 1;
    }

    ejecutar($conn, "UPDATE gamemasters SET activo = ? WHERE id_gamemaster = ?", array($nuevoEstado, $id));
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
