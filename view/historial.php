<?php
// HISTORIAL
// Cuatro pestañas: ocupaciones, reservas, movimientos de puestos y accesos (login/logout).
// En cada pestaña los filtros se suman entre ellos con AND.
require_once '../includes/sesion.php';

$vista = $_GET['vista'] ?? 'ocupaciones';
if (!in_array($vista, ['ocupaciones', 'reservas', 'puestos', 'accesos'])) {
    $vista = 'ocupaciones';
}

// Filtros que pueden llegar (no todos se usan en todas las pestañas)
$filtroTipo    = (int) ($_GET['tipo'] ?? 0);
$filtroSala    = (int) ($_GET['sala'] ?? 0);
$filtroModulo  = (int) ($_GET['modulo'] ?? 0);
$filtroUsuario = trim($_GET['usuario'] ?? '');
$filtroFecha   = $_GET['fecha'] ?? '';
$filtroEstado  = $_GET['estado'] ?? '';
$filtroEvento  = $_GET['evento'] ?? '';
$filtroAccion  = $_GET['accion'] ?? '';
$filtroTexto   = trim($_GET['texto'] ?? '');

$condiciones = [];
$parametros = [];
$filas = [];

try {
    // Datos para los selects de los filtros
    $tipo = $pdo->query("SELECT ID_Tipo_Sala, Tipo FROM tbl_tipo_sala ORDER BY Tipo")->fetchAll(PDO::FETCH_ASSOC);

    // Salas filtradas por tipo si se ha seleccionado un tipo
    $sqlSalas = "SELECT ID_Sala, Nombre_Sala FROM tbl_sala";
    if ($filtroTipo > 0) {
        // Aquí se concatena sin ? porque $filtroTipo ya es un número seguro: arriba se hizo (int) $_GET['tipo'].
        $sqlSalas .= " WHERE ID_Tipo_Sala = " . $filtroTipo;
    }
    $sala = $pdo->query($sqlSalas . " ORDER BY Nombre_Sala")->fetchAll(PDO::FETCH_ASSOC);

    // Módulos filtrados por sala y/o tipo si se han seleccionado
    $sqlModulos = "SELECT m.ID_Modulo, m.Nombre_Modulo FROM tbl_modulo m INNER JOIN tbl_sala s ON s.ID_Sala = m.ID_Sala";
    $condModulos = [];
    if ($filtroTipo > 0) { $condModulos[] = "s.ID_Tipo_Sala = " . $filtroTipo; }
    if ($filtroSala > 0) { $condModulos[] = "m.ID_Sala = " . $filtroSala; }
    if (count($condModulos) > 0) {
        $sqlModulos .= " WHERE " . implode(" AND ", $condModulos);
    }
    $modulo = $pdo->query($sqlModulos . " ORDER BY m.Nombre_Modulo")->fetchAll(PDO::FETCH_ASSOC);

    // ===================== OCUPACIONES =====================
    if ($vista == 'ocupaciones') {
        if ($filtroTipo > 0)      { $condiciones[] = "ts.ID_Tipo_Sala = ?"; $parametros[] = $filtroTipo; }
        if ($filtroSala > 0)      { $condiciones[] = "s.ID_Sala = ?"; $parametros[] = $filtroSala; }
        if ($filtroModulo > 0)    { $condiciones[] = "o.ID_Modulo = ?"; $parametros[] = $filtroModulo; }
        if ($filtroUsuario != '') { $condiciones[] = "o.Username_Gamemaster = ?"; $parametros[] = $filtroUsuario; }
        if ($filtroFecha != '')   { $condiciones[] = "DATE(o.Fecha_Ini) = ?"; $parametros[] = $filtroFecha; }

        $sql = "SELECT o.*, s.Nombre_Sala, ts.Tipo, mc.Capacitat
                FROM tbl_ocupacion o
                LEFT JOIN tbl_modulo m ON m.ID_Modulo = o.ID_Modulo
                LEFT JOIN tbl_sala s ON s.ID_Sala = m.ID_Sala
                LEFT JOIN tbl_tipo_sala ts ON ts.ID_Tipo_Sala = s.ID_Tipo_Sala
                LEFT JOIN tbl_modulo_capacitat mc ON mc.ID_Capacitat = m.ID_Capacitat";
        if (count($condiciones) > 0) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }
        $sql .= " ORDER BY o.Fecha_Ini DESC";

        $usuarios = $pdo->query("SELECT DISTINCT Username_Gamemaster FROM tbl_ocupacion ORDER BY Username_Gamemaster")->fetchAll(PDO::FETCH_COLUMN);

        // Gráfico: ocupaciones por tipo de sala
        // FETCH_KEY_PAIR devuelve un array clave => valor con las 2 columnas: ['PC' => 12, 'SIM' => 5, 'VIP' => 3].
        $grafico = $pdo->query("SELECT ts.Tipo, COUNT(*) AS Total FROM tbl_ocupacion o
                INNER JOIN tbl_modulo m ON o.ID_Modulo = m.ID_Modulo
                INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
                INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
                GROUP BY ts.Tipo ORDER BY ts.Tipo")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ===================== RESERVAS =====================
    if ($vista == 'reservas') {
        if ($filtroTipo > 0)      { $condiciones[] = "s.ID_Tipo_Sala = ?"; $parametros[] = $filtroTipo; }
        if ($filtroSala > 0)      { $condiciones[] = "s.ID_Sala = ?"; $parametros[] = $filtroSala; }
        if ($filtroModulo > 0)    { $condiciones[] = "r.ID_Modulo = ?"; $parametros[] = $filtroModulo; }
        if ($filtroUsuario != '') { $condiciones[] = "r.Username_Gamemaster = ?"; $parametros[] = $filtroUsuario; }
        if ($filtroFecha != '')   { $condiciones[] = "r.Fecha = ?"; $parametros[] = $filtroFecha; }
        if (in_array($filtroEstado, ['activa', 'Cancelada'])) { $condiciones[] = "r.Estado = ?"; $parametros[] = $filtroEstado; }

        $sql = "SELECT r.*, m.Nombre_Modulo, s.Nombre_Sala, ts.Tipo
                FROM tbl_reserva r
                INNER JOIN tbl_modulo m ON m.ID_Modulo = r.ID_Modulo
                INNER JOIN tbl_sala s ON s.ID_Sala = m.ID_Sala
                INNER JOIN tbl_tipo_sala ts ON ts.ID_Tipo_Sala = s.ID_Tipo_Sala";
        if (count($condiciones) > 0) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }
        $sql .= " ORDER BY r.Fecha DESC, r.Hora_Ini DESC";

        $usuarios = $pdo->query("SELECT DISTINCT Username_Gamemaster FROM tbl_reserva ORDER BY Username_Gamemaster")->fetchAll(PDO::FETCH_COLUMN);
    }

    // ===================== MOVIMIENTOS DE PUESTOS =====================
    if ($vista == 'puestos') {
        if ($filtroTexto != '')   { $condiciones[] = "h.Codigo_Lugar LIKE ?"; $parametros[] = '%' . $filtroTexto . '%'; }
        if ($filtroEvento != '')  { $condiciones[] = "h.Evento = ?"; $parametros[] = $filtroEvento; }
        if ($filtroUsuario != '') { $condiciones[] = "h.Username_Usuario = ?"; $parametros[] = $filtroUsuario; }
        if ($filtroFecha != '')   { $condiciones[] = "DATE(h.Fecha) = ?"; $parametros[] = $filtroFecha; }
        if ($filtroModulo > 0)    { $condiciones[] = "(h.ID_Modulo_Origen = ? OR h.ID_Modulo_Destino = ?)"; $parametros[] = $filtroModulo; $parametros[] = $filtroModulo; }

        $sql = "SELECT h.* FROM tbl_historial_lugar h";
        if (count($condiciones) > 0) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }
        $sql .= " ORDER BY h.Fecha DESC, h.ID_Historial DESC";

        $usuarios = $pdo->query("SELECT DISTINCT Username_Usuario FROM tbl_historial_lugar ORDER BY Username_Usuario")->fetchAll(PDO::FETCH_COLUMN);
    }

    // ===================== ACCESOS =====================
    if ($vista == 'accesos') {
        if ($filtroUsuario != '') { $condiciones[] = "l.Username = ?"; $parametros[] = $filtroUsuario; }
        if (in_array($filtroAccion, ['LOGIN', 'LOGOUT'])) { $condiciones[] = "l.Accion = ?"; $parametros[] = $filtroAccion; }
        if ($filtroFecha != '')   { $condiciones[] = "DATE(l.Fecha) = ?"; $parametros[] = $filtroFecha; }

        $sql = "SELECT l.*, r.Nombre_Rol FROM tbl_log l
                LEFT JOIN tbl_usuario u ON u.ID_Usuario = l.ID_Usuario
                LEFT JOIN tbl_rol r ON r.ID_Rol = u.ID_Rol";
        if (count($condiciones) > 0) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }
        $sql .= " ORDER BY l.Fecha DESC, l.ID_Log DESC";

        $usuarios = $pdo->query("SELECT DISTINCT Username FROM tbl_log ORDER BY Username")->fetchAll(PDO::FETCH_COLUMN);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en historial: ' . $e->getMessage());
    die('No se ha podido cargar el historial.');
}

// Textos de cada pestaña
$titulos = [
    'ocupaciones' => 'Historial de ocupaciones',
    'reservas'    => 'Historial de reservas',
    'puestos'     => 'Movimientos de puestos',
    'accesos'     => 'Accesos del personal'
];
$subtitulos = [
    'ocupaciones' => 'Analiza el uso de cada sala y módulo para tomar decisiones de gerencia.',
    'reservas'    => 'Todas las reservas hechas por los gamemasters, realizada y canceladas.',
    'puestos'     => 'Altas, asignaciones, cambios de módulo, retiradas, averías y reparaciones de los puestos.',
    'accesos'     => 'Entradas y salidas de la aplicación. La duración del LOGOUT está en minutos.'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'historial'; include '../includes/header.php'; ?>

    <main>
        <h1><?= $titulos[$vista] ?></h1>
        <p class="subtitulo"><?= $subtitulos[$vista] ?></p>

        <!-- PESTAÑAS -->
        <nav class="pestanas">
            <a href="historial.php?vista=ocupaciones" class="<?= $vista == 'ocupaciones' ? 'seleccionado' : '' ?>">OCUPACIONES</a>
            <a href="historial.php?vista=reservas" class="<?= $vista == 'reservas' ? 'seleccionado' : '' ?>">RESERVAS</a>
            <a href="historial.php?vista=puestos" class="<?= $vista == 'puestos' ? 'seleccionado' : '' ?>">PUESTOS</a>
            <a href="historial.php?vista=accesos" class="<?= $vista == 'accesos' ? 'seleccionado' : '' ?>">ACCESOS</a>
        </nav>

        <?php if ($vista == 'ocupaciones'): ?>
            <section class="grafico-panel">
                <div>
                    <canvas id="myChart"></canvas>
                </div>
            </section>
        <?php endif; ?>

        <!-- FILTROS -->
        <section class="bloque" style="margin-top: 20px;">
            <form class="form-admin" method="get" action="historial.php">
                <input type="hidden" name="vista" value="<?= $vista ?>">

                <?php if ($vista == 'ocupaciones' || $vista == 'reservas'): ?>
                    <div class="campo">
                        <label for="filtro-tipo">Tipo</label>
                        <select id="filtro-tipo" name="tipo" onchange="this.form.submit()">
                            <option value="">Todos los tipos</option>
                            <?php foreach ($tipo as $t): ?>
                                <option value="<?= $t['ID_Tipo_Sala'] ?>" <?= ($filtroTipo === (int) $t['ID_Tipo_Sala']) ? 'selected' : '' ?>><?= limpiar($t['Tipo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="filtro-sala">Sala</label>
                        <select id="filtro-sala" name="sala" onchange="this.form.submit()">
                            <option value="">Todas las salas</option>
                            <?php foreach ($sala as $s): ?>
                                <option value="<?= $s['ID_Sala'] ?>" <?= ($filtroSala === (int) $s['ID_Sala']) ? 'selected' : '' ?>><?= limpiar($s['Nombre_Sala']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($vista != 'accesos'): ?>
                    <div class="campo">
                        <label for="filtro-modulo">Módulo</label>
                        <select id="filtro-modulo" name="modulo">
                            <option value="">Todos los módulos</option>
                            <?php foreach ($modulo as $m): ?>
                                <option value="<?= $m['ID_Modulo'] ?>" <?= ($filtroModulo === (int) $m['ID_Modulo']) ? 'selected' : '' ?>><?= limpiar($m['Nombre_Modulo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($vista == 'puestos'): ?>
                    <div class="campo">
                        <label for="filtro-texto">Código del puesto</label>
                        <input type="text" id="filtro-texto" name="texto" value="<?= limpiar($filtroTexto) ?>">
                    </div>

                    <div class="campo">
                        <label for="filtro-evento">Evento</label>
                        <select id="filtro-evento" name="evento">
                            <option value="">Todos</option>
                            <?php foreach (['ALTA', 'ASIGNADO', 'MOVIDO', 'RETIRADO', 'AVERIADO', 'REPARADO'] as $ev): ?>
                                <option value="<?= $ev ?>" <?= $filtroEvento == $ev ? 'selected' : '' ?>><?= $ev ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($vista == 'reservas'): ?>
                    <div class="campo">
                        <label for="filtro-estado">Estado</label>
                        <select id="filtro-estado" name="estado">
                            <option value="">Todos</option>
                            <option value="activa" <?= $filtroEstado == 'activa' ? 'selected' : '' ?>>activa</option>
                            <option value="Cancelada" <?= $filtroEstado == 'Cancelada' ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($vista == 'accesos'): ?>
                    <div class="campo">
                        <label for="filtro-accion">Acción</label>
                        <select id="filtro-accion" name="accion">
                            <option value="">Todas</option>
                            <option value="LOGIN" <?= $filtroAccion == 'LOGIN' ? 'selected' : '' ?>>LOGIN</option>
                            <option value="LOGOUT" <?= $filtroAccion == 'LOGOUT' ? 'selected' : '' ?>>LOGOUT</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="campo">
                    <label for="filtro-usuario">Usuario</label>
                    <select id="filtro-usuario" name="usuario">
                        <option value="">Todos los usuarios</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?= limpiar($u) ?>" <?= $filtroUsuario == $u ? 'selected' : '' ?>><?= limpiar($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="filtro-fecha">Día</label>
                    <input type="date" id="filtro-fecha" name="fecha" value="<?= limpiar($filtroFecha) ?>">
                </div>

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="historial.php?vista=<?= $vista ?>">LIMPIAR FILTROS</a>
            </form>
        </section>

        <p class="total-resultados"><?= count($filas) ?> registro(s)</p>
        <div class="tabla-contenedor">
            <table>

                <!-- ===== OCUPACIONES ===== -->
                <?php if ($vista == 'ocupaciones'): ?>
                    <thead>
                        <tr>
                            <th>Sala</th>
                            <th>Módulo</th>
                            <th>Tipo Sala</th>
                            <th>Cliente</th>
                            <th>Jugadores</th>
                            <th>Capacidad</th>
                            <th>Gamemaster</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $o): ?>
                            <tr>
                                <td class="sala-celda"><?= $o['Nombre_Sala'] !== null ? limpiar($o['Nombre_Sala']) : '<span class="sin-imagen">Módulo eliminado</span>' ?></td>
                                <td><?= limpiar($o['Nombre_Modulo']) ?></td>
                                <td><?= limpiar($o['Tipo']) ?></td>
                                <td><?= limpiar($o['Nombre_Cliente']) ?></td>
                                <td><?= (int) $o['Cantidad_Personas'] ?></td>
                                <td><?= $o['Capacitat'] !== null ? (int) $o['Capacitat'] : '-' ?></td>
                                <td class="gamemaster"><?= limpiar($o['Username_Gamemaster']) ?></td>
                                <td><?= date('d/m/Y · H:i', strtotime($o['Fecha_Ini'])) ?></td>
                                <td>
                                    <?php if ($o['Fecha_Fin'] === null): ?>
                                        <span class="en-curso">En curso</span>
                                    <?php else: ?>
                                        <?= date('d/m/Y · H:i', strtotime($o['Fecha_Fin'])) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>

                <!-- ===== RESERVAS ===== -->
                <?php if ($vista == 'reservas'): ?>
                    <thead>
                        <tr>
                            <th>Día</th>
                            <th>Franja</th>
                            <th>Sala</th>
                            <th>Módulo</th>
                            <th>Cliente</th>
                            <th>Personas</th>
                            <th>Gamemaster</th>
                            <th>Estado</th>
                            <th>Creada</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $r): ?>
                            <tr>
                                <td class="sala-celda"><?= date('d/m/Y', strtotime($r['Fecha'])) ?></td>
                                <td><?= substr($r['Hora_Ini'], 0, 5) ?> - <?= substr($r['Hora_Fin'], 0, 5) ?></td>
                                <td><?= limpiar($r['Nombre_Sala']) ?></td>
                                <td><?= limpiar($r['Nombre_Modulo']) ?></td>
                                <td><?= limpiar($r['Nombre_Cliente']) ?></td>
                                <td><?= (int) $r['Cantidad_Personas'] ?></td>
                                <td class="gamemaster"><?= limpiar($r['Username_Gamemaster']) ?></td>
                                <td>
                                    <span class="estado <?= $r['Estado'] == 'Activa' ? 'estado-verde' : 'estado-gris' ?>"><?= strtoupper($r['Estado']) ?></span>
                                </td>
                                <td><?= date('d/m/Y · H:i', strtotime($r['Fecha_Creacion'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>

                <!-- ===== MOVIMIENTOS DE PUESTOS ===== -->
                <?php if ($vista == 'puestos'): ?>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Puesto</th>
                            <th>Evento</th>
                            <th>Desde</th>
                            <th>Hasta</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $h): ?>
                            <?php
                                $color = 'estado-verde';
                                if ($h['Evento'] == 'AVERIADO') { $color = 'estado-rosa'; }
                                if ($h['Evento'] == 'RETIRADO') { $color = 'estado-gris'; }
                                if ($h['Evento'] == 'MOVIDO') { $color = 'estado-naranja'; }
                            ?>
                            <tr>
                                <td><?= date('d/m/Y · H:i', strtotime($h['Fecha'])) ?></td>
                                <td class="sala-celda"><?= limpiar($h['Codigo_Lugar']) ?></td>
                                <td><span class="estado <?= $color ?>"><?= $h['Evento'] ?></span></td>
                                <td><?= $h['Modulo_Origen'] !== null ? limpiar($h['Modulo_Origen']) : 'Inventario' ?></td>
                                <td><?= $h['Modulo_Destino'] !== null ? limpiar($h['Modulo_Destino']) : 'Inventario' ?></td>
                                <td class="gamemaster"><?= limpiar($h['Username_Usuario']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>

                <!-- ===== ACCESOS ===== -->
                <?php if ($vista == 'accesos'): ?>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Rol actual</th>
                            <th>Acción</th>
                            <th>Duración</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $l): ?>
                            <tr>
                                <td><?= date('d/m/Y · H:i', strtotime($l['Fecha'])) ?></td>
                                <td class="gamemaster"><?= limpiar($l['Username']) ?></td>
                                <td><?= $l['Nombre_Rol'] !== null ? limpiar($l['Nombre_Rol']) : '<span class="sin-imagen">Usuario eliminado</span>' ?></td>
                                <td><span class="estado <?= $l['Accion'] == 'LOGIN' ? 'estado-verde' : 'estado-gris' ?>"><?= $l['Accion'] ?></span></td>
                                <td><?= $l['Accion'] == 'LOGOUT' ? (int) $l['Duracion'] . ' min' : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>

                <?php if (count($filas) == 0): ?>
                    <tbody>
                        <tr><td class="sin-resultados" colspan="9">No hay registros para los filtros seleccionados.</td></tr>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>
    </main>

    <?php if ($vista == 'ocupaciones'): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('myChart');

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['PC', 'SIM', 'VIP'],
                    datasets: [{
                        label: 'Cantidad de Ocupaciones',
                        // PHP escribe los números directamente dentro del JavaScript de Chart.js (?? 0 por si un tipo no tiene ocupaciones).
                        data: [<?= (int) ($grafico['PC'] ?? 0) ?>, <?= (int) ($grafico['SIM'] ?? 0) ?>, <?= (int) ($grafico['VIP'] ?? 0) ?>],
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        </script>
    <?php endif; ?>
</body>
</html>
