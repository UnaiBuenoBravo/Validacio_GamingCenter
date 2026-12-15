<?php
// MOVIMIENTOS DE PUESTOS
// - asignar (añadir un puesto libre del inventario a un módulo): administrador, gamemaster, gerente y mantenimiento.
// - mover, retirar y averiar (enviar a mantenimiento): administrador, gamemaster y mantenimiento.
// - reparar: solo administrador y mantenimiento (es su trabajo arreglarlo).
// accion: asignar (inventario -> módulo), mover (módulo -> módulo), retirar (módulo -> inventario),
//         averiar (fuera de producción) y reparar (vuelve al inventario operativo)
// Cada cambio se guarda en tbl_historial_lugar.

require_once '../includes/sesion.php';
require_once '../includes/funciones.php';

solo_roles($ROLES_ASIGNAR);

// página a la que volvemos
$pagina = '../view/admin_puestos.php';
if (($_POST['volver'] ?? '') == 'detalles') {
    $pagina = '../view/detalles_sala.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';
$idLugar = $_POST['id_lugar'] ?? '';
$idDestino = $_POST['id_destino'] ?? '';

if (!in_array($accion, ['asignar', 'mover', 'retirar', 'averiar', 'reparar']) || !is_numeric($idLugar)) {
    volver_con_mensaje($pagina, 'Datos no válidos.');
}

// El gerente solo puede ASIGNAR (inventario -> módulo)
if ($accion != 'asignar' && !tiene_rol($ROLES_PUESTOS)) {
    volver_con_mensaje($pagina, 'No tienes permiso para mover, retirar o averiar puestos.');
}
// Reparar es cosa de mantenimiento (o del administrador)
if ($accion == 'reparar' && !tiene_rol($ROLES_REPARAR)) {
    volver_con_mensaje($pagina, 'Solo mantenimiento (o el administrador) puede marcar un puesto como reparado.');
}

try {
    // BUSCAMOS EL PUESTO
    $consulta = $pdo->prepare("SELECT ID_Lugar, Codigo, Estado, ID_Modulo FROM tbl_lugar_juego WHERE ID_Lugar = ?");
    $consulta->execute([(int) $idLugar]);
    $lugar = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$lugar) {
        volver_con_mensaje($pagina, 'El puesto no existe.');
    }

    $codigo = $lugar['Codigo'];

    // Módulo donde está ahora (si está en alguno)
    $origen = false;
    if ($lugar['ID_Modulo'] !== null) {
        $origen = buscar_modulo($pdo, $lugar['ID_Modulo']);
    }

    // Si sacamos el puesto de un módulo, no pueden quedar menos puestos que personas jugando
    // Si quitamos un puesto de un módulo con gente, comprobamos que sigan cabiendo: puestos que quedan (puestos - 1) >= personas.
    if ($origen && in_array($accion, ['mover', 'retirar', 'averiar'])) {
        $personas = personas_en_modulo($pdo, $origen['ID_Modulo']);
        $puestos = puestos_modulo($pdo, $origen['ID_Modulo']);

        if ($puestos - 1 < $personas) {
            volver_con_mensaje($pagina, 'No se puede sacar ' . $codigo . ': ' . $origen['Nombre_Modulo'] . ' tiene ' . $personas . ' persona(s) jugando. Libera el módulo primero.');
        }
    }

    // ---------- ASIGNAR Y MOVER ----------
    if ($accion == 'asignar' || $accion == 'mover') {

        if ($lugar['Estado'] != 'Operativo') {
            volver_con_mensaje($pagina, 'Un puesto averiado no se puede poner en un módulo.');
        }
        if ($accion == 'asignar' && $origen) {
            volver_con_mensaje($pagina, $codigo . ' ya está en un módulo.');
        }
        if ($accion == 'mover' && !$origen) {
            volver_con_mensaje($pagina, $codigo . ' está en el inventario, usa asignar.');
        }

        $destino = is_numeric($idDestino) ? buscar_modulo($pdo, (int) $idDestino) : false;

        if (!$destino) {
            volver_con_mensaje($pagina, 'El módulo de destino no existe.');
        }
        if ($origen && $origen['ID_Modulo'] == $destino['ID_Modulo']) {
            volver_con_mensaje($pagina, $codigo . ' ya está en ' . $destino['Nombre_Modulo'] . '.');
        }
        // Un PC va a módulos de PC, un SIM a módulos de SIM...
        // El tipo del puesto se saca del código: 'PC-012' empieza por 'PC-'. strpos devuelve 0 si empieza así
        // (por eso se compara con !== 0: si no está devuelve false, y false == 0 sería true con dos iguales).
        if (strpos($codigo, $destino['Tipo'] . '-') !== 0) {
            volver_con_mensaje($pagina, $codigo . ' no es del tipo ' . $destino['Tipo'] . '.');
        }
        if (puestos_modulo($pdo, $destino['ID_Modulo']) >= (int) $destino['Capacitat']) {
            volver_con_mensaje($pagina, $destino['Nombre_Modulo'] . ' ya tiene todos sus puestos (' . $destino['Capacitat'] . ').');
        }

        $pdo->beginTransaction();

        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET ID_Modulo = ? WHERE ID_Lugar = ?");
        $update->execute([$destino['ID_Modulo'], $lugar['ID_Lugar']]);

        guardar_historial_lugar($pdo, $lugar, $accion == 'asignar' ? 'ASIGNADO' : 'MOVIDO', $origen, $destino, $usuario);

        $pdo->commit();

        volver_con_mensaje($pagina, $codigo . ' ahora está en ' . $destino['Nombre_Modulo'] . '.', 'exito');
    }

    // ---------- RETIRAR AL INVENTARIO ----------
    if ($accion == 'retirar') {

        if (!$origen) {
            volver_con_mensaje($pagina, $codigo . ' ya está en el inventario.');
        }

        $pdo->beginTransaction();

        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET ID_Modulo = NULL WHERE ID_Lugar = ?");
        $update->execute([$lugar['ID_Lugar']]);

        guardar_historial_lugar($pdo, $lugar, 'RETIRADO', $origen, null, $usuario);

        $pdo->commit();

        volver_con_mensaje($pagina, $codigo . ' se ha retirado al inventario.', 'exito');
    }

    // ---------- AVERIADO: SALE DE PRODUCCIÓN ----------
    if ($accion == 'averiar') {

        if ($lugar['Estado'] == 'Averiado') {
            volver_con_mensaje($pagina, $codigo . ' ya está averiado.');
        }

        $pdo->beginTransaction();

        // Averiado = sin módulo (lo obliga el CHECK de la tabla)
        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET Estado = 'Averiado', ID_Modulo = NULL WHERE ID_Lugar = ?");
        $update->execute([$lugar['ID_Lugar']]);

        guardar_historial_lugar($pdo, $lugar, 'AVERIADO', $origen, null, $usuario);

        $pdo->commit();

        volver_con_mensaje($pagina, $codigo . ' está fuera de producción hasta que se repare.', 'exito');
    }

    // ---------- REPARADO: VUELVE AL INVENTARIO ----------
    if ($accion == 'reparar') {

        if ($lugar['Estado'] != 'Averiado') {
            volver_con_mensaje($pagina, $codigo . ' no está averiado.');
        }

        $pdo->beginTransaction();

        $update = $pdo->prepare("UPDATE tbl_lugar_juego SET Estado = 'Operativo' WHERE ID_Lugar = ?");
        $update->execute([$lugar['ID_Lugar']]);

        guardar_historial_lugar($pdo, $lugar, 'REPARADO', null, null, $usuario);

        $pdo->commit();

        volver_con_mensaje($pagina, $codigo . ' vuelve a estar operativo en el inventario.', 'exito');
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al mover puesto: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
