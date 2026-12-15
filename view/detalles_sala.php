<?php

// Sesión, usuario conectado, rol y función limpiar()
require_once "../includes/sesion.php";

// RECIBIMOS EL ID DE LA SALA
// Si llega ?id= (desde la sala de control) se guarda en sesión.
// Si no llega (p. ej. tras ocupar un módulo) se usa el de la sesión.
// Guardamos la sala en la sesión porque los controladores (ocupar, liberar, mover...) redirigen
// a detalles_sala.php SIN ?id=, y así sabemos a qué sala volver.
if (isset($_GET['id'])) {
    $_SESSION['ID_SALA'] = $_GET['id'];
}

$id_sala = $_SESSION['ID_SALA'] ?? '';

if (!filter_var($id_sala, FILTER_VALIDATE_INT) || $id_sala < 1) {
    unset($_SESSION['ID_SALA']);
    header('Location: ../view/sala_control.php');
    exit();
}
$id_sala = (int) $id_sala;

try {
    // DATOS DE LA SALA
    $stmtSala = $pdo->prepare("
        SELECT s.ID_Sala, s.Nombre_Sala, s.Imagen, ts.Tipo
        FROM tbl_sala s
        INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
        WHERE s.ID_Sala = ?
    ");
    $stmtSala->execute([$id_sala]);
    $sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

    // COMPROBAMOS QUE LA SALA EXISTA
    if (!$sala) {
        unset($_SESSION['ID_SALA']);
        header('Location: ../view/sala_control.php');
        exit();
    }

    $tipo_sala = $sala['Tipo'];
    $nombre_sala = $sala['Nombre_Sala'];

    // LEFT JOIN: salen TODOS los módulos; si no hay reserva en curso, las columnas de r vienen a NULL.
    // Por eso más abajo se mira si $m['ID_Reserva'] !== null para saber si hay reserva ahora.
    // MÓDULOS DE LA SALA
    // Personas de las ocupaciones abiertas (Fecha_Fin IS NULL) y la reserva activa en curso (si hay)
    $stmt = $pdo->prepare("
        SELECT m.ID_Modulo, m.Nombre_Modulo, mc.Capacitat,
            (SELECT COALESCE(SUM(o.Cantidad_Personas), 0) FROM tbl_ocupacion o
             WHERE o.ID_Modulo = m.ID_Modulo AND o.Fecha_Fin IS NULL) AS jugadores_abiertos,
            (SELECT MIN(o.Fecha_Ini) FROM tbl_ocupacion o
             WHERE o.ID_Modulo = m.ID_Modulo AND o.Fecha_Fin IS NULL) AS Fecha_Ini,
            r.ID_Reserva,
            r.Nombre_Cliente AS Reserva_Cliente,
            r.Cantidad_Personas AS Reserva_Personas,
            r.Username_Gamemaster AS Reserva_GM,
            r.Hora_Ini,
            r.Hora_Fin
        FROM tbl_modulo m
        INNER JOIN tbl_modulo_capacitat mc ON m.ID_Capacitat = mc.ID_Capacitat
        LEFT JOIN tbl_reserva r
            ON r.ID_Modulo = m.ID_Modulo
            AND r.Estado = 'Activa'
            AND r.Fecha = CURDATE()
            AND CURTIME() BETWEEN r.Hora_Ini AND r.Hora_Fin
        WHERE m.ID_Sala = ?
        ORDER BY m.ID_Modulo
    ");
    $stmt->execute([$id_sala]);
    $modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // GRUPOS QUE OCUPAN CADA MÓDULO AHORA MISMO
    $stmtGrupos = $pdo->prepare("
        SELECT o.ID_Ocupacion, o.ID_Modulo, o.Nombre_Cliente, o.Cantidad_Personas, o.Username_Gamemaster
        FROM tbl_ocupacion o
        INNER JOIN tbl_modulo m ON o.ID_Modulo = m.ID_Modulo
        WHERE m.ID_Sala = ? AND o.Fecha_Fin IS NULL
        ORDER BY o.Fecha_Ini
    ");
    $stmtGrupos->execute([$id_sala]);

    $ocupacionesPorModulo = [];
    foreach ($stmtGrupos->fetchAll(PDO::FETCH_ASSOC) as $grupo) {
        // Agrupamos los grupos por módulo: $ocupacionesPorModulo[ID_Modulo] = [grupo1, grupo2...]. Lo usa liberar.js.
        $ocupacionesPorModulo[(int) $grupo['ID_Modulo']][] = $grupo;
    }

    // PUESTOS (PC-xxx, SIM-xxx, VIP-xxx) operativos de cada módulo de la sala
    $stmtPuestos = $pdo->prepare("
        SELECT lj.ID_Lugar, lj.ID_Modulo, lj.Codigo
        FROM tbl_lugar_juego lj
        INNER JOIN tbl_modulo m ON lj.ID_Modulo = m.ID_Modulo
        WHERE m.ID_Sala = ? AND lj.Estado = 'Operativo'
        ORDER BY lj.Codigo ASC
    ");
    $stmtPuestos->execute([$id_sala]);

    $puestosPorModulo = [];
    foreach ($stmtPuestos->fetchAll(PDO::FETCH_ASSOC) as $fp) {
        $puestosPorModulo[(int) $fp['ID_Modulo']][] = $fp;
    }

    // DATOS PARA AÑADIR Y MOVER PUESTOS
    // (añadir desde el inventario: también gamemaster y gerente; mover/retirar/averiar: admin y mantenimiento)
    $modulosDestino = [];
    $inventario = [];

    if (tiene_rol($ROLES_ASIGNAR)) {
        // Módulos del mismo tipo (de cualquier sala) con sus puestos y capacidad
        $stmtDestino = $pdo->prepare("
            SELECT m.ID_Modulo, m.Nombre_Modulo, s.Nombre_Sala, ts.Tipo, mc.Capacitat,
                (SELECT COUNT(*) FROM tbl_lugar_juego lj
                 WHERE lj.ID_Modulo = m.ID_Modulo AND lj.Estado = 'Operativo') AS Puestos
            FROM tbl_modulo m
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
            INNER JOIN tbl_modulo_capacitat mc ON m.ID_Capacitat = mc.ID_Capacitat
            WHERE s.ID_Tipo_Sala = (SELECT ID_Tipo_Sala FROM tbl_sala WHERE ID_Sala = ?)
            ORDER BY s.Nombre_Sala, m.Nombre_Modulo
        ");
        $stmtDestino->execute([$id_sala]);
        $modulosDestino = $stmtDestino->fetchAll(PDO::FETCH_ASSOC);

        // Puestos del inventario (sin módulo y operativos) del mismo tipo que la sala
        $stmtInv = $pdo->prepare("
            SELECT ID_Lugar, Codigo FROM tbl_lugar_juego
            WHERE ID_Modulo IS NULL AND Estado = 'Operativo' AND Codigo LIKE ?
            ORDER BY Codigo
        ");
        $stmtInv->execute([$tipo_sala . '-%']);
        $inventario = $stmtInv->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {

    error_log('Error en detalles_sala: ' . $e->getMessage());

    die('No se han podido cargar los datos de la sala.');
}

// CALCULAMOS EL PORCENTAJE DE MODULOS OCUPADOS
$total = count($modulos);
$ocupados = 0;

foreach ($modulos as $m) {
    if ($m['jugadores_abiertos'] > 0 || $m['ID_Reserva'] !== null) {
        $ocupados++;
    }
}

$porcentaje = 0;

if ($total > 0) {
    $porcentaje = round(($ocupados / $total) * 100);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gaming Center · Sala</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/detalles.css">
</head>
<body>
    <?php $pagina_activa = 'sala'; include '../includes/header.php'; ?>

    <main class="contenido">
        <a href="../view/sala_control.php"
           class="volver"
           id="volver"
           data-escala="1.1">
            &lt; - Sala de control
        </a>

        <div class="cabecera-detalle">
            <?php if (!empty($sala['Imagen'])): ?>
                <img class="imagen-detalle" src="../<?= limpiar($sala['Imagen']) ?>" alt="<?= limpiar($nombre_sala) ?>">
            <?php endif; ?>

            <div>
                <div class="tipo-sala">
                    <?= limpiar(strtoupper($tipo_sala)) ?>
                </div>

                <h1 class="nombre-sala">
                    <?= limpiar($nombre_sala) ?>
                </h1>
            </div>
        </div>

        <div class="leyenda">
            <span class="l-libre">Libre</span>
            <span class="l-ocupado">Ocupado</span>
        </div>

        <?php if (tiene_rol($ROLES_PUESTOS)): ?>
            <p class="ayuda-puestos">Pulsa sobre un puesto para moverlo a otro módulo, retirarlo al inventario o marcarlo como averiado.</p>
        <?php elseif (tiene_rol($ROLES_ASIGNAR)): ?>
            <p class="ayuda-puestos">Si llega un grupo más grande que un módulo, pulsa "+" para añadirle un puesto libre del inventario.</p>
        <?php endif; ?>

        <?php if (count($modulos) == 0): ?>
            <p class="ayuda-puestos">Esta sala todavía no tiene módulos.</p>
        <?php endif; ?>

        <section class="grid">
            <?php foreach ($modulos as $i => $m): ?>
                <?php
                    $idMod = (int) $m['ID_Modulo'];
                    $capacidad = (int) $m['Capacitat'];
                    $puestos = $puestosPorModulo[$idMod] ?? [];
                    $totalPuestos = count($puestos);

                    // Una reserva en curso cuenta como ocupación
                    $hayReserva = ($m['ID_Reserva'] !== null);
                    $jugadoresOcupados = (int) $m['jugadores_abiertos'];
                    if ($hayReserva) {
                        $jugadoresOcupados += (int) $m['Reserva_Personas'];
                    }

                    $puestosLibres = max(0, $totalPuestos - $jugadoresOcupados);
                    $ocupado = ($jugadoresOcupados > 0 || $hayReserva);
                    $grupos = $ocupacionesPorModulo[$idMod] ?? [];
                ?>

                <article
                    class="evento modulo <?= $ocupado ? 'ocupado' : '' ?>"
                    id="modulo_<?= $i ?>"
                    data-escala="1.03">

                    <div class="modulo-top">
                        <span>
                            <?= limpiar(strtoupper($tipo_sala)) ?>
                            · <?= $totalPuestos ?> / <?= $capacidad ?> PUESTOS
                        </span>

                        <span class="badge">
                            <?= $ocupado ? 'OCUPADO' : 'LIBRE' ?>
                        </span>
                    </div>

                    <h2 class="modulo-nombre">
                        <?= limpiar($m['Nombre_Modulo']) ?>
                    </h2>

                    <!-- PUESTOS: los primeros se pintan ocupados según las personas que hay -->
                    <div class="puestos">
                        <?php foreach ($puestos as $idxPuesto => $p): ?>
                            <!-- Si hay 3 personas, los puestos 0, 1 y 2 se pintan ocupados y el resto libres (es solo visual). -->
                            <?php $puestoOcupado = ($idxPuesto < $jugadoresOcupados); ?>

                            <?php if (tiene_rol($ROLES_PUESTOS)): ?>
                                <button type="button"
                                    class="puesto puesto-movible <?= $puestoOcupado ? 'puesto-ocupado' : 'puesto-libre' ?>"
                                    onclick="opcionesPuesto(<?= (int) $p['ID_Lugar'] ?>, <?= limpiar(json_encode($p['Codigo'])) ?>, <?= $idMod ?>)">
                                    <?= limpiar($p['Codigo']) ?>
                                </button>
                            <?php else: ?>
                                <div class="puesto <?= $puestoOcupado ? 'puesto-ocupado' : 'puesto-libre' ?>">
                                    <?= limpiar($p['Codigo']) ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($totalPuestos == 0): ?>
                            <span class="sin-puestos">Sin puestos asignados</span>
                        <?php endif; ?>

                        <!-- Añadir un puesto del inventario si queda hueco en el módulo -->
                        <?php if (tiene_rol($ROLES_ASIGNAR) && $totalPuestos < $capacidad): ?>
                            <button type="button" class="puesto puesto-anadir" onclick="anadirPuesto(<?= $idMod ?>, <?= limpiar(json_encode($m['Nombre_Modulo'])) ?>)">+</button>
                        <?php endif; ?>
                    </div>

                    <?php if ((int) $m['jugadores_abiertos'] > 0): ?>

                        <div class="info">
                            <?= $jugadoresOcupados ?> / <?= $totalPuestos ?> puestos ocupados · Desde las
                            <?= limpiar(date('H:i', strtotime($m['Fecha_Ini']))) ?>
                        </div>

                        <?php foreach ($grupos as $grupo): ?>
                            <div class="grupo-ocupacion">
                                <strong><?= limpiar($grupo['Nombre_Cliente']) ?></strong>
                                <span><?= (int) $grupo['Cantidad_Personas'] ?> jugadores · GM: <?= limpiar($grupo['Username_Gamemaster']) ?></span>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($hayReserva): ?>
                            <div class="info-extra">
                                Reserva en curso: <?= limpiar($m['Reserva_Cliente']) ?>
                                (<?= substr($m['Hora_Ini'], 0, 5) ?> - <?= substr($m['Hora_Fin'], 0, 5) ?>)
                            </div>
                        <?php else: ?>
                            <div class="info-extra"></div>
                        <?php endif; ?>

                        <?php if (tiene_rol($ROLES_OPERAR)): ?>
                            <button class="btn-modulo liberar" type="button" onclick="liberar(<?= $idMod ?>)">
                                LIBERAR
                            </button>
                        <?php endif; ?>

                    <?php elseif ($hayReserva): ?>

                        <!-- La reserva se ve como una ocupación dentro de su franja horaria -->
                        <div class="info">
                            <?= $jugadoresOcupados ?> / <?= $totalPuestos ?> puestos ocupados · Reserva en curso
                        </div>

                        <div class="grupo-ocupacion">
                            <strong><?= limpiar($m['Reserva_Cliente']) ?></strong>
                            <span><?= (int) $m['Reserva_Personas'] ?> jugadores · GM: <?= limpiar($m['Reserva_GM']) ?></span>
                        </div>

                        <div class="info-extra">
                            Reservado de <?= substr($m['Hora_Ini'], 0, 5) ?> a <?= substr($m['Hora_Fin'], 0, 5) ?>
                        </div>

                    <?php else: ?>

                        <div class="info"> 0 / <?= $totalPuestos ?> puestos ocupados · Disponible</div>

                        <div class="info-extra">
                            Listo para nuevos jugadores
                        </div>

                    <?php endif; ?>

                    <!-- Durante una reserva el módulo queda bloqueado -->
                    <?php if (tiene_rol($ROLES_OPERAR) && !$hayReserva && $puestosLibres > 0): ?>
                        <button
                            class="ocupar btn-evento btn-modulo"
                            type="button"
                            data-modulo="<?= $idMod ?>"
                            data-capacidad="<?= $puestosLibres ?>">
                            <?= $jugadoresOcupados > 0 ? "OCUPAR MÁS ({$puestosLibres} LIBRES)" : "OCUPAR MÓDULO ({$puestosLibres} LIBRES)" ?>
                        </button>
                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </section>

        <section class="estado-sala" id="estado_sala">

            <div class="titulo">
                Estado de la sala
            </div>

            <div class="barra">

                <div
                    class="barra-relleno"
                    style="width: <?= $porcentaje ?>%">
                </div>

            </div>

            <div class="porcentaje">
                <?= $porcentaje ?>% de ocupación
            </div>

        </section>

    </main>

    <!-- Datos que necesitan los SweetAlert (los preparamos aquí con PHP) -->
    <script>
        // SIN AJAX: PHP escribe los datos como variables de JavaScript al cargar la página.
        // json_encode convierte el array de PHP en un objeto/array de JS. JSON_HEX_TAG evita que un en un texto rompa la página.
        const ocupaciones = <?= json_encode($ocupacionesPorModulo, JSON_HEX_TAG) ?>;
        const modulosDestino = <?= json_encode($modulosDestino, JSON_HEX_TAG) ?>;
        const inventario = <?= json_encode($inventario, JSON_HEX_TAG) ?>;
        const volver = "detalles";
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/sala_control_efectos.js"></script>
    <script src="../js/ocupar.js"></script>
    <script src="../js/liberar.js"></script>
    <script src="../js/puestos.js"></script>
    <?php include '../includes/mensaje.php'; ?>

</body>
</html>
