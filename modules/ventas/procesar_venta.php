<?php
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

// Log para debug
error_log("=== PROCESAR VENTA ===");

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Sesión no válida']);
    exit;
}

// Obtener datos JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

error_log("Datos recibidos: " . $input);

// Validar datos
$carrito = $data['carrito'] ?? [];
$monto_pagado = isset($data['monto_pagado']) ? (float)$data['monto_pagado'] : 0;
$id_cliente = !empty($data['id_cliente']) ? (int)$data['id_cliente'] : null;
$metodo_pago = $data['metodo_pago'] ?? 'efectivo';

if (empty($carrito)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'El carrito está vacío']);
    exit;
}

error_log("Monto pagado recibido: $monto_pagado");

try {
    $conexion->begin_transaction();
    
    // 1. RECALCULAR TOTAL REAL (seguridad)
    $total_venta = 0;
    
    foreach ($carrito as $item) {
        $stmt = $conexion->prepare("SELECT precio_venta, stock FROM productos WHERE id_producto = ? AND activo = 1");
        $stmt->bind_param("i", $item['id']);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$producto) {
            throw new Exception("Producto ID {$item['id']} no encontrado");
        }
        
        if ($producto['stock'] < $item['cantidad']) {
            throw new Exception("Stock insuficiente para el producto");
        }
        
        $total_venta += $producto['precio_venta'] * $item['cantidad'];
    }
    
    error_log("Total calculado: $total_venta");
    
    // 2. VALIDAR MONTO PAGADO
    if ($monto_pagado < $total_venta) {
        throw new Exception('Monto pagado insuficiente. Total: S/' . number_format($total_venta, 2) . ', Pagado: S/' . number_format($monto_pagado, 2));
    }
    
    $vuelto = $monto_pagado - $total_venta;
    error_log("Vuelto calculado: $vuelto");
    
    // 3. INSERTAR VENTA (con monto_pagado y vuelto)
    $stmt = $conexion->prepare("
        INSERT INTO ventas (
            id_cliente, 
            id_usuario, 
            total_venta, 
            metodo_pago,
            monto_pagado,
            vuelto,
            fecha_venta
        ) VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "iissdd",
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
    
    error_log("Venta creada con ID: $id_venta");
    
    // 4. INSERTAR DETALLES Y ACTUALIZAR STOCK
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
        // Obtener precio actual
        $stmt = $conexion->prepare("SELECT precio_venta FROM productos WHERE id_producto = ?");
        $stmt->bind_param("i", $item['id']);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $precio_unitario = $producto['precio_venta'];
        
        // Insertar detalle
        $stmt_detalle->bind_param(
            "iiid",
            $id_venta,
            $item['id'],
            $item['cantidad'],
            $precio_unitario
        );
        
        if (!$stmt_detalle->execute()) {
            throw new Exception("Error al insertar detalle: " . $stmt_detalle->error);
        }
        
        // Actualizar stock
        $stmt_stock->bind_param(
            "iii",
            $item['cantidad'],
            $item['id'],
            $item['cantidad']
        );
        
        if (!$stmt_stock->execute() || $stmt_stock->affected_rows === 0) {
            throw new Exception("Error al actualizar stock del producto ID {$item['id']}");
        }
    }
    
    $stmt_detalle->close();
    $stmt_stock->close();
    
    // Confirmar transacción
    $conexion->commit();
    
    error_log("Venta procesada exitosamente");
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'id_venta' => $id_venta,
        'total' => $total_venta,
        'monto_pagado' => $monto_pagado,
        'vuelto' => $vuelto
    ]);
    
} catch (Exception $e) {
    $conexion->rollback();
    error_log("ERROR en venta: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conexion->close();
?>