<?php
// GUARDAR MÓDULO (solo admin): crea si id = 0, edita si id > 0.
// Ya no se generan puestos: el módulo se crea vacío y los puestos se le añaden desde el inventario.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_modulos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idSala = filter_input(INPUT_POST, 'id_sala', FILTER_VALIDATE_INT);
$idTipo = filter_input(INPUT_POST, 'id_tipo_modulo', FILTER_VALIDATE_INT);
$codigo = strtoupper(trim($_POST['codigo'] ?? ''));

// Código: mayúsculas, números y guion, máximo 10 (ej: S1-T2A)
if (!is_int($id) || $id < 0 || !$idSala || !$idTipo || !preg_match("/^[A-Z0-9-]{1,10}$/", $codigo)) {
    redirigir("$pagina?error=datos");
}

try {
    // La sala (y su zona) y el tipo tienen que estar activos
    $sala = obtenerSala($conn, $idSala);
    $tipo = obtenerTipoModulo($conn, $idTipo);
    if (!$sala || !$tipo || $sala['activo'] == 0 || $sala['zona_activa'] == 0 || $tipo['activo'] == 0) {
        redirigir("$pagina?error=padre_archivado");
    }
    // No puede haber dos módulos con el mismo código en la misma sala
    if (consultarUno($conn, "SELECT id_modulo FROM modulos WHERE codigo = ? AND id_sala = ? AND id_modulo <> ?", array($codigo, $idSala, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        ejecutar($conn, "INSERT INTO modulos (codigo, id_sala, id_tipo_modulo) VALUES (?, ?, ?)", array($codigo, $idSala, $idTipo));
    } else {
        if (!obtenerModulo($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        // No movemos ni cambiamos un módulo mientras hay gente jugando en él
        if (moduloEstaOcupado($conn, $id)) {
            redirigir("$pagina?error=modulo_ocupado");
        }
        ejecutar($conn, "UPDATE modulos SET codigo = ?, id_sala = ?, id_tipo_modulo = ? WHERE id_modulo = ?", array($codigo, $idSala, $idTipo, $id));
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
