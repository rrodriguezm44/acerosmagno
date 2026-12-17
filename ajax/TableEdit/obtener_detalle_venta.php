<?php

//require_once "../../modelos/conexion.php";
require ("../database.php");
/*ventana de edicion*/
$nro_boleta = isset($_POST['nro_boleta'])
  ? mysqli_real_escape_string($connection, $_POST['nro_boleta'])
  : '';

if ($nro_boleta === '') {
  echo '';
  exit;
}

$query = "SELECT DISTINCT dv.detalle_venta_id,
                dv.nro_boleta,
                dv.codigo_producto,
                COALESCE(p.producto_id, dv.producto_id) as producto_id,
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
              <td>" . ($row1['nombre_categoria'] ?: '-') . "</td>
              <td>" . ($row1['descripcion_producto'] ?: '-') . "</td>
              <td><input type='number' min='0.01' step='0.01' class='form-control form-control-sm cantidad-editar'
                         data-id-cantidad='" . $row1['detalle_venta_id'] . "' value='" . htmlspecialchars($row1['cantidad']) . "'></td>
              <td><input type='number' min='0' step='0.01' class='form-control form-control-sm precio-editar'
                         data-id-precio='" . $row1['detalle_venta_id'] . "' value='" . htmlspecialchars($row1['precio']) . "'></td>
              <td><input type='number' min='0' max='100' step='0.01' class='form-control form-control-sm descuento-editar'
                         data-id-descuento='" . $row1['detalle_venta_id'] . "' value='" . htmlspecialchars($row1['descuento_porcentual']) . "'></td>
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

echo $html;