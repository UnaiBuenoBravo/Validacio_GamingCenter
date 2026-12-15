<?php
// FUNCIONES QUE USAN VARIOS CONTROLADORES

// Puestos reales (lugares de juego operativos) que tiene un módulo
function puestos_modulo($pdo, $idModulo) {
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_lugar_juego WHERE ID_Modulo = ? AND Estado = 'Operativo'");
    $consulta->execute([$idModulo]);
    return (int) $consulta->fetchColumn();
}

// Reserva activa que está en curso ahora mismo en un módulo (o false si no hay)
// 'En curso' = la reserva es de hoy y la hora actual está entre la hora de inicio y la de fin.
function reserva_en_curso($pdo, $idModulo) {
    $consulta = $pdo->prepare(
        "SELECT * FROM tbl_reserva
         WHERE ID_Modulo = ? AND Estado = 'Activa'
         AND Fecha = CURDATE() AND CURTIME() BETWEEN Hora_Ini AND Hora_Fin
         LIMIT 1"
    );
    $consulta->execute([$idModulo]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}

// Personas que hay ahora en un módulo: ocupaciones abiertas + reserva en curso
function personas_en_modulo($pdo, $idModulo) {
    $consulta = $pdo->prepare("SELECT COALESCE(SUM(Cantidad_Personas), 0) FROM tbl_ocupacion WHERE ID_Modulo = ? AND Fecha_Fin IS NULL");
    $consulta->execute([$idModulo]);
    $personas = (int) $consulta->fetchColumn();

    $reserva = reserva_en_curso($pdo, $idModulo);
    if ($reserva) {
        $personas += (int) $reserva['Cantidad_Personas'];
    }
    return $personas;
}

// Guarda un movimiento en el historial de lugares de juego
// $origen y $destino son arrays con ID_Modulo y Nombre_Modulo (o null)
function guardar_historial_lugar($pdo, $lugar, $evento, $origen, $destino, $usuario) {
    $consulta = $pdo->prepare(
        "INSERT INTO tbl_historial_lugar
            (ID_Lugar, Codigo_Lugar, Evento, ID_Modulo_Origen, Modulo_Origen, ID_Modulo_Destino, Modulo_Destino, ID_Usuario, Username_Usuario)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $consulta->execute([
        $lugar['ID_Lugar'],
        $lugar['Codigo'],
        $evento,
        // Operador ternario: si hay módulo de origen guardamos su dato; si no (viene del inventario) guardamos NULL.
        $origen ? $origen['ID_Modulo'] : null,
        $origen ? $origen['Nombre_Modulo'] : null,
        $destino ? $destino['ID_Modulo'] : null,
        $destino ? $destino['Nombre_Modulo'] : null,
        $usuario['ID_Usuario'],
        $usuario['Username']
    ]);
}

// Busca un módulo con el tipo de su sala y su capacidad (o false si no existe)
function buscar_modulo($pdo, $idModulo) {
    $consulta = $pdo->prepare(
        "SELECT m.ID_Modulo, m.Nombre_Modulo, m.ID_Sala, mc.Capacitat, ts.Tipo
         FROM tbl_modulo m
         INNER JOIN tbl_modulo_capacitat mc ON m.ID_Capacitat = mc.ID_Capacitat
         INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
         INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
         WHERE m.ID_Modulo = ?"
    );
    $consulta->execute([$idModulo]);
    return $consulta->fetch(PDO::FETCH_ASSOC);
}
?>
