<?php
// CRUD DE PUESTOS (lugares de juego): crear, editar y eliminar - solo administrador
// Los movimientos (asignar, mover, averías...) están en mover_puesto.php

require_once '../includes/sesion.php';
require_once '../includes/funciones.php';

solo_roles($ROLES_ADMIN);

$pagina = '../view/admin_puestos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';
$id = $_POST['id'] ?? '';
$tipo = $_POST['tipo'] ?? '';
$codigo = strtoupper(trim($_POST['codigo'] ?? ''));
$descripcion = trim($_POST['descripcion'] ?? '');

if (mb_strlen($descripcion) > 100) {
    volver_con_mensaje($pagina, 'La descripción es demasiado larga (máximo 100 caracteres).');
}

try {
    $tipos = $pdo->query("SELECT Tipo FROM tbl_tipo_sala")->fetchAll(PDO::FETCH_COLUMN);

    // ---------- CREAR ----------
    // El puesto nuevo entra en el inventario (sin módulo) y se apunta como ALTA
    if ($accion == 'crear') {

        if (!in_array($tipo, $tipos)) {
            volver_con_mensaje($pagina, 'El tipo no existe.');
        }

        // Siguiente número libre del tipo: PC-043 -> PC-044
        // SUBSTRING_INDEX('PC-043', '-', -1) = '043' (lo que hay después del último guion).
        // CAST(... AS UNSIGNED) lo pasa a número (43) para que MAX funcione bien (como texto '9' > '10').
        // str_pad(44, 3, '0', STR_PAD_LEFT) = '044' -> código nuevo 'PC-044'.
        $consulta = $pdo->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(Codigo, '-', -1) AS UNSIGNED)) FROM tbl_lugar_juego WHERE Codigo LIKE ?");
        $consulta->execute([$tipo . '-%']);
        $numero = (int) $consulta->fetchColumn() + 1;
        $codigoNuevo = $tipo . '-' . str_pad($numero, 3, '0', STR_PAD_LEFT);

        $pdo->beginTransaction();

        $insert = $pdo->prepare("INSERT INTO tbl_lugar_juego (Codigo, Descripcion, Estado, ID_Modulo) VALUES (?, ?, 'Operativo', NULL)");
        $insert->execute([$codigoNuevo, $descripcion == '' ? null : $descripcion]);

        $lugar = ['ID_Lugar' => $pdo->lastInsertId(), 'Codigo' => $codigoNuevo];
        guardar_historial_lugar($pdo, $lugar, 'ALTA', null, null, $usuario);

        $pdo->commit();

        volver_con_mensaje($pagina, 'Puesto ' . $codigoNuevo . ' creado en el inventario.', 'exito');
    }

    // Para editar y eliminar buscamos el puesto
    $consulta = $pdo->prepare("SELECT * FROM tbl_lugar_juego WHERE ID_Lugar = ?");
    $consulta->execute([$id]);
    $actual = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$actual) {
        volver_con_mensaje($pagina, 'El puesto no existe.');
    }

    // ---------- EDITAR ----------
    if ($accion == 'editar') {

        // Formato TIPO-NÚMERO, por ejemplo PC-012
        // preg_match guarda en $partes lo que hay entre paréntesis: con 'PC-012' => $partes[1] = 'PC'.
        if (!preg_match('/^([A-Z]+)-[0-9]+$/', $codigo, $partes) || !in_array($partes[1], $tipos)) {
            volver_con_mensaje($pagina, 'El código debe ser TIPO-NÚMERO, por ejemplo PC-012 (tipos: ' . implode(', ', $tipos) . ').');
        }

        // Si está en un módulo no puede cambiar de tipo
        $tipoActual = explode('-', $actual['Codigo'])[0];
        if ($actual['ID_Modulo'] !== null && $partes[1] != $tipoActual) {
            volver_con_mensaje($pagina, 'Retira el puesto al inventario antes de cambiarle el tipo.');
        }

        $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_lugar_juego WHERE Codigo = ? AND ID_Lugar <> ?");
        $consulta->execute([$codigo, $id]);
        if ($consulta->fetchColumn() > 0) {
            volver_con_mensaje($pagina, 'Ya existe un puesto con el código ' . $codigo . '.');
        }

        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET Codigo = ?, Descripcion = ? WHERE ID_Lugar = ?");
        $update->execute([$codigo, $descripcion == '' ? null : $descripcion, $id]);

        volver_con_mensaje($pagina, 'Puesto ' . $codigo . ' actualizado.', 'exito');
    }

    // ---------- ELIMINAR ----------
    if ($accion == 'eliminar') {

        // Solo se eliminan puestos del inventario (no los que están en producción)
        if ($actual['ID_Modulo'] !== null) {
            volver_con_mensaje($pagina, 'Retira ' . $actual['Codigo'] . ' de su módulo antes de eliminarlo.');
        }

        $delete = $pdo->prepare("DELETE FROM tbl_lugar_juego WHERE ID_Lugar = ?");
        $delete->execute([$id]);

        volver_con_mensaje($pagina, 'Puesto ' . $actual['Codigo'] . ' eliminado.', 'exito');
    }

    volver_con_mensaje($pagina, 'Acción no válida.');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error en crud_puestos: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
