<?php
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json');

$term = trim($_GET['term'] ?? '');

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT 
        p.id_producto,
        p.nombre,
        p.precio_compra,
        pr.nombre AS presentacion
    FROM productos p
    LEFT JOIN presentaciones pr 
        ON pr.id_presentacion = p.id_presentacion
    WHERE p.activo = 1
      AND p.nombre LIKE ?
    LIMIT 10
";

$stmt = $conexion->prepare($sql);
$search = "%{$term}%";
$stmt->bind_param("s", $search);
$stmt->execute();

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);

