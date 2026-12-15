<?php
// INVENTARIO DE PUESTOS (lugares de juego)
// Administrador: CRUD completo + movimientos.
// Mantenimiento: movimientos (asignar, mover, retirar, averiado y reparado).
// Gamemaster: movimientos (asignar, mover, retirar y enviar a mantenimiento), pero no reparar.
// Gerente: ve el inventario y solo puede ASIGNAR un puesto libre a un módulo.
require_once '../includes/sesion.php';

solo_roles($ROLES_ASIGNAR);

$esAdmin = tiene_rol($ROLES_ADMIN);
$puedeMover = tiene_rol($ROLES_PUESTOS);    // mover, retirar y averiado
$puedeReparar = tiene_rol($ROLES_REPARAR); // reparado

// FILTROS (se suman entre ellos con AND)
$filtroTexto = trim($_GET['texto'] ?? '');
$filtroTipo = $_GET['tipo'] ?? '';
$filtroEstado = $_GET['estado'] ?? '';
$filtroUbicacion = $_GET['ubicacion'] ?? '';
$filtroSala = (int) ($_GET['sala'] ?? 0);

$condiciones = [];
$parametros = [];

if ($filtroTexto != '') {
    $condiciones[] = "(lj.Codigo LIKE ? OR lj.Descripcion LIKE ?)";
    $parametros[] = '%' . $filtroTexto . '%';
    $parametros[] = '%' . $filtroTexto . '%';
}
if ($filtroTipo != '') {
    $condiciones[] = "lj.Codigo LIKE ?";
    $parametros[] = $filtroTipo . '-%';
}
if (in_array($filtroEstado, ['Operativo', 'Averiado'])) {
    $condiciones[] = "lj.Estado = ?";
    $parametros[] = $filtroEstado;
}
if ($filtroUbicacion == 'inventario') {
    $condiciones[] = "lj.ID_Modulo IS NULL";
}
if ($filtroUbicacion == 'modulo') {
    $condiciones[] = "lj.ID_Modulo IS NOT NULL";
}
// Disponibles = en el inventario (sin módulo) y operativos: los que se pueden añadir a un módulo
if ($filtroUbicacion == 'disponible') {
    $condiciones[] = "lj.ID_Modulo IS NULL AND lj.Estado = 'Operativo'";
}
if ($filtroSala > 0) {
    $condiciones[] = "m.ID_Sala = ?";
    $parametros[] = $filtroSala;
}

try {
    $sql = "SELECT lj.ID_Lugar, lj.Codigo, lj.Descripcion, lj.Estado, lj.ID_Modulo,
                m.Nombre_Modulo, s.Nombre_Sala
            FROM tbl_lugar_juego lj
            LEFT JOIN tbl_modulo m ON lj.ID_Modulo = m.ID_Modulo
            LEFT JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala";

    if (count($condiciones) > 0) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY lj.Estado DESC, lj.Codigo";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $puestos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Resumen del inventario
    // Truco de MySQL: una condición vale 1 si se cumple y 0 si no, así SUM(condición) cuenta las filas que la cumplen.
    $resumen = $pdo->query("SELECT
            SUM(ID_Modulo IS NOT NULL) AS En_Modulo,
            SUM(ID_Modulo IS NULL AND Estado = 'Operativo') AS Libres,
            SUM(Estado = 'Averiado') AS Averiados
        FROM tbl_lugar_juego")->fetch(PDO::FETCH_ASSOC);

    $tipos = $pdo->query("SELECT Tipo FROM tbl_tipo_sala ORDER BY Tipo")->fetchAll(PDO::FETCH_COLUMN);
    $salas = $pdo->query("SELECT ID_Sala, Nombre_Sala FROM tbl_sala ORDER BY Nombre_Sala")->fetchAll(PDO::FETCH_ASSOC);

    // Módulos con sus puestos para el SweetAlert de mover/asignar
    $modulosDestino = $pdo->query("SELECT m.ID_Modulo, m.Nombre_Modulo, s.Nombre_Sala, ts.Tipo, mc.Capacitat,
            (SELECT COUNT(*) FROM tbl_lugar_juego lj
             WHERE lj.ID_Modulo = m.ID_Modulo AND lj.Estado = 'Operativo') AS Puestos
        FROM tbl_modulo m
        INNER JOIN tbl_sala s ON m.ID_Sala = s.ID_Sala
        INNER JOIN tbl_tipo_sala ts ON s.ID_Tipo_Sala = ts.ID_Tipo_Sala
        INNER JOIN tbl_modulo_capacitat mc ON m.ID_Capacitat = mc.ID_Capacitat
        ORDER BY s.Nombre_Sala, m.Nombre_Modulo")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en admin_puestos: ' . $e->getMessage());
    die('No se han podido cargar los puestos.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Puestos | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'puestos'; include '../includes/header.php'; ?>

    <main>
        <h1>Inventario de puestos</h1>
        <p class="subtitulo">
            Todos los puestos de juego del local: <?= (int) $resumen['En_Modulo'] ?> en módulos,
            <?= (int) $resumen['Libres'] ?> libres en el inventario y <?= (int) $resumen['Averiados'] ?> averiados.
        </p>

        <?php if ($esAdmin): ?>
            <!-- ALTA (CREATE): un puesto nuevo entra en el inventario -->
            <section class="bloque">
                <h2>Nuevo puesto (entra en el inventario)</h2>
                <form class="form-admin" action="../controladores/crud_puestos.php" method="POST">
                    <input type="hidden" name="accion" value="crear">

                    <div class="campo">
                        <label for="tipo">Tipo</label>
                        <select id="tipo" name="tipo" required>
                            <?php foreach ($tipos as $t): ?>
                                <option value="<?= limpiar($t) ?>"><?= limpiar($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="descripcion">Descripción</label>
                        <input type="text" id="descripcion" name="descripcion" maxlength="100" placeholder="PC gaming, Simulador...">
                    </div>

                    <button class="boton boton-buscar" type="submit">CREAR PUESTO</button>
                </form>
                <p class="total-resultados">El código se genera solo (por ejemplo PC-044).</p>
            </section>
        <?php endif; ?>

        <!-- FILTROS -->
        <section class="bloque">
            <h2>Filtrar</h2>
            <form class="form-admin" method="GET" action="admin_puestos.php">
                <div class="campo">
                    <label for="f-texto">Código o descripción</label>
                    <input type="text" id="f-texto" name="texto" value="<?= limpiar($filtroTexto) ?>">
                </div>

                <div class="campo">
                    <label for="f-tipo">Tipo</label>
                    <select id="f-tipo" name="tipo">
                        <option value="">Todos</option>
                        <?php foreach ($tipos as $t): ?>
                            <option value="<?= limpiar($t) ?>" <?= $filtroTipo == $t ? 'selected' : '' ?>><?= limpiar($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="f-estado">Estado</label>
                    <select id="f-estado" name="estado">
                        <option value="">Todos</option>
                        <option value="Operativo" <?= $filtroEstado == 'Operativo' ? 'selected' : '' ?>>Operativo</option>
                        <option value="Averiado" <?= $filtroEstado == 'Averiado' ? 'selected' : '' ?>>Averiado</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="f-ubicacion">Ubicación</label>
                    <select id="f-ubicacion" name="ubicacion">
                        <option value="">Todas</option>
                        <option value="disponible" <?= $filtroUbicacion == 'disponible' ? 'selected' : '' ?>>Disponibles (inventario y operativos)</option>
                        <option value="inventario" <?= $filtroUbicacion == 'inventario' ? 'selected' : '' ?>>Inventario</option>
                        <option value="modulo" <?= $filtroUbicacion == 'modulo' ? 'selected' : '' ?>>En un módulo</option>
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

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="admin_puestos.php">LIMPIAR FILTROS</a>
            </form>
        </section>

        <!-- LISTADO -->
        <p class="total-resultados"><?= count($puestos) ?> puesto(s)</p>
        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Ubicación</th>
                        <th>Movimientos</th>
                        <?php if ($esAdmin): ?>
                            <th>Gestión</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($puestos) == 0): ?>
                        <tr><td class="sin-resultados" colspan="6">No hay puestos con estos filtros.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($puestos as $p): ?>
                        <?php
                            $form = 'editar_' . $p['ID_Lugar'];
                            $codigoJs = limpiar(json_encode($p['Codigo']));
                        ?>
                        <tr>
                            <?php if ($esAdmin): ?>
                                <td><input type="text" name="codigo" form="<?= $form ?>" value="<?= limpiar($p['Codigo']) ?>" maxlength="30" required></td>
                                <td><input type="text" name="descripcion" form="<?= $form ?>" value="<?= limpiar($p['Descripcion']) ?>" maxlength="100"></td>
                            <?php else: ?>
                                <td class="sala-celda"><?= limpiar($p['Codigo']) ?></td>
                                <td><?= limpiar($p['Descripcion']) ?></td>
                            <?php endif; ?>

                            <td>
                                <?php if ($p['Estado'] == 'Averiado'): ?>
                                    <span class="estado estado-rosa">AVERIADO</span>
                                <?php else: ?>
                                    <span class="estado estado-verde">OPERATIVO</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($p['ID_Modulo'] !== null): ?>
                                    <?= limpiar($p['Nombre_Sala'] . ' · ' . $p['Nombre_Modulo']) ?>
                                <?php else: ?>
                                    <span class="estado estado-gris">INVENTARIO</span>
                                <?php endif; ?>
                            </td>

                            <!-- MOVIMIENTOS (SweetAlert en js/puestos.js) -->
                            <td>
                                <div class="acciones">
                                    <?php if ($p['ID_Modulo'] !== null): ?>
                                        <?php if ($puedeMover): ?>
                                            <button class="btn" type="button" onclick="opcionesPuesto(<?= $p['ID_Lugar'] ?>, <?= $codigoJs ?>, <?= $p['ID_Modulo'] ?>)">MOVER / RETIRAR</button>
                                        <?php else: ?>
                                            <span class="estado estado-gris">ASIGNADO</span>
                                        <?php endif; ?>
                                    <?php elseif ($p['Estado'] == 'Operativo'): ?>
                                        <!-- Disponible: cualquiera que atienda clientes puede añadirlo a un módulo -->
                                        <button class="btn" type="button" onclick="asignarPuesto(<?= $p['ID_Lugar'] ?>, <?= $codigoJs ?>)">ASIGNAR</button>
                                        <?php if ($puedeMover): ?>
                                            <button class="btn btn-borrar" type="button" onclick="averiarPuesto(<?= $p['ID_Lugar'] ?>, <?= $codigoJs ?>)">AVERIADO</button>
                                        <?php endif; ?>
                                    <?php elseif ($puedeReparar): ?>
                                        <button class="btn" type="button" onclick="repararPuesto(<?= $p['ID_Lugar'] ?>, <?= $codigoJs ?>)">REPARADO</button>
                                    <?php else: ?>
                                        <span class="estado estado-gris">EN MANTENIMIENTO</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- CAMBIOS (UPDATE) Y ELIMINAR (DELETE): solo administrador -->
                            <?php if ($esAdmin): ?>
                                <td>
                                    <div class="acciones">
                                        <form id="<?= $form ?>" class="form-editar" action="../controladores/crud_puestos.php" method="POST"
                                              data-texto="Se actualizará el puesto <?= limpiar($p['Codigo']) ?>.">
                                            <input type="hidden" name="accion" value="editar">
                                            <input type="hidden" name="id" value="<?= $p['ID_Lugar'] ?>">
                                            <button class="btn" type="submit">GUARDAR</button>
                                        </form>

                                        <?php if ($p['ID_Modulo'] === null): ?>
                                            <form class="form-eliminar" action="../controladores/crud_puestos.php" method="POST"
                                                  data-texto="Se eliminará <?= limpiar($p['Codigo']) ?> del inventario.">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $p['ID_Lugar'] ?>">
                                                <button class="btn btn-borrar" type="submit">ELIMINAR</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Datos que necesitan los SweetAlert de puestos -->
    <script>
        const modulosDestino = <?= json_encode($modulosDestino, JSON_HEX_TAG) ?>;
        const inventario = [];
        const volver = "puestos";
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/puestos.js"></script>
    <script src="../js/confirmar.js"></script>
    <?php include '../includes/mensaje.php'; ?>
</body>
</html>
