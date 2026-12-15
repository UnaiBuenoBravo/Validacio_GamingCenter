<?php
// CRUD DE SALAS: crear, editar (con cambio de imagen) y eliminar
// Las imágenes se guardan en img/salas/ y en la BBDD solo la ruta (tbl_sala.Imagen)

require_once '../includes/sesion.php';

solo_roles($ROLES_ADMIN);

$pagina = '../view/admin_salas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina);
    exit();
}

$accion = $_POST['accion'] ?? '';
$id = $_POST['id'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$idTipo = $_POST['tipo'] ?? '';
$idZona = $_POST['zona'] ?? '';

// Comprueba los datos del formulario. Devuelve el error o '' si está bien.
function validar_sala($pdo, $nombre, $idTipo, $idZona, $idSala) {
    if ($nombre == '' || mb_strlen($nombre) > 50) {
        return 'El nombre es obligatorio (máximo 50 caracteres).';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_sala WHERE Nombre_Sala = ? AND ID_Sala <> ?");
    $consulta->execute([$nombre, $idSala]);
    if ($consulta->fetchColumn() > 0) {
        return 'Ya existe una sala con ese nombre.';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_tipo_sala WHERE ID_Tipo_Sala = ?");
    $consulta->execute([$idTipo]);
    if ($consulta->fetchColumn() == 0) {
        return 'El tipo de sala no existe.';
    }
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_zona WHERE ID_Zona = ?");
    $consulta->execute([$idZona]);
    if ($consulta->fetchColumn() == 0) {
        return 'La zona no existe.';
    }
    return '';
}

// Sube la imagen si se ha enviado una.
// Devuelve la ruta ("img/salas/...") , '' si no se ha subido nada, o false si hay error.
// $_FILES['imagen'] lo rellena PHP cuando el <form> tiene enctype="multipart/form-data" y un <input type="file" name="imagen">.
//   ['error'] = 0 si ha ido bien (UPLOAD_ERR_OK), 4 si no se eligió archivo (UPLOAD_ERR_NO_FILE)
//   ['tmp_name'] = archivo temporal que hay que mover a nuestra carpeta con move_uploaded_file()
function subir_imagen($idSala) {
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] == UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($_FILES['imagen']['error'] != UPLOAD_ERR_OK) {
        return false;
    }
    if ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
        return false;
    }

    $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
        return false;
    }
    // Comprobamos que de verdad sea una imagen
    if (@getimagesize($_FILES['imagen']['tmp_name']) === false) {
        return false;
    }

    $carpeta = '../img/salas/';
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }

    // Nombre único para que el navegador no muestre la imagen antigua de la caché
    $nombreArchivo = 'sala_' . $idSala . '_' . uniqid() . '.' . $extension;

    if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $carpeta . $nombreArchivo)) {
        return false;
    }
    return 'img/salas/' . $nombreArchivo;
}

// Borra del disco una imagen antigua de sala
function borrar_imagen($ruta) {
    if ($ruta && strpos($ruta, 'img/salas/') === 0 && is_file('../' . $ruta)) {
        unlink('../' . $ruta);
    }
}

$errorImagen = 'La imagen no es válida (jpg, jpeg, png o webp y máximo 2MB).';

try {
    // ---------- CREAR ----------
    if ($accion == 'crear') {

        $error = validar_sala($pdo, $nombre, $idTipo, $idZona, 0);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        $insert = $pdo->prepare("INSERT INTO tbl_sala (Nombre_Sala, ID_Tipo_Sala, ID_Zona) VALUES (?, ?, ?)");
        $insert->execute([$nombre, $idTipo, $idZona]);
        $idNueva = $pdo->lastInsertId();

        // La imagen se sube después para usar el ID en el nombre del archivo
        $ruta = subir_imagen($idNueva);
        if ($ruta === false) {
            volver_con_mensaje($pagina, 'Sala creada, pero sin imagen. ' . $errorImagen);
        }
        if ($ruta != '') {
            $update = $pdo->prepare("UPDATE tbl_sala SET Imagen = ? WHERE ID_Sala = ?");
            $update->execute([$ruta, $idNueva]);
        }

        volver_con_mensaje($pagina, 'Sala ' . $nombre . ' creada.', 'exito');
    }

    // ---------- EDITAR ----------
    if ($accion == 'editar') {

        $consulta = $pdo->prepare("SELECT * FROM tbl_sala WHERE ID_Sala = ?");
        $consulta->execute([$id]);
        $actual = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$actual) {
            volver_con_mensaje($pagina, 'La sala no existe.');
        }

        $error = validar_sala($pdo, $nombre, $idTipo, $idZona, $id);
        if ($error != '') {
            volver_con_mensaje($pagina, $error);
        }

        // Si la sala ya tiene módulos no se le cambia el tipo (sus puestos son de ese tipo)
        if ($idTipo != $actual['ID_Tipo_Sala']) {
            $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_modulo WHERE ID_Sala = ?");
            $consulta->execute([$id]);
            if ($consulta->fetchColumn() > 0) {
                volver_con_mensaje($pagina, 'No se puede cambiar el tipo de una sala que tiene módulos.');
            }
        }

        $ruta = subir_imagen($id);
        if ($ruta === false) {
            volver_con_mensaje($pagina, $errorImagen);
        }

        if ($ruta != '') {
            // Imagen nueva: cambiamos la ruta y borramos la antigua
            $update = $pdo->prepare("UPDATE tbl_sala SET Nombre_Sala = ?, ID_Tipo_Sala = ?, ID_Zona = ?, Imagen = ? WHERE ID_Sala = ?");
            $update->execute([$nombre, $idTipo, $idZona, $ruta, $id]);
            if ($actual['Imagen'] != $ruta) {
                borrar_imagen($actual['Imagen']);
            }
        } else {
            $update = $pdo->prepare("UPDATE tbl_sala SET Nombre_Sala = ?, ID_Tipo_Sala = ?, ID_Zona = ? WHERE ID_Sala = ?");
            $update->execute([$nombre, $idTipo, $idZona, $id]);
        }

        volver_con_mensaje($pagina, 'Sala ' . $nombre . ' actualizada.', 'exito');
    }

    // ---------- ELIMINAR ----------
    if ($accion == 'eliminar') {

        $consulta = $pdo->prepare("SELECT * FROM tbl_sala WHERE ID_Sala = ?");
        $consulta->execute([$id]);
        $actual = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$actual) {
            volver_con_mensaje($pagina, 'La sala no existe.');
        }

        // Primero hay que eliminar o mover sus módulos
        $consulta = $pdo->prepare("SELECT COUNT(*) FROM tbl_modulo WHERE ID_Sala = ?");
        $consulta->execute([$id]);
        if ($consulta->fetchColumn() > 0) {
            volver_con_mensaje($pagina, 'La sala ' . $actual['Nombre_Sala'] . ' tiene módulos. Elimínalos o muévelos a otra sala primero.');
        }

        $delete = $pdo->prepare("DELETE FROM tbl_sala WHERE ID_Sala = ?");
        $delete->execute([$id]);
        borrar_imagen($actual['Imagen']);

        volver_con_mensaje($pagina, 'Sala ' . $actual['Nombre_Sala'] . ' eliminada.', 'exito');
    }

    volver_con_mensaje($pagina, 'Acción no válida.');

} catch (PDOException $e) {
    error_log('Error en crud_salas: ' . $e->getMessage());
    volver_con_mensaje($pagina, 'Error al acceder a la base de datos.');
}
?>
