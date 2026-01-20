<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

/* ===============================
   PRODUCTOS VENCIDOS
================================ */
$sql = "
    SELECT 
        p.id_producto,
        p.nombre,
        pr.nombre AS presentacion,
        p.stock,
        p.fecha_vencimiento
    FROM productos p
    LEFT JOIN presentaciones pr 
        ON pr.id_presentacion = p.id_presentacion
    WHERE p.activo = 1
      AND p.fecha_vencimiento IS NOT NULL
      AND p.fecha_vencimiento < CURDATE()
    ORDER BY p.fecha_vencimiento ASC
";

$resultado = $conexion->query($sql);
?>

<style>
.btn-volver {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 20px;
    background: #06B6D4;
    color: #ffffff;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.btn-volver:hover {
    background: #0891B2;
    color: #ffffff;
    transform: translateX(-3px);
}

.btn-volver i {
    font-size: 1rem;
}
</style>

<div class="container-fluid">
    <div class="mb-3">
        <a href="/mi_sistema/index.php" class="btn-volver">
            <i class="fas fa-arrow-left"></i>
            Volver
        </a>
    </div>

    <h1 class="mt-2 text-danger">
        <i class="fas fa-skull-crossbones"></i> Medicamentos Vencidos
    </h1>

    <div class="card shadow-sm mt-3">
        <div class="card-body">

            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Producto</th>
                                <th>Presentación</th>
                                <th>Stock</th>
                                <th>Fecha de Vencimiento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $resultado->fetch_assoc()): ?>
                                <tr class="table-danger">
                                    <td><?= $row['id_producto'] ?></td>
                                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                                    <td><?= htmlspecialchars($row['presentacion'] ?? '—') ?></td>
                                    <td class="fw-bold"><?= $row['stock'] ?></td>
                                    <td class="fw-bold">
                                        <?= date('d/m/Y', strtotime($row['fecha_vencimiento'])) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    No existen medicamentos vencidos 🎉
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>