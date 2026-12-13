<?php
// GUARDAR TIPO DE MÓDULO (solo admin): crea si id = 0, edita si id > 0.
// Las plazas del tipo ya solo son orientativas, así que cambiarlas no toca los puestos de juego.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_tipos_modulo.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');
$capacidad = filter_input(INPUT_POST, 'capacidad', FILTER_VALIDATE_INT);

if (!is_int($id) || $id < 0 || !$capacidad || $capacidad < 1 || $capacidad > 20 || textoIncorrecto($nombre, 40)) {
    redirigir("$pagina?error=datos");
}

try {
    if (consultarUno($conn, "SELECT id_tipo_modulo FROM tipos_modulo WHERE nombre = ? AND id_tipo_modulo <> ?", array($nombre, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        ejecutar($conn, "INSERT INTO tipos_modulo (nombre, capacidad) VALUES (?, ?)", array($nombre, $capacidad));
    } else {
        if (!obtenerTipoModulo($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        ejecutar($conn, "UPDATE tipos_modulo SET nombre = ?, capacidad = ? WHERE id_tipo_modulo = ?", array($nombre, $capacidad, $id));
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
