<?php
// ELIMINAR TIPO DE MÓDULO DEFINITIVAMENTE (solo admin)
// Solo si está archivado y ningún módulo lo usa (así no se pierde historial).
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_tipos_modulo.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $tipo = obtenerTipoModulo($conn, $id);
    if (!$tipo) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($tipo['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }
    if (consultarUno($conn, "SELECT id_modulo FROM modulos WHERE id_tipo_modulo = ?", array($id))) {
        redirigir("$pagina?error=tiene_modulos");
    }

    ejecutar($conn, "DELETE FROM tipos_modulo WHERE id_tipo_modulo = ?", array($id));
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
