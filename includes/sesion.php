<?php
// SESIÓN COMÚN PARA TODAS LAS PÁGINAS PRIVADAS
// Comprueba que haya un usuario conectado y que siga existiendo en la BBDD
// (los usuarios se pueden eliminar, así que lo volvemos a buscar siempre).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['user']) || $_SESSION['user'] == '') {
    header('Location: ../view/login.php');
    exit();
}

// En la sesión solo guardamos el Username ($_SESSION['user']).
// En cada página volvemos a leer el usuario con su rol: si el admin le cambia el rol o lo borra, se nota al momento.
$consulta_usuario = $pdo->prepare(
    "SELECT u.ID_Usuario, u.Username, u.Nombre, u.Apellido, u.ID_Rol, r.Nombre_Rol
     FROM tbl_usuario u
     INNER JOIN tbl_rol r ON u.ID_Rol = r.ID_Rol
     WHERE u.Username = ?"
);
$consulta_usuario->execute([$_SESSION['user']]);
$usuario = $consulta_usuario->fetch(PDO::FETCH_ASSOC);

// Si el administrador lo ha eliminado, se cierra la sesión
if (!$usuario) {
    session_unset();
    session_destroy();
    header('Location: ../view/login.php');
    exit();
}

$id_usuario = (int) $usuario['ID_Usuario'];
$rol = $usuario['Nombre_Rol'];

// LIMPIAMOS LOS DATOS ANTES DE MOSTRARLOS
function limpiar($dato) {
    return htmlspecialchars((string) $dato, ENT_QUOTES, 'UTF-8');
}

// Devuelve true si el usuario conectado tiene alguno de los roles
function tiene_rol($roles) {
    // 'global' deja usar dentro de la función la variable $rol que se creó fuera (arriba, al leer el usuario).
    global $rol;
    return in_array($rol, $roles);
}

// Si el usuario no tiene permiso lo mandamos a la sala de control
function solo_roles($roles) {
    if (!tiene_rol($roles)) {
        $_SESSION['mensaje'] = 'No tienes permiso para entrar en esa página.';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: ../view/sala_control.php');
        exit();
    }
}

// Guarda el mensaje en la sesión y redirige (lo enseña includes/mensaje.php)
function volver_con_mensaje($pagina, $mensaje, $tipo = 'error') {
    $_SESSION['mensaje'] = $mensaje;
    $_SESSION['tipo_mensaje'] = $tipo;
    header('Location: ' . $pagina);
    exit();
}

// ROLES QUE PUEDEN HACER CADA COSA
// Cada array es una lista de roles. En las páginas se usa así:
//   solo_roles($ROLES_ADMIN);            -> si no tiene el rol, lo echa a la sala de control
//   if (tiene_rol($ROLES_OPERAR)) {...}  -> para enseñar u ocultar botones o enlaces
// Para dar un permiso a otro rol basta con añadir su nombre (igual que en tbl_rol) al array.
$ROLES_OPERAR = ['Administrador', 'Gerente', 'Gamemaster'];   // ocupar, liberar y reservar
$ROLES_PUESTOS = ['Administrador', 'Gamemaster', 'Mantenimiento']; // poner, mover, retirar y enviar a mantenimiento (averiado)
$ROLES_REPARAR = ['Administrador', 'Mantenimiento'];          // marcar un puesto averiado como reparado
$ROLES_ASIGNAR = ['Administrador', 'Gerente', 'Gamemaster', 'Mantenimiento']; // ver el inventario y añadir un puesto libre a un módulo
$ROLES_ADMIN = ['Administrador'];                              // CRUD de usuarios y recursos
?>
