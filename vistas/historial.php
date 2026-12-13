<?php
// Historial de uso de los módulos: ocupaciones + reservas que ya han empezado.
// Filtros combinables: tipo de registro, zona, sala, módulo, gamemaster y fechas.
include_once('../includes/sesion.php');
comprobarRol(array('admin', 'gerente', 'gamemaster'));
include_once('../includes/funciones.php');

// Filtros por GET: filter_input devuelve false si no es un número entero (por ejemplo "")
$filtroTipo = $_GET['tipo'] ?? '';
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$filtroModulo = filter_input(INPUT_GET, 'modulo', FILTER_VALIDATE_INT);
$filtroGamemaster = filter_input(INPUT_GET, 'gamemaster', FILTER_VALIDATE_INT);
$desde = trim($_GET['desde'] ?? '');
$hasta = trim($_GET['hasta'] ?? '');

// Fechas con formato AAAA-MM-DD (el de <input type="date">) y "desde" no posterior a "hasta"
$formatoFecha = "/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/";
$errorFechas = ($desde != '' && !preg_match($formatoFecha, $desde))
            || ($hasta != '' && !preg_match($formatoFecha, $hasta))
            || ($desde != '' && $hasta != '' && $desde > $hasta);
if ($errorFechas) {
    $desde = '';
    $hasta = '';
}

// UNION ALL junta en una sola lista las filas de ocupaciones y las de reservas (las dos tienen las mismas columnas).
// Las reservas futuras no son historial: solo entran las que ya han empezado.
// La unión va entre paréntesis como una tabla más (historial) para poder hacer los JOIN y los filtros una sola vez.
$sql = "SELECT historial.origen, historial.num_jugadores, historial.fecha_inicio, historial.fecha_fin,
               modulos.codigo, salas.nombre AS sala, zonas.nombre AS zona, tipos_modulo.nombre AS tipo,
               usuarios.nombre, usuarios.apellido
        FROM (
            SELECT 'Ocupación' AS origen, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin
            FROM ocupaciones
            UNION ALL
            SELECT 'Reserva' AS origen, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin
            FROM reservas
            WHERE fecha_inicio <= NOW()
        ) AS historial
        INNER JOIN modulos ON modulos.id_modulo = historial.id_modulo
        INNER JOIN salas ON salas.id_sala = modulos.id_sala
        INNER JOIN zonas ON zonas.id_zona = salas.id_zona
        INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
        INNER JOIN usuarios ON usuarios.id_usuario = historial.id_gamemaster
        WHERE 1 = 1";
$parametros = array();
if ($filtroTipo == 'Ocupación' || $filtroTipo == 'Reserva') {
    $sql .= " AND historial.origen = ?";
    $parametros[] = $filtroTipo;
}
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroSala) {
    $sql .= " AND modulos.id_sala = ?";
    $parametros[] = $filtroSala;
}
if ($filtroModulo) {
    $sql .= " AND historial.id_modulo = ?";
    $parametros[] = $filtroModulo;
}
if ($filtroGamemaster) {
    $sql .= " AND historial.id_gamemaster = ?";
    $parametros[] = $filtroGamemaster;
}
if ($desde != '') {
    $sql .= " AND historial.fecha_inicio >= ?";
    $parametros[] = $desde . ' 00:00:00';
}
if ($hasta != '') {
    $sql .= " AND historial.fecha_inicio <= ?";
    $parametros[] = $hasta . ' 23:59:59';
}
$sql .= " ORDER BY historial.fecha_inicio DESC";

try {
    $zonas = obtenerZonas($conn);
    $salas = obtenerSalas($conn);
    $modulos = obtenerModulos($conn);
    $gamemasters = consultarTodos($conn,
        "SELECT usuarios.id_usuario, usuarios.nombre, usuarios.apellido FROM usuarios
         INNER JOIN roles ON roles.id_rol = usuarios.id_rol
         WHERE roles.nombre = 'gamemaster' ORDER BY usuarios.nombre");
    $registros = consultarTodos($conn, $sql, $parametros);
} catch (PDOException $e) {
    die("Error al consultar el historial: " . $e->getMessage());
}

$titulo = 'Historial';
$paginaActual = 'historial.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONSULTA DE ACTIVIDAD</p>
    <h1>Historial de uso</h1>
    <p class="texto-secundario">Ocupaciones y reservas ya empezadas. Combina los filtros para revisar el uso de los recursos.</p>
</header>

<?php
if ($errorFechas) {
    echo "<p class='aviso aviso-error'>Revisa las fechas: el formato no es válido o la fecha inicial es posterior a la final.</p>";
}
?>

<form class="bloque filtros" id="form-historial" action="historial.php" method="GET">
    <div class="campo">
        <label for="filtro-tipo">Registro</label>
        <select id="filtro-tipo" name="tipo">
            <option value="">Ocupaciones y reservas</option>
            <option value="Ocupación" <?php if ($filtroTipo == 'Ocupación') { echo 'selected'; } ?>>Solo ocupaciones</option>
            <option value="Reserva" <?php if ($filtroTipo == 'Reserva') { echo 'selected'; } ?>>Solo reservas</option>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-zona">Zona</label>
        <select id="filtro-zona" name="zona">
            <option value="">Todas las zonas</option>
            <?php
            foreach ($zonas as $zona) {
                echo "<option value='" . $zona['id_zona'] . "'";
                if ($filtroZona == $zona['id_zona']) {
                    echo " selected";
                }
                echo ">" . htmlspecialchars($zona['nombre']) . "</option>";
            }
            ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-sala">Sala</label>
        <select id="filtro-sala" name="sala">
            <option value="">Todas las salas</option>
            <?php
            foreach ($salas as $sala) {
                echo "<option value='" . $sala['id_sala'] . "' data-zona='" . $sala['id_zona'] . "'";
                if ($filtroSala == $sala['id_sala']) {
                    echo " selected";
                }
                echo ">" . htmlspecialchars($sala['nombre']) . "</option>";
            }
            ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-modulo">Módulo</label>
        <select id="filtro-modulo" name="modulo">
            <option value="">Todos los módulos</option>
            <?php
            foreach ($modulos as $modulo) {
                echo "<option value='" . $modulo['id_modulo'] . "' data-zona='" . $modulo['id_zona'] . "' data-sala='" . $modulo['id_sala'] . "'";
                if ($filtroModulo == $modulo['id_modulo']) {
                    echo " selected";
                }
                echo ">" . htmlspecialchars($modulo['sala'] . ' · ' . $modulo['codigo']) . "</option>";
            }
            ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-gamemaster">Gamemaster</label>
        <select id="filtro-gamemaster" name="gamemaster">
            <option value="">Todos</option>
            <?php
            foreach ($gamemasters as $gamemaster) {
                echo "<option value='" . $gamemaster['id_usuario'] . "'";
                if ($filtroGamemaster == $gamemaster['id_usuario']) {
                    echo " selected";
                }
                echo ">" . htmlspecialchars($gamemaster['nombre'] . ' ' . $gamemaster['apellido']) . "</option>";
            }
            ?>
        </select>
    </div>
    <div class="campo">
        <label for="fecha-desde">Desde</label>
        <input type="date" id="fecha-desde" name="desde" value="<?php echo htmlspecialchars($desde); ?>">
    </div>
    <div class="campo">
        <label for="fecha-hasta">Hasta</label>
        <input type="date" id="fecha-hasta" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>">
        <span class="aviso-campo" id="error-fechas"></span>
    </div>
    <button class="boton boton-principal" type="submit">Filtrar</button>
    <a class="boton boton-secundario" href="historial.php">Limpiar filtros</a>
</form>

<p class="texto-secundario"><?php echo count($registros); ?> resultado(s).</p>

<?php if (count($registros) == 0) { ?>
    <p class="bloque">No hay registros para los filtros seleccionados.</p>
<?php } else { ?>
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Registro</th><th>Entrada</th><th>Salida</th><th>Zona</th><th>Sala</th><th>Módulo</th><th>Tipo</th><th>Jugadores</th><th>Gamemaster</th></tr>
            <?php
            foreach ($registros as $registro) {
                // Ocupación sin fecha de salida, o reserva que todavía no ha acabado: sigue en curso
                $salida = $registro['fecha_fin'];
                if ($salida == null || strtotime($salida) > time()) {
                    $salida = 'En curso';
                }
                echo "<tr>";
                echo "<td>" . $registro['origen'] . "</td>";
                echo "<td>" . $registro['fecha_inicio'] . "</td>";
                echo "<td>" . $salida . "</td>";
                echo "<td>" . htmlspecialchars($registro['zona']) . "</td>";
                echo "<td>" . htmlspecialchars($registro['sala']) . "</td>";
                echo "<td>" . htmlspecialchars($registro['codigo']) . "</td>";
                echo "<td>" . htmlspecialchars($registro['tipo']) . "</td>";
                echo "<td>" . $registro['num_jugadores'] . "</td>";
                echo "<td>" . htmlspecialchars($registro['nombre'] . ' ' . $registro['apellido']) . "</td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>
<?php } ?>

<?php include('../includes/pie.php'); ?>
