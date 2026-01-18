<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('caja_gestionar')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$id_usuario_actual = $_SESSION['id_usuario'];

/* ===== VERIFICAR TURNO ABIERTO ===== */
$stmt = $conexion->prepare("
    SELECT *
    FROM turnos_caja
    WHERE id_usuario = ?
    AND estado = 'abierto'
");
$stmt->bind_param("i", $id_usuario_actual);
$stmt->execute();
$turno_abierto = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<div class="container-fluid">
    <h1 class="mt-4"><i class="fas fa-cash-register"></i> Arqueo de Caja</h1>

    <!-- MENSAJES -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-<?= $_SESSION['mensaje_tipo']; ?> alert-dismissible fade show">
            <?= $_SESSION['mensaje']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
    <?php endif; ?>

    <!-- ================= SIN TURNO ================= -->
    <?php if (!$turno_abierto): ?>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-primary text-white">
                <h4><i class="fas fa-play-circle"></i> Iniciar Turno de Caja</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Para comenzar a vender, ingresa el dinero con el que inicia la caja.
                </p>

                <form action="abrir_caja.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">
                            💰 Dinero inicial en caja
                        </label>
                        <small class="text-muted d-block mb-1">
                            Fondo base para dar vuelto a los clientes.
                        </small>

                        <div class="input-group">
                            <span class="input-group-text"><?= getMoneda(); ?></span>
                            <input type="number"
                                   name="monto_inicial"
                                   step="0.01"
                                   min="0"
                                   class="form-control"
                                   required>
                        </div>
                    </div>

                    <button class="btn btn-success">
                        <i class="fas fa-unlock"></i> Abrir Caja
                    </button>
                </form>
            </div>
        </div>

    <!-- ================= TURNO ABIERTO ================= -->
    <?php else: ?>

        <div class="row mt-4">

            <!-- INFO TURNO -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h4><i class="fas fa-user-check"></i> Turno Activo</h4>
                    </div>
                    <div class="card-body">
                        <p><strong>Cajero:</strong> <?= htmlspecialchars($_SESSION['nombre_usuario']); ?></p>
                        <p><strong>Fecha de apertura:</strong>
                            <?= date('d/m/Y H:i:s', strtotime($turno_abierto['fecha_apertura'])); ?>
                        </p>
                        <p><strong>Dinero inicial:</strong>
                            <?= getMoneda() . number_format($turno_abierto['monto_inicial'], 2); ?>
                        </p>

                        <hr>

                        <h5 class="text-danger"><i class="fas fa-lock"></i> Cerrar Turno</h5>

                        <form action="cerrar_caja.php" method="POST">
                            <input type="hidden" name="id_turno" value="<?= $turno_abierto['id_turno']; ?>">

                            <div class="mb-3">
                                <label class="form-label">
                                    💰 ¿Cuánto dinero físico hay en la caja ahora?
                                </label>
                                <small class="text-muted d-block mb-1">
                                    Cuenta billetes y monedas antes de ingresar el monto.
                                </small>

                                <div class="input-group">
                                    <span class="input-group-text"><?= getMoneda(); ?></span>
                                    <input type="number"
                                           name="monto_final_real"
                                           step="0.01"
                                           min="0"
                                           class="form-control"
                                           required>
                                </div>
                            </div>

                            <button class="btn btn-danger w-100">
                                <i class="fas fa-stop-circle"></i>
                                Cerrar Caja y Realizar Arqueo
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MOVIMIENTOS -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h4><i class="fas fa-exchange-alt"></i> Movimientos de Caja</h4>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">
                            Registra ingresos o egresos que no sean ventas.
                        </p>

                        <form action="registrar_movimiento.php" method="POST">
                            <input type="hidden" name="id_turno" value="<?= $turno_abierto['id_turno']; ?>">

                            <div class="mb-3">
                                <label class="form-label">Tipo de movimiento</label>
                                <select name="tipo_movimiento" class="form-select" required>
                                    <option value="ingreso">Ingreso (aporte, cambio)</option>
                                    <option value="egreso">Egreso (gasto, delivery)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Monto</label>
                                <div class="input-group">
                                    <span class="input-group-text"><?= getMoneda(); ?></span>
                                    <input type="number"
                                           name="monto"
                                           step="0.01"
                                           min="0"
                                           class="form-control"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Descripción</label>
                                <input type="text"
                                       name="descripcion"
                                       class="form-control"
                                       required>
                            </div>

                            <button class="btn btn-info text-white w-100">
                                <i class="fas fa-save"></i> Registrar Movimiento
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
