<?php
// Panel del gamemaster: salas por zonas, estado de cada módulo (libre, reservado u ocupado)
// y formularios para ocupar y liberar
include_once('../includes/sesion.php');
comprobarRol(array('gamemaster'));
include_once('../includes/funciones.php');

// Filtros por GET (si no llegan o no son válidos, no se filtra)
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$filtroEstado = 'todos';
if (isset($_GET['estado']) && in_array($_GET['estado'], array('libres', 'reservados', 'ocupados'))) {
    $filtroEstado = $_GET['estado'];
}

try {
    $salas = obtenerSalasActivas($conn);
    $modulos = obtenerModulosActivos($conn);
    $ocupacionesAbiertas = obtenerOcupacionesAbiertas($conn);
    $reservasProximas = obtenerReservasProximas($conn);
} catch (PDOException $e) {
    die("Error al consultar las salas: " . $e->getMessage());
}

$zonas = agruparPorZonas($salas, $modulos, $ocupacionesAbiertas, $reservasProximas);
$totales = sumarTotales($zonas);

$titulo = 'Salas y módulos';
$paginaActual = 'panel_salas.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">ESTADO EN TIEMPO REAL</p>
    <h1>Salas y módulos</h1>
    <p class="texto-secundario">
        Ocupa un módulo cuando llegue el grupo y libéralo cuando se marche.
        "Reservado" significa que tiene una reserva en las próximas 24 horas.
    </p>
</header>

<section class="resumen">
    <div class="dato-resumen"><span>Módulos en total</span><strong><?php echo $totales['modulos']; ?></strong></div>
    <div class="dato-resumen"><span>Libres</span><strong><?php echo $totales['libres']; ?></strong></div>
    <div class="dato-resumen"><span>Reservados</span><strong><?php echo $totales['reservados']; ?></strong></div>
    <div class="dato-resumen"><span>Ocupados</span><strong><?php echo $totales['ocupados']; ?></strong></div>
</section>

<form class="bloque filtros" action="panel_salas.php" method="GET">
    <div class="campo">
        <label for="filtro-zona">Zona</label>
        <select id="filtro-zona" name="zona">
            <option value="">Todas las zonas</option>
            <?php
            foreach ($zonas as $idZona => $zona) {
                echo "<option value='$idZona'";
                if ($filtroZona == $idZona) {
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
            // data-zona lo usa scripts.js para ocultar las salas de otras zonas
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
        <label for="filtro-estado">Estado</label>
        <select id="filtro-estado" name="estado">
            <option value="todos">Todos los módulos</option>
            <option value="libres" <?php if ($filtroEstado == 'libres') { echo 'selected'; } ?>>Solo libres</option>
            <option value="reservados" <?php if ($filtroEstado == 'reservados') { echo 'selected'; } ?>>Solo reservados</option>
            <option value="ocupados" <?php if ($filtroEstado == 'ocupados') { echo 'selected'; } ?>>Solo ocupados</option>
        </select>
    </div>
    <button class="boton boton-principal" type="submit">Filtrar</button>
    <a class="boton boton-secundario" href="panel_salas.php">Limpiar filtros</a>
</form>

<?php
$modulosMostrados = 0;

foreach ($zonas as $idZona => $zona) {
    // Saltamos la zona si no es la filtrada o si no tiene módulos del estado elegido
    // ($filtroEstado vale 'libres', 'reservados' u 'ocupados', igual que los contadores de la zona)
    if (($filtroZona && $filtroZona != $idZona) || ($filtroEstado != 'todos' && $zona[$filtroEstado] == 0)) {
        continue;
    }
    ?>
    <section class="bloque">
        <header class="titulo-seccion">
            <div>
                <p class="etiqueta">DISTRIBUCIÓN DEL LOCAL</p>
                <h2>Zona <?php echo htmlspecialchars($zona['nombre']); ?></h2>
            </div>
            <div class="resumen-zona">
                <span><?php echo count($zona['salas']); ?> salas</span>
                <span><?php echo $zona['modulos']; ?> módulos</span>
                <span><?php echo $zona['libres']; ?> libres</span>
                <span><?php echo $zona['reservados']; ?> reservados</span>
                <span><?php echo $zona['ocupados']; ?> ocupados</span>
            </div>
        </header>
        <div class="rejilla">
            <?php
            foreach ($zona['salas'] as $idSala => $sala) {
                if (($filtroSala && $filtroSala != $idSala) || ($filtroEstado != 'todos' && $sala[$filtroEstado] == 0)) {
                    continue;
                }
                // Imagen de la sala (si no tiene, el logo)
                $imagen = '../img/logo.png';
                if ($sala['imagen'] != null) {
                    $imagen = '../img/salas/' . $sala['imagen'];
                }
                ?>
                <section class="tarjeta">
                    <img class="imagen-sala" src="<?php echo htmlspecialchars($imagen); ?>" alt="<?php echo htmlspecialchars($sala['nombre']); ?>">
                    <h3><?php echo htmlspecialchars($sala['nombre']); ?></h3>
                    <p class="texto-secundario">
                        <?php echo $sala['libres']; ?> libres · <?php echo $sala['reservados']; ?> reservados ·
                        <?php echo $sala['ocupados']; ?> ocupados · <?php echo $sala['capacidad']; ?> plazas
                    </p>
                    <?php
                    if (count($sala['modulos']) == 0) {
                        echo "<p class='texto-secundario'>Esta sala todavía no tiene módulos activos.</p>";
                    }

                    foreach ($sala['modulos'] as $modulo) {
                        if ($filtroEstado != 'todos' && $modulo['estado'] != $filtroEstado) {
                            continue;
                        }
                        $modulosMostrados++;
                        $id = $modulo['id_modulo'];
                        $ocupacion = $modulo['ocupacion'];
                        $reserva = $modulo['reserva'];
                        ?>
                        <article class="tarjeta-modulo">
                            <h3>
                                Módulo <?php echo htmlspecialchars($modulo['codigo']); ?>
                                <?php
                                if ($modulo['estado'] == 'ocupados') {
                                    echo "<span class='estado estado-ocupado'>Ocupado</span>";
                                } elseif ($modulo['estado'] == 'reservados') {
                                    echo "<span class='estado estado-reservado'>Reservado</span>";
                                } else {
                                    echo "<span class='estado estado-libre'>Libre</span>";
                                }
                                ?>
                            </h3>
                            <p class="texto-secundario">
                                <?php echo htmlspecialchars($modulo['tipo']); ?> · <?php echo $modulo['capacidad']; ?> plazas
                            </p>

                            <?php if ($ocupacion != null) { ?>
                                <!-- OCUPADO por una ocupación normal: se puede liberar -->
                                <p>
                                    <?php echo $ocupacion['num_jugadores']; ?> jugador(es)
                                    · desde las <?php echo date('H:i', strtotime($ocupacion['fecha_inicio'])); ?>
                                </p>
                                <p class="texto-secundario">
                                    Responsable: <?php echo htmlspecialchars($ocupacion['nombre'] . ' ' . $ocupacion['apellido']); ?>
                                </p>
                                <?php if ($ocupacion['id_gamemaster'] == $_SESSION['id_usuario']) { ?>
                                    <!-- Solo el gamemaster que ocupó el módulo puede liberarlo -->
                                    <form action="../procesos/liberar.php" method="POST"
                                          onsubmit="return confirmarEnvio(this, '¿Confirmas que el grupo ha salido y quieres liberar este módulo?')">
                                        <input type="hidden" name="id_ocupacion" value="<?php echo $ocupacion['id_ocupacion']; ?>">
                                        <button class="boton boton-peligro" type="submit">Liberar módulo</button>
                                    </form>
                                <?php } ?>
                            <?php } elseif ($modulo['estado'] == 'ocupados') { ?>
                                <!-- OCUPADO por una reserva en curso: se libera sola al acabar la franja -->
                                <p>
                                    Reserva en curso · <?php echo $reserva['num_jugadores']; ?> jugador(es)
                                    · hasta las <?php echo date('H:i', strtotime($reserva['fecha_fin'])); ?>
                                </p>
                                <p class="texto-secundario">
                                    Reservado por: <?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido']); ?>
                                </p>
                            <?php } else { ?>
                                <?php if ($reserva != null) { ?>
                                    <p class="texto-aviso">
                                        Reservado el <?php echo date('d/m \a \l\a\s H:i', strtotime($reserva['fecha_inicio'])); ?>
                                        (<?php echo $reserva['num_jugadores']; ?> jugadores)
                                    </p>
                                <?php } ?>
                                <?php if ($modulo['capacidad'] == 0) { ?>
                                    <p class="texto-aviso">Sin puestos de juego: añade alguno desde Puestos para poder usarlo.</p>
                                <?php } else { ?>
                                    <form class="formulario-linea" action="../procesos/ocupar.php" method="POST"
                                          onsubmit="return validarOcupacion(<?php echo $id; ?>, <?php echo $modulo['capacidad']; ?>) && confirmarEnvio(this, '¿Confirmas que el grupo ya está en el módulo?')">
                                        <input type="hidden" name="id_modulo" value="<?php echo $id; ?>">
                                        <div class="campo">
                                            <label for="jugadores-<?php echo $id; ?>">Jugadores (máx. <?php echo $modulo['capacidad']; ?>)</label>
                                            <input type="number" id="jugadores-<?php echo $id; ?>" name="num_jugadores"
                                                   min="1" max="<?php echo $modulo['capacidad']; ?>" value="1">
                                            <span class="aviso-campo" id="error-jugadores-<?php echo $id; ?>"></span>
                                        </div>
                                        <button class="boton boton-principal" type="submit">Ocupar módulo</button>
                                    </form>
                                <?php } ?>
                            <?php } ?>
                        </article>
                        <?php
                    }
                    ?>
                </section>
                <?php
            }
            ?>
        </div>
    </section>
    <?php
}

if ($modulosMostrados == 0) {
    echo "<p class='bloque'>No hay módulos que coincidan con estos filtros.</p>";
}
?>

<?php include('../includes/pie.php'); ?>
