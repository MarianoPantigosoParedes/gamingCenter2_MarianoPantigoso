<?php
// GUARDAR SALA: crea si id = 0, edita si id > 0
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_salas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idZona = filter_input(INPUT_POST, 'id_zona', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');

if (!is_int($id) || $id < 0 || !$idZona || textoIncorrecto($nombre, 50)) {
    redirigir("$pagina?error=datos");
}

try {
    // La zona elegida tiene que existir y estar activa
    $zona = obtenerZona($conn, $idZona);
    if (!$zona || $zona['activo'] == 0) {
        redirigir("$pagina?error=padre_archivado");
    }
    if (consultarUno($conn, "SELECT id_sala FROM salas WHERE nombre = ? AND id_sala <> ?", array($nombre, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        ejecutar($conn, "INSERT INTO salas (nombre, id_zona) VALUES (?, ?)", array($nombre, $idZona));
    } else {
        if (!obtenerSala($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        ejecutar($conn, "UPDATE salas SET nombre = ?, id_zona = ? WHERE id_sala = ?", array($nombre, $idZona, $id));
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
