<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('compras_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// ========================================
// PARÁMETROS DE PAGINACIÓN Y BÚSQUEDA
// ========================================

// Búsqueda
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Filtro por estado
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';

// Paginación
$registros_por_pagina = 15;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// ========================================
// CONTAR TOTAL DE REGISTROS
// ========================================
$sql_count = "
    SELECT COUNT(DISTINCT c.id_compra) as total
    FROM compras c
    LEFT JOIN proveedores p ON p.id_proveedor = c.id_proveedor
    WHERE 1=1
";

$params_count = [];
$types_count = "";

// Filtro por búsqueda
if (!empty($busqueda)) {
    $sql_count .= " AND (p.nombre_proveedor LIKE ? OR c.id_compra LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params_count[] = $busqueda_param;
    $params_count[] = $busqueda_param;
    $types_count .= "ss";
}

// Filtro por estado
if (!empty($filtro_estado)) {
    $sql_count .= " AND c.estado = ?";
    $params_count[] = $filtro_estado;
    $types_count .= "s";
}

if (!empty($params_count)) {
    $stmt_count = $conexion->prepare($sql_count);
    $stmt_count->bind_param($types_count, ...$params_count);
    $stmt_count->execute();
    $total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
} else {
    $result_count = $conexion->query($sql_count);
    $total_registros = $result_count->fetch_assoc()['total'];
}

$total_paginas = ceil($total_registros / $registros_por_pagina);

// ========================================
// CONSULTA PRINCIPAL CON PAGINACIÓN
// ========================================
$sql = "
SELECT 
    c.id_compra,
    c.fecha_compra,
    c.total_compra,
    c.estado,
    p.nombre_proveedor,
    GROUP_CONCAT(
        CONCAT(
            prod.nombre,
            ' (', pres.nombre, ')',
            ' - Cant: ', dc.cantidad,
            ' - Costo: ', dc.costo_unitario
        )
        SEPARATOR '<br>'
    ) AS detalle_productos
FROM compras c
LEFT JOIN proveedores p ON p.id_proveedor = c.id_proveedor
LEFT JOIN detalle_compras dc ON dc.id_compra = c.id_compra
LEFT JOIN productos prod ON prod.id_producto = dc.id_producto
LEFT JOIN presentaciones pres ON pres.id_presentacion = prod.id_presentacion
WHERE 1=1
";

$params = [];
$types = "";

// Filtro por búsqueda
if (!empty($busqueda)) {
    $sql .= " AND (p.nombre_proveedor LIKE ? OR c.id_compra LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params[] = $busqueda_param;
    $params[] = $busqueda_param;
    $types .= "ss";
}

// Filtro por estado
if (!empty($filtro_estado)) {
    $sql .= " AND c.estado = ?";
    $params[] = $filtro_estado;
    $types .= "s";
}

$sql .= " GROUP BY c.id_compra ORDER BY c.fecha_compra DESC LIMIT ? OFFSET ?";
$params[] = $registros_por_pagina;
$params[] = $offset;
$types .= "ii";

if (!empty($types)) {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conexion->query($sql);
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="m-0">
            <i class="fas fa-truck"></i> Gestión de Compras
        </h2>

        <?php if (tienePermiso('compras_crear')): ?>
            <a href="crear_compra.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Nueva Orden de Compra
            </a>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <!-- ========================================
             BUSCADOR Y FILTROS
             ======================================== -->
        <div class="row mb-3">
            <div class="col-md-8">
                <form method="GET" action="index.php" class="d-flex gap-2">
                    
                    <!-- Campo de búsqueda -->
                    <input type="text" 
                           name="buscar" 
                           class="form-control form-control-sm" 
                           placeholder="Buscar por ID de compra o proveedor..."
                           value="<?= htmlspecialchars($busqueda) ?>">
                    
                    <!-- Filtro por estado -->
                    <select name="estado" class="form-select form-select-sm" style="max-width: 200px;">
                        <option value="">Todos los estados</option>
                        <option value="solicitada" <?= $filtro_estado === 'solicitada' ? 'selected' : '' ?>>
                            Solicitada
                        </option>
                        <option value="recibida" <?= $filtro_estado === 'recibida' ? 'selected' : '' ?>>
                            Recibida
                        </option>
                        <option value="pagada" <?= $filtro_estado === 'pagada' ? 'selected' : '' ?>>
                            Pagada
                        </option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    
                    <?php if (!empty($busqueda) || !empty($filtro_estado)): ?>
                        <a href="index.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <small class="text-muted">
                    Mostrando <?= min($offset + 1, $total_registros) ?> - <?= min($offset + $registros_por_pagina, $total_registros) ?> 
                    de <?= $total_registros ?> compras
                </small>
            </div>
        </div>

        <!-- ========================================
             TABLA DE COMPRAS
             ======================================== -->
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Proveedor</th>
                        <th>Fecha</th>
                        <th>Productos solicitados</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($resultado && $resultado->num_rows > 0): ?>
                        <?php while ($compra = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?= $compra['id_compra'] ?></strong></td>

                            <td><?= htmlspecialchars($compra['nombre_proveedor']) ?></td>

                            <td>
                                <small><?= date('d/m/Y', strtotime($compra['fecha_compra'])) ?></small>
                            </td>

                            <!-- PRODUCTO + PRESENTACIÓN + CANTIDAD + COSTO -->
                            <td>
                                <small><?= $compra['detalle_productos'] ?: '—' ?></small>
                            </td>

                            <td>
                                <strong>
                                    <?= getMoneda() ?>
                                    <?= number_format($compra['total_compra'], 2) ?>
                                </strong>
                            </td>

                            <td>
                                <?php
                                    $estado = $compra['estado'];
                                    $badge = 'bg-secondary';

                                    if ($estado === 'solicitada') $badge = 'bg-warning text-dark';
                                    if ($estado === 'recibida')  $badge = 'bg-success';
                                    if ($estado === 'pagada')    $badge = 'bg-info text-dark';
                                ?>
                                <span class="badge <?= $badge ?>">
                                    <?= ucfirst($estado) ?>
                                </span>
                            </td>

                            <td class="text-center text-nowrap">
                                <?php if ($estado === 'solicitada' && tienePermiso('compras_recibir')): ?>
                                    <a href="recibir_compra.php?id=<?= $compra['id_compra'] ?>"
                                       class="btn btn-sm btn-success confirm-receive-btn"
                                       title="Marcar como recibida">
                                        <i class="fas fa-check"></i> Recibir
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <?php if (!empty($busqueda) || !empty($filtro_estado)): ?>
                                    <i class="fas fa-search fa-2x mb-2"></i><br>
                                    No se encontraron compras con los filtros aplicados
                                <?php else: ?>
                                    <i class="fas fa-truck fa-2x mb-2"></i><br>
                                    No hay órdenes de compra registradas.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ========================================
             PAGINACIÓN
             ======================================== -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de compras">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    
                    <!-- Botón Anterior -->
                    <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual - 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= !empty($filtro_estado) ? '&estado=' . urlencode($filtro_estado) : '' ?>">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    </li>

                    <!-- Números de página -->
                    <?php
                    $rango = 2;
                    $inicio = max(1, $pagina_actual - $rango);
                    $fin = min($total_paginas, $pagina_actual + $rango);

                    // Primera página
                    if ($inicio > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?pagina=1' . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . (!empty($filtro_estado) ? '&estado=' . urlencode($filtro_estado) : '') . '">1</a></li>';
                        if ($inicio > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }

                    // Páginas del rango
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                        <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                            <a class="page-link" href="?pagina=<?= $i ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= !empty($filtro_estado) ? '&estado=' . urlencode($filtro_estado) : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php
                    // Última página
                    if ($fin < $total_paginas) {
                        if ($fin < $total_paginas - 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        echo '<li class="page-item"><a class="page-link" href="?pagina=' . $total_paginas . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . (!empty($filtro_estado) ? '&estado=' . urlencode($filtro_estado) : '') . '">' . $total_paginas . '</a></li>';
                    }
                    ?>

                    <!-- Botón Siguiente -->
                    <li class="page-item <?= $pagina_actual >= $total_paginas ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual + 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= !empty($filtro_estado) ? '&estado=' . urlencode($filtro_estado) : '' ?>">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>

                </ul>
            </nav>
        <?php endif; ?>

    </div>
</div>

<!-- ========================================
     JAVASCRIPT
     ======================================== -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Confirmación con SweetAlert2 al recibir compra
    document.querySelectorAll('.confirm-receive-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const url = this.href;

            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Se actualizará el stock y no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, recibir',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d'
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        });
    });
});
</script>

<style>
/* Estilos para la paginación */
.pagination {
    margin-top: 1rem;
}

.pagination .page-link {
    color: #0d6efd;
}

.pagination .page-item.active .page-link {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

/* Mejora visual de la tabla */
.table tbody td small {
    display: block;
    line-height: 1.4;
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>