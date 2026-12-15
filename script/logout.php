<?php
session_start();
include_once "../includes/conexion.php";

// Guardamos el LOGOUT con la duración de la sesión en minutos
if (isset($_SESSION['user'])) {
    try {
        $consulta = $pdo->prepare("SELECT ID_Usuario, Username FROM tbl_usuario WHERE Username = ?");
        $consulta->execute([$_SESSION['user']]);
        $u = $consulta->fetch(PDO::FETCH_ASSOC);

        if ($u) {
            $minutos = 0;
            if (isset($_SESSION['hora_login'])) {
                $minutos = round((time() - $_SESSION['hora_login']) / 60);
            }

            $log = $pdo->prepare("INSERT INTO tbl_log (ID_Usuario, Username, Accion, Duracion) VALUES (?, ?, 'LOGOUT', ?)");
            $log->execute([$u['ID_Usuario'], $u['Username'], $minutos]);
        }
    } catch (PDOException $e) {
        error_log('Error logout: ' . $e->getMessage());
    }
}

session_unset();
session_destroy();

header('Location: ../index.php');

?>
