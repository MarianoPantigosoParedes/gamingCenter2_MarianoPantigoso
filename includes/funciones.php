<?php
// Funciones compartidas por varias páginas: consultas a la BBDD y validaciones.
// Al incluir este archivo también queda creada la conexión $conn.
include_once('../bd/conexion.php');

// ---------- Atajos para las sentencias preparadas ----------

// SELECT que devuelve todas las filas (array de arrays asociativos)
function consultarTodos($conn, $sql, $parametros = array()) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// SELECT que devuelve una sola fila (o false si no hay ninguna)
function consultarUno($conn, $sql, $parametros = array()) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// INSERT, UPDATE o DELETE
function ejecutar($conn, $sql, $parametros = array()) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
}

// ---------- Validación ----------

// Texto obligatorio: devuelve true si está vacío o supera el máximo de caracteres
function textoIncorrecto($texto, $maximo) {
    return empty($texto) || strlen($texto) > $maximo;
}

// ---------- Listados ----------

function obtenerZonas($conn) {
    return consultarTodos($conn, "SELECT id_zona, nombre, activo FROM zonas ORDER BY activo DESC, nombre");
}

function obtenerSalas($conn) {
    return consultarTodos($conn,
        "SELECT salas.id_sala, salas.nombre, salas.id_zona, salas.imagen, salas.activo, zonas.nombre AS zona
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         ORDER BY salas.activo DESC, zonas.nombre, salas.nombre");
}

// Salas que se pueden usar: activas y dentro de una zona activa
function obtenerSalasActivas($conn) {
    return consultarTodos($conn,
        "SELECT salas.id_sala, salas.nombre, salas.id_zona, salas.imagen, zonas.nombre AS zona
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         WHERE salas.activo = 1 AND zonas.activo = 1
         ORDER BY zonas.nombre, salas.nombre");
}

// Las plazas de un módulo son los puestos de juego que tiene asignados ahora mismo.
// Esta subconsulta los cuenta. La guardamos en una constante para reutilizarla en varias consultas.
define("SQL_PLAZAS", "(SELECT COUNT(*) FROM puestos_juego WHERE puestos_juego.id_modulo = modulos.id_modulo)");

function obtenerModulos($conn) {
    return consultarTodos($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.id_sala, modulos.id_tipo_modulo, modulos.activo,
                salas.nombre AS sala, salas.id_zona, zonas.nombre AS zona, tipos_modulo.nombre AS tipo,
                " . SQL_PLAZAS . " AS capacidad
         FROM modulos
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
         ORDER BY modulos.activo DESC, zonas.nombre, salas.nombre, modulos.codigo");
}

// Módulos que se pueden usar: el módulo, su sala, su zona y su tipo están activos
function obtenerModulosActivos($conn) {
    return consultarTodos($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.id_sala, salas.nombre AS sala, salas.id_zona,
                tipos_modulo.nombre AS tipo, " . SQL_PLAZAS . " AS capacidad
         FROM modulos
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
         WHERE modulos.activo = 1 AND salas.activo = 1 AND zonas.activo = 1 AND tipos_modulo.activo = 1
         ORDER BY zonas.nombre, salas.nombre, modulos.codigo");
}

// Ocupaciones abiertas (fecha_fin NULL = el módulo sigue ocupado)
function obtenerOcupacionesAbiertas($conn) {
    return consultarTodos($conn,
        "SELECT ocupaciones.id_ocupacion, ocupaciones.id_modulo, ocupaciones.id_gamemaster,
                ocupaciones.num_jugadores, ocupaciones.fecha_inicio,
                modulos.codigo, salas.nombre AS sala, zonas.nombre AS zona,
                usuarios.nombre, usuarios.apellido
         FROM ocupaciones
         INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN usuarios ON usuarios.id_usuario = ocupaciones.id_gamemaster
         WHERE ocupaciones.fecha_fin IS NULL
         ORDER BY ocupaciones.fecha_inicio");
}

// Reservas en curso o que empiezan en las próximas 24 horas (para el estado de los módulos).
// en_curso vale 1 si la reserva ya ha empezado: entonces el módulo se muestra como ocupado.
function obtenerReservasProximas($conn) {
    return consultarTodos($conn,
        "SELECT reservas.id_reserva, reservas.id_modulo, reservas.num_jugadores,
                reservas.fecha_inicio, reservas.fecha_fin, (reservas.fecha_inicio <= NOW()) AS en_curso,
                modulos.codigo, salas.nombre AS sala, zonas.nombre AS zona,
                usuarios.nombre, usuarios.apellido
         FROM reservas
         INNER JOIN modulos ON modulos.id_modulo = reservas.id_modulo
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN usuarios ON usuarios.id_usuario = reservas.id_gamemaster
         WHERE reservas.fecha_fin > NOW() AND reservas.fecha_inicio < NOW() + INTERVAL 1 DAY
         ORDER BY reservas.fecha_inicio");
}

// ---------- Un registro concreto (false si no existe) ----------

function obtenerZona($conn, $idZona) {
    return consultarUno($conn, "SELECT id_zona, activo FROM zonas WHERE id_zona = ?", array($idZona));
}

// La sala con el estado de su zona
function obtenerSala($conn, $idSala) {
    return consultarUno($conn,
        "SELECT salas.id_sala, salas.imagen, salas.activo, zonas.activo AS zona_activa
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         WHERE salas.id_sala = ?", array($idSala));
}

function obtenerTipoModulo($conn, $idTipo) {
    return consultarUno($conn, "SELECT id_tipo_modulo, activo FROM tipos_modulo WHERE id_tipo_modulo = ?", array($idTipo));
}

// El módulo con el estado de su sala, su zona y su tipo, y sus plazas (puestos asignados)
function obtenerModulo($conn, $idModulo) {
    return consultarUno($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.activo,
                salas.activo AS sala_activa, zonas.activo AS zona_activa,
                tipos_modulo.activo AS tipo_activo, " . SQL_PLAZAS . " AS capacidad
         FROM modulos
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
         WHERE modulos.id_modulo = ?", array($idModulo));
}

// true si el módulo se puede usar (él, su sala, su zona y su tipo están activos)
function moduloDisponible($modulo) {
    return $modulo && $modulo['activo'] == 1 && $modulo['sala_activa'] == 1
        && $modulo['zona_activa'] == 1 && $modulo['tipo_activo'] == 1;
}

function obtenerUsuario($conn, $idUsuario) {
    return consultarUno($conn, "SELECT id_usuario FROM usuarios WHERE id_usuario = ?", array($idUsuario));
}

// Un módulo está ocupado si tiene una ocupación abierta o una reserva en curso
function moduloEstaOcupado($conn, $idModulo) {
    $ocupacion = consultarUno($conn,
        "SELECT id_ocupacion FROM ocupaciones WHERE id_modulo = ? AND fecha_fin IS NULL", array($idModulo));
    $reserva = consultarUno($conn,
        "SELECT id_reserva FROM reservas WHERE id_modulo = ? AND fecha_inicio <= NOW() AND fecha_fin > NOW()", array($idModulo));
    return $ocupacion || $reserva;
}

// Antes de quitar un puesto de un módulo (al devolverlo al almacén o al marcarlo averiado)
// comprobamos que se puede. Devuelve el código de error, o "" si se puede quitar.
function errorAlQuitarPuesto($conn, $idModulo) {
    // No se quita un puesto mientras hay gente jugando en el módulo
    if (moduloEstaOcupado($conn, $idModulo)) {
        return "modulo_ocupado";
    }
    // Ni si el módulo tiene una reserva pendiente con más jugadores que las plazas que le quedarían
    $modulo = obtenerModulo($conn, $idModulo);
    $plazasQueQuedan = $modulo["capacidad"] - 1;
    if (consultarUno($conn, "SELECT id_reserva FROM reservas WHERE id_modulo = ? AND fecha_fin > NOW() AND num_jugadores > ?",
                     array($idModulo, $plazasQueQuedan))) {
        return "plazas_reservadas";
    }
    return "";
}

// ---------- Lógica compartida ----------

// Organiza los datos en un array zonas -> salas -> módulos y calcula el estado de cada módulo:
// - ocupados:   tiene una ocupación abierta o una reserva que ya ha empezado
// - reservados: tiene una reserva que empieza en las próximas 24 horas
// - libres:     el resto
// Lo usan el panel del gamemaster y el resumen del admin.
function agruparPorZonas($salas, $modulos, $ocupacionesAbiertas, $reservasProximas) {
    // Indexamos por id de módulo para saber su ocupación o su reserva con un simple isset()
    $ocupacionPorModulo = array();
    foreach ($ocupacionesAbiertas as $ocupacion) {
        $ocupacionPorModulo[$ocupacion['id_modulo']] = $ocupacion;
    }
    // Las reservas vienen ordenadas por fecha: nos quedamos con la primera de cada módulo
    $reservaPorModulo = array();
    foreach ($reservasProximas as $reserva) {
        if (!isset($reservaPorModulo[$reserva['id_modulo']])) {
            $reservaPorModulo[$reserva['id_modulo']] = $reserva;
        }
    }

    // Cada zona y cada sala empiezan con los contadores a cero
    $zonas = array();
    foreach ($salas as $sala) {
        $idZona = $sala['id_zona'];
        if (!isset($zonas[$idZona])) {
            $zonas[$idZona] = array('nombre' => $sala['zona'], 'salas' => array(), 'modulos' => 0,
                                    'libres' => 0, 'ocupados' => 0, 'reservados' => 0, 'capacidad' => 0);
        }
        $zonas[$idZona]['salas'][$sala['id_sala']] = array('nombre' => $sala['nombre'], 'imagen' => $sala['imagen'],
                                                           'modulos' => array(), 'libres' => 0, 'ocupados' => 0,
                                                           'reservados' => 0, 'capacidad' => 0);
    }

    // Metemos cada módulo en su sala, calculamos su estado y sumamos los contadores
    foreach ($modulos as $modulo) {
        $idZona = $modulo['id_zona'];
        $idSala = $modulo['id_sala'];
        $modulo['ocupacion'] = $ocupacionPorModulo[$modulo['id_modulo']] ?? null;
        $modulo['reserva'] = $reservaPorModulo[$modulo['id_modulo']] ?? null;

        if ($modulo['ocupacion'] != null || ($modulo['reserva'] != null && $modulo['reserva']['en_curso'] == 1)) {
            $modulo['estado'] = 'ocupados';
        } elseif ($modulo['reserva'] != null) {
            $modulo['estado'] = 'reservados';
        } else {
            $modulo['estado'] = 'libres';
        }
        $zonas[$idZona]['salas'][$idSala][$modulo['estado']]++;
        $zonas[$idZona][$modulo['estado']]++;

        $zonas[$idZona]['salas'][$idSala]['modulos'][] = $modulo;
        $zonas[$idZona]['salas'][$idSala]['capacidad'] += $modulo['capacidad'];
        $zonas[$idZona]['capacidad'] += $modulo['capacidad'];
        $zonas[$idZona]['modulos']++;
    }
    return $zonas;
}

// Suma los contadores de todas las zonas (para las tarjetas de resumen)
function sumarTotales($zonas) {
    $totales = array('modulos' => 0, 'libres' => 0, 'ocupados' => 0, 'reservados' => 0);
    foreach ($zonas as $zona) {
        $totales['modulos'] += $zona['modulos'];
        $totales['libres'] += $zona['libres'];
        $totales['ocupados'] += $zona['ocupados'];
        $totales['reservados'] += $zona['reservados'];
    }
    return $totales;
}
?>
