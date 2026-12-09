<?php
// GUARDAR TIPO DE MÓDULO: crea si id = 0, edita si id > 0.
// Si al editar cambia la capacidad, se regeneran los puestos de todos sus módulos.
include_once('../includes/sesion.php');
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
        redirigir("$pagina?ok=guardado");
    }

    $tipo = obtenerTipoModulo($conn, $id);
    if (!$tipo) {
        redirigir("$pagina?error=no_encontrado");
    }

    // No se puede bajar la capacidad por debajo de un grupo que está jugando ahora
    $superaCapacidad = consultarUno($conn,
        "SELECT ocupaciones.id_ocupacion FROM ocupaciones
         INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
         WHERE modulos.id_tipo_modulo = ? AND ocupaciones.fecha_fin IS NULL AND ocupaciones.num_jugadores > ?",
        array($id, $capacidad));
    if ($superaCapacidad) {
        redirigir("$pagina?error=capacidad_ocupacion");
    }

    $conn->beginTransaction();
    ejecutar($conn, "UPDATE tipos_modulo SET nombre = ?, capacidad = ? WHERE id_tipo_modulo = ?", array($nombre, $capacidad, $id));
    if ($capacidad != $tipo['capacidad']) {
        $modulos = consultarTodos($conn, "SELECT id_modulo, codigo FROM modulos WHERE id_tipo_modulo = ?", array($id));
        foreach ($modulos as $modulo) {
            regenerarPuestos($conn, $modulo['id_modulo'], $modulo['codigo'], $capacidad);
        }
    }
    $conn->commit();
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
