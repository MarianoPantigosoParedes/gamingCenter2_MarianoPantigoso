<?php
// GUARDAR ZONA (solo admin): crea si id = 0, edita si id > 0
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_zonas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');

if (!is_int($id) || $id < 0 || textoIncorrecto($nombre, 50)) {
    redirigir("$pagina?error=datos");
}

try {
    // No puede haber otra zona con el mismo nombre
    if (consultarUno($conn, "SELECT id_zona FROM zonas WHERE nombre = ? AND id_zona <> ?", array($nombre, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        ejecutar($conn, "INSERT INTO zonas (nombre) VALUES (?)", array($nombre));
    } else {
        if (!obtenerZona($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        ejecutar($conn, "UPDATE zonas SET nombre = ? WHERE id_zona = ?", array($nombre, $id));
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
