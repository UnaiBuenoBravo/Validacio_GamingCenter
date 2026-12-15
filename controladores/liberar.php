<?php
// sin sesión iniciada no se puede liberar un módulo, se manda al login
require_once '../includes/sesion.php';

solo_roles($ROLES_OPERAR);

// página que se accede tras liberar
$paginaDestino = '../view/detalles_sala.php';

$idOcupacion = $_GET['id_ocupacion'] ?? '';
$mensaje = '';
$tipo = 'error';

// validación del lado servidor del dato recibido
if (!is_numeric($idOcupacion)) {
    $mensaje = 'Datos no válidos, se necesita un módulo.';
} else {
    $idOcupacion = (int) $idOcupacion;

    try {
        // ID del usuario conectado (lo carga sesion.php) para comparar con quien ocupó el módulo
        $idGamemaster = $id_usuario;

        $consulta = $pdo->prepare('SELECT ID_Ocupacion, ID_Gamemaster, ID_Modulo, Nombre_Cliente
            FROM tbl_ocupacion
            WHERE ID_Ocupacion = :id_ocupacion
            AND Fecha_Fin IS NULL');

        $consulta->execute([':id_ocupacion' => $idOcupacion]);
        $ocupacion = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$ocupacion) {
            $mensaje = 'El módulo ya está libre.';
        // Se pasa a (int) los dos lados porque !== compara también el tipo (de la BBDD llega como texto).
        } elseif ((int) $ocupacion['ID_Gamemaster'] !== (int) $idGamemaster && !tiene_rol($ROLES_OPERAR)) {
            // solo puede liberar el gamemaster que ocupó el módulo (el administrador puede liberar cualquiera)
            $mensaje = 'Solo el gamemaster que ocupó el módulo (o el administrador) puede liberarlo.';
        } else {
            // se registra la fecha y hora de fin con la hora actual
            $consulta = $pdo->prepare('UPDATE tbl_ocupacion SET Fecha_Fin = NOW() WHERE ID_Ocupacion = :id_ocupacion AND Fecha_Fin IS NULL');
            $consulta->execute([':id_ocupacion' => $ocupacion['ID_Ocupacion']]);
            $mensaje = 'Módulo liberado correctamente.';
            $tipo = 'exito';
        }
    } catch (PDOException $e) {
        error_log('Error al liberar módulo: ' . $e->getMessage());
        $mensaje = 'Error al acceder a la base de datos.';
    }
}

// se guarda el mensaje en la sesión para mostrarlo en la vista
$_SESSION['mensaje'] = $mensaje;
$_SESSION['tipo_mensaje'] = $tipo;
header('Location: ' . $paginaDestino);
exit;