<?php
// Resumen del local (admin y gerente): estado por zonas y salas, ocupación actual y próximas reservas
include_once('../includes/sesion.php');
comprobarRol(array('admin', 'gerente'));
include_once('../includes/funciones.php');

try {
    $salas = obtenerSalasActivas($conn);
    $modulos = obtenerModulosActivos($conn);
    $ocupacionesAbiertas = obtenerOcupacionesAbiertas($conn);
    $reservasProximas = obtenerReservasProximas($conn);
    $totalUsuarios = consultarUno($conn, "SELECT COUNT(*) AS total FROM usuarios");
    $puestosAveriados = consultarUno($conn, "SELECT COUNT(*) AS total FROM puestos_juego WHERE averiado = 1");
} catch (PDOException $e) {
    die("Error al consultar el resumen: " . $e->getMessage());
}

$zonas = agruparPorZonas($salas, $modulos, $ocupacionesAbiertas, $reservasProximas);
$totales = sumarTotales($zonas);

$titulo = 'Resumen del local';
$paginaActual = 'administracion.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CENTRO DE OPERACIONES</p>
    <h1>Resumen del local</h1>
    <p class="texto-secundario">Disponibilidad de recursos y actividad actual de Mario DAW World.</p>
</header>

<section class="resumen">
    <div class="dato-resumen"><span>Módulos</span><strong><?php echo $totales['modulos']; ?></strong></div>
    <div class="dato-resumen"><span>Libres</span><strong><?php echo $totales['libres']; ?></strong></div>
    <div class="dato-resumen"><span>Reservados</span><strong><?php echo $totales['reservados']; ?></strong></div>
    <div class="dato-resumen"><span>Ocupados</span><strong><?php echo $totales['ocupados']; ?></strong></div>
    <div class="dato-resumen"><span>Puestos averiados</span><strong><?php echo $puestosAveriados['total']; ?></strong></div>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <div>
            <p class="etiqueta">DISTRIBUCIÓN</p>
            <h2>Estado por zonas</h2>
        </div>
        <span class="texto-secundario"><?php echo $totalUsuarios['total']; ?> cuentas de personal</span>
    </div>

    <div class="rejilla">
        <?php foreach ($zonas as $zona) { ?>
            <section class="tarjeta">
                <p class="etiqueta"><?php echo count($zona['salas']); ?> salas · <?php echo $zona['capacidad']; ?> plazas</p>
                <h3>Zona <?php echo htmlspecialchars($zona['nombre']); ?></h3>
                <div class="resumen-zona">
                    <span><?php echo $zona['modulos']; ?> módulos</span>
                    <span><?php echo $zona['libres']; ?> libres</span>
                    <span><?php echo $zona['reservados']; ?> reservados</span>
                    <span><?php echo $zona['ocupados']; ?> ocupados</span>
                </div>
                <div class="tabla-desplazable">
                    <table class="tabla-datos">
                        <tr><th>Sala</th><th>Plazas</th><th>Módulos</th><th>Libres</th><th>Reservados</th><th>Ocupados</th></tr>
                        <?php
                        foreach ($zona['salas'] as $sala) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($sala['nombre']) . "</td>";
                            echo "<td>" . $sala['capacidad'] . "</td>";
                            echo "<td>" . count($sala['modulos']) . "</td>";
                            echo "<td>" . $sala['libres'] . "</td>";
                            echo "<td>" . $sala['reservados'] . "</td>";
                            echo "<td>" . $sala['ocupados'] . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </table>
                </div>
            </section>
        <?php } ?>
    </div>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <div>
            <p class="etiqueta">EN DIRECTO</p>
            <h2>Ocupación actual</h2>
        </div>
        <span class="texto-secundario"><?php echo count($ocupacionesAbiertas); ?> en curso</span>
    </div>

    <?php if (count($ocupacionesAbiertas) == 0) { ?>
        <p>No hay módulos ocupados sin reserva.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Zona</th><th>Sala</th><th>Módulo</th><th>Jugadores</th><th>Desde</th><th>Gamemaster</th></tr>
                <?php
                foreach ($ocupacionesAbiertas as $ocupacion) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($ocupacion['zona']) . "</td>";
                    echo "<td>" . htmlspecialchars($ocupacion['sala']) . "</td>";
                    echo "<td>" . htmlspecialchars($ocupacion['codigo']) . "</td>";
                    echo "<td>" . $ocupacion['num_jugadores'] . "</td>";
                    echo "<td>" . date('d/m/Y H:i', strtotime($ocupacion['fecha_inicio'])) . "</td>";
                    echo "<td>" . htmlspecialchars($ocupacion['nombre'] . ' ' . $ocupacion['apellido']) . "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    <?php } ?>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <div>
            <p class="etiqueta">AGENDA</p>
            <h2>Reservas en curso y de las próximas 24 horas</h2>
        </div>
        <span class="texto-secundario"><?php echo count($reservasProximas); ?> reserva(s)</span>
    </div>

    <?php if (count($reservasProximas) == 0) { ?>
        <p>No hay reservas para las próximas 24 horas.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Estado</th><th>Franja</th><th>Zona</th><th>Sala</th><th>Módulo</th><th>Jugadores</th><th>Gamemaster</th></tr>
                <?php
                foreach ($reservasProximas as $reserva) {
                    echo "<tr>";
                    if ($reserva['en_curso'] == 1) {
                        echo "<td><span class='estado estado-ocupado'>En curso</span></td>";
                    } else {
                        echo "<td><span class='estado estado-reservado'>Próxima</span></td>";
                    }
                    echo "<td>" . date('d/m H:i', strtotime($reserva['fecha_inicio'])) . " - " . date('H:i', strtotime($reserva['fecha_fin'])) . "</td>";
                    echo "<td>" . htmlspecialchars($reserva['zona']) . "</td>";
                    echo "<td>" . htmlspecialchars($reserva['sala']) . "</td>";
                    echo "<td>" . htmlspecialchars($reserva['codigo']) . "</td>";
                    echo "<td>" . $reserva['num_jugadores'] . "</td>";
                    echo "<td>" . htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido']) . "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
