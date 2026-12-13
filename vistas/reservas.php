<?php
// Reservas (gamemaster): reservar un módulo para un día y una franja horaria,
// ver la agenda de reservas pendientes del local y cancelar las propias.
include_once('../includes/sesion.php');
comprobarRol(array('gamemaster'));
include_once('../includes/funciones.php');

// Filtros de la agenda por GET (se pueden combinar)
$filtroFecha = $_GET['fecha'] ?? '';
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$soloMias = isset($_GET['mias']);

// Solo las reservas que todavía no han terminado
$sql = "SELECT reservas.id_reserva, reservas.id_gamemaster, reservas.num_jugadores,
               reservas.fecha_inicio, reservas.fecha_fin, (reservas.fecha_inicio <= NOW()) AS en_curso,
               modulos.codigo, salas.nombre AS sala, zonas.nombre AS zona,
               usuarios.nombre, usuarios.apellido
        FROM reservas
        INNER JOIN modulos ON modulos.id_modulo = reservas.id_modulo
        INNER JOIN salas ON salas.id_sala = modulos.id_sala
        INNER JOIN zonas ON zonas.id_zona = salas.id_zona
        INNER JOIN usuarios ON usuarios.id_usuario = reservas.id_gamemaster
        WHERE reservas.fecha_fin > NOW()";
$parametros = array();
// La fecha llega como AAAA-MM-DD: comprobamos el formato antes de usarla
if (preg_match("/^\d{4}-\d{2}-\d{2}$/", $filtroFecha)) {
    $sql .= " AND DATE(reservas.fecha_inicio) = ?";
    $parametros[] = $filtroFecha;
} else {
    $filtroFecha = '';
}
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroSala) {
    $sql .= " AND salas.id_sala = ?";
    $parametros[] = $filtroSala;
}
if ($soloMias) {
    $sql .= " AND reservas.id_gamemaster = ?";
    $parametros[] = $_SESSION['id_usuario'];
}
$sql .= " ORDER BY reservas.fecha_inicio";

try {
    $reservas = consultarTodos($conn, $sql, $parametros);
    $modulos = obtenerModulosActivos($conn);
    $zonas = consultarTodos($conn, "SELECT id_zona, nombre FROM zonas WHERE activo = 1 ORDER BY nombre");
    $salas = obtenerSalasActivas($conn);
} catch (PDOException $e) {
    die("Error al consultar las reservas: " . $e->getMessage());
}

// Horario del local: se puede reservar en horas enteras de 10:00 a 23:00
$horaApertura = 10;
$horaCierre = 23;

$titulo = 'Reservas';
$paginaActual = 'reservas.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">AGENDA</p>
    <h1>Reservas de módulos</h1>
    <p class="texto-secundario">
        Reserva un módulo para un día y una franja horaria (de <?php echo $horaApertura; ?>:00 a <?php echo $horaCierre; ?>:00).
        Mientras dura la reserva, el módulo aparece como ocupado en el panel.
    </p>
</header>

<section class="bloque">
    <h2>Nueva reserva</h2>
    <!-- La validación y la confirmación con SweetAlert se asignan en scripts.js (form-reserva) -->
    <form class="formulario-linea" id="form-reserva" action="../procesos/reserva_guardar.php" method="POST">
        <div class="campo">
            <label for="reserva-modulo">Módulo</label>
            <select id="reserva-modulo" name="id_modulo">
                <option value="">- Selecciona un módulo -</option>
                <?php
                // Los módulos sin puestos no se pueden reservar. data-plazas lo usa el JS para validar.
                foreach ($modulos as $modulo) {
                    if ($modulo['capacidad'] == 0) {
                        continue;
                    }
                    echo "<option value='" . $modulo['id_modulo'] . "' data-plazas='" . $modulo['capacidad'] . "'>"
                        . htmlspecialchars($modulo['sala'] . ' · ' . $modulo['codigo'] . ' · ' . $modulo['tipo'])
                        . " (" . $modulo['capacidad'] . " plazas)</option>";
                }
                ?>
            </select>
        </div>
        <div class="campo">
            <label for="reserva-fecha">Día</label>
            <!-- date('Y-m-d') es el día de hoy: no se puede elegir un día pasado -->
            <input type="date" id="reserva-fecha" name="fecha" min="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="campo">
            <label for="reserva-inicio">Desde</label>
            <select id="reserva-inicio" name="hora_inicio">
                <?php
                for ($hora = $horaApertura; $hora < $horaCierre; $hora++) {
                    echo "<option value='" . sprintf('%02d:00', $hora) . "'>" . sprintf('%02d:00', $hora) . "</option>";
                }
                ?>
            </select>
        </div>
        <div class="campo">
            <label for="reserva-fin">Hasta</label>
            <select id="reserva-fin" name="hora_fin">
                <?php
                for ($hora = $horaApertura + 1; $hora <= $horaCierre; $hora++) {
                    echo "<option value='" . sprintf('%02d:00', $hora) . "'>" . sprintf('%02d:00', $hora) . "</option>";
                }
                ?>
            </select>
        </div>
        <div class="campo">
            <label for="reserva-jugadores">Jugadores</label>
            <input type="number" id="reserva-jugadores" name="num_jugadores" min="1" value="1">
        </div>
        <button class="boton boton-principal" type="submit">Reservar</button>
        <span class="aviso-campo" id="error-reserva"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Reservas pendientes</h2>
        <span class="texto-secundario"><?php echo count($reservas); ?> reserva(s)</span>
    </div>

    <form class="filtros" action="reservas.php" method="GET">
        <div class="campo">
            <label for="fecha">Día</label>
            <input type="date" id="fecha" name="fecha" value="<?php echo htmlspecialchars($filtroFecha); ?>">
        </div>
        <div class="campo">
            <label for="filtro-zona">Zona</label>
            <select id="filtro-zona" name="zona">
                <option value="">Todas las zonas</option>
                <?php
                foreach ($zonas as $zona) {
                    echo "<option value='" . $zona['id_zona'] . "'";
                    if ($zona['id_zona'] == $filtroZona) {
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
                    if ($sala['id_sala'] == $filtroSala) {
                        echo " selected";
                    }
                    echo ">" . htmlspecialchars($sala['nombre']) . "</option>";
                }
                ?>
            </select>
        </div>
        <div class="campo">
            <label for="mias">
                <input type="checkbox" id="mias" name="mias" value="1" <?php if ($soloMias) { echo 'checked'; } ?>>
                Solo mis reservas
            </label>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="reservas.php">Limpiar filtros</a>
    </form>

    <?php if (count($reservas) == 0) { ?>
        <p>No hay reservas pendientes que coincidan con los filtros.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Día</th><th>Franja</th><th>Módulo</th><th>Jugadores</th><th>Gamemaster</th><th>Cancelar</th></tr>
                <?php foreach ($reservas as $reserva) { ?>
                    <tr>
                        <!-- strtotime() pasa la fecha de la BBDD a un número y date() la muestra con el formato que queramos -->
                        <td><?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?></td>
                        <td>
                            <?php echo date('H:i', strtotime($reserva['fecha_inicio'])) . ' - ' . date('H:i', strtotime($reserva['fecha_fin'])); ?>
                            <?php if ($reserva['en_curso'] == 1) { echo "<span class='estado estado-ocupado'>En curso</span>"; } ?>
                        </td>
                        <td><?php echo htmlspecialchars($reserva['zona'] . ' · ' . $reserva['sala'] . ' · ' . $reserva['codigo']); ?></td>
                        <td><?php echo $reserva['num_jugadores']; ?></td>
                        <td><?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido']); ?></td>
                        <td>
                            <?php if ($reserva['id_gamemaster'] == $_SESSION['id_usuario'] && $reserva['en_curso'] == 0) { ?>
                                <form action="../procesos/reserva_cancelar.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, '¿Cancelar esta reserva?')">
                                    <input type="hidden" name="id" value="<?php echo $reserva['id_reserva']; ?>">
                                    <button class="boton boton-peligro" type="submit">Cancelar</button>
                                </form>
                            <?php } else { ?>
                                <span class="texto-secundario">-</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
