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
        "SELECT salas.id_sala, salas.nombre, salas.id_zona, salas.activo, zonas.nombre AS zona
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         ORDER BY salas.activo DESC, zonas.nombre, salas.nombre");
}

// Salas que se pueden usar: activas y dentro de una zona activa
function obtenerSalasActivas($conn) {
    return consultarTodos($conn,
        "SELECT salas.id_sala, salas.nombre, salas.id_zona, zonas.nombre AS zona
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         WHERE salas.activo = 1 AND zonas.activo = 1
         ORDER BY zonas.nombre, salas.nombre");
}

function obtenerModulos($conn) {
    return consultarTodos($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.id_sala, modulos.id_tipo_modulo, modulos.activo,
                salas.nombre AS sala, salas.id_zona, zonas.nombre AS zona, tipos_modulo.nombre AS tipo
         FROM modulos
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
         ORDER BY modulos.activo DESC, zonas.nombre, salas.nombre, modulos.codigo");
}

// Módulos que se pueden usar: el módulo, su sala, su zona y su tipo están activos
function obtenerModulosActivos($conn) {
    return consultarTodos($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.id_sala, salas.id_zona,
                tipos_modulo.nombre AS tipo, tipos_modulo.capacidad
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
                gamemasters.nombre, gamemasters.apellido
         FROM ocupaciones
         INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN gamemasters ON gamemasters.id_gamemaster = ocupaciones.id_gamemaster
         WHERE ocupaciones.fecha_fin IS NULL
         ORDER BY ocupaciones.fecha_inicio");
}

// ---------- Un registro concreto (false si no existe) ----------

function obtenerZona($conn, $idZona) {
    return consultarUno($conn, "SELECT id_zona, activo FROM zonas WHERE id_zona = ?", array($idZona));
}

// La sala con el estado de su zona
function obtenerSala($conn, $idSala) {
    return consultarUno($conn,
        "SELECT salas.id_sala, salas.activo, zonas.activo AS zona_activa
         FROM salas
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         WHERE salas.id_sala = ?", array($idSala));
}

function obtenerTipoModulo($conn, $idTipo) {
    return consultarUno($conn, "SELECT id_tipo_modulo, capacidad, activo FROM tipos_modulo WHERE id_tipo_modulo = ?", array($idTipo));
}

// El módulo con el estado de su sala, su zona y su tipo
function obtenerModulo($conn, $idModulo) {
    return consultarUno($conn,
        "SELECT modulos.id_modulo, modulos.codigo, modulos.id_tipo_modulo, modulos.activo,
                salas.activo AS sala_activa, zonas.activo AS zona_activa,
                tipos_modulo.activo AS tipo_activo, tipos_modulo.capacidad
         FROM modulos
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         INNER JOIN zonas ON zonas.id_zona = salas.id_zona
         INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
         WHERE modulos.id_modulo = ?", array($idModulo));
}

// Solo cuentas con rol gamemaster (el admin no se puede editar desde la aplicación)
function obtenerGamemaster($conn, $idUsuario) {
    return consultarUno($conn,
        "SELECT gamemasters.id_gamemaster, gamemasters.activo
         FROM gamemasters
         INNER JOIN roles ON roles.id_rol = gamemasters.id_rol
         WHERE gamemasters.id_gamemaster = ? AND roles.nombre = 'gamemaster'", array($idUsuario));
}

function moduloEstaOcupado($conn, $idModulo) {
    return consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE id_modulo = ? AND fecha_fin IS NULL", array($idModulo)) != false;
}

// ---------- Lógica compartida ----------

// Organiza los datos en un array zonas -> salas -> módulos y cuenta en cada zona y sala
// los módulos libres, los ocupados y la capacidad. Lo usan el panel y el resumen del admin.
function agruparPorZonas($salas, $modulos, $ocupacionesAbiertas) {
    // Ocupaciones indexadas por id de módulo: así sabemos si un módulo está ocupado con isset()
    $ocupacionPorModulo = array();
    foreach ($ocupacionesAbiertas as $ocupacion) {
        $ocupacionPorModulo[$ocupacion['id_modulo']] = $ocupacion;
    }

    // Cada zona y cada sala empiezan con los contadores a cero
    $zonas = array();
    foreach ($salas as $sala) {
        $idZona = $sala['id_zona'];
        if (!isset($zonas[$idZona])) {
            $zonas[$idZona] = array('nombre' => $sala['zona'], 'salas' => array(),
                                    'modulos' => 0, 'libres' => 0, 'ocupados' => 0, 'capacidad' => 0);
        }
        $zonas[$idZona]['salas'][$sala['id_sala']] = array('nombre' => $sala['nombre'], 'modulos' => array(),
                                                           'libres' => 0, 'ocupados' => 0, 'capacidad' => 0);
    }

    // Metemos cada módulo en su sala y sumamos los contadores
    foreach ($modulos as $modulo) {
        $idZona = $modulo['id_zona'];
        $idSala = $modulo['id_sala'];

        if (isset($ocupacionPorModulo[$modulo['id_modulo']])) {
            $modulo['ocupacion'] = $ocupacionPorModulo[$modulo['id_modulo']];
            $estado = 'ocupados';
        } else {
            $modulo['ocupacion'] = null;
            $estado = 'libres';
        }
        $zonas[$idZona]['salas'][$idSala][$estado]++;
        $zonas[$idZona][$estado]++;

        $zonas[$idZona]['salas'][$idSala]['modulos'][] = $modulo;
        $zonas[$idZona]['salas'][$idSala]['capacidad'] += $modulo['capacidad'];
        $zonas[$idZona]['capacidad'] += $modulo['capacidad'];
        $zonas[$idZona]['modulos']++;
    }
    return $zonas;
}

// Vuelve a crear los puestos de juego de un módulo: tantos como su capacidad
// (códigos S1-T2A-P1, S1-T2A-P2...). Se llama siempre dentro de una transacción.
function regenerarPuestos($conn, $idModulo, $codigoModulo, $capacidad) {
    ejecutar($conn, "DELETE FROM puestos_juego WHERE id_modulo = ?", array($idModulo));

    $stmt = $conn->prepare("INSERT INTO puestos_juego (codigo, id_modulo) VALUES (?, ?)");
    for ($i = 1; $i <= $capacidad; $i++) {
        $stmt->execute(array($codigoModulo . '-P' . $i, $idModulo));
    }
}
?>
