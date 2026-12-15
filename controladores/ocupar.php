<?php
require_once '../includes/sesion.php';
require_once '../includes/funciones.php';

// Solo los roles que atienden clientes pueden ocupar
solo_roles($ROLES_OPERAR);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../view/detalles_sala.php');
    exit();
}

$idusuario     = $id_usuario;
$usernameGm    = (string) $usuario['Username'];
$idModulo      = $_POST['id_modulo'] ?? '';
$jugadores     = $_POST['jugadores'] ?? '';
$nombreCliente = isset($_POST['nombre_cliente']) ? trim($_POST['nombre_cliente']) : '';
$mensaje       = '';
$tipo          = 'error';

if (!is_numeric($idModulo) || !is_numeric($jugadores) || (int) $jugadores < 1) {
    $mensaje = 'Datos no válidos, se necesita un módulo y un número de personas mayor que 0.';
} elseif ($nombreCliente === '' || mb_strlen($nombreCliente) > 50) {
    $mensaje = 'Datos no válidos, se necesita el nombre del cliente (máximo 50 caracteres).';
} else {
    $idModulo  = (int) $idModulo;
    $jugadores = (int) $jugadores;

    try {
        // TRANSACCIÓN: todo lo de dentro se guarda junto (commit) o no se guarda nada (rollBack).
        // FOR UPDATE bloquea las filas leídas hasta el commit: si dos gamemasters ocupan a la vez el mismo módulo,
        // el segundo espera y luego ve los puestos que ya ha cogido el primero (no se pasan de los puestos).
        $pdo->beginTransaction();

        $consulta = $pdo->prepare('
            SELECT m.Nombre_Modulo, c.Capacitat
            FROM tbl_modulo m
            INNER JOIN tbl_modulo_capacitat c ON m.ID_Capacitat = c.ID_Capacitat
            WHERE m.ID_Modulo = :id_modulo
            FOR UPDATE
        ');
        $consulta->execute([':id_modulo' => $idModulo]);
        $modulo = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$modulo) {
            $pdo->rollBack();
            $mensaje = 'El módulo seleccionado no existe.';
        } elseif (reserva_en_curso($pdo, $idModulo)) {
            // Durante una reserva el módulo está bloqueado
            $pdo->rollBack();
            $mensaje = $modulo['Nombre_Modulo'] . ' tiene una reserva en curso y no se puede ocupar.';
        } else {
            // Los puestos son los lugares de juego reales que tiene el módulo (no se crean de la nada)
            $puestosTotales = puestos_modulo($pdo, $idModulo);

            // Sumamos las personas de ocupaciones abiertas (Fecha_Fin IS NULL) en este módulo
            $consulta = $pdo->prepare('
                SELECT COALESCE(SUM(Cantidad_Personas), 0)
                FROM tbl_ocupacion
                WHERE ID_Modulo = :id_modulo AND Fecha_Fin IS NULL
                FOR UPDATE
            ');
            $consulta->execute([':id_modulo' => $idModulo]);
            $puestosOcupados = (int) $consulta->fetchColumn();
            // max(0, ...) evita números negativos si hubiera más personas que puestos (por ejemplo tras retirar un puesto).
            $puestosLibres   = max(0, $puestosTotales - $puestosOcupados);

            if ($puestosLibres <= 0) {
                $pdo->rollBack();
                $mensaje = 'El módulo ya tiene todos sus puestos ocupados.';
            } elseif ($jugadores > $puestosLibres) {
                $pdo->rollBack();
                $mensaje = 'Solo quedan ' . $puestosLibres . ' puesto(s) libre(s) en ' . $modulo['Nombre_Modulo'] . '.';
            } else {
                $consulta = $pdo->prepare('
                    INSERT INTO tbl_ocupacion (
                        ID_Modulo,
                        Nombre_Modulo,
                        ID_Gamemaster,
                        Username_Gamemaster,
                        Nombre_Cliente,
                        Cantidad_Personas,
                        Fecha_Ini
                    ) VALUES (
                        :id_modulo,
                        :nombre_modulo,
                        :id_gamemaster,
                        :username_gamemaster,
                        :nombre_cliente,
                        :jugadores,
                        NOW()
                    )
                ');
                $consulta->execute([
                    ':id_modulo'           => $idModulo,
                    ':nombre_modulo'       => $modulo['Nombre_Modulo'],
                    ':id_gamemaster'       => $idusuario,
                    ':username_gamemaster' => $usernameGm,
                    ':nombre_cliente'      => $nombreCliente,
                    ':jugadores'           => $jugadores,
                ]);

                $pdo->commit();
                $mensaje = 'Se han ocupado ' . $jugadores . ' puesto(s) en ' . $modulo['Nombre_Modulo'] . '.';
                $tipo    = 'exito';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error al ocupar módulo: ' . $e->getMessage());
        $mensaje = 'Error al acceder a la base de datos.';
    }
}

$_SESSION['mensaje'] = $mensaje;
$_SESSION['tipo_mensaje'] = $tipo;
header('Location: ../view/detalles_sala.php');
exit();