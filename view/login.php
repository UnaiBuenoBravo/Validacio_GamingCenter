<?php
session_start();

$errorUs = "";
$errorCo = "";

if(isset($_GET['vacio'])){
    if($_GET['vacio'] == "user"){
        $errorUs = "Usuario vacio.";
    }
    if($_GET['vacio'] == "con"){
        $errorCo = "Contraseña vacio.";
    }
}
if(isset($_GET['err'])){
    if($_GET['err'] == "user_contra"){
        $errorCo = "Usuario o Contraseña incorecta.";
    }
    if($_GET['err'] == "servidor"){
        $errorCo = "Error del servidor, inténtalo más tarde.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style_login.css">
    <title>Login</title>
</head>
<body id="login">
    <main>
        <section class="cabecera">
            <h1><span class="verde">GAMING</span> CENTER</h1>
            <p>CENTRO GAMING / PANEL DE GESTIÓN</p>
        </section>

        <section class="login">
            <div class="tarj-logi">
                <p class="verde">ACCESO EXCLUSIVO PARA EL PERSONAL</p>
                <h2>Bienvenido a <br><span class="verde">GAMING</span> CENTER</h2>
                <p class="subtitulo">Inicia sesión para gestionar tu arena</p>

                <form action="../script/valiLogin.php" method="POST">
                    <label for="user">Usuario</label>
                    <input type="text" id="user" name="user" placeholder="Introduce tu usuario">
                    <p id="err_user" class="errTex"><?php if($errorUs){echo $errorUs;} ?></p>

                    <label for="con">Contraseña</label>
                    <input type="password" id="con" name="con" placeholder="Introduce tu contraseña">
                    <p id="err_con" class="errTex"><?php if($errorCo){echo $errorCo;} ?></p>

                    <input type="submit" id="envi" class="" value="ENTRAR" disabled>
                </form>

                <hr>
                <p>Todo tu centro gaming, bajo control.<br>Gestiona salas, jugadores y sesiones desde un mismo lugar.</p>
            </div>
        </section>
    </main>
    <script src="../js/validaLogin.js"></script>
</body>
</html>