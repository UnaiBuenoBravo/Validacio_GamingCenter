<?php
session_start();
include_once "../includes/conexion.php";


if($_SERVER['REQUEST_METHOD'] !== "POST"){
    header("Location: ../view/login.php?method");
    exit();
}

$name = $_POST['user'] ?? "";
$con = $_POST['con'] ?? "";

if($name == "") {header("Location: ../view/login.php?vacio=user"); exit();}
if($con == "") {header("Location: ../view/login.php?vacio=con"); exit();}

try{

    $sql = "SELECT ID_Usuario, Username, Pass_Hash FROM tbl_usuario WHERE Username = :name";

    $smtp = $pdo->prepare($sql);
    $smtp ->execute([':name' => $name]);

    $u = $smtp->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($con, $u['Pass_Hash'])) {

        $_SESSION['user'] = $u['Username'];
        $_SESSION['primer_login'] = true;
        $_SESSION['hora_login'] = time(); // para calcular la duración al hacer logout

        // Guardamos el LOGIN en el historial de accesos
        $log = $pdo->prepare("INSERT INTO tbl_log (ID_Usuario, Username, Accion, Duracion) VALUES (?, ?, 'LOGIN', 0)");
        $log->execute([$u['ID_Usuario'], $u['Username']]);

        header('Location: ../view/sala_control.php');
        exit();
    }

    header("Location: ../view/login.php?err=user_contra");
    exit();

} catch (PDOException $e) {
    error_log('Error login: ' . $e->getMessage());
    header('Location: ../view/login.php?err=servidor');
    exit();
}

?>
