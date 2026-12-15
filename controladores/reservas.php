<?php
// RESERVAS: crear (comprobando que sea viable), cancelar
// y, solo el administrador, editar y eliminar cualquier reserva

require_once '../includes/sesion.php';
require_once '../includes/funciones.php';

solo_roles($ROLES_OPERAR);

$pagina = '../view/reservas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';

// Comprueba que una reserva sea viable. Devuelve el error o '' si está bien.
// $idReserva = la que se está editando (para no chocar consigo misma), 0 si es nueva.
// Se usa al CREAR (con $idReserva = 0) y al EDITAR (con el ID de la reserva).
// Devuelve un texto con el error, o '' si todo está bien. Así el mismo código valida las dos acciones.
function comprobar_reserva($pdo, $idModulo, $fecha, $horaIni, $horaFin, $cliente, $personas, $idReserva) {

    // 1) Datos del formulario
    if ($cliente == '' || mb_strlen($cliente) > 50) {
        return 'El nombre del cliente es obligatorio (máximo 50 caracteres).';
    }
    if (!is_numeric($personas) || (int) $personas < 1) {
        return 'El número de personas tiene que ser 1 o más.';
    }

    $dia = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dia || $dia->format('Y-m-d') != $fecha) {
        return 'El día no es válido.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $horaIni) || !preg_match('/^\d{2}:\d{2}$/', $horaFin)) {
        return 'Las horas no son válidas.';
    }
    if ($horaIni >= $horaFin) {
        return 'La hora de inicio tiene que ser anterior a la hora de fin.';
    }

    // 2) No se puede reservar en el pasado
    //    (una reserva nueva tiene que empezar más tarde; al editar basta con que no haya terminado)
    // strtotime('2026-12-15 18:00') convierte fecha+hora a segundos; time() son los segundos de ahora. Así se comparan.
    if ($idReserva == 0 && strtotime($fecha . ' ' . $horaIni) <= time()) {
        return 'La reserva tiene que empezar más tarde que ahora.';
    }
    if ($idReserva != 0 && strtotime($fecha . ' ' . $horaFin) <= time()) {
        return 'La reserva tiene que acabar más tarde que ahora.';
    }

    // 3) El módulo existe y tiene puestos suficientes
    $modulo = buscar_modulo($pdo, $idModulo);
    if (!$modulo) {
        return 'El módulo no existe.';
    }

    $puestos = puestos_modulo($pdo, $modulo['ID_Modulo']);
    if ((int) $personas > $puestos) {
        return $modulo['Nombre_Modulo'] . ' solo tiene ' . $puestos . ' puesto(s) operativo(s).';
    }

    // 4) Que no se solape con otra reserva activa del mismo módulo ese día
    //    (se solapan si una empieza antes de que acabe la otra y acaba después de que empiece)
    $consulta = $pdo->prepare(
        // Ejemplo de solape: existe 17:00-19:00 y piden 18:00-20:00 -> 17:00 < 20:00 y 19:00 > 18:00 => chocan.
        // ID_Reserva <> ? sirve para que, al editar, la reserva no choque consigo misma (al crear se pasa 0).
        "SELECT Nombre_Cliente, Hora_Ini, Hora_Fin FROM tbl_reserva
         WHERE ID_Modulo = ? AND Fecha = ? AND Estado = 'Activa'
         AND Hora_Ini < ? AND Hora_Fin > ? AND ID_Reserva <> ?
         LIMIT 1"
    );
    $consulta->execute([$modulo['ID_Modulo'], $fecha, $horaFin . ':00', $horaIni . ':00', $idReserva]);
    $choque = $consulta->fetch(PDO::FETCH_ASSOC);

    if ($choque) {
        return 'No es viable: ' . $modulo['Nombre_Modulo'] . ' ya está reservado de '
            . substr($choque['Hora_Ini'], 0, 5) . ' a ' . substr($choque['Hora_Fin'], 0, 5)
            . ' (' . $choque['Nombre_Cliente'] . ').';
    }

    return '';
}

// Datos que llegan del formulario (crear y editar)
$idModulo = $_POST['modulo'] ?? '';
$fecha = $_POST['fecha'] ?? '';
// substr(..., 0, 5) se queda con 'HH:MM' (el input time a veces envía segundos). En la BBDD se guarda con ':00'.
$horaIni = substr($_POST['hora_ini'] ?? '', 0, 5);
$horaFin = substr($_POST['hora_fin'] ?? '', 0, 5);
$cliente = trim($_POST['cliente'] ?? '');
$personas = $_POST['personas'] ?? '';

try {
    // ---------- CREAR ----------
    if ($accion == 'crear') {

        $error = comprobar_reserva($pdo, $idModulo, $fecha, $horaIni, $horaFin, $cliente, $personas, 0);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        $insert = $pdo->prepare(
            "INSERT INTO tbl_reserva
                (ID_Modulo, ID_Gamemaster, Username_Gamemaster, Nombre_Cliente, Cantidad_Personas, Fecha, Hora_Ini, Hora_Fin, Estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Activa')"
        );
        $insert->execute([
            $idModulo,
            $id_usuario,
            $usuario['Username'],
            $cliente,
            (int) $personas,
            $fecha,
            $horaIni . ':00',
            $horaFin . ':00'
        ]);

        volver_con_mensaje($pagina, 'Reserva creada el ' . date('d/m/Y', strtotime($fecha)) . ' de ' . $horaIni . ' a ' . $horaFin . '.', 'exito');
    }

    // Para el resto de acciones buscamos la reserva
    $consulta = $pdo->prepare("SELECT * FROM tbl_reserva WHERE ID_Reserva = ?");
    $consulta->execute([$_POST['id'] ?? 0]);
    $reserva = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$reserva) {
        volver_con_mensaje($pagina, 'La reserva no existe.');
    }

    // ---------- CANCELAR ----------
    if ($accion == 'cancelar') {

        //solo_roles($ROLES_OPERAR);

        if ($reserva['Estado'] != 'Activa') {
            volver_con_mensaje($pagina, 'La reserva ya está cancelada.');
        }
        if (strtotime($reserva['Fecha'] . ' ' . $reserva['Hora_Fin']) < time()) {
            volver_con_mensaje($pagina, 'La reserva ya ha terminado.');
        }
        // Solo quien la hizo, o un gerente / administrador
        if ($reserva['ID_Gamemaster'] != $id_usuario && !tiene_rol(['Administrador', 'Gerente', 'Gamemaster'])) {
            volver_con_mensaje($pagina, 'Solo puede cancelarla quien la hizo, el gerente o el administrador.');
        }

        $update = $pdo->prepare("UPDATE tbl_reserva SET Estado = 'Cancelada' WHERE ID_Reserva = ?");
        $update->execute([$reserva['ID_Reserva']]);

        volver_con_mensaje($pagina, 'Reserva de ' . $reserva['Nombre_Cliente'] . ' cancelada.', 'exito');
    }

    // ---------- EDITAR (admin, gerente y gamemaster ver $OLRES_OPERAR en sesion.php) ----------
    if ($accion == 'editar') {

        solo_roles($ROLES_OPERAR);

        if ($reserva['Estado'] != 'Activa') {
            volver_con_mensaje($pagina, 'Una reserva cancelada no se puede editar.');
        }

        $error = comprobar_reserva($pdo, $idModulo, $fecha, $horaIni, $horaFin, $cliente, $personas, $reserva['ID_Reserva']);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        $update = $pdo->prepare(
            "UPDATE tbl_reserva
             SET ID_Modulo = ?, Nombre_Cliente = ?, Cantidad_Personas = ?, Fecha = ?, Hora_Ini = ?, Hora_Fin = ?
             WHERE ID_Reserva = ?"
        );
        $update->execute([$idModulo, $cliente, (int) $personas, $fecha, $horaIni . ':00', $horaFin . ':00', $reserva['ID_Reserva']]);

        volver_con_mensaje($pagina, 'Reserva de ' . $cliente . ' actualizada.', 'exito');
    }

    // ---------- ELIMINAR ----------
    if ($accion == 'eliminar') {

        solo_roles($ROLES_OPERAR);

        $delete = $pdo->prepare("DELETE FROM tbl_reserva WHERE ID_Reserva = ?");
        $delete->execute([$reserva['ID_Reserva']]);

        volver_con_mensaje($pagina, 'Reserva de ' . $reserva['Nombre_Cliente'] . ' eliminada.', 'exito');
    }

    volver_con_mensaje($pagina, 'Acción no válida.');

} catch (PDOException $e) {
    error_log('Error en reservas: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
