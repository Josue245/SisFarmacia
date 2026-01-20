<?php
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Sesión no válida']);
    exit;
}

// Obtener datos JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$carrito = $data['carrito'] ?? [];
$monto_pagado = isset($data['monto_pagado']) ? (float)$data['monto_pagado'] : 0;
$id_cliente = !empty($data['id_cliente']) ? (int)$data['id_cliente'] : null;

// ✅ Método de pago desde el front
$metodo_pago = $data['metodo_pago'] ?? 'efectivo';

// ✅ Lista permitida (así evitamos basura)
$metodos_validos = ['efectivo', 'yape', 'plin', 'tarjeta_credito', 'tarjeta_debito'];
if (!in_array($metodo_pago, $metodos_validos, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Método de pago inválido']);
    exit;
}

if (empty($carrito)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'El carrito está vacío']);
    exit;
}

try {
    $conexion->begin_transaction();

    // 1) Recalcular total real (seguridad)
    $total_venta = 0.0;

    foreach ($carrito as $item) {
        $idProd = (int)($item['id'] ?? 0);
        $cant   = (int)($item['cantidad'] ?? 0);

        if ($idProd <= 0 || $cant <= 0) {
            throw new Exception("Datos inválidos en carrito.");
        }

        $stmt = $conexion->prepare("SELECT precio_venta, stock FROM productos WHERE id_producto = ? AND activo = 1");
        $stmt->bind_param("i", $idProd);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$producto) {
            throw new Exception("Producto ID {$idProd} no encontrado.");
        }

        if ((int)$producto['stock'] < $cant) {
            throw new Exception("Stock insuficiente para el producto ID {$idProd}.");
        }

        $total_venta += ((float)$producto['precio_venta'] * $cant);
    }

    // ✅ Regla de pago:
    // - Efectivo: valida monto_pagado >= total
    // - Yape/Plin/Tarjetas: asumimos pago exacto
    if ($metodo_pago !== 'efectivo') {
        $monto_pagado = $total_venta;
    }

    if ($metodo_pago === 'efectivo' && $monto_pagado < $total_venta) {
        throw new Exception(
            'Monto pagado insuficiente. Total: ' . getMoneda() . number_format($total_venta, 2) .
            ', Pagado: ' . getMoneda() . number_format($monto_pagado, 2)
        );
    }

    $vuelto = max(0, $monto_pagado - $total_venta);

    // 2) Insertar venta (✅ AHORA GUARDA VUELTO)
    $stmt = $conexion->prepare("
        INSERT INTO ventas (
            id_cliente,
            id_usuario,
            fecha_venta,
            total_venta,
            metodo_pago,
            monto_pagado,
            vuelto
        ) VALUES (?, ?, NOW(), ?, ?, ?, ?)
    ");

    // ✅ bind correcto: i i d s d d
    $stmt->bind_param(
        "iidsdd",
        $id_cliente,
        $_SESSION['id_usuario'],
        $total_venta,
        $metodo_pago,
        $monto_pagado,
        $vuelto
    );

    if (!$stmt->execute()) {
        throw new Exception("Error al insertar venta: " . $stmt->error);
    }

    $id_venta = $conexion->insert_id;
    $stmt->close();

    // 3) Insertar detalles y actualizar stock
    $stmt_detalle = $conexion->prepare("
        INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario)
        VALUES (?, ?, ?, ?)
    ");

    $stmt_stock = $conexion->prepare("
        UPDATE productos
        SET stock = stock - ?
        WHERE id_producto = ? AND stock >= ?
    ");

    foreach ($carrito as $item) {
        $idProd = (int)$item['id'];
        $cant   = (int)$item['cantidad'];

        // precio actual
        $stmtP = $conexion->prepare("SELECT precio_venta FROM productos WHERE id_producto = ?");
        $stmtP->bind_param("i", $idProd);
        $stmtP->execute();
        $p = $stmtP->get_result()->fetch_assoc();
        $stmtP->close();

        $precio_unitario = (float)$p['precio_venta'];

        $stmt_detalle->bind_param("iiid", $id_venta, $idProd, $cant, $precio_unitario);
        if (!$stmt_detalle->execute()) {
            throw new Exception("Error al insertar detalle: " . $stmt_detalle->error);
        }

        $stmt_stock->bind_param("iii", $cant, $idProd, $cant);
        if (!$stmt_stock->execute() || $stmt_stock->affected_rows === 0) {
            throw new Exception("Error al actualizar stock del producto ID {$idProd}");
        }
    }

    $stmt_detalle->close();
    $stmt_stock->close();

    $conexion->commit();

    echo json_encode([
        'success' => true,
        'id_venta' => $id_venta,
        'total' => $total_venta,
        'monto_pagado' => $monto_pagado,
        'vuelto' => $vuelto,
        'metodo_pago' => $metodo_pago
    ]);

} catch (Exception $e) {
    $conexion->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
