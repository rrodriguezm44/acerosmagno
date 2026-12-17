<?php

require("../database.php");

// Obtener los datos del formulario
$nro_boleta = isset($_POST['nro_boleta']) ? mysqli_real_escape_string($connection, $_POST['nro_boleta']) : '';
$producto_id = isset($_POST['producto_id']) ? (int)$_POST['producto_id'] : 0;
$codigo_producto = isset($_POST['codpro_add']) ? mysqli_real_escape_string($connection, $_POST['codpro_add']) : '';
$cantidad = isset($_POST['cant_add']) ? mysqli_real_escape_string($connection, $_POST['cant_add']) : '1';
$descuento = isset($_POST['desc_add']) ? mysqli_real_escape_string($connection, $_POST['desc_add']) : '0';

// Validar que se haya proporcionado el número de boleta
if (empty($nro_boleta)) {
    echo json_encode(array('error' => 'Número de boleta es requerido'));
    exit;
}

// Validar que se haya proporcionado el código del producto
if ($producto_id <= 0 && empty($codigo_producto)) {
    echo json_encode(array('error' => 'Producto es requerido'));
    exit;
}

// Validar que la cantidad sea un número válido
if (!is_numeric($cantidad) || $cantidad <= 0) {
    echo json_encode(array('error' => 'Cantidad inválida'));
    exit;
}

// Validar que el descuento sea un número
if (!is_numeric($descuento)) {
    $descuento = 0;
}

// Primero obtener los datos del producto para calcular el precio y total
$query_producto = "SELECT producto_id, codigo_producto, precio_venta, nombre FROM productos WHERE "
                . ($producto_id > 0 ? "producto_id = $producto_id" : "codigo_producto = '$codigo_producto'");
$result_producto = mysqli_query($connection, $query_producto);

if (!$result_producto || mysqli_num_rows($result_producto) == 0) {
    echo json_encode(array('error' => 'Producto no encontrado'));
    exit;
}

$row_producto = mysqli_fetch_assoc($result_producto);
$producto_id = (int)$row_producto['producto_id'];
$codigo_producto = $row_producto['codigo_producto'];
$precio_unitario = $row_producto['precio_venta'];
$nombre_producto = $row_producto['nombre'];

// Calcular el total con descuento
$descuento_decimal = $descuento / 100;
$total_sin_descuento = $precio_unitario * $cantidad;
$total_con_descuento = $total_sin_descuento * (1 - $descuento_decimal);
$precio_final = $precio_unitario * (1 - $descuento_decimal);

// Consultar la categoría del producto
$query_categoria = "SELECT c.nombre as nombre_categoria
                   FROM productos p
                   LEFT JOIN categorias c ON p.categoria_id = c.categoria_id
                   WHERE p.producto_id = $producto_id";
$result_categoria = mysqli_query($connection, $query_categoria);
$row_categoria = $result_categoria ? mysqli_fetch_assoc($result_categoria) : null;
$nombre_categoria = $row_categoria ? $row_categoria['nombre_categoria'] : '';

mysqli_begin_transaction($connection);

// Bloquear la venta antes de comprobar si el producto ya existe.
// Asi dos solicitudes simultaneas no crean dos detalles para la misma venta.
$query_venta = "SELECT venta_id FROM ventas WHERE nro_boleta = '$nro_boleta' LIMIT 1 FOR UPDATE";
$result_venta = mysqli_query($connection, $query_venta);
$venta_row = $result_venta ? mysqli_fetch_assoc($result_venta) : null;
$venta_id = $venta_row ? (int)$venta_row['venta_id'] : 0;

// Si el producto ya esta en el detalle, sumar la cantidad en lugar de crear una fila duplicada.
$query_existente = "SELECT detalle_venta_id, cantidad
                    FROM detalle_ventas
                    WHERE nro_boleta = '$nro_boleta'
                      AND (producto_id = $producto_id OR codigo_producto = '$codigo_producto')
                    LIMIT 1 FOR UPDATE";
$result_existente = mysqli_query($connection, $query_existente);
$detalle_existente = $result_existente ? mysqli_fetch_assoc($result_existente) : null;

if ($detalle_existente) {
    $nueva_cantidad = (float)$detalle_existente['cantidad'] + (float)$cantidad;
    $nuevo_total = $precio_unitario * $nueva_cantidad * (1 - $descuento_decimal);

    $query_insert = "UPDATE detalle_ventas
                     SET cantidad = '$nueva_cantidad',
                         total_producto = '$nuevo_total',
                         descuento_porcentual = '$descuento',
                         precio = '$precio_unitario',
                         producto_id = $producto_id,
                         codigo_producto = '$codigo_producto'
                     WHERE detalle_venta_id = " . (int)$detalle_existente['detalle_venta_id'];
    $mensaje = 'Cantidad del producto actualizada correctamente';
} else {
    $query_insert = "INSERT INTO detalle_ventas (nro_boleta, codigo_producto, producto_id, venta_id, cantidad, total_producto, codProducto, precio, descuento_porcentual)
                     VALUES ('$nro_boleta', '$codigo_producto', $producto_id, $venta_id, '$cantidad', '$total_con_descuento', '$producto_id', '$precio_unitario', '$descuento')";
    $mensaje = 'Producto agregado correctamente';
}

$result_insert = mysqli_query($connection, $query_insert);

if (!$result_insert) {
    mysqli_rollback($connection);
    echo json_encode(array('error' => 'Error al guardar el producto en la venta: ' . mysqli_error($connection)));
    exit;
}

mysqli_commit($connection);

// Consultar todos los detalles de la venta actualizada
$query = "SELECT DISTINCT dv.detalle_venta_id,
                dv.nro_boleta,
                dv.codigo_producto,
                c.nombre as nombre_categoria,
                p.nombre as descripcion_producto,
                dv.cantidad as cantidad,                            
                dv.precio as precio,                            
                dv.descuento_porcentual as descuento_porcentual,                            
                round(dv.total_producto,2) as total_venta 
                FROM detalle_ventas dv 
                left join productos p on p.producto_id = dv.producto_id
                                      or (COALESCE(dv.producto_id, 0) = 0
                                          and p.codigo_producto = dv.codigo_producto)
                left join categorias c on c.categoria_id = p.categoria_id
          where nro_boleta = '$nro_boleta' ORDER BY dv.detalle_venta_id";

$result = mysqli_query($connection, $query);

$html = "";

while ($row1 = mysqli_fetch_assoc($result)) {

  $html .= "<tr>
              <td>" . $row1['detalle_venta_id'] . "</td>
              <td>" . $row1['nro_boleta'] . "</td>
              <td>" . $row1['codigo_producto'] . "</td>
              <td>" . $row1['nombre_categoria'] . "</td>
              <td>" . $row1['descripcion_producto'] . "</td>
              <td><input type='number' min='0.01' step='0.01' class='form-control form-control-sm cantidad-editar' data-id-cantidad='" . $row1['detalle_venta_id'] . "' value='" . $row1['cantidad'] . "'></td>
              <td><input type='number' min='0' step='0.01' class='form-control form-control-sm precio-editar' data-id-precio='" . $row1['detalle_venta_id'] . "' value='" . $row1['precio'] . "'></td>
              <td><input type='number' min='0' max='100' step='0.01' class='form-control form-control-sm descuento-editar' data-id-descuento='" . $row1['detalle_venta_id'] . "' value='" . $row1['descuento_porcentual'] . "'></td>
              <td class='total-editar text-right'>" . $row1['total_venta'] . "</td>
              <td><button class='btnEliminar btn-danger' data-id_codigo='" . $row1['detalle_venta_id'] . "'>Eliminar</button></td>
            </tr>";
}

// Obtener lista de productos para el select
$query_productos = "SELECT producto_id, codigo_producto, nombre, stock, precio_venta FROM productos WHERE estado = 1 ORDER BY nombre";
$result_productos = mysqli_query($connection, $query_productos);

$productos_options = "<option value=''>Seleccione un producto...</option>";
while ($prod = mysqli_fetch_assoc($result_productos)) {
  $productos_options .= "<option value='" . $prod['producto_id'] . "' data-codigo='" . htmlspecialchars($prod['codigo_producto'], ENT_QUOTES) . "' data-precio='" . htmlspecialchars($prod['precio_venta'], ENT_QUOTES) . "'>" . htmlspecialchars($prod['codigo_producto'] . " - " . $prod['nombre'] . " - Stock: " . $prod['stock'], ENT_QUOTES) . "</option>";
}

$html .= "
          <tr>
            <td></td>
            <td>" . $nro_boleta . "</td>
            <td>
              <select id='codigo_producto_add' class='form-control bg-light-green'>
                " . $productos_options . "
              </select>
            </td>
            <td id='nombre_categoria_add'></td>
            <td id='descripcion_producto_add'></td>
            <td><input type='number' id='cantidad_add' min='0.01' step='0.01' value='1' class='form-control form-control-sm bg-light-green'></td>
            <td><input type='number' id='precio_add' min='0' step='0.01' value='0' class='form-control form-control-sm bg-light-green' readonly></td>
            <td><input type='number' id='descuento_add' min='0' max='100' step='0.01' value='0' class='form-control form-control-sm bg-light-green'></td>
            <td id='total_add' class='text-right'>0.00</td>
            <td><button class='btnAgregar btn-success'>Agregar</button></td>
          </tr>";

if ($html === "") {
  $html = "<tr><td colspan='8'>No se encontraron detalles para esta venta</td></tr>";
}

// Calcular el total de la venta actualizada
$query_total = "SELECT SUM(total_producto) as total_venta FROM detalle_ventas WHERE nro_boleta = '$nro_boleta'";
$result_total = mysqli_query($connection, $query_total);
$row_total = mysqli_fetch_assoc($result_total);
$total_venta = number_format($row_total['total_venta'], 2);

// Actualizar el total en la tabla principal de ventas
$update_venta_query = "UPDATE ventas SET total = '$row_total[total_venta]' WHERE nro_boleta = '$nro_boleta'";
$result_update_venta = mysqli_query($connection, $update_venta_query);

if (!$result_update_venta) {
    echo json_encode(array('error' => 'Error al actualizar el total de la venta principal: ' . mysqli_error($connection)));
    exit;
}

// Devolver los resultados como JSON
$response = array(
    'status' => 'success',
    'html' => $html,
    'nro_boleta' => $nro_boleta,
    'total_venta' => $total_venta,
    'mensaje' => $mensaje
);

echo json_encode($response);
?>