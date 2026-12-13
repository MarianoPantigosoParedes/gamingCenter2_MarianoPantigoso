<?php
// LIBERAR UN MÓDULO: cierra la ocupación con la fecha de salida.
// Solo puede hacerlo el gamemaster que ocupó el módulo.
include_once('../includes/sesion.php');
comprobarRol(array('gamemaster'));
include_once('../includes/funciones.php');
$pagina = '../vistas/panel_salas.php';

$idOcupacion = filter_input(INPUT_POST, 'id_ocupacion', FILTER_VALIDATE_INT);
if (!$idOcupacion) {
    redirigir("$pagina?error=no_encontrado");
}

try {
    $ocupacion = consultarUno($conn,
        "SELECT id_gamemaster FROM ocupaciones WHERE id_ocupacion = ? AND fecha_fin IS NULL", array($idOcupacion));
    if (!$ocupacion) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($ocupacion['id_gamemaster'] != $_SESSION['id_usuario']) {
        redirigir("$pagina?error=no_responsable");
    }

    ejecutar($conn, "UPDATE ocupaciones SET fecha_fin = NOW() WHERE id_ocupacion = ?", array($idOcupacion));
    redirigir("$pagina?ok=liberado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
