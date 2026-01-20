<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_ventas')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Resumen del mes
$mes_actual = date('Y-m');
$sql_resumen = "
    SELECT 
        COUNT(*) AS total_ventas,
        SUM(total_venta) AS monto_total,
        AVG(total_venta) AS promedio_venta
    FROM ventas
    WHERE DATE_FORMAT(fecha_venta, '%Y-%m') = '$mes_actual'
    AND estado = 'completada'
";
$resumen = $conexion->query($sql_resumen)->fetch_assoc();

// Ventas por día del mes
$sql_por_dia = "
    SELECT 
        DATE(fecha_venta) AS fecha,
        COUNT(*) AS num_ventas,
        SUM(total_venta) AS monto
    FROM ventas
    WHERE DATE_FORMAT(fecha_venta, '%Y-%m') = '$mes_actual'
    AND estado = 'completada'
    GROUP BY DATE(fecha_venta)
    ORDER BY fecha DESC
";
$ventas_dia = $conexion->query($sql_por_dia);

// Ventas por método de pago
$sql_metodo = "
    SELECT 
        metodo_pago,
        COUNT(*) AS cantidad,
        SUM(total_venta) AS monto
    FROM ventas
    WHERE DATE_FORMAT(fecha_venta, '%Y-%m') = '$mes_actual'
    AND estado = 'completada'
    GROUP BY metodo_pago
";
$ventas_metodo = $conexion->query($sql_metodo);

// Productos más vendidos del mes
$sql_top = "
    SELECT 
        p.nombre,
        SUM(dv.cantidad) AS total_vendido,
        SUM(dv.cantidad * dv.precio_unitario) AS ingresos
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id_producto
    JOIN ventas v ON dv.id_venta = v.id_venta
    WHERE DATE_FORMAT(v.fecha_venta, '%Y-%m') = '$mes_actual'
    AND v.estado = 'completada'
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT 10
";
$top_productos = $conexion->query($sql_top);
?>

<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <?php
                $meses_es = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                $mes_nombre = $meses_es[date('n') - 1];
                $anio = date('Y');
                ?>
                <i class="fas fa-chart-line"></i> Reporte de Ventas - <?= "$mes_nombre $anio" ?>
            </h4>
            <a href="/mi_sistema/index.php" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
        
        <div class="card-body">
            <!-- Resumen -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-0"><?= $resumen['total_ventas'] ?? 0 ?></h2>
                            <p class="mb-0">Total de Ventas</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-0">S/<?= number_format($resumen['monto_total'] ?? 0, 2) ?></h2>
                            <p class="mb-0">Ingresos Totales</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-0">S/<?= number_format($resumen['promedio_venta'] ?? 0, 2) ?></h2>
                            <p class="mb-0">Promedio por Venta</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ventas por Día -->
            <h5 class="mb-3"><i class="fas fa-calendar-day"></i> Ventas por Día</h5>
            <div class="table-responsive mb-4">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Monto Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $dias_semana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                        while ($dia = $ventas_dia->fetch_assoc()): 
                            $fecha_obj = new DateTime($dia['fecha']);
                            $dia_nombre = $dias_semana[$fecha_obj->format('w')];
                        ?>
                            <tr>
                                <td><?= $fecha_obj->format('d/m/Y') ?> (<?= $dia_nombre ?>)</td>
                                <td class="text-center"><?= $dia['num_ventas'] ?></td>
                                <td class="text-end fw-bold">S/<?= number_format($dia['monto'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Ventas por Método de Pago -->
            <div class="row">
                <div class="col-md-6 mb-4">
                    <h5><i class="fas fa-credit-card"></i> Por Método de Pago</h5>
                    <table class="table table-bordered">
                        <thead class="table-secondary">
                            <tr>
                                <th>Método</th>
                                <th class="text-center">Cantidad</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($metodo = $ventas_metodo->fetch_assoc()): ?>
                                <tr>
                                    <td><?= ucfirst($metodo['metodo_pago'] ?? 'Efectivo') ?></td>
                                    <td class="text-center"><?= $metodo['cantidad'] ?></td>
                                    <td class="text-end">S/<?= number_format($metodo['monto'], 2) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Top Productos -->
                <div class="col-md-6 mb-4">
                    <h5><i class="fas fa-trophy"></i> Top 10 Productos</h5>
                    <table class="table table-bordered">
                        <thead class="table-secondary">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Vendidos</th>
                                <th class="text-end">Ingresos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($top = $top_productos->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($top['nombre']) ?></td>
                                    <td class="text-center"><?= $top['total_vendido'] ?></td>
                                    <td class="text-end">S/<?= number_format($top['ingresos'], 2) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-3">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Imprimir Reporte
                </button>
                <button onclick="exportarExcel()" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Exportar a Excel
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function exportarExcel() {
    alert('Función de exportación a Excel próximamente...');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>