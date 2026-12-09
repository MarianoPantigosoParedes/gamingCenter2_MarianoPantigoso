<?php
// Resumen del administrador: estado del local por zonas y salas + ocupaciones abiertas
include_once('../includes/sesion.php');
comprobarRol('admin');
include_once('../includes/funciones.php');

try {
    $salas = obtenerSalasActivas($conn);
    $modulos = obtenerModulosActivos($conn);
    $ocupacionesAbiertas = obtenerOcupacionesAbiertas($conn);
    $cuentasActivas = consultarUno($conn, "SELECT COUNT(*) AS total FROM gamemasters WHERE activo = 1");
} catch (PDOException $e) {
    die("Error al consultar el resumen: " . $e->getMessage());
}

$zonas = agruparPorZonas($salas, $modulos, $ocupacionesAbiertas);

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
    <div class="dato-resumen"><span>Módulos</span><strong><?php echo count($modulos); ?></strong></div>
    <div class="dato-resumen"><span>Libres</span><strong><?php echo count($modulos) - count($ocupacionesAbiertas); ?></strong></div>
    <div class="dato-resumen"><span>Ocupados</span><strong><?php echo count($ocupacionesAbiertas); ?></strong></div>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <div>
            <p class="etiqueta">DISTRIBUCIÓN</p>
            <h2>Estado por zonas</h2>
        </div>
        <span class="texto-secundario"><?php echo $cuentasActivas['total']; ?> cuentas activas</span>
    </div>

    <div class="rejilla">
        <?php foreach ($zonas as $zona) { ?>
            <section class="tarjeta">
                <p class="etiqueta"><?php echo count($zona['salas']); ?> salas · capacidad <?php echo $zona['capacidad']; ?></p>
                <h3>Zona <?php echo htmlspecialchars($zona['nombre']); ?></h3>
                <div class="resumen-zona">
                    <span><?php echo $zona['modulos']; ?> módulos</span>
                    <span><?php echo $zona['libres']; ?> libres</span>
                    <span><?php echo $zona['ocupados']; ?> ocupados</span>
                </div>
                <div class="tabla-desplazable">
                    <table class="tabla-datos">
                        <tr><th>Sala</th><th>Capacidad</th><th>Módulos</th><th>Libres</th><th>Ocupados</th></tr>
                        <?php
                        foreach ($zona['salas'] as $sala) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($sala['nombre']) . "</td>";
                            echo "<td>" . $sala['capacidad'] . "</td>";
                            echo "<td>" . count($sala['modulos']) . "</td>";
                            echo "<td>" . $sala['libres'] . "</td>";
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
        <p>No hay módulos ocupados.</p>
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
                    echo "<td>" . $ocupacion['fecha_inicio'] . "</td>";
                    echo "<td>" . htmlspecialchars($ocupacion['nombre'] . ' ' . $ocupacion['apellido']) . "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
