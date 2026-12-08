<?php

require_once "conexion.php";

class ProformasModelo
{

  public $resultado;

  static public function mdlObtenerNroProforma()
  {

    $stmt = Conexion::conectar()->prepare("call prc_ObtenerNroProforma()");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_OBJ);
  }

  static public function mdlRegistrarProforma($nombreCliente, $vendedorId, $observaciones, $nroBoleta, $fechaRegistro, $productos)
  {
    $dbh = Conexion::conectar();
    if (!($dbh instanceof PDO)) {
      throw new RuntimeException("No se pudo conectar con la base de datos.");
    }

    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->beginTransaction();

    try {
      $stmtNumero = $dbh->query(
        "SELECT nro_boleta_pro
         FROM master_proformas
         ORDER BY nro_boleta_pro DESC, id DESC
         LIMIT 1
         FOR UPDATE"
      );
      $ultimoNumero = $stmtNumero->fetchColumn();
      $siguienteNumero = sprintf('%08d', ($ultimoNumero === false ? 0 : (int)$ultimoNumero) + 1);

      if (strlen($siguienteNumero) !== 8) {
        throw new DomainException("Se alcanzó el límite de numeración de proformas.");
      }

      if ($nroBoleta !== $siguienteNumero) {
        throw new DomainException("El número de proforma cambió. Se actualizó al siguiente número disponible.");
      }

      $productosPorCodigo = [];
      foreach ($productos as $producto) {
        $productosPorCodigo[$producto['codigo_producto']] = $producto;
      }

      $codigos = array_keys($productosPorCodigo);
      sort($codigos, SORT_STRING);
      $stmtProducto = $dbh->prepare(
        "SELECT producto_id, stock, precio_venta
         FROM productos
         WHERE codigo_producto = :codigo_producto AND stock > 0
         FOR UPDATE"
      );
      $productosDb = [];

      foreach ($codigos as $codigo) {
        $stmtProducto->execute([':codigo_producto' => $codigo]);
        $productoDb = $stmtProducto->fetch(PDO::FETCH_ASSOC);

        if (!$productoDb) {
          throw new DomainException("El producto {$codigo} ya no tiene stock disponible.");
        }

        $productoSolicitado = $productosPorCodigo[$codigo];

        if ($productoSolicitado === null || (int)$productoDb['stock'] < $productoSolicitado['cantidad']) {
          throw new DomainException("El stock disponible del producto {$codigo} es insuficiente.");
        }

        $productosDb[$codigo] = $productoDb;
      }

      $stmtProforma = $dbh->prepare(
        "INSERT INTO proformas
          (nombre_cliente, vendedor_id, observaciones, nro_boleta_pro, fecha_registro, estado)
         VALUES
          (:nombre_cliente, :vendedor_id, :observaciones, :nro_boleta_pro, :fecha_registro, 1)"
      );
      $stmtProforma->execute([
        ':nombre_cliente' => $nombreCliente,
        ':vendedor_id' => $vendedorId,
        ':observaciones' => $observaciones,
        ':nro_boleta_pro' => $nroBoleta,
        ':fecha_registro' => $fechaRegistro
      ]);
      $proformaId = (int)$dbh->lastInsertId();

      $stmtUltimoDetalle = $dbh->query(
        "SELECT COALESCE(MAX(detalle_proforma_id), 0)
         FROM detalle_proforma"
      );
      $detalleId = (int)$stmtUltimoDetalle->fetchColumn();
      $totalProforma = 0;
      $stmtDetalle = $dbh->prepare(
        "INSERT INTO detalle_proforma
          (detalle_proforma_id, proforma_id, producto_id, nro_boleta_pro, codigo_producto, cantidad, precio, total_producto)
         VALUES
          (:detalle_proforma_id, :proforma_id, :producto_id, :nro_boleta_pro, :codigo_producto, :cantidad, :precio, :total_producto)"
      );

      foreach ($productos as $producto) {
        $productoDb = $productosDb[$producto['codigo_producto']];
        $precio = (float)$productoDb['precio_venta'];
        if ($precio < 0) {
          throw new DomainException("El precio del producto {$producto['codigo_producto']} no es válido.");
        }

        $totalProducto = round($precio * $producto['cantidad'], 2);
        $totalProforma += $totalProducto;
        $detalleId++;

        $stmtDetalle->execute([
          ':detalle_proforma_id' => $detalleId,
          ':proforma_id' => $proformaId,
          ':producto_id' => (int)$productoDb['producto_id'],
          ':nro_boleta_pro' => $nroBoleta,
          ':codigo_producto' => $producto['codigo_producto'],
          ':cantidad' => $producto['cantidad'],
          ':precio' => number_format($precio, 2, '.', ''),
          ':total_producto' => number_format($totalProducto, 2, '.', '')
        ]);
      }

      $stmtMaster = $dbh->prepare(
        "INSERT INTO master_proformas
          (proforma_id, id_usuario, nro_boleta_pro, total_proforma, gestion_proforma)
         VALUES
          (:proforma_id, :id_usuario, :nro_boleta_pro, :total_proforma, :gestion_proforma)"
      );
      $stmtMaster->execute([
        ':proforma_id' => $proformaId,
        ':id_usuario' => $vendedorId,
        ':nro_boleta_pro' => $nroBoleta,
        ':total_proforma' => number_format($totalProforma, 2, '.', ''),
        ':gestion_proforma' => substr($fechaRegistro, 0, 4)
      ]);

      $dbh->commit();

      return [
        'proforma_id' => $proformaId,
        'nro_boleta_pro' => $nroBoleta,
        'total_proforma' => number_format($totalProforma, 2, '.', '')
      ];
    } catch (Throwable $exception) {
      if ($dbh->inTransaction()) {
        $dbh->rollBack();
      }

      throw $exception;
    }
  }

  // static public function mdlRegistrarVenta($datos, $nro_boleta, $total_venta, $descripcion_venta, $id_cliente, $vendedor, $obs_venta, $fechaEntrega, $tipoPago, $docVenta, $usuarioID)
  // {

  //   date_default_timezone_set("America/La_Paz");
  //   $fechaIng = date("Y-m-d", strtotime($fechaEntrega));
  //   $fechaPre = date("Y-m-d");

  //   // GUARDAR REFERENCIA A LA CONEXIÓN PDO
  //   $dbh = Conexion::conectar();

  //   $stmt = $dbh->prepare("INSERT INTO ventas(nro_boleta,
  //                                             descripcion,
  //                                             total,
  //                                             cliente_id,
  //                                             observa_venta,
  //                                             fecha_entrega,
  //                                             vendedorID,
  //                                             tipoPago,
  //                                             docuVenta, usuarioID, fecha_e)         
  //                         VALUES(:nro_boleta,
  //                               :descripcion,
  //                               :total_venta,
  //                               :id_cliente,
  //                               :obs_venta,
  //                               :fechaEntrega,
  //                               :codVendedor,
  //                               :tipoPago,
  //                               :docVenta,
  //                               :usuarioID,
  //                               :fecha_e)");


  //   $stmt->bindParam(":nro_boleta", $nro_boleta, PDO::PARAM_STR);
  //   $stmt->bindParam(":descripcion", $descripcion_venta, PDO::PARAM_STR);
  //   $stmt->bindParam(":total_venta", $total_venta, PDO::PARAM_STR);
  //   $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
  //   $stmt->bindParam(":obs_venta", $obs_venta, PDO::PARAM_STR);
  //   $stmt->bindParam(":fechaEntrega", $fechaIng, PDO::PARAM_STR);
  //   $stmt->bindParam(":codVendedor", $vendedor, PDO::PARAM_INT);
  //   $stmt->bindParam(":tipoPago", $tipoPago, PDO::PARAM_INT);
  //   $stmt->bindParam(":docVenta", $docVenta, PDO::PARAM_INT);
  //   $stmt->bindParam(":usuarioID", $usuarioID, PDO::PARAM_INT);
  //   $stmt->bindParam(":fecha_e", $fechaPre, PDO::PARAM_STR);


  //   if ($stmt->execute()) {

  //     // OBTENER EL ID DEL PDO (no del statement)
  //     $id_venta_inserted = $dbh->lastInsertId();

  //     $stmt = null;

  //     $stmt = $dbh->prepare("UPDATE empresa SET nro_correlativo_venta = LPAD(nro_correlativo_venta + 1,8,'0')");

  //     if ($stmt->execute()) {

  //       $listaProductos = [];

  //       for ($i = 0; $i < count($datos); ++$i) {

  //         $listaProductos = explode(",", $datos[$i]);

  //         $stmt = $dbh->prepare("INSERT INTO detalle_ventas(nro_boleta,
  //                                                           codigo_producto, 
  //                                                           cantidad, 
  //                                                           total_producto, 
  //                                                           codProducto, 
  //                                                           precio, 
  //                                                           descuento_porcentual, 
  //                                                           venta_id) 
  //                                 VALUES(:nro_boleta,
  //                                         :codigo_producto,
  //                                         :cantidad,
  //                                         :total_venta,
  //                                         :cod_producto,
  //                                         :precio,
  //                                         :descuento,
  //                                         :id_venta)");

  //         $stmt->bindParam(":nro_boleta", $nro_boleta, PDO::PARAM_STR);
  //         $stmt->bindParam(":codigo_producto", $listaProductos[0], PDO::PARAM_STR);
  //         $stmt->bindParam(":cantidad", $listaProductos[1], PDO::PARAM_STR);
  //         $stmt->bindParam(":total_venta", $listaProductos[2], PDO::PARAM_STR);
  //         $stmt->bindParam(":cod_producto", $listaProductos[3], PDO::PARAM_INT);
  //         $stmt->bindParam(":precio", $listaProductos[4], PDO::PARAM_STR);
  //         $stmt->bindParam(":descuento", $listaProductos[5], PDO::PARAM_STR);
  //         $stmt->bindParam(":id_venta", $id_venta_inserted, PDO::PARAM_INT);

  //         if ($stmt->execute()) {

  //           $stmt = null;

  //           $concepto = 'VENTAS';

  //           $stmt = $dbh->prepare("call prc_registrar_kardex_ventas (:codigo_producto,
  //                                                                    upper(:concepto),
  //                                                                    upper(:comprobante),
  //                                                                    :cantidad_venta,
  //                                                                    :precio_venta)");

  //           $stmt->bindParam(":codigo_producto", $listaProductos[0], PDO::PARAM_STR);
  //           $stmt->bindParam(":concepto", $concepto, PDO::PARAM_STR);
  //           $stmt->bindParam(":comprobante", $nro_boleta, PDO::PARAM_STR);
  //           $stmt->bindParam(":cantidad_venta", $listaProductos[1], PDO::PARAM_STR);
  //           $stmt->bindParam(":precio_venta", $listaProductos[4], PDO::PARAM_STR);

  //           // $stmt = Conexion::conectar()->prepare("UPDATE productos SET stock = stock - :cantidad
  //           //                                                     WHERE codigo_producto = :codigo_producto");

  //           // $stmt->bindParam(":codigo_producto", $listaProductos[0], PDO::PARAM_STR);
  //           // $stmt->bindParam(":cantidad", $listaProductos[1], PDO::PARAM_STR);

  //           if ($stmt->execute()) {
  //             $resultado = "Se registró la venta correctamente.";
  //           } else {
  //             $resultado = "Error al actualizar el stock";
  //           }
  //         } else {
  //           $resultado = "Error al registrar la venta";
  //         }
  //       }

  //       return $resultado;

  //       $stmt = null;
  //     }
  //   } else {
  //     return "Error al registrar la venta";
  //   }
  // }

  // static public function mdlListarVentas($fechaDesde, $fechaHasta, $idUsuario = null, $idPerfil = null)
  // {

  //   try {
  //     /* LISTADO DE PRODUCTOS VENDIDOS */
  //     $stmt = Conexion::conectar()->prepare("SELECT Concat('Boleta Nro: ',dv.nro_boleta,' - Total Venta: Bs. ',Round(v.total,2)) as nro_boleta,
  //                                           dv.codigo_producto,
  //                                           c.nombre,
  //                                           p.nombre,
  //                                           dv.cantidad,                            
  //                                           concat('Bs. ',round(dv.total_producto,2)) as precio,
  //                                           v.fecha_venta,
  //                                           ci.nombre_empresa
  //                                           FROM detalle_ventas dv 
  //                                           inner join productos p on dv.codigo_producto = p.codigo_producto
  //                                           -- inner join ventas v on cast(v.nro_boleta as integer) = cast(dv.nro_boleta as integer)
  //                                           inner join ventas v on v.nro_boleta = dv.nro_boleta
  //                                           inner join categorias c on c.categoria_id = p.categoria_id
  //                                           inner join clientes ci on v.cliente_id = ci.cliente_id
  //                                     where DATE(v.fecha_venta) >= date(:fechaDesde) and DATE(v.fecha_venta) <= date(:fechaHasta)
  //                                     " . ($idPerfil == 2 ? "AND v.usuarioID = :idUsuario" : "") . "
  //                                     order by dv.nro_boleta desc");

  //     $stmt->bindParam(":fechaDesde", $fechaDesde, PDO::PARAM_STR);
  //     $stmt->bindParam(":fechaHasta", $fechaHasta, PDO::PARAM_STR);

  //     if ($idPerfil == 2) {
  //       $stmt->bindParam(":idUsuario", $idUsuario, PDO::PARAM_INT);
  //     }

  //     $stmt->execute();

  //     return $stmt->fetchAll();
  //   } catch (Exception $e) {
  //     return 'Excepción capturada: ' .  $e->getMessage() . "\n";
  //   }

  //   $stmt = null;
  // }

  // static public function mdlObtenerVentaPorNroBoleta($nroBoleta)
  // {

  //   $stmt = Conexion::conectar()->prepare("SELECT v.nro_boleta, v.descripcion, v.total, v.cliente_id, v.observa_venta, v.fecha_entrega, v.vendedorID as vendedor_id, v.tipoPago, v.docuVenta, v.usuarioID, v.fecha_venta as fecha_e, c.nombre AS nombre_cliente, u.nombre AS nombre_vendedor, tp.descripcion AS tipo_pago_desc, td.descripcion AS tipo_doc_venta FROM ventas v LEFT JOIN clientes c ON v.cliente_id = c.id LEFT JOIN usuarios u ON v.vendedorID = u.id LEFT JOIN tipo_pago tp ON v.tipoPago = tp.id LEFT JOIN tipo_documento_venta td ON v.docuVenta = td.id WHERE v.nro_boleta = :nroBoleta");

  //   $stmt->bindParam(":nroBoleta", $nroBoleta, PDO::PARAM_STR);

  //   $stmt->execute();

  //   return $stmt->fetch(PDO::FETCH_OBJ);
  // }

  // static public function mdlActualizarVenta($nro_boleta, $descripcion_venta, $id_cliente, $obs_venta, $fechaEntrega, $vendedor, $tipoPago, $docVenta)
  // {

  //   date_default_timezone_set("America/La_Paz");
  //   $fechaIng = date("Y-m-d", strtotime($fechaEntrega));

  //   $stmt = Conexion::conectar()->prepare("UPDATE ventas SET descripcion = :descripcion, cliente_id = :id_cliente, observa_venta = :obs_venta, fecha_entrega = :fechaEntrega, vendedorID = :codVendedor, tipoPago = :tipoPago, docuVenta = :docVenta WHERE nro_boleta = :nro_boleta");

  //   $stmt->bindParam(":nro_boleta", $nro_boleta, PDO::PARAM_STR);
  //   $stmt->bindParam(":descripcion", $descripcion_venta, PDO::PARAM_STR);
  //   $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
  //   $stmt->bindParam(":obs_venta", $obs_venta, PDO::PARAM_STR);
  //   $stmt->bindParam(":fechaEntrega", $fechaIng, PDO::PARAM_STR);
  //   $stmt->bindParam(":codVendedor", $vendedor, PDO::PARAM_INT);
  //   $stmt->bindParam(":tipoPago", $tipoPago, PDO::PARAM_INT);
  //   $stmt->bindParam(":docVenta", $docVenta, PDO::PARAM_INT);

  //   if ($stmt->execute()) {
  //     return "ok";
  //   } else {
  //     return "error";
  //   }
  // }

  // static public function mdlEliminarVenta($nroBoleta)
  // {

  //   $stmt = Conexion::conectar()->prepare("call prc_eliminar_venta(:nroBoleta)");

  //   $stmt->bindParam(":nroBoleta", $nroBoleta, PDO::PARAM_STR);

  //   $stmt->execute();

  //   return $stmt->fetch();
  // }
}
