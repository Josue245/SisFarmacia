<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Productos por vencer en los próximos 30 días
$sql = "
    SELECT 
        p.*,
        pr.nombre AS nombre_presentacion,
        DATEDIFF(p.fecha_vencimiento, CURDATE()) AS dias_restantes
    FROM productos p
    LEFT JOIN presentaciones pr ON p.id_presentacion = pr.id_presentacion
    WHERE p.activo = 1 
    AND p.fecha_vencimiento IS NOT NULL
    AND p.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY p.fecha_vencimiento ASC
";

$resultado = $conexion->query($sql);
?>

<div class="container-fluid">
    <div class="card shadow">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-clock"></i> Productos Próximos a Vencer (30 días)
            </h4>
            <a href="/mi_sistema/index.php" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
        
        <div class="card-body">
            <?php if ($resultado->num_rows > 0): ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong><?= $resultado->num_rows ?></strong> productos vencerán en los próximos 30 días.
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-info">
                            <tr>
                                <th>Producto</th>
                                <th>Presentación</th>
                                <th>Lote</th>
                                <th class="text-center">Stock</th>
                                <th class="text-center">Fecha Vencimiento</th>
                                <th class="text-center">Días Restantes</th>
                                <th class="text-end">Precio</th>
                                <th class="text-center">Urgencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($producto = $resultado->fetch_assoc()): ?>
                                <?php 
                                $dias = $producto['dias_restantes'];
                                if ($dias <= 7) {
                                    $urgencia = '<span class="badge bg-danger">Muy Urgente</span>';
                                } elseif ($dias <= 15) {
                                    $urgencia = '<span class="badge bg-warning">Urgente</span>';
                                } else {
                                    $urgencia = '<span class="badge bg-info">Pronto</span>';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($producto['nombre']) ?></strong>
                                        <?php if ($producto['laboratorio']): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($producto['laboratorio']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($producto['nombre_presentacion'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($producto['lote'] ?? 'N/A') ?></td>
                                    <td class="text-center"><?= $producto['stock'] ?></td>
                                    <td class="text-center"><?= date('d/m/Y', strtotime($producto['fecha_vencimiento'])) ?></td>
                                    <td class="text-center fw-bold"><?= $dias ?> días</td>
                                    <td class="text-end">S/<?= number_format($producto['precio_venta'], 2) ?></td>
                                    <td class="text-center"><?= $urgencia ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                </div>
                
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    No hay productos próximos a vencer en los próximos 30 días.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>