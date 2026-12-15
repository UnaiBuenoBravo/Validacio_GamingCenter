<?php
// RESERVAS DE MÓDULOS (gamemasters, gerente y administrador)
// Una reserva bloquea un módulo un día en una franja horaria.
// Mientras dura, en la sala se ve como OCUPADO.
require_once '../includes/sesion.php';

solo_roles($ROLES_OPERAR);

// FILTROS (se suman entre ellos con AND)
$filtroFecha = $_GET['fecha'] ?? '';
$filtroSala = (int) ($_GET['sala'] ?? 0);
$filtroEstado = $_GET['estado'] ?? '';
$filtroGm = trim($_GET['gm'] ?? '');
$filtroCliente = trim($_GET['cliente'] ?? '');

$condiciones = [];
$parametros = [];

if ($filtroFecha != '') {
    $condiciones[] = "r.Fecha = ?";
    $parametros[] = $filtroFecha;
}
if ($filtroSala > 0) {
    $condiciones[] = "m.ID_Sala = ?";
    $parametros[] = $filtroSala;
}
if ($filtroGm != '') {
    $condiciones[] = "r.Username_Gamemaster = ?";
    $parametros[] = $filtroGm;
}
if ($filtroCliente != '') {
    $condiciones[] = "r.Nombre_Cliente LIKE ?";
    $parametros[] = '%' . $filtroCliente . '%';
}
// El estado se calcula con la fecha y la hora actual
if ($filtroEstado == 'pendiente') {
    $condiciones[] = "r.Estado = 'Activa' AND TIMESTAMP(r.Fecha, r.Hora_Ini) > NOW()";
}
if ($filtroEstado == 'curso') {
    $condiciones[] = "r.Estado = 'Activa' AND NOW() BETWEEN TIMESTAMP(r.Fecha, r.Hora_Ini) AND TIMESTAMP(r.Fecha, r.Hora_Fin)";
}
if ($filtroEstado == 'finalizada') {
    $condiciones[] = "r.Estado = 'Activa' AND TIMESTAMP(r.Fecha, r.Hora_Fin) < NOW()";
}
if ($filtroEstado == 'cancelada') {
    $condiciones[] = "r.Estado = 'Cancelada'";
}

try {
    // CASE calcula la situación de cada reserva con la hora actual (no se guarda en la BBDD):
    //   Cancelada -> 'cancelada' | aún no ha empezado -> 'pendiente' | ya terminó -> 'finalizada' | si no -> 'curso'
    // TIMESTAMP(Fecha, Hora) junta el día y la hora en un DATETIME para compararlo con NOW().
    $sql = "SELECT r.*, m.Nombre_Modulo, s.Nombre_Sala, ts.Tipo,
                CASE
                    WHEN r.Estado = 'Cancelada' THEN 'cancelada'
                    WHEN TIMESTAMP(r.Fecha, r.Hora_Ini) > NOW() THEN 'pendiente'
                    WHEN TIMESTAMP(r.Fecha, r.Hora_Fin) < NOW() THEN 'finalizada'
                    ELSE 'curso'
                END AS Situacion
            FROM tbl_reserva r
            INNER JOIN tbl_modulo m ON r.ID_Modulo = m.ID_Modulo
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala";

    if (count($condiciones) > 0) {
        // implode junta las condiciones con AND: ['r.Fecha = ?', 'm.ID_Sala = ?'] => 'r.Fecha = ? AND m.ID_Sala = ?'.
        // Los valores van en $parametros en el MISMO orden que los ? (consulta preparada, sin inyección SQL).
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY r.Fecha DESC, r.Hora_Ini DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Módulos para reservar (con sus puestos reales)
    $modulos = $pdo->query("SELECT m.ID_Modulo, m.Nombre_Modulo, s.Nombre_Sala, ts.Tipo,
            (SELECT COUNT(*) FROM tbl_lugar_juego lj
             WHERE lj.ID_Modulo = m.ID_Modulo AND lj.Estado = 'Operativo') AS Puestos
        FROM tbl_modulo m
        INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
        INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
        ORDER BY ts.Tipo, s.Nombre_Sala, m.Nombre_Modulo")->fetchAll(PDO::FETCH_ASSOC);

    $salas = $pdo->query("SELECT ID_Sala, Nombre_Sala FROM tbl_sala ORDER BY Nombre_Sala")->fetchAll(PDO::FETCH_ASSOC);
    $gamemasters = $pdo->query("SELECT DISTINCT Username_Gamemaster FROM tbl_reserva ORDER BY Username_Gamemaster")->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log('Error en reservas: ' . $e->getMessage());
    die('No se han podido cargar las reservas.');
}

// Texto y color de cada situación
$situaciones = [
    'pendiente'  => ['PENDIENTE', 'estado-naranja'],
    'curso'      => ['EN CURSO · OCUPADO', 'estado-rosa'],
    'finalizada' => ['FINALIZADA', 'estado-gris'],
    'cancelada'  => ['CANCELADA', 'estado-gris']
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'reservas'; include '../includes/header.php'; ?>

    <main>
        <h1>Reservas</h1>
        <p class="subtitulo">Reserva un módulo para un día y una franja horaria. Durante la reserva el módulo aparece como ocupado.</p>

        <!-- NUEVA RESERVA -->
        <section class="bloque">
            <h2>Nueva reserva</h2>
            <form class="form-admin" action="../controladores/reservas.php" method="POST">
                <input type="hidden" name="accion" value="crear">

                <div class="campo">
                    <label for="modulo">Módulo</label>
                    <select id="modulo" name="modulo" required>
                        <?php foreach ($modulos as $m): ?>
                            <option value="<?= $m['ID_Modulo'] ?>">
                                <?= limpiar($m['Tipo'] . ' · ' . $m['Nombre_Sala'] . ' · ' . $m['Nombre_Modulo'] . ' (' . $m['Puestos'] . ' puestos)') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="fecha">Día</label>
                    <input type="date" id="fecha" name="fecha" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="campo">
                    <label for="hora_ini">Hora inicio</label>
                    <input type="time" id="hora_ini" name="hora_ini" required>
                </div>

                <div class="campo">
                    <label for="hora_fin">Hora fin</label>
                    <input type="time" id="hora_fin" name="hora_fin" required>
                </div>

                <div class="campo">
                    <label for="cliente">Cliente / grupo</label>
                    <input type="text" id="cliente" name="cliente" maxlength="50" required>
                </div>

                <div class="campo">
                    <label for="personas">Personas</label>
                    <input type="number" id="personas" name="personas" min="1" max="5" value="1" required>
                </div>

                <button class="boton boton-buscar" type="submit">RESERVAR</button>
            </form>
        </section>

        <!-- FILTROS -->
        <section class="bloque">
            <h2>Filtrar</h2>
            <form class="form-admin" method="GET" action="reservas.php">
                <div class="campo">
                    <label for="f-fecha">Día</label>
                    <input type="date" id="f-fecha" name="fecha" value="<?= limpiar($filtroFecha) ?>">
                </div>

                <div class="campo">
                    <label for="f-sala">Sala</label>
                    <select id="f-sala" name="sala">
                        <option value="">Todas las salas</option>
                        <?php foreach ($salas as $s): ?>
                            <option value="<?= $s['ID_Sala'] ?>" <?= $filtroSala == $s['ID_Sala'] ? 'selected' : '' ?>><?= limpiar($s['Nombre_Sala']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="f-estado">Estado</label>
                    <select id="f-estado" name="estado">
                        <option value="">Todos</option>
                        <option value="pendiente" <?= $filtroEstado == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                        <option value="curso" <?= $filtroEstado == 'curso' ? 'selected' : '' ?>>En curso (ocupado)</option>
                        <option value="finalizada" <?= $filtroEstado == 'finalizada' ? 'selected' : '' ?>>Finalizada</option>
                        <option value="cancelada" <?= $filtroEstado == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="f-gm">Gamemaster</label>
                    <select id="f-gm" name="gm">
                        <option value="">Todos</option>
                        <?php foreach ($gamemasters as $gm): ?>
                            <option value="<?= limpiar($gm) ?>" <?= $filtroGm == $gm ? 'selected' : '' ?>><?= limpiar($gm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="f-cliente">Cliente</label>
                    <input type="text" id="f-cliente" name="cliente" value="<?= limpiar($filtroCliente) ?>">
                </div>

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="reservas.php">LIMPIAR FILTROS</a>
            </form>
        </section>

        <!-- LISTADO -->
        <p class="total-resultados"><?= count($reservas) ?> reserva(s)</p>
        <div class="tabla-contenedor">
            <table>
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
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($reservas) == 0): ?>
                        <tr><td class="sin-resultados" colspan="9">No hay reservas con estos filtros.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($reservas as $r): ?>
                        <?php
                            $situacion = $situaciones[$r['Situacion']];
                            // Se puede cancelar si no ha terminado y es tuya (o eres gerente / administrador)
                            $esMia = ($r['ID_Gamemaster'] == $id_usuario);
                            $puedeCancelar = in_array($r['Situacion'], ['pendiente', 'curso']) && ($esMia || tiene_rol(['Administrador', 'Gerente', 'Gamemaster']));
                        ?>
                        <tr>
                            <td class="sala-celda"><?= date('d/m/Y', strtotime($r['Fecha'])) ?></td>
                            <td><?= substr($r['Hora_Ini'], 0, 5) ?> - <?= substr($r['Hora_Fin'], 0, 5) ?></td>
                            <td><?= limpiar($r['Nombre_Sala']) ?></td>
                            <td><?= limpiar($r['Nombre_Modulo']) ?></td>
                            <td><?= limpiar($r['Nombre_Cliente']) ?></td>
                            <td><?= (int) $r['Cantidad_Personas'] ?></td>
                            <td class="gamemaster"><?= limpiar($r['Username_Gamemaster']) ?></td>
                            <td><span class="estado <?= $situacion[1] ?>"><?= $situacion[0] ?></span></td>
                            <td>
                                <div class="acciones">
                                    <?php if ($puedeCancelar): ?>
                                        <!-- Cancelar es un UPDATE (Estado = 'Cancelada'), se confirma con SweetAlert -->
                                        <form class="form-editar" action="../controladores/reservas.php" method="POST"
                                              data-texto="La reserva de <?= limpiar($r['Nombre_Cliente']) ?> pasará a CANCELADA y el módulo quedará libre.">
                                            <input type="hidden" name="accion" value="cancelar">
                                            <input type="hidden" name="id" value="<?= $r['ID_Reserva'] ?>">
                                            <button class="btn btn-borrar" type="submit">CANCELAR</button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- El administrador puede editar y eliminar cualquier reserva -->
                                    <?php if (tiene_rol($ROLES_OPERAR)): ?>
                                        <?php if (in_array($r['Situacion'], ['pendiente', 'curso'])): ?>
                                            <!-- Pasamos la fila entera a JS con json_encode; limpiar() escapa las comillas para que no rompan el onclick="...". -->
                                            <button class="btn" type="button" onclick="editarReserva(<?= limpiar(json_encode($r)) ?>)">EDITAR</button>
                                        <?php endif; ?>

                                        <form class="form-eliminar" action="../controladores/reservas.php" method="POST"
                                              data-texto="Se borrará la reserva de <?= limpiar($r['Nombre_Cliente']) ?> del <?= date('d/m/Y', strtotime($r['Fecha'])) ?>.">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?= $r['ID_Reserva'] ?>">
                                            <button class="btn btn-borrar" type="submit">ELIMINAR</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Módulos para el SweetAlert de editar reserva -->
    <script>
        const modulosReserva = <?= json_encode($modulos, JSON_HEX_TAG) ?>;
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js"></script>
    <script src="../js/reservas.js"></script>
    <?php include '../includes/mensaje.php'; ?>
</body>
</html>
