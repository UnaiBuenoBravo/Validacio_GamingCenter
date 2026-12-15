<?php
// CRUD DE USUARIOS (personal del local) - solo administrador
require_once '../includes/sesion.php';

solo_roles($ROLES_ADMIN);

// FILTROS (se suman entre ellos con AND)
$filtroTexto = trim($_GET['texto'] ?? '');
$filtroRol = (int) ($_GET['rol'] ?? 0);

$condiciones = [];
$parametros = [];

if ($filtroTexto != '') {
    $condiciones[] = "(u.Username LIKE ? OR u.Nombre LIKE ? OR u.Apellido LIKE ?)";
    $parametros[] = '%' . $filtroTexto . '%';
    $parametros[] = '%' . $filtroTexto . '%';
    $parametros[] = '%' . $filtroTexto . '%';
}
if ($filtroRol > 0) {
    $condiciones[] = "u.ID_Rol = ?";
    $parametros[] = $filtroRol;
}

try {
    $sql = "SELECT u.ID_Usuario, u.Username, u.Nombre, u.Apellido, u.ID_Rol, r.Nombre_Rol
            FROM tbl_usuario u
            INNER JOIN tbl_rol r ON u.ID_Rol = r.ID_Rol";

    if (count($condiciones) > 0) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY r.ID_Rol, u.Username";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Roles para los selects
    $roles = $pdo->query("SELECT ID_Rol, Nombre_Rol FROM tbl_rol ORDER BY ID_Rol")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error en admin_usuarios: ' . $e->getMessage());
    die('No se han podido cargar los usuarios.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | Gaming Center</title>
    <link rel="stylesheet" href="../css/css_control_style.css">
    <link rel="stylesheet" href="../css/historial.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <?php $pagina_activa = 'usuarios'; include '../includes/header.php'; ?>

    <main>
        <h1>Usuarios del local</h1>
        <p class="subtitulo">Alta, cambios y eliminación del personal: gamemasters, gerentes, mantenimiento y administradores.</p>

        <!-- ALTA (CREATE) -->
        <section class="bloque">
            <h2>Nuevo usuario</h2>
            <form class="form-admin" action="../controladores/crud_usuarios.php" method="POST">
                <input type="hidden" name="accion" value="crear">

                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="30" required>
                </div>

                <div class="campo">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido" maxlength="40" required>
                </div>

                <div class="campo">
                    <label for="pass">Contraseña</label>
                    <input type="password" id="pass" name="pass" minlength="4" required>
                </div>

                <div class="campo">
                    <label for="rol">Rol</label>
                    <select id="rol" name="rol" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['ID_Rol'] ?>"><?= limpiar($r['Nombre_Rol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="boton boton-buscar" type="submit">CREAR USUARIO</button>
            </form>
            <p class="total-resultados">El usuario se genera solo con el formato Nombre.Apellido</p>
        </section>

        <!-- FILTROS -->
        <section class="bloque">
            <h2>Filtrar</h2>
            <form class="form-admin" method="GET" action="admin_usuarios.php">
                <div class="campo">
                    <label for="f-texto">Nombre, apellido o usuario</label>
                    <input type="text" id="f-texto" name="texto" value="<?= limpiar($filtroTexto) ?>">
                </div>

                <div class="campo">
                    <label for="f-rol">Rol</label>
                    <select id="f-rol" name="rol">
                        <option value="">Todos los roles</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['ID_Rol'] ?>" <?= $filtroRol == $r['ID_Rol'] ? 'selected' : '' ?>><?= limpiar($r['Nombre_Rol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="boton boton-buscar" type="submit">BUSCAR</button>
                <a class="boton boton-limpiar" href="admin_usuarios.php">LIMPIAR FILTROS</a>
            </form>
        </section>

        <!-- LISTADO, CAMBIOS (UPDATE) Y ELIMINAR (DELETE) -->
        <p class="total-resultados"><?= count($usuarios) ?> usuario(s)</p>
        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Rol</th>
                        <th>Nueva contraseña</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usuarios) == 0): ?>
                        <tr><td class="sin-resultados" colspan="6">No hay usuarios con estos filtros.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($usuarios as $u): ?>
                        <?php $form = 'editar_' . $u['ID_Usuario']; ?>
                        <tr>
                            <td class="sala-celda"><?= limpiar($u['Username']) ?></td>
                            <!-- El atributo form="editar_X" une este input al <form id="editar_X"> de la columna Acciones, -->
                            <!-- aunque esté en otra celda de la tabla. Así cada fila es un formulario de edición. -->
                            <td><input type="text" name="nombre" form="<?= $form ?>" value="<?= limpiar($u['Nombre']) ?>" maxlength="30" required></td>
                            <td><input type="text" name="apellido" form="<?= $form ?>" value="<?= limpiar($u['Apellido']) ?>" maxlength="40" required></td>
                            <td>
                                <select name="rol" form="<?= $form ?>">
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?= $r['ID_Rol'] ?>" <?= $u['ID_Rol'] == $r['ID_Rol'] ? 'selected' : '' ?>><?= limpiar($r['Nombre_Rol']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="password" name="pass" form="<?= $form ?>" placeholder="Dejar vacío = igual"></td>
                            <td>
                                <div class="acciones">
                                    <form id="<?= $form ?>" class="form-editar" action="../controladores/crud_usuarios.php" method="POST"
                                          data-texto="Se actualizará el usuario <?= limpiar($u['Username']) ?>.">
                                        <input type="hidden" name="accion" value="editar">
                                        <input type="hidden" name="id" value="<?= $u['ID_Usuario'] ?>">
                                        <button class="btn" type="submit">GUARDAR</button>
                                    </form>

                                    <?php if ($u['ID_Usuario'] != $id_usuario): ?>
                                        <form class="form-eliminar" action="../controladores/crud_usuarios.php" method="POST"
                                              data-texto="Se eliminará a <?= limpiar($u['Username']) ?>. Su historial se conserva.">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?= $u['ID_Usuario'] ?>">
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/confirmar.js"></script>
    <?php include '../includes/mensaje.php'; ?>
</body>
</html>
