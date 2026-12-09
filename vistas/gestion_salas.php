<?php
// Gestión de salas: crear, editar (nombre y zona), archivar/restaurar y eliminar
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');

try {
    $salas = obtenerSalas($conn);
    $zonasActivas = consultarTodos($conn, "SELECT id_zona, nombre FROM zonas WHERE activo = 1 ORDER BY nombre");
} catch (PDOException $e) {
    die("Error al consultar las salas: " . $e->getMessage());
}

// Pinta las <option> de las zonas activas y marca la seleccionada
function opcionesZonas($zonasActivas, $idSeleccionada) {
    foreach ($zonasActivas as $zona) {
        echo "<option value='" . $zona['id_zona'] . "'";
        if ($zona['id_zona'] == $idSeleccionada) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($zona['nombre']) . "</option>";
    }
}

$titulo = 'Gestión de salas';
$paginaActual = 'gestion_salas.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONFIGURACIÓN DEL LOCAL</p>
    <h1>Salas</h1>
    <p class="texto-secundario">Cada sala pertenece a una zona activa.</p>
</header>

<section class="bloque">
    <h2>Crear sala</h2>
    <form class="formulario-linea" action="../procesos/sala_guardar.php" method="POST" onsubmit="return validarSala(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="nombre-sala-0">Nombre de la sala</label>
            <input type="text" id="nombre-sala-0" name="nombre" maxlength="50">
        </div>
        <div class="campo">
            <label for="zona-sala-0">Zona</label>
            <select id="zona-sala-0" name="id_zona">
                <option value="">- Selecciona una zona -</option>
                <?php opcionesZonas($zonasActivas, 0); ?>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Crear sala</button>
        <span class="aviso-campo" id="error-sala-0"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($salas); ?> sala(s)</span>
    </div>
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Sala y zona</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($salas as $sala) { ?>
                <?php $id = $sala['id_sala']; ?>
                <tr>
                    <td>
                        <form class="formulario-linea" action="../procesos/sala_guardar.php" method="POST" onsubmit="return validarSala(<?php echo $id; ?>)">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <label class="solo-lectura" for="nombre-sala-<?php echo $id; ?>">Nombre</label>
                            <input type="text" id="nombre-sala-<?php echo $id; ?>" name="nombre" maxlength="50"
                                   value="<?php echo htmlspecialchars($sala['nombre']); ?>">
                            <label class="solo-lectura" for="zona-sala-<?php echo $id; ?>">Zona</label>
                            <select id="zona-sala-<?php echo $id; ?>" name="id_zona">
                                <option value="">- Zona -</option>
                                <?php opcionesZonas($zonasActivas, $sala['id_zona']); ?>
                            </select>
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-sala-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php if ($sala['activo'] == 1) { echo 'Activa'; } else { echo 'Archivada'; } ?></td>
                    <td>
                        <form action="../procesos/sala_estado.php" method="POST"
                              onsubmit="return confirmarEnvio(this, '¿Cambiar el estado de esta sala? Al archivarla también se archivan sus módulos.')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php
                            if ($sala['activo'] == 1) {
                                echo "<button class='boton boton-peligro' type='submit'>Archivar</button>";
                            } else {
                                echo "<button class='boton boton-secundario' type='submit'>Restaurar</button>";
                            }
                            ?>
                        </form>
                    </td>
                    <td>
                        <?php if ($sala['activo'] == 0) { ?>
                            <form action="../procesos/sala_eliminar.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, 'Se borrará la sala con sus módulos, puestos e historial. No se puede deshacer.')">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="boton boton-peligro" type="submit">Eliminar</button>
                            </form>
                        <?php } else { ?>
                            <span class="texto-secundario">Archiva para eliminar</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
</section>

<?php include('../includes/pie.php'); ?>
