<?php
// Historial de ocupaciones con filtros por zona, sala, módulo y fechas
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');

// Filtros por GET: filter_input devuelve false si no es un número entero (por ejemplo "")
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$filtroModulo = filter_input(INPUT_GET, 'modulo', FILTER_VALIDATE_INT);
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

// Montamos el WHERE solo con los filtros que llegan. "WHERE 1 = 1" siempre es verdadero
// y permite añadir cada filtro con "AND ..." sin preocuparse de cuál es el primero.
$sql = "SELECT ocupaciones.num_jugadores, ocupaciones.fecha_inicio, ocupaciones.fecha_fin,
               modulos.codigo, salas.nombre AS sala, zonas.nombre AS zona, tipos_modulo.nombre AS tipo,
               gamemasters.nombre, gamemasters.apellido
        FROM ocupaciones
        INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
        INNER JOIN salas ON salas.id_sala = modulos.id_sala
        INNER JOIN zonas ON zonas.id_zona = salas.id_zona
        INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
        INNER JOIN gamemasters ON gamemasters.id_gamemaster = ocupaciones.id_gamemaster
        WHERE 1 = 1";
$parametros = array();
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroSala) {
    $sql .= " AND modulos.id_sala = ?";
    $parametros[] = $filtroSala;
}
if ($filtroModulo) {
    $sql .= " AND ocupaciones.id_modulo = ?";
    $parametros[] = $filtroModulo;
}
if ($desde != '') {
    $sql .= " AND ocupaciones.fecha_inicio >= ?";
    $parametros[] = $desde . ' 00:00:00';
}
if ($hasta != '') {
    $sql .= " AND ocupaciones.fecha_inicio <= ?";
    $parametros[] = $hasta . ' 23:59:59';
}
$sql .= " ORDER BY ocupaciones.fecha_inicio DESC";

try {
    $zonas = obtenerZonas($conn);
    $salas = obtenerSalas($conn);
    $modulos = obtenerModulos($conn);
    $ocupaciones = consultarTodos($conn, $sql, $parametros);
} catch (PDOException $e) {
    die("Error al consultar el historial: " . $e->getMessage());
}

$titulo = 'Historial de ocupaciones';
$paginaActual = 'historial.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONSULTA DE ACTIVIDAD</p>
    <h1>Historial de ocupaciones</h1>
    <p class="texto-secundario">Filtra por zona, sala, módulo y fechas para revisar el uso de los recursos.</p>
</header>

<?php
if ($errorFechas) {
    echo "<p class='aviso aviso-error'>Revisa las fechas: el formato no es válido o la fecha inicial es posterior a la final.</p>";
}
?>

<form class="bloque filtros" id="form-historial" action="historial.php" method="GET">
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

<p class="texto-secundario"><?php echo count($ocupaciones); ?> resultado(s).</p>

<?php if (count($ocupaciones) == 0) { ?>
    <p class="bloque">No hay ocupaciones para los filtros seleccionados.</p>
<?php } else { ?>
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Entrada</th><th>Salida</th><th>Zona</th><th>Sala</th><th>Módulo</th><th>Tipo</th><th>Jugadores</th><th>Gamemaster</th></tr>
            <?php
            foreach ($ocupaciones as $ocupacion) {
                // Sin fecha de salida, la ocupación sigue abierta
                $salida = $ocupacion['fecha_fin'];
                if ($salida == null) {
                    $salida = 'En curso';
                }
                echo "<tr>";
                echo "<td>" . $ocupacion['fecha_inicio'] . "</td>";
                echo "<td>" . $salida . "</td>";
                echo "<td>" . htmlspecialchars($ocupacion['zona']) . "</td>";
                echo "<td>" . htmlspecialchars($ocupacion['sala']) . "</td>";
                echo "<td>" . htmlspecialchars($ocupacion['codigo']) . "</td>";
                echo "<td>" . htmlspecialchars($ocupacion['tipo']) . "</td>";
                echo "<td>" . $ocupacion['num_jugadores'] . "</td>";
                echo "<td>" . htmlspecialchars($ocupacion['nombre'] . ' ' . $ocupacion['apellido']) . "</td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>
<?php } ?>

<?php include('../includes/pie.php'); ?>
