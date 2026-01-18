<?php
require_once __DIR__ . '/../../config/database.php';

// Evitar el aviso de sesión si ya está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header('Location: /mi_sistema/modules/auth/login.php');
    exit;
}

// 1. CAPTURAR DATOS DEL FORMULARIO
$id_producto = !empty($_POST['id_producto']) ? intval($_POST['id_producto']) : null;
$nombre = trim($_POST['nombre']);
$descripcion = trim($_POST['descripcion'] ?? '');
$laboratorio = trim($_POST['laboratorio'] ?? '');
$principio_activo = trim($_POST['principio_activo'] ?? '');
$lote = trim($_POST['lote'] ?? '');
$fecha_vencimiento = !empty($_POST['fecha_vencimiento']) ? $_POST['fecha_vencimiento'] : null;

// Estos nombres vienen del Array que me pasaste antes
$blister = !empty($_POST['unidad_blister']) ? intval($_POST['unidad_blister']) : 0;
$caja = !empty($_POST['unidad_caja']) ? intval($_POST['unidad_caja']) : 0;

$id_presentacion = !empty($_POST['id_presentacion']) ? intval($_POST['id_presentacion']) : null;
$id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;

$precio_compra = !empty($_POST['precio_compra']) ? floatval($_POST['precio_compra']) : 0;
$utilidad = !empty($_POST['utilidad']) ? floatval($_POST['utilidad']) : 0;
$precio_venta = !empty($_POST['precio_venta']) ? floatval($_POST['precio_venta']) : 0;

$stock = !empty($_POST['stock']) ? intval($_POST['stock']) : 0;
$stock_minimo = !empty($_POST['stock_minimo']) ? intval($_POST['stock_minimo']) : 0;
$stock_maximo = !empty($_POST['stock_maximo']) ? intval($_POST['stock_maximo']) : 0;

try {
    if ($id_producto) {
        // ACTUALIZAR (Quitamos precio_blister y precio_caja porque no existen en tu tabla)
        $sql = "UPDATE productos SET 
                nombre=?, descripcion=?, laboratorio=?, principio_activo=?, lote=?, 
                fecha_vencimiento=?, blister=?, caja=?, id_presentacion=?, id_proveedor=?, 
                precio_compra=?, utilidad=?, precio_venta=?, stock=?, stock_minimo=?, stock_maximo=? 
                WHERE id_producto=?";
        
        $stmt = $conexion->prepare($sql);
        // Tipos: 6 strings, 4 enteros, 3 decimales, 3 enteros, 1 entero ID = 17 parámetros
        $stmt->bind_param("ssssssiiiidddiiii", 
            $nombre, $descripcion, $laboratorio, $principio_activo, $lote, 
            $fecha_vencimiento, $blister, $caja, $id_presentacion, $id_proveedor, 
            $precio_compra, $utilidad, $precio_venta, $stock, $stock_minimo, $stock_maximo, $id_producto
        );
    } else {
        // INSERTAR NUEVO
        $sql = "INSERT INTO productos (
                nombre, descripcion, laboratorio, principio_activo, lote, 
                fecha_vencimiento, blister, caja, id_presentacion, id_proveedor, 
                precio_compra, utilidad, precio_venta, stock, stock_minimo, stock_maximo, activo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ssssssiiiidddiii", 
            $nombre, $descripcion, $laboratorio, $principio_activo, $lote, 
            $fecha_vencimiento, $blister, $caja, $id_presentacion, $id_proveedor, 
            $precio_compra, $utilidad, $precio_venta, $stock, $stock_minimo, $stock_maximo
        );
    }

    if ($stmt->execute()) {
        $_SESSION['mensaje'] = "¡Producto guardado exitosamente!";
        $_SESSION['mensaje_tipo'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al guardar: " . $stmt->error;
        $_SESSION['mensaje_tipo'] = "danger";
    }

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error crítico: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = "danger";
}

header('Location: index.php');
exit;