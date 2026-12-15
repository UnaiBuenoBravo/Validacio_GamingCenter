<?php
// CRUD DE USUARIOS: crear, editar y eliminar
// IMPORTANTE: los usuarios no se deshabilitan, se eliminan (DELETE).
// El historial (ocupaciones, reservas, accesos...) guarda el Username, así que no se pierde.

require_once '../includes/sesion.php';

solo_roles($ROLES_ADMIN);

$pagina = '../view/admin_usuarios.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';
$id = $_POST['id'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$pass = $_POST['pass'] ?? '';
$idRol = $_POST['rol'] ?? '';

// Comprueba los datos del formulario. Devuelve el error o '' si está bien.
function validar_usuario($pdo, $nombre, $apellido, $idRol) {
    if ($nombre == '' || $apellido == '') {
        return 'El nombre y el apellido son obligatorios.';
    }
    if (mb_strlen($nombre) > 30 || mb_strlen($apellido) > 40) {
        return 'El nombre (máx. 30) o el apellido (máx. 40) son demasiado largos.';
    }
    // Sin espacios ni puntos, porque forman el usuario Nombre.Apellido
    if (!preg_match('/^[\p{L}]+$/u', $nombre) || !preg_match('/^[\p{L}]+$/u', $apellido)) {
        return 'El nombre y el apellido solo pueden tener letras, sin espacios.';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_rol WHERE ID_Rol = ?");
    $consulta->execute([$idRol]);
    if ($consulta->fetchColumn() == 0) {
        return 'El rol no existe.';
    }
    return '';
}

try {
    // ---------- CREAR ----------
    if ($accion == 'crear') {

        $error = validar_usuario($pdo, $nombre, $apellido, $idRol);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }
        if (strlen($pass) < 4) {
            volver_con_mensaje($pagina, 'La contraseña debe tener al menos 4 caracteres.');
        }

        $username = $nombre . '.' . $apellido;

        $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_usuario WHERE Username = ?");
        $consulta->execute([$username]);
        if ($consulta->fetchColumn() > 0) {
            volver_con_mensaje($pagina, 'Ya existe el usuario ' . $username . '.');
        }

        $insert = $pdo->prepare("INSERT INTO tbl_usuario (Username, Nombre, Apellido, Pass_Hash, ID_Rol) VALUES (?, ?, ?, ?, ?)");
        $insert->execute([$username, $nombre, $apellido, password_hash($pass, PASSWORD_BCRYPT), $idRol]);

        volver_con_mensaje($pagina, 'Usuario ' . $username . ' creado.', 'exito');
    }

    // ---------- EDITAR ----------
    if ($accion == 'editar') {

        $consulta = $pdo->prepare("SELECT * FROM tbl_usuario WHERE ID_Usuario = ?");
        $consulta->execute([$id]);
        $actual = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$actual) {
            volver_con_mensaje($pagina, 'El usuario no existe.');
        }

        $error = validar_usuario($pdo, $nombre, $apellido, $idRol);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        // El administrador no se puede quitar su propio rol (se quedaría sin acceso)
        if ($actual['ID_Usuario'] == $id_usuario && $idRol != $actual['ID_Rol']) {
            volver_con_mensaje($pagina, 'No puedes cambiar tu propio rol.');
        }

        $username = $nombre . '.' . $apellido;

        $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_usuario WHERE Username = ? AND ID_Usuario <> ?");
        $consulta->execute([$username, $id]);
        if ($consulta->fetchColumn() > 0) {
            volver_con_mensaje($pagina, 'Ya existe otro usuario ' . $username . '.');
        }

        // Si la contraseña viene vacía no se cambia
        if ($pass != '') {
            if (strlen($pass) < 4) {
                volver_con_mensaje($pagina, 'La contraseña debe tener al menos 4 caracteres.');
            }
            $update = $pdo->prepare("UPDATE tbl_usuario SET Username = ?, Nombre = ?, Apellido = ?, ID_Rol = ?, Pass_Hash = ? WHERE ID_Usuario = ?");
            $update->execute([$username, $nombre, $apellido, $idRol, password_hash($pass, PASSWORD_BCRYPT), $id]);
        } else {
            $update = $pdo->prepare("UPDATE tbl_usuario SET Username = ?, Nombre = ?, Apellido = ?, ID_Rol = ? WHERE ID_Usuario = ?");
            $update->execute([$username, $nombre, $apellido, $idRol, $id]);
        }

        // Si se edita a sí mismo y cambia el nombre, actualizamos la sesión
        if ($actual['ID_Usuario'] == $id_usuario) {
            $_SESSION['user'] = $username;
        }

        volver_con_mensaje($pagina, 'Usuario ' . $username . ' actualizado.', 'exito');
    }

    // ---------- ELIMINAR ----------
    if ($accion == 'eliminar') {

        if ($id == $id_usuario) {
            volver_con_mensaje($pagina, 'No te puedes eliminar a ti mismo.');
        }

        $consulta = $pdo->prepare("SELECT Username FROM tbl_usuario WHERE ID_Usuario = ?");
        $consulta->execute([$id]);
        $username = $consulta->fetchColumn();

        if ($username === false) {
            volver_con_mensaje($pagina, 'El usuario no existe.');
        }

        // Si tiene clientes jugando ahora, primero hay que liberar esos módulos
        $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_ocupacion WHERE ID_Gamemaster = ? AND Fecha_Fin IS NULL");
        $consulta->execute([$id]);
        if ($consulta->fetchColumn() > 0) {
            volver_con_mensaje($pagina, $username . ' tiene módulos ocupados ahora mismo. Libéralos antes de eliminarlo.');
        }

        $delete = $pdo->prepare("DELETE FROM tbl_usuario WHERE ID_Usuario = ?");
        $delete->execute([$id]);

        volver_con_mensaje($pagina, 'Usuario ' . $username . ' eliminado.', 'exito');
    }

    volver_con_mensaje($pagina, 'Acción no válida.');

} catch (PDOException $e) {
    error_log('Error en crud_usuarios: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
