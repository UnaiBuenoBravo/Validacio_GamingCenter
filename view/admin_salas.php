<?php
// CRUD DE SALAS (con imagen) - solo administrador
require_once '../includes/sesion.php';

solo_roles($ROLES_ADMIN);

// FILTROS (se suman entre ellos con AND)
$filtroTexto = trim($_GET['texto'] ?? '');
$filtroTipo = (int) ($_GET['tipo'] ?? 0);
$filtroZona = (int) ($_GET['zona'] ?? 0);

$condiciones = [];
$parametros = [];

if ($filtroTexto != '') {
    $condiciones[] = "s.Nombre_Sala LIKE ?";
    $parametros[] = '%' . $filtroTexto . '%';
}
if ($filtroTipo > 0) {
    $condiciones[] = "s.ID_Tipo_Sala = ?";
    $parametros[] = $filtroTipo;
}
if ($filtroZona > 0) {
    $condiciones[] = "s.ID_Zona = ?";
    $parametros[] = $filtroZona;
}

try {
    $sql = "SELECT s.ID_Sala, s.Nombre_Sala, s.Imagen, s.ID_Tipo_Sala, s.ID_Zona,
                (SELECT COUNT(*) FROM tbl_modulo m WHERE m.ID_Sala = s.ID_Sala) AS Modulos
            FROM tbl_sala s";

    if (count($condiciones) > 0) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY s.ID_Sala";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tipos = $pdo->query("SELECT ID_Tipo_Sala, Tipo FROM tbl_tipo_sala ORDER BY Tipo")->fetchAll(PDO::FETCH_ASSOC);
    $zonas = $pdo->query("SELECT ID_Zona, Nombre_Zona FROM tbl_zona ORDER BY Nombre_Zona")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en admin_salas: ' . $e->getMessage());
    die('No se han podido cargar las salas.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'salas'; include '../includes/header.php'; ?>

    <main>
        <h1>Salas</h1>
        <p class="subtitulo">Crea, modifica y elimina salas. Cada sala puede tener una imagen que se puede cambiar cuando quieras.</p>

        <!-- ALTA (CREATE) -->
        <section class="bloque">
            <h2>Nueva sala</h2>
            <form class="form-admin" action="../controladores/crud_salas.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="crear">

                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="50" required>
                </div>

                <div class="campo">
                    <label for="tipo">Tipo</label>
                    <select id="tipo" name="tipo" required>
                        <?php foreach ($tipos as $t): ?>
                            <option value="<?= $t['ID_Tipo_Sala'] ?>"><?= limpiar($t['Tipo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="zona">Zona</label>
                    <select id="zona" name="zona" required>
                        <?php foreach ($zonas as $z): ?>
                            <option value="<?= $z['ID_Zona'] ?>"><?= limpiar($z['Nombre_Zona']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="imagen">Imagen (jpg, png o webp, máx. 2MB)</label>
                    <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <button class="boton boton-buscar" type="submit">CREAR SALA</button>
            </form>
        </section>

        <!-- FILTROS -->
        <section class="bloque">
            <h2>Filtrar</h2>
            <form class="form-admin" method="GET" action="admin_salas.php">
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
                    <label for="f-zona">Zona</label>
                    <select id="f-zona" name="zona">
                        <option value="">Todas las zonas</option>
                        <?php foreach ($zonas as $z): ?>
                            <option value="<?= $z['ID_Zona'] ?>" <?= $filtroZona == $z['ID_Zona'] ? 'selected' : '' ?>><?= limpiar($z['Nombre_Zona']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="admin_salas.php">LIMPIAR FILTROS</a>
            </form>
        </section>

        <!-- LISTADO, CAMBIOS (UPDATE) Y ELIMINAR (DELETE) -->
        <p class="total-resultados"><?= count($salas) ?> sala(s)</p>
        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Imagen</th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Zona</th>
                        <th>Módulos</th>
                        <th>Cambiar imagen</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($salas) == 0): ?>
                        <tr><td class="sin-resultados" colspan="7">No hay salas con estos filtros.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($salas as $s): ?>
                        <?php $form = 'editar_' . $s['ID_Sala']; ?>
                        <tr>
                            <td>
                                <?php if (!empty($s['Imagen'])): ?>
                                    <img class="miniatura" src="../<?= limpiar($s['Imagen']) ?>" alt="<?= limpiar($s['Nombre_Sala']) ?>">
                                <?php else: ?>
                                    <span class="sin-imagen">Sin imagen</span>
                                <?php endif; ?>
                            </td>
                            <td><input type="text" name="nombre" form="<?= $form ?>" value="<?= limpiar($s['Nombre_Sala']) ?>" maxlength="50" required></td>
                            <td>
                                <select name="tipo" form="<?= $form ?>">
                                    <?php foreach ($tipos as $t): ?>
                                        <option value="<?= $t['ID_Tipo_Sala'] ?>" <?= $s['ID_Tipo_Sala'] == $t['ID_Tipo_Sala'] ? 'selected' : '' ?>><?= limpiar($t['Tipo']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="zona" form="<?= $form ?>">
                                    <?php foreach ($zonas as $z): ?>
                                        <option value="<?= $z['ID_Zona'] ?>" <?= $s['ID_Zona'] == $z['ID_Zona'] ? 'selected' : '' ?>><?= limpiar($z['Nombre_Zona']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><?= (int) $s['Modulos'] ?></td>
                            <td><input type="file" name="imagen" form="<?= $form ?>" accept=".jpg,.jpeg,.png,.webp"></td>
                            <td>
                                <div class="acciones">
                                    <form id="<?= $form ?>" class="form-editar" action="../controladores/crud_salas.php" method="POST" enctype="multipart/form-data"
                                          data-texto="Se actualizará la sala <?= limpiar($s['Nombre_Sala']) ?>.">
                                        <input type="hidden" name="accion" value="editar">
                                        <input type="hidden" name="id" value="<?= $s['ID_Sala'] ?>">
                                        <button class="btn" type="submit">GUARDAR</button>
                                    </form>

                                    <form class="form-eliminar" action="../controladores/crud_salas.php" method="POST"
                                          data-texto="Se eliminará la sala <?= limpiar($s['Nombre_Sala']) ?>. Solo se puede si no tiene módulos.">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= $s['ID_Sala'] ?>">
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
