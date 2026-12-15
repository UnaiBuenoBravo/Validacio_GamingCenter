<?php

// Sesión, usuario conectado, rol y función limpiar()
require_once '../includes/sesion.php';

try {

    // VALIDAMOS EL FILTRO
    $filtro = $_GET['tipo'] ?? 'TODAS';

    if (!in_array($filtro, ['TODAS', 'PC', 'SIM', 'VIP'])) {
        $filtro = 'TODAS';
    }

    // BUSCAMOS LAS SALAS
    if ($filtro == 'TODAS') {

        $consulta_salas = $pdo->query(
            "SELECT s.ID_Sala, s.Nombre_Sala, s.Imagen, t.Tipo
             FROM tbl_sala s
             INNER JOIN tbl_tipo_sala t
             ON s.ID_Tipo_Sala = t.ID_Tipo_Sala
             ORDER BY s.ID_Sala"
        );

    } else {

        $consulta_salas = $pdo->prepare(
            "SELECT s.ID_Sala, s.Nombre_Sala, s.Imagen, t.Tipo
             FROM tbl_sala s
             INNER JOIN tbl_tipo_sala t
             ON s.ID_Tipo_Sala = t.ID_Tipo_Sala
             WHERE t.Tipo = ?
             ORDER BY s.ID_Sala"
        );

        $consulta_salas->execute([$filtro]);
    }

    $salas = $consulta_salas->fetchAll(PDO::FETCH_ASSOC);

    // TOTAL DE SALAS
    $consulta_total = $pdo->query(
        "SELECT COUNT(*) FROM tbl_sala"
    );

    $total_salas = $consulta_total->fetchColumn();

    // BUSCAMOS TODOS LOS MODULOS
    // Un módulo está ocupado si tiene una ocupación abierta (Fecha_Fin IS NULL)
    // o una reserva activa en curso (hoy y dentro de su franja horaria).
    // Los puestos son los lugares de juego operativos que tiene asignados.
    // SUBCONSULTAS en el SELECT: por cada módulo (m) se calcula una columna extra.
    //   Puestos            -> cuántos puestos operativos tiene el módulo
    //   Personas_Ocupacion -> personas de las ocupaciones abiertas (Fecha_Fin IS NULL). COALESCE(...,0) cambia NULL por 0
    //   Personas_Reserva   -> personas de la reserva en curso ahora mismo, o NULL si no hay
    $consulta_modulos = $pdo->query(
        "SELECT
            m.ID_Modulo,
            m.ID_Sala,
            m.Nombre_Modulo,
            c.Capacitat,
            (SELECT COUNT(*) FROM tbl_lugar_juego lj
             WHERE lj.ID_Modulo = m.ID_Modulo AND lj.Estado = 'Operativo') AS Puestos,
            (SELECT COALESCE(SUM(o.Cantidad_Personas), 0) FROM tbl_ocupacion o
             WHERE o.ID_Modulo = m.ID_Modulo AND o.Fecha_Fin IS NULL) AS Personas_Ocupacion,
            (SELECT r.Cantidad_Personas FROM tbl_reserva r
             WHERE r.ID_Modulo = m.ID_Modulo AND r.Estado = 'Activa'
             AND r.Fecha = CURDATE() AND CURTIME() BETWEEN r.Hora_Ini AND r.Hora_Fin
             LIMIT 1) AS Personas_Reserva

         FROM tbl_modulo m

         INNER JOIN tbl_modulo_capacitat c
         ON m.ID_Capacitat = c.ID_Capacitat

         ORDER BY m.ID_Sala, m.ID_Modulo"
    );

    $modulos = $consulta_modulos->fetchAll(PDO::FETCH_ASSOC);

    // AGRUPAMOS LOS MODULOS POR SALA Y CALCULAMOS SU ESTADO
    $modulos_por_sala = [];

    $total_modulos = count($modulos);
    $modulos_libres = 0;
    $puestos_totales = 0;
    $puestos_ocupados = 0;

    foreach ($modulos as $modulo) {

        $ocupado = ($modulo['Personas_Ocupacion'] > 0 || $modulo['Personas_Reserva'] !== null);
        $modulo['ocupado'] = $ocupado;

        // Array agrupado: $modulos_por_sala[ID_Sala] = lista de módulos de esa sala. El [] del final añade al final de la lista.
        $modulos_por_sala[$modulo['ID_Sala']][] = $modulo;

        // ESTADISTICAS GENERALES
        $puestos_totales += (int) $modulo['Puestos'];

        if ($ocupado) {
            $puestos_ocupados += (int) $modulo['Personas_Ocupacion'] + (int) $modulo['Personas_Reserva'];
        } else {
            $modulos_libres++;
        }
    }

    // PORCENTAJE GENERAL DE OCUPACION
    $porcentaje = 0;

    if ($puestos_totales > 0) {

        $porcentaje = round(
            ($puestos_ocupados / $puestos_totales) * 100
        );
    }

} catch (PDOException $e) {

    error_log('Error en Sala de control: ' . $e->getMessage());

    die('No se han podido cargar los datos de Sala de control.');
}

?>
