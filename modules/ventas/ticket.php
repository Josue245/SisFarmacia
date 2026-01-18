<?php
require_once __DIR__ . '/../../config/database.php';

$id_venta = (int)($_GET['id_venta'] ?? 0);

if (!$id_venta) {
    echo "ID de venta no válido";
    exit;
}

/* ===== VENTA ===== */
$stmt = $conexion->prepare("
    SELECT 
        v.*,
        c.nombre_cliente,
        u.nombre_completo AS cajero
    FROM ventas v
    LEFT JOIN clientes c ON v.id_cliente = c.id_cliente
    JOIN usuarios u ON v.id_usuario = u.id_usuario
    WHERE v.id_venta = ?
");
$stmt->bind_param("i", $id_venta);
$stmt->execute();
$venta = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$venta) {
    echo "Venta no encontrada";
    exit;
}

/* ===== DETALLE ===== */
$stmt = $conexion->prepare("
    SELECT d.*, p.nombre
    FROM detalle_ventas d
    JOIN productos p ON d.id_producto = p.id_producto
    WHERE d.id_venta = ?
");
$stmt->bind_param("i", $id_venta);
$stmt->execute();
$detalles = $stmt->get_result();
$stmt->close();

/* ===== CALCULOS ===== */
$total = (float)$venta['total_venta'];
$monto_pagado = isset($venta['monto_pagado']) ? (float)$venta['monto_pagado'] : $total;
$vuelto = isset($venta['vuelto']) ? (float)$venta['vuelto'] : 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ticket #<?= $id_venta ?></title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Courier New', monospace;
        padding: 20px;
        background: #f5f5f5;
    }
    
    .ticket {
        width: 300px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    
    .ticket h3 {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px dashed #333;
        padding-bottom: 10px;
    }
    
    .info {
        margin-bottom: 5px;
        font-size: 12px;
    }
    
    .info strong {
        display: inline-block;
        width: 80px;
    }
    
    hr {
        border: none;
        border-top: 1px dashed #333;
        margin: 15px 0;
    }
    
    .item {
        margin-bottom: 8px;
        font-size: 12px;
    }
    
    .totales {
        margin-top: 15px;
        font-size: 14px;
    }
    
    .totales div {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    
    .totales .total {
        font-size: 16px;
        font-weight: bold;
        border-top: 2px solid #333;
        padding-top: 8px;
        margin-top: 8px;
    }
    
    .vuelto {
        font-size: 18px;
        font-weight: bold;
        color: #28a745;
    }
    
    .footer {
        text-align: center;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 2px dashed #333;
        font-size: 11px;
    }
    
    .no-print {
        text-align: center;
        margin-top: 20px;
    }
    
    @media print {
        body {
            padding: 0;
            background: white;
        }
        
        .ticket {
            box-shadow: none;
            width: 100%;
        }
        
        .no-print {
            display: none;
        }
    }
</style>
</head>
<body>

<div class="ticket">
    <h3>TICKET DE VENTA</h3>
    
    <div class="info">
        <strong>N° Venta:</strong> #<?= str_pad($id_venta, 6, '0', STR_PAD_LEFT) ?>
    </div>
    
    <div class="info">
        <strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($venta['fecha_venta'])) ?>
    </div>
    
    <div class="info">
        <strong>Cajero:</strong> <?= htmlspecialchars($venta['cajero']) ?>
    </div>
    
    <?php if ($venta['nombre_cliente']): ?>
        <div class="info">
            <strong>Cliente:</strong> <?= htmlspecialchars($venta['nombre_cliente']) ?>
        </div>
    <?php endif; ?>
    
    <hr>
    
    <div style="font-weight: bold; margin-bottom: 10px; font-size: 12px;">
        PRODUCTOS
    </div>
    
    <?php while ($d = $detalles->fetch_assoc()): ?>
        <?php $subtotal = $d['cantidad'] * $d['precio_unitario']; ?>
        <div class="item">
            <div style="display: flex; justify-content: space-between;">
                <span><?= $d['cantidad'] ?> x <?= htmlspecialchars($d['nombre']) ?></span>
                <span>S/<?= number_format($subtotal, 2) ?></span>
            </div>
            <div style="padding-left: 20px; color: #666; font-size: 11px;">
                @ S/<?= number_format($d['precio_unitario'], 2) ?> c/u
            </div>
        </div>
    <?php endwhile; ?>
    
    <hr>
    
    <div class="totales">
        <div class="total">
            <span>TOTAL:</span>
            <span>S/<?= number_format($total, 2) ?></span>
        </div>
        
        <div>
            <span>Efectivo:</span>
            <span>S/<?= number_format($monto_pagado, 2) ?></span>
        </div>
        
        <div class="vuelto">
            <span>VUELTO:</span>
            <span>S/<?= number_format($vuelto, 2) ?></span>
        </div>
    </div>
    
    <div class="footer">
        <p>¡Gracias por su compra!</p>
        <p style="margin-top: 5px;">Sistema de Ventas</p>
    </div>
</div>

<div class="no-print">
    <button onclick="window.print()" class="btn btn-primary">
        🖨️ Imprimir Ticket
    </button>
    <button onclick="window.location.href='index.php'" class="btn btn-secondary">
        ← Volver al Punto de Venta
    </button>
</div>

<style>
    .btn {
        display: inline-block;
        padding: 10px 20px;
        margin: 5px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        color: white;
    }
    
    .btn-primary {
        background: #007bff;
    }
    
    .btn-primary:hover {
        background: #0056b3;
    }
    
    .btn-secondary {
        background: #6c757d;
    }
    
    .btn-secondary:hover {
        background: #545b62;
    }
</style>

<script>
// Auto-imprimir al cargar (opcional)
// window.onload = function() { window.print(); };
</script>

</body>
</html>