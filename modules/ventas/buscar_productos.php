
<?php
require_once __DIR__ . '/../../config/database.php';

$term = $_GET['term'] ?? '';

$sql = "SELECT 
            p.id_producto,
            p.nombre,
            pr.nombre AS presentacion,
            p.stock,
            p.precio_venta
        FROM productos p
        LEFT JOIN presentaciones pr ON pr.id_presentacion = p.id_presentacion
        WHERE p.nombre LIKE ?
        AND p.activo = 1
        LIMIT 10";

$stmt = $conexion->prepare($sql);
$like = "%$term%";
$stmt->bind_param("s", $like);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
