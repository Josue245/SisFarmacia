<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Productos sin stock
$sql = "
    SELECT 
        p.*,
        pr.nombre AS nombre_presentacion
    FROM productos p
    LEFT JOIN presentaciones pr ON p.id_presentacion = pr.id_presentacion
    WHERE p.activo = 1 AND p.stock = 0
    ORDER BY p.nombre ASC
";

$resultado = $conexion->query($sql);
?>

<div class="container-fluid">
    <div class="card shadow">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-box-open"></i> Productos Sin Stock
            </h4>
            <a href="/mi_sistema/index.php" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
        
        <div class="card-body">
            <?php if ($resultado->num_rows > 0): ?>
                
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong><?= $resultado->num_rows ?></strong> productos agotados. Se recomienda reabastecer urgentemente.
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-danger">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Presentación</th>
                                <th class="text-end">Precio Venta</th>
                                <th class="text-end">Precio Compra</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($producto = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $producto['id_producto'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($producto['nombre']) ?></strong>
                                        <?php if ($producto['laboratorio']): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($producto['laboratorio']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($producto['nombre_presentacion'] ?? 'N/A') ?></td>
                                    <td class="text-end">S/<?= number_format($producto['precio_venta'], 2) ?></td>
                                    <td class="text-end">S/<?= number_format($producto['precio_compra'], 2) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-danger">AGOTADO</span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                    <a href="/mi_sistema/modules/compras/crear.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nueva Compra
                    </a>
                </div>
                
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    No hay productos sin stock.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>