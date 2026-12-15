<?php
// CRUD DE MÓDULOS: crear, editar y eliminar

require_once '../includes/sesion.php';
require_once '../includes/funciones.php';

solo_roles($ROLES_ADMIN);

$pagina = '../view/admin_modulos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';
$id = $_POST['id'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$idSala = $_POST['sala'] ?? '';
$idCapacidad = $_POST['capacidad'] ?? '';

// Comprueba los datos del formulario. Devuelve el error o '' si está bien.
function validar_modulo($pdo, $nombre, $idSala, $idCapacidad, $idModulo) {
    if ($nombre == '' || mb_strlen($nombre) > 50) {
        return 'El nombre es obligatorio (máximo 50 caracteres).';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_modulo WHERE Nombre_Modulo = ? AND ID_Modulo <> ?");
    $consulta->execute([$nombre, $idModulo]);
    if ($consulta->fetchColumn() > 0) {
        return 'Ya existe un módulo con ese nombre.';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_sala WHERE ID_Sala = ?");
    $consulta->execute([$idSala]);
    if ($consulta->fetchColumn() == 0) {
        return 'La sala no existe.';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_modulo_capacitat WHERE ID_Capacitat = ?");
    $consulta->execute([$idCapacidad]);
    if ($consulta->fetchColumn() == 0) {
        return 'La capacidad no existe.';
    }
    return '';
}

try {
    // ---------- CREAR ----------
    if ($accion == 'crear') {

        $error = validar_modulo($pdo, $nombre, $idSala, $idCapacidad, 0);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        $insert = $pdo->prepare("INSERT INTO tbl_modulo (Nombre_Modulo, ID_Sala, ID_Capacitat) VALUES (?, ?, ?)");
        $insert->execute([$nombre, $idSala, $idCapacidad]);

        volver_con_mensaje($pagina, 'Módulo ' . $nombre . ' creado. Ahora añádele puestos desde el inventario.', 'exito');
    }

    // ---------- EDITAR ----------
    if ($accion == 'editar') {

        $actual = buscar_modulo($pdo, $id);
        if (!$actual) {
            volver_con_mensaje($pagina, 'El módulo no existe.');
        }

        $error = validar_modulo($pdo, $nombre, $idSala, $idCapacidad, $id);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        $puestos = puestos_modulo($pdo, $id);

        // La capacidad nueva no puede ser menor que los puestos que ya tiene
        $consulta = $pdo->prepare("SELECT Capacitat FROM tbl_modulo_capacitat WHERE ID_Capacitat = ?");
        $consulta->execute([$idCapacidad]);
        $capacidadNueva = (int) $consulta->fetchColumn();

        if ($capacidadNueva < $puestos) {
            volver_con_mensaje($pagina, $actual['Nombre_Modulo'] . ' tiene ' . $puestos . ' puestos. Retira puestos antes de bajar la capacidad a ' . $capacidadNueva . '.');
        }

        // Si cambia a una sala de otro tipo, sus puestos no encajarían
        $consulta = $pdo->prepare("SELECT ts.Tipo FROM tbl_sala s INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala WHERE s.ID_Sala = ?");
        $consulta->execute([$idSala]);
        $tipoNuevo = $consulta->fetchColumn();

        if ($tipoNuevo != $actual['Tipo'] && $puestos > 0) {
            volver_con_mensaje($pagina, 'No se puede mover a una sala ' . $tipoNuevo . ' un módulo con puestos ' . $actual['Tipo'] . '.');
        }

        $update = $pdo->prepare("UPDATE tbl_modulo SET Nombre_Modulo = ?, ID_Sala = ?, ID_Capacitat = ? WHERE ID_Modulo = ?");
        $update->execute([$nombre, $idSala, $idCapacidad, $id]);

        volver_con_mensaje($pagina, 'Módulo ' . $nombre . ' actualizado.', 'exito');
    }

    // ---------- ELIMINAR ----------
    if ($accion == 'eliminar') {

        $actual = buscar_modulo($pdo, $id);
        if (!$actual) {
            volver_con_mensaje($pagina, 'El módulo no existe.');
        }

        // No se elimina si hay gente jugando o una reserva en curso
        if (personas_en_modulo($pdo, $id) > 0) {
            volver_con_mensaje($pagina, $actual['Nombre_Modulo'] . ' está ocupado ahora mismo. Libéralo antes de eliminarlo.');
        }

        // Transacción: si falla cualquiera de los 3 pasos se deshace todo (rollBack en el catch) y no queda nada a medias.
        $pdo->beginTransaction();

        // 1) Sus puestos vuelven al inventario (y lo apuntamos en el historial)
        $consulta = $pdo->prepare("SELECT ID_Lugar, Codigo FROM tbl_lugar_juego WHERE ID_Modulo = ?");
        $consulta->execute([$id]);
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $lugar) {
            guardar_historial_lugar($pdo, $lugar, 'RETIRADO', $actual, null, $usuario);
        }
        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET ID_Modulo = NULL WHERE ID_Modulo = ?");
        $update->execute([$id]);

        // 2) Se borran sus reservas (tienen FK al módulo)
        $delete = $pdo->prepare("DELETE FROM tbl_reserva WHERE ID_Modulo = ?");
        $delete->execute([$id]);

        // 3) Se borra el módulo. Las ocupaciones antiguas se quedan en el historial con su nombre.
        $delete = $pdo->prepare("DELETE FROM tbl_modulo WHERE ID_Modulo = ?");
        $delete->execute([$id]);

        $pdo->commit();

        volver_con_mensaje($pagina, 'Módulo ' . $actual['Nombre_Modulo'] . ' eliminado. Sus puestos están en el inventario.', 'exito');
    }

    volver_con_mensaje($pagina, 'Acción no válida.');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error en crud_modulos: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
