<?php
// Cabecera común de las páginas privadas.
// Antes de incluirla, cada página define $titulo y $paginaActual (para marcar el enlace del menú).

// Enlaces del menú (archivo => texto) y nombre visible de cada rol
$menuPorRol = array(
    'admin' => array('administracion.php' => 'Resumen', 'historial.php' => 'Historial', 'gestion_zonas.php' => 'Zonas',
                     'gestion_salas.php' => 'Salas', 'gestion_tipos_modulo.php' => 'Tipos de módulo',
                     'gestion_modulos.php' => 'Módulos', 'gestion_puestos.php' => 'Puestos', 'gestion_usuarios.php' => 'Usuarios'),
    'gerente' => array('administracion.php' => 'Resumen', 'historial.php' => 'Historial'),
    'gamemaster' => array('panel_salas.php' => 'Panel', 'reservas.php' => 'Reservas', 'historial.php' => 'Historial',
                          'gestion_puestos.php' => 'Puestos'),
    'mantenimiento' => array('gestion_puestos.php' => 'Puestos')
);
$nombreRol = array('admin' => 'Administración', 'gerente' => 'Gerencia', 'gamemaster' => 'Gamemaster',
                   'mantenimiento' => 'Mantenimiento');
$enlaces = $menuPorRol[$_SESSION['rol']];

// Textos de los avisos: los procesos redirigen con ?ok=codigo o ?error=codigo
$mensajesOk = array(
    'guardado' => 'Los cambios se han guardado correctamente.',
    'estado' => 'El estado se ha actualizado correctamente.',
    'eliminado' => 'El elemento y sus registros relacionados se han eliminado definitivamente.',
    'ocupado' => 'Módulo ocupado correctamente.',
    'liberado' => 'Módulo liberado correctamente.',
    'reservado' => 'Reserva guardada correctamente.',
    'cancelada' => 'La reserva se ha cancelado.',
    'asignado' => 'El puesto de juego se ha movido correctamente.'
);
$mensajesError = array(
    'datos' => 'Revisa los datos introducidos: hay campos vacíos o con un formato incorrecto.',
    'duplicado' => 'Ya existe un elemento con ese nombre o código.',
    'no_encontrado' => 'No se ha encontrado el elemento solicitado.',
    'ocupaciones_abiertas' => 'No se puede hacer mientras haya módulos ocupados en este elemento.',
    'reservas_pendientes' => 'No se puede hacer: este elemento tiene reservas pendientes. Cancélalas antes.',
    'no_archivado' => 'Solo se pueden eliminar definitivamente los elementos archivados.',
    'padre_archivado' => 'No se puede usar o restaurar: la zona, la sala o el tipo de módulo está archivado.',
    'tiene_modulos' => 'No se puede eliminar el tipo porque todavía hay módulos que lo usan.',
    'capacidad' => 'El número de jugadores debe estar entre 1 y las plazas (puestos) del módulo.',
    'modulo_ocupado' => 'Ese módulo está ocupado ahora mismo. Actualiza la página para ver su estado.',
    'no_responsable' => 'Solo el gamemaster que ocupó el módulo puede liberarlo.',
    'imagen' => 'La imagen no es válida: tiene que ser JPG, PNG o WEBP y pesar menos de 2 MB.',
    'reserva_pasada' => 'La reserva tiene que empezar más tarde que ahora y la hora de fin debe ser posterior a la de inicio.',
    'reserva_solapada' => 'El módulo ya tiene una reserva que coincide con esa franja horaria.',
    'puesto_averiado' => 'Un puesto averiado no se puede poner en un módulo hasta que vuelva a estar operativo.',
    'plazas_reservadas' => 'No se puede quitar el puesto: el módulo tiene una reserva pendiente que necesita esas plazas.',
    'puesto_en_modulo' => 'Solo se pueden eliminar los puestos que están en el almacén (sin módulo).',
    'propio_usuario' => 'No puedes eliminar tu propia cuenta.',
    'bd' => 'No se ha podido completar la operación en la base de datos.'
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?> | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../img/logo.png">
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <header class="barra-superior">
        <a href="../index.php"><img class="logo" src="../img/logo.png" alt="Mario DAW World"></a>
        <nav class="navegacion">
            <?php
            foreach ($enlaces as $archivo => $texto) {
                if ($archivo == $paginaActual) {
                    echo "<a class='actual' href='$archivo'>$texto</a>";
                } else {
                    echo "<a href='$archivo'>$texto</a>";
                }
            }
            ?>
            <span class="usuario-activo">
                <?php echo htmlspecialchars($_SESSION['nombre'] . ' ' . $_SESSION['apellido']) . ' · ' . $nombreRol[$_SESSION['rol']]; ?>
            </span>
            <a class="boton boton-secundario" href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <main class="contenedor">
    <?php
    if (isset($_GET['ok'])) {
        echo "<p class='aviso aviso-correcto'>" . ($mensajesOk[$_GET['ok']] ?? 'Operación realizada.') . "</p>";
    }
    if (isset($_GET['error'])) {
        echo "<p class='aviso aviso-error'>" . ($mensajesError[$_GET['error']] ?? 'Se ha producido un error.') . "</p>";
    }
    ?>
