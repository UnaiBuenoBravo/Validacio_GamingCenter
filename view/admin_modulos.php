<?php
// CRUD DE MÓDULOS - solo administrador
require_once '../includes/sesion.php';

solo_roles($ROLES_ADMIN);

// FILTROS (se suman entre ellos con AND)
$filtroTexto = trim($_GET['texto'] ?? '');
$filtroTipo = (int) ($_GET['tipo'] ?? 0);
$filtroSala = (int) ($_GET['sala'] ?? 0);
$filtroCapacidad = (int) ($_GET['capacidad'] ?? 0);

$condiciones = [];
$parametros = [];

if ($filtroTexto != '') {
    $condiciones[] = "m.Nombre_Modulo LIKE ?";
    $parametros[] = '%' . $filtroTexto . '%';
}
if ($filtroTipo > 0) {
    $condiciones[] = "s.ID_Tipo_Sala = ?";
    $parametros[] = $filtroTipo;
}
if ($filtroSala > 0) {
    $condiciones[] = "m.ID_Sala = ?";
    $parametros[] = $filtroSala;
}
if ($filtroCapacidad > 0) {
    $condiciones[] = "m.ID_Capacitat = ?";
    $parametros[] = $filtroCapacidad;
}

try {
    $sql = "SELECT m.ID_Modulo, m.Nombre_Modulo, m.ID_Sala, m.ID_Capacitat, mc.Capacitat, ts.Tipo,
                (SELECT COUNT(*) FROM tbl_lugar_juego lj
                 WHERE lj.ID_Modulo = m.ID_Modulo AND lj.Estado = 'Operativo') AS Puestos,
                (SELECT COUNT(*) FROM tbl_reserva r
                 WHERE r.ID_Modulo = m.ID_Modulo AND r.Estado = 'Activa'
                 AND TIMESTAMP(r.Fecha, r.Hora_Fin) >= NOW()) AS Reservas
            FROM tbl_modulo m
            INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
            INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
            INNER JOIN tbl_modulo_capacitat mc ON m.ID_Capacitat = mc.ID_Capacitat";

    if (count($condiciones) > 0) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY m.ID_Sala, m.ID_Modulo";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tipos = $pdo->query("SELECT ID_Tipo_Sala, Tipo FROM tbl_tipo_sala ORDER BY Tipo")->fetchAll(PDO::FETCH_ASSOC);
    $salas = $pdo->query("SELECT s.ID_Sala, s.Nombre_Sala, ts.Tipo FROM tbl_sala s
                          INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
                          ORDER BY ts.Tipo, s.Nombre_Sala")->fetchAll(PDO::FETCH_ASSOC);
    $capacidades = $pdo->query("SELECT ID_Capacitat, Capacitat FROM tbl_modulo_capacitat ORDER BY Capacitat")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en admin_modulos: ' . $e->getMessage());
    die('No se han podido cargar los módulos.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulos | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'modulos'; include '../includes/header.php'; ?>

    <main>
        <h1>Módulos</h1>
        <p class="subtitulo">Crea, modifica y elimina módulos. La capacidad es el máximo de puestos; los puestos se añaden desde el inventario.</p>

        <!-- ALTA (CREATE) -->
        <section class="bloque">
            <h2>Nuevo módulo</h2>
            <form class="form-admin" action="../controladores/crud_modulos.php" method="POST">
                <input type="hidden" name="accion" value="crear">

                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="50" required>
                </div>

                <div class="campo">
                    <label for="sala">Sala</label>
                    <select id="sala" name="sala" required>
                        <?php foreach ($salas as $s): ?>
                            <option value="<?= $s['ID_Sala'] ?>"><?= limpiar($s['Tipo'] . ' · ' . $s['Nombre_Sala']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="capacidad">Capacidad (puestos máx.)</label>
                    <select id="capacidad" name="capacidad" required>
                        <?php foreach ($capacidades as $c): ?>
                            <option value="<?= $c['ID_Capacitat'] ?>" <?= $c['Capacitat'] == 5 ? 'selected' : '' ?>><?= (int) $c['Capacitat'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="boton boton-buscar" type="submit">CREAR MÓDULO</button>
            </form>
        </section>

        <!-- FILTROS -->
        <section class="bloque">
            <h2>Filtrar</h2>
            <form class="form-admin" method="GET" action="admin_modulos.php">
                <div class="campo">
                    <label for="f-texto">Nombre</label>
                    <input type="text" id="f-texto" name="texto" value="<?= limpiar($filtroTexto) ?>">
                </div>

                <div class="campo">
                    <label for="f-tipo">Tipo</label>
                    <select id="f-tipo" name="tipo">
                        <option value="">Todos los tipos</option>
                        <?php foreach ($tipos as $t): ?>
                            <option value="<?= $t['ID_Tipo_Sala'] ?>" <?= $filtroTipo == $t['ID_Tipo_Sala'] ? 'selected' : '' ?>><?= limpiar($t['Tipo']) ?></option>
                        <?php endforeach; ?>
                    </select>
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
                    <label for="f-capacidad">Capacidad</label>
                    <select id="f-capacidad" name="capacidad">
                        <option value="">Todas</option>
                        <?php foreach ($capacidades as $c): ?>
                            <option value="<?= $c['ID_Capacitat'] ?>" <?= $filtroCapacidad == $c['ID_Capacitat'] ? 'selected' : '' ?>><?= (int) $c['Capacitat'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="admin_modulos.php">LIMPIAR FILTROS</a>
            </form>
        </section>

        <!-- LISTADO, CAMBIOS (UPDATE) Y ELIMINAR (DELETE) -->
        <p class="total-resultados"><?= count($modulos) ?> módulo(s)</p>
        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Nombre</th>
                        <th>Sala</th>
                        <th>Capacidad</th>
                        <th>Puestos</th>
                        <th>Reservas pendientes</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($modulos) == 0): ?>
                        <tr><td class="sin-resultados" colspan="7">No hay módulos con estos filtros.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($modulos as $m): ?>
                        <?php $form = 'editar_' . $m['ID_Modulo']; ?>
                        <tr>
                            <td><?= limpiar($m['Tipo']) ?></td>
                            <td><input type="text" name="nombre" form="<?= $form ?>" value="<?= limpiar($m['Nombre_Modulo']) ?>" maxlength="50" required></td>
                            <td>
                                <select name="sala" form="<?= $form ?>">
                                    <?php foreach ($salas as $s): ?>
                                        <option value="<?= $s['ID_Sala'] ?>" <?= $m['ID_Sala'] == $s['ID_Sala'] ? 'selected' : '' ?>><?= limpiar($s['Tipo'] . ' · ' . $s['Nombre_Sala']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="capacidad" form="<?= $form ?>">
                                    <?php foreach ($capacidades as $c): ?>
                                        <option value="<?= $c['ID_Capacitat'] ?>" <?= $m['ID_Capacitat'] == $c['ID_Capacitat'] ? 'selected' : '' ?>><?= (int) $c['Capacitat'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <?php $completo = ($m['Puestos'] == $m['Capacitat']); ?>
                                <span class="estado <?= $completo ? 'estado-verde' : 'estado-naranja' ?>"><?= (int) $m['Puestos'] ?> / <?= (int) $m['Capacitat'] ?></span>
                            </td>
                            <td><?= (int) $m['Reservas'] ?></td>
                            <td>
                                <div class="acciones">
                                    <form id="<?= $form ?>" class="form-editar" action="../controladores/crud_modulos.php" method="POST"
                                          data-texto="Se actualizará el módulo <?= limpiar($m['Nombre_Modulo']) ?>.">
                                        <input type="hidden" name="accion" value="editar">
                                        <input type="hidden" name="id" value="<?= $m['ID_Modulo'] ?>">
                                        <button class="btn" type="submit">GUARDAR</button>
                                    </form>

                                    <form class="form-eliminar" action="../controladores/crud_modulos.php" method="POST"
                                          data-texto="Se eliminará <?= limpiar($m['Nombre_Modulo']) ?>. Sus puestos vuelven al inventario y se borran sus reservas.">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= $m['ID_Modulo'] ?>">
                                        <button class="btn btn-borrar" type="submit">ELIMINAR</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js"></script>
    <?php include '../includes/mensaje.php'; ?>
</body>
</html>
