<?php
// GUARDAR RESERVA (gamemaster). Antes de guardarla se comprueba que es viable:
// 1. Datos con formato correcto y franja dentro del horario (de 10:00 a 23:00, horas enteras).
// 2. Empieza más tarde que ahora y termina después de empezar.
// 3. El módulo se puede usar (él, su sala, su zona y su tipo están activos).
// 4. Los jugadores caben en el módulo (entre 1 y sus puestos).
// 5. No se solapa con otra reserva del mismo módulo.
include_once('../includes/sesion.php');
comprobarRol(array('gamemaster'));
include_once('../includes/funciones.php');
$pagina = '../vistas/reservas.php';

$idModulo = filter_input(INPUT_POST, 'id_modulo', FILTER_VALIDATE_INT);
$numJugadores = filter_input(INPUT_POST, 'num_jugadores', FILTER_VALIDATE_INT);
$fecha = $_POST['fecha'] ?? '';
$horaInicio = $_POST['hora_inicio'] ?? '';
$horaFin = $_POST['hora_fin'] ?? '';

// 1. Formatos: fecha AAAA-MM-DD y horas HH:00
if (!$idModulo || !$numJugadores || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $fecha)
    || !preg_match("/^\d{2}:00$/", $horaInicio) || !preg_match("/^\d{2}:00$/", $horaFin)) {
    redirigir("$pagina?error=datos");
}
// checkdate(mes, día, año) comprueba que el día existe (por ejemplo, que no sea 31 de febrero)
$partes = explode('-', $fecha);
if (!checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0])) {
    redirigir("$pagina?error=datos");
}
// (int)"18:00" se queda con el número de delante: 18
if ((int)$horaInicio < 10 || (int)$horaFin > 23) {
    redirigir("$pagina?error=datos");
}

// 2. Juntamos día y hora en el formato DATETIME de MySQL
$fechaInicio = "$fecha $horaInicio:00";
$fechaFin = "$fecha $horaFin:00";
if (strtotime($fechaInicio) <= time() || $fechaFin <= $fechaInicio) {
    redirigir("$pagina?error=reserva_pasada");
}

try {
    // 3. El módulo tiene que existir y estar disponible
    $modulo = obtenerModulo($conn, $idModulo);
    if (!moduloDisponible($modulo)) {
        redirigir("$pagina?error=padre_archivado");
    }
    // 4. Los jugadores tienen que caber en los puestos del módulo
    if ($numJugadores < 1 || $numJugadores > $modulo['capacidad']) {
        redirigir("$pagina?error=capacidad");
    }
    // 5. Dos franjas se solapan si una empieza antes de que acabe la otra y acaba después de que empiece la otra
    $solapada = consultarUno($conn,
        "SELECT id_reserva FROM reservas WHERE id_modulo = ? AND fecha_inicio < ? AND fecha_fin > ?",
        array($idModulo, $fechaFin, $fechaInicio));
    if ($solapada) {
        redirigir("$pagina?error=reserva_solapada");
    }

    ejecutar($conn,
        "INSERT INTO reservas (id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?, ?)",
        array($idModulo, $_SESSION['id_usuario'], $numJugadores, $fechaInicio, $fechaFin));
    redirigir("$pagina?ok=reservado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
