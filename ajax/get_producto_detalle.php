<?php
require("database.php");

if (isset($_POST['producto_id']) || isset($_POST['codigo_producto'])) {
    $producto_id = isset($_POST['producto_id']) ? (int)$_POST['producto_id'] : 0;
    $codigo_producto = isset($_POST['codigo_producto']) ? mysqli_real_escape_string($connection, $_POST['codigo_producto']) : '';
    
    // Consultar los detalles del producto
    $query = "SELECT p.producto_id,
                     p.codigo_producto,
                     p.nombre as descripcion_producto, 
                     c.nombre as nombre_categoria, 
                     p.precio_venta 
              FROM productos p 
              LEFT JOIN categorias c ON p.categoria_id = c.categoria_id 
              WHERE " . ($producto_id > 0
                  ? "p.producto_id = $producto_id"
                  : "p.codigo_producto = '$codigo_producto'");
    
    $result = mysqli_query($connection, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        $response = array(
            'producto_id' => (int)$row['producto_id'],
            'codigo_producto' => $row['codigo_producto'],
            'descripcion_producto' => $row['descripcion_producto'],
            'nombre_categoria' => $row['nombre_categoria'],
            'precio_venta' => $row['precio_venta']
        );
        
        echo json_encode($response);
    } else {
        $response = array(
            'error' => 'Producto no encontrado'
        );
        
        echo json_encode($response);
    }
} else {
    $response = array(
        'error' => 'Código de producto no proporcionado'
    );
    
    echo json_encode($response);
}
?>