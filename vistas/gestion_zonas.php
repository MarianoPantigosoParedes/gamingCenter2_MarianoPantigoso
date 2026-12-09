<?php
// Gestión de zonas: crear, editar, archivar/restaurar y eliminar.
// Las páginas de salas, tipos de módulo, módulos y usuarios siguen este mismo esquema.
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');

try {
    $zonas = obtenerZonas($conn);
} catch (PDOException $e) {
    die("Error al consultar las zonas: " . $e->getMessage());
}

$titulo = 'Gestión de zonas';
$paginaActual = 'gestion_zonas.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONFIGURACIÓN DEL LOCAL</p>
    <h1>Zonas</h1>
    <p class="texto-secundario">Crea, renombra, archiva o elimina las zonas del Gaming Center.</p>
</header>

<!-- CREAR: el id 0 indica al proceso que es un registro nuevo -->
<section class="bloque">
    <h2>Crear zona</h2>
    <form class="formulario-linea" action="../procesos/zona_guardar.php" method="POST" onsubmit="return validarZona(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="nombre-zona-0">Nombre de la zona</label>
            <input type="text" id="nombre-zona-0" name="nombre" maxlength="50">
        </div>
        <button class="boton boton-principal" type="submit">Crear zona</button>
        <span class="aviso-campo" id="error-zona-0"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($zonas); ?> zona(s)</span>
    </div>
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Nombre</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($zonas as $zona) { ?>
                <?php $id = $zona['id_zona']; ?>
                <tr>
                    <td>
                        <form class="formulario-linea" action="../procesos/zona_guardar.php" method="POST" onsubmit="return validarZona(<?php echo $id; ?>)">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <label class="solo-lectura" for="nombre-zona-<?php echo $id; ?>">Nombre</label>
                            <input type="text" id="nombre-zona-<?php echo $id; ?>" name="nombre" maxlength="50"
                                   value="<?php echo htmlspecialchars($zona['nombre']); ?>">
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-zona-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php if ($zona['activo'] == 1) { echo 'Activa'; } else { echo 'Archivada'; } ?></td>
                    <td>
                        <form action="../procesos/zona_estado.php" method="POST"
                              onsubmit="return confirmarEnvio(this, '¿Cambiar el estado de esta zona? Al archivarla también se archivan sus salas y módulos.')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php
                            if ($zona['activo'] == 1) {
                                echo "<button class='boton boton-peligro' type='submit'>Archivar</button>";
                            } else {
                                echo "<button class='boton boton-secundario' type='submit'>Restaurar</button>";
                            }
                            ?>
                        </form>
                    </td>
                    <td>
                        <?php if ($zona['activo'] == 0) { ?>
                            <form action="../procesos/zona_eliminar.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, 'Se borrará la zona con sus salas, módulos, puestos e historial. No se puede deshacer.')">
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
