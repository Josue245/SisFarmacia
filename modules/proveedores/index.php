<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario'])) { 
    redirigir('/mi_sistema/modules/auth/login.php'); 
}

if (!tienePermiso('proveedores_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// ========================================
// PARÁMETROS DE PAGINACIÓN Y BÚSQUEDA
// ========================================
$ver_inactivos = isset($_GET['ver']) && $_GET['ver'] == 'inactivos';
$filtro_activo = $ver_inactivos ? 0 : 1;

// Búsqueda
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Paginación
$registros_por_pagina = 20;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// ========================================
// CONTAR TOTAL DE REGISTROS
// ========================================
$sql_count = "SELECT COUNT(*) as total FROM proveedores WHERE activo = ?";
$params_count = [$filtro_activo];
$types_count = "i";

if (!empty($busqueda)) {
    $sql_count .= " AND (nombre_proveedor LIKE ? OR ruc LIKE ? OR email LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params_count = array_merge($params_count, [$busqueda_param, $busqueda_param, $busqueda_param]);
    $types_count .= "sss";
}

$stmt_count = $conexion->prepare($sql_count);
$stmt_count->bind_param($types_count, ...$params_count);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// ========================================
// CONSULTA CON PAGINACIÓN
// ========================================
$sql = "SELECT * FROM proveedores WHERE activo = ?";
$params = [$filtro_activo];
$types = "i";

if (!empty($busqueda)) {
    $sql .= " AND (nombre_proveedor LIKE ? OR ruc LIKE ? OR email LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params = array_merge($params, [$busqueda_param, $busqueda_param, $busqueda_param]);
    $types .= "sss";
}

$sql .= " ORDER BY nombre_proveedor ASC LIMIT ? OFFSET ?";
$params = array_merge($params, [$registros_por_pagina, $offset]);
$types .= "ii";

$stmt = $conexion->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado === false) {
    die("Error en la consulta de proveedores: " . $stmt->error);
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="m-0">
            <i class="fas fa-truck-loading"></i> Gestión de Proveedores
        </h2>
        <div>
            <?php if ($ver_inactivos): ?>
                <a href="index.php" class="btn btn-info btn-sm">Ver Activos</a>
            <?php else: ?>
                <a href="index.php?ver=inactivos" class="btn btn-secondary btn-sm">Ver Inactivos</a>
            <?php endif; ?>
            
            <?php if (tienePermiso('proveedores_crear_editar')): ?>
                <button type="button" 
                        class="btn btn-primary btn-sm" 
                        data-bs-toggle="modal" 
                        data-bs-target="#proveedorModal"
                        id="btnNuevo">
                    <i class="fas fa-plus"></i> Agregar Proveedor
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        
        <!-- ========================================
             BUSCADOR
             ======================================== -->
        <div class="row mb-3">
            <div class="col-md-6">
                <form method="GET" action="index.php" class="d-flex gap-2">
                    <?php if ($ver_inactivos): ?>
                        <input type="hidden" name="ver" value="inactivos">
                    <?php endif; ?>
                    
                    <input type="text" 
                           name="buscar" 
                           class="form-control form-control-sm" 
                           placeholder="Buscar por nombre, RUC o email..."
                           value="<?= htmlspecialchars($busqueda) ?>">
                    
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    
                    <?php if (!empty($busqueda)): ?>
                        <a href="index.php<?= $ver_inactivos ? '?ver=inactivos' : '' ?>" 
                           class="btn btn-secondary btn-sm">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-6 text-end">
                <small class="text-muted">
                    Mostrando <?= min($offset + 1, $total_registros) ?> - <?= min($offset + $registros_por_pagina, $total_registros) ?> 
                    de <?= $total_registros ?> proveedores
                </small>
            </div>
        </div>

        <!-- ========================================
             TABLA
             ======================================== -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>RUC</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado->num_rows > 0): ?>
                        <?php while($proveedor = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($proveedor['nombre_proveedor']) ?></td>
                            <td><?= htmlspecialchars($proveedor['ruc']) ?></td>
                            <td><?= htmlspecialchars($proveedor['telefono']) ?></td>
                            <td><?= htmlspecialchars($proveedor['email']) ?></td>
                            <td>
                                <?php if ($proveedor['activo']): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (tienePermiso('proveedores_crear_editar')): ?>
                                    <button type="button" 
                                            class="btn btn-sm btn-warning edit-proveedor-btn" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#proveedorModal"
                                            data-id="<?= $proveedor['id_proveedor'] ?>"
                                            data-nombre="<?= htmlspecialchars($proveedor['nombre_proveedor']) ?>"
                                            data-ruc="<?= htmlspecialchars($proveedor['ruc']) ?>"
                                            data-telefono="<?= htmlspecialchars($proveedor['telefono']) ?>"
                                            data-email="<?= htmlspecialchars($proveedor['email']) ?>"
                                            data-direccion="<?= htmlspecialchars($proveedor['direccion']) ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (tienePermiso('proveedores_cambiar_estado')): ?>
                                    <?php if ($proveedor['activo']): ?>
                                        <a href="cambiar_estado.php?id=<?= $proveedor['id_proveedor'] ?>&estado=0" 
                                           class="btn btn-sm btn-danger" 
                                           title="Desactivar"
                                           onclick="return confirm('¿Desactivar este proveedor?')">
                                            <i class="fas fa-ban"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="cambiar_estado.php?id=<?= $proveedor['id_proveedor'] ?>&estado=1" 
                                           class="btn btn-sm btn-success" 
                                           title="Activar"
                                           onclick="return confirm('¿Activar este proveedor?')">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <?php if (!empty($busqueda)): ?>
                                    <i class="fas fa-search fa-2x mb-2"></i><br>
                                    No se encontraron proveedores con "<strong><?= htmlspecialchars($busqueda) ?></strong>"
                                <?php else: ?>
                                    <i class="fas fa-truck-loading fa-2x mb-2"></i><br>
                                    No hay proveedores <?= $ver_inactivos ? 'inactivos' : 'activos' ?>.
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
            <nav aria-label="Paginación de proveedores">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    
                    <!-- Botón Anterior -->
                    <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual - 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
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
                        echo '<li class="page-item"><a class="page-link" href="?pagina=1' . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . ($ver_inactivos ? '&ver=inactivos' : '') . '">1</a></li>';
                        if ($inicio > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }

                    // Páginas del rango
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                        <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                            <a class="page-link" href="?pagina=<?= $i ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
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
                        echo '<li class="page-item"><a class="page-link" href="?pagina=' . $total_paginas . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . ($ver_inactivos ? '&ver=inactivos' : '') . '">' . $total_paginas . '</a></li>';
                    }
                    ?>

                    <!-- Botón Siguiente -->
                    <li class="page-item <?= $pagina_actual >= $total_paginas ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual + 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>

                </ul>
            </nav>
        <?php endif; ?>

    </div>
</div>

<!-- ========================================
     MODAL
     ======================================== -->
<div class="modal fade" id="proveedorModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="proveedorModalLabel">Agregar Nuevo Proveedor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form action="guardar.php" method="POST" id="formProveedor">
            <input type="hidden" name="id_proveedor" id="id_proveedor">
            
            <div class="mb-3">
                <label for="nombre_proveedor" class="form-label">Nombre del Proveedor *</label>
                <input type="text" 
                       class="form-control" 
                       name="nombre_proveedor" 
                       id="nombre_proveedor" 
                       required>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="ruc" class="form-label">RUC / Documento</label>
                    <input type="text" 
                           class="form-control" 
                           name="ruc" 
                           id="ruc">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <input type="text" 
                           class="form-control" 
                           name="telefono" 
                           id="telefono">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" 
                       class="form-control" 
                       name="email" 
                       id="email">
            </div>
            
            <div class="mb-3">
                <label for="direccion" class="form-label">Dirección</label>
                <textarea class="form-control" 
                          name="direccion" 
                          id="direccion" 
                          rows="2"></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Cerrar
                </button>
                <button type="submit" class="btn btn-primary">
                    Guardar Cambios
                </button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ========================================
     JAVASCRIPT
     ======================================== -->
<script>
document.addEventListener('DOMContentLoaded', () => {

    const modal = document.getElementById('proveedorModal');
    const modalLabel = document.getElementById('proveedorModalLabel');
    const form = document.getElementById('formProveedor');

    // BOTÓN NUEVO
    document.getElementById('btnNuevo')?.addEventListener('click', () => {
        modalLabel.textContent = 'Agregar Nuevo Proveedor';
        form.reset();
        document.getElementById('id_proveedor').value = '';
    });

    // BOTONES EDITAR
    document.querySelectorAll('.edit-proveedor-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            modalLabel.textContent = 'Editar Proveedor';
            
            document.getElementById('id_proveedor').value = btn.dataset.id || '';
            document.getElementById('nombre_proveedor').value = btn.dataset.nombre || '';
            document.getElementById('ruc').value = btn.dataset.ruc || '';
            document.getElementById('telefono').value = btn.dataset.telefono || '';
            document.getElementById('email').value = btn.dataset.email || '';
            document.getElementById('direccion').value = btn.dataset.direccion || '';
        });
    });

    // LIMPIAR AL CERRAR MODAL
    modal.addEventListener('hidden.bs.modal', () => {
        modalLabel.textContent = 'Agregar Nuevo Proveedor';
        form.reset();
        document.getElementById('id_proveedor').value = '';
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
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>