<?php

// OJO: este fichero NO se usa en ninguna página (devuelve JSON, era para AJAX).
// Los grupos de cada módulo se pasan ahora desde PHP en detalles_sala.php (const ocupaciones = ...).
session_start();
require_once '../includes/conexion.php';

header('Content-Type: application/json');

$idModulo = $_GET['id_modulo'] ?? '';

if (!is_numeric($idModulo)) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT
        ID_Ocupacion,
        Nombre_Cliente,
        Cantidad_Personas
     FROM tbl_ocupacion
     WHERE ID_Modulo = :id_modulo
     AND Fecha_Fin IS NULL
     ORDER BY Fecha_Ini ASC"
);

$stmt->execute([
    ':id_modulo' => (int)$idModulo
]);

echo json_encode(
    $stmt->fetchAll(PDO::FETCH_ASSOC)
);