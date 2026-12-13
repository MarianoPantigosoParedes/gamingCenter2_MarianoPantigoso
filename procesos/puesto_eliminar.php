<?php
// ELIMINAR PUESTO (solo admin): baja definitiva del inventario.
// Solo se pueden borrar los puestos que no están en ningún módulo.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_puestos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $puesto = consultarUno($conn, "SELECT id_puesto, id_modulo FROM puestos_juego WHERE id_puesto = ?", array($id));
    if (!$puesto) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($puesto['id_modulo'] != null) {
        redirigir("$pagina?error=puesto_en_modulo");
    }

    ejecutar($conn, "DELETE FROM puestos_juego WHERE id_puesto = ?", array($id));
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
