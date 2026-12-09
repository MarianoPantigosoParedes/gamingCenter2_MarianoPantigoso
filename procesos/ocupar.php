<?php
// OCUPAR UN MÓDULO: guarda una ocupación nueva (fecha_fin = NULL) a nombre del gamemaster
include_once('../includes/sesion.php');
comprobarRol('gamemaster');
include_once('../includes/funciones.php');
$pagina = '../vistas/panel_salas.php';

$idModulo = filter_input(INPUT_POST, 'id_modulo', FILTER_VALIDATE_INT);
$numJugadores = filter_input(INPUT_POST, 'num_jugadores', FILTER_VALIDATE_INT);
if (!$idModulo || !$numJugadores) {
    redirigir("$pagina?error=capacidad");
}

try {
    // El módulo, su sala, su zona y su tipo tienen que estar activos
    $modulo = obtenerModulo($conn, $idModulo);
    if (!$modulo || $modulo['activo'] == 0 || $modulo['sala_activa'] == 0
        || $modulo['zona_activa'] == 0 || $modulo['tipo_activo'] == 0) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($numJugadores < 1 || $numJugadores > $modulo['capacidad']) {
        redirigir("$pagina?error=capacidad");
    }
    if (moduloEstaOcupado($conn, $idModulo)) {
        redirigir("$pagina?error=modulo_ocupado");
    }

    ejecutar($conn,
        "INSERT INTO ocupaciones (id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin)
         VALUES (?, ?, ?, NOW(), NULL)",
        array($idModulo, $_SESSION['id_usuario'], $numJugadores));
    redirigir("$pagina?ok=ocupado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
