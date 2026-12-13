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

  static public function mdlListarProformas()
  {
    $dbh = Conexion::conectar();
    $stmt = $dbh->prepare(
      "SELECT
         p.proforma_id AS id,
         p.nro_boleta_pro,
         p.nombre_cliente,
         COALESCE(u.nombre_usuario, '') AS vendedor,
         DATE_FORMAT(p.fecha_registro, '%d/%m/%Y') AS fecha_registro,
         COALESCE(mp.total_proforma, 0) AS total_proforma,
         p.estado,
         CASE
           WHEN p.estado = 0 THEN 'INHABILITADA'
           WHEN p.estado = 2 AND v.nro_boleta IS NOT NULL
             THEN CONCAT('NOTA DE VENTA EXTENDIDA N° ', v.nro_boleta)
           WHEN p.estado = 2 THEN 'NOTA DE VENTA EXTENDIDA'
           ELSE 'REGISTRADA'
         END AS estado_texto
       FROM proformas p
       LEFT JOIN master_proformas mp ON mp.proforma_id = p.proforma_id
       LEFT JOIN usuarios u ON u.id_usuario = p.vendedor_id
       LEFT JOIN ventas v
         ON v.descripcion = CONCAT('Nota de venta extendida desde proforma #', p.nro_boleta_pro)
       ORDER BY p.fecha_registro DESC, p.proforma_id DESC"
    );
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  static public function mdlObtenerDetalleProforma($nroBoleta)
  {
    $dbh = Conexion::conectar();
    $stmt = $dbh->prepare(
      "SELECT
         dp.detalle_proforma_id,
         dp.nro_boleta_pro,
         dp.codigo_producto,
         COALESCE(c.nombre, '') AS categoria,
         CONCAT(dp.codigo_producto, ' - ', p.nombre) AS producto,
         dp.cantidad,
         dp.precio,
         dp.total_producto
       FROM detalle_proforma dp
       INNER JOIN productos p ON p.producto_id = dp.producto_id
       LEFT JOIN categorias c ON c.categoria_id = p.categoria_id
       WHERE dp.nro_boleta_pro = :nro_boleta_pro
       ORDER BY dp.detalle_proforma_id"
    );
    $stmt->execute([':nro_boleta_pro' => $nroBoleta]);

    return $stmt->fetchAll(PDO::FETCH_NUM);
  }

  static public function mdlListarProductosProforma()
  {
    $dbh = Conexion::conectar();
    $stmt = $dbh->prepare(
      "SELECT codigo_producto, nombre
       FROM productos
       ORDER BY nombre, codigo_producto"
    );
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  static public function mdlActualizarDetalleProforma($detalleId, $codigoProducto, $cantidad, $precio)
  {
    $dbh = Conexion::conectar();
    if (!($dbh instanceof PDO)) {
      throw new RuntimeException("No se pudo conectar con la base de datos.");
    }

    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->beginTransaction();

    try {
      $stmtDetalle = $dbh->prepare(
        "SELECT dp.proforma_id, dp.codigo_producto, dp.cantidad, dp.precio, p.estado
         FROM detalle_proforma dp
         INNER JOIN proformas p ON p.proforma_id = dp.proforma_id
         WHERE dp.detalle_proforma_id = :detalle_id
         FOR UPDATE"
      );
      $stmtDetalle->execute([':detalle_id' => $detalleId]);
      $detalle = $stmtDetalle->fetch(PDO::FETCH_ASSOC);

      if (!$detalle || (int)$detalle['estado'] !== 1) {
        throw new DomainException("La proforma ya no está disponible para edición.");
      }

      $validarStock = $codigoProducto !== null || $cantidad !== null;
      $cantidad = $cantidad === null ? (int)$detalle['cantidad'] : $cantidad;
      $precio = $precio === null ? (float)$detalle['precio'] : $precio;
      $codigoProducto = $codigoProducto === null ? $detalle['codigo_producto'] : $codigoProducto;

      $stmtProducto = $dbh->prepare(
        "SELECT producto_id, codigo_producto, stock
         FROM productos
         WHERE codigo_producto = :codigo_producto
         FOR UPDATE"
      );
      $stmtProducto->execute([':codigo_producto' => $codigoProducto]);
      $producto = $stmtProducto->fetch(PDO::FETCH_ASSOC);
      if (!$producto) {
        throw new DomainException("El código de producto ingresado no existe.");
      }
      if ($validarStock && (int)$producto['stock'] < $cantidad) {
        throw new DomainException("La cantidad solicitada supera el stock disponible.");
      }

      $totalDetalle = round($precio * $cantidad, 2);
      $stmtActualizar = $dbh->prepare(
        "UPDATE detalle_proforma
         SET producto_id = :producto_id, codigo_producto = :codigo_producto,
             cantidad = :cantidad, precio = :precio, total_producto = :total
         WHERE detalle_proforma_id = :detalle_id"
      );
      $stmtActualizar->execute([
        ':producto_id' => $producto['producto_id'],
        ':codigo_producto' => $producto['codigo_producto'],
        ':cantidad' => $cantidad,
        ':precio' => number_format($precio, 2, '.', ''),
        ':total' => number_format($totalDetalle, 2, '.', ''),
        ':detalle_id' => $detalleId
      ]);

      $stmtTotal = $dbh->prepare(
        "UPDATE master_proformas
         SET total_proforma = (
           SELECT COALESCE(SUM(total_producto), 0)
           FROM detalle_proforma
           WHERE proforma_id = :detalle_proforma_id
         )
         WHERE proforma_id = :master_proforma_id"
      );
      $stmtTotal->execute([
        ':detalle_proforma_id' => $detalle['proforma_id'],
        ':master_proforma_id' => $detalle['proforma_id']
      ]);
      $dbh->commit();

      return true;
    } catch (Throwable $exception) {
      if ($dbh->inTransaction()) {
        $dbh->rollBack();
      }

      throw $exception;
    }
  }

  static public function mdlInhabilitarProforma($nroBoleta)
  {
    $stmt = Conexion::conectar()->prepare(
      "UPDATE proformas
       SET estado = 0
       WHERE nro_boleta_pro = :nro_boleta_pro AND estado = 1"
    );
    $stmt->execute([':nro_boleta_pro' => $nroBoleta]);

    if ($stmt->rowCount() !== 1) {
      throw new DomainException("La proforma no está disponible para inhabilitar.");
    }

    return true;
  }

  static public function mdlExtenderNotaVenta($nroBoleta, $usuarioId)
  {
    $dbh = Conexion::conectar();
    if (!($dbh instanceof PDO)) {
      throw new RuntimeException("No se pudo conectar con la base de datos.");
    }

    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->beginTransaction();

    try {
      $stmtProforma = $dbh->prepare(
        "SELECT p.proforma_id, p.nombre_cliente, p.vendedor_id, p.observaciones,
                p.estado, mp.total_proforma
         FROM proformas p
         INNER JOIN master_proformas mp ON mp.proforma_id = p.proforma_id
         WHERE p.nro_boleta_pro = :nro_boleta_pro
         FOR UPDATE"
      );
      $stmtProforma->execute([':nro_boleta_pro' => $nroBoleta]);
      $proforma = $stmtProforma->fetch(PDO::FETCH_ASSOC);

      if (!$proforma || (int)$proforma['estado'] !== 1) {
        throw new DomainException("La proforma ya no está disponible para extender una nota de venta.");
      }

      $stmtDetalles = $dbh->prepare(
        "SELECT detalle_proforma_id, producto_id, codigo_producto, cantidad, precio, total_producto
         FROM detalle_proforma
         WHERE proforma_id = :proforma_id
         ORDER BY producto_id
         FOR UPDATE"
      );
      $stmtDetalles->execute([':proforma_id' => $proforma['proforma_id']]);
      $detalles = $stmtDetalles->fetchAll(PDO::FETCH_ASSOC);
      if (!$detalles) {
        throw new DomainException("La proforma no contiene productos para vender.");
      }

      $stmtStock = $dbh->prepare(
        "SELECT stock
         FROM productos
         WHERE producto_id = :producto_id
         FOR UPDATE"
      );
      foreach ($detalles as $detalle) {
        $stmtStock->execute([':producto_id' => $detalle['producto_id']]);
        $stock = $stmtStock->fetchColumn();
        if ($stock === false || (int)$stock < (int)$detalle['cantidad']) {
          throw new DomainException("El stock disponible del producto {$detalle['codigo_producto']} es insuficiente.");
        }
      }

      $stmtNumeracion = $dbh->query(
        "SELECT nro_correlativo_venta
         FROM empresa
         FOR UPDATE"
      );
      $numerosActuales = $stmtNumeracion->fetchAll(PDO::FETCH_COLUMN);
      if (!$numerosActuales) {
        throw new RuntimeException("No se encontró la numeración de notas de venta.");
      }

      $ultimoNumero = max(array_map('intval', $numerosActuales));
      if ($ultimoNumero >= 99999999) {
        throw new DomainException("Se alcanzó el límite de numeración de notas de venta.");
      }
      $nroVenta = sprintf('%08d', $ultimoNumero + 1);
      $descripcion = 'Nota de venta extendida desde proforma #' . $nroBoleta;
      $observaciones = trim('Cliente de proforma: ' . $proforma['nombre_cliente'] . "\n" . (string)$proforma['observaciones']);
      $fechaActual = (new DateTimeImmutable('now', new DateTimeZone('America/La_Paz')))->format('Y-m-d');

      $stmtCliente = $dbh->prepare(
        "SELECT cliente_id
         FROM clientes
         WHERE estado = 1
           AND (nombre = :nombre_cliente OR nombre_empresa = :nombre_empresa)
         ORDER BY cliente_id
         LIMIT 1"
      );
      $stmtCliente->execute([
        ':nombre_cliente' => $proforma['nombre_cliente'],
        ':nombre_empresa' => $proforma['nombre_cliente']
      ]);
      $clienteId = $stmtCliente->fetchColumn();
      $clienteId = $clienteId === false ? null : (int)$clienteId;

      $stmtVenta = $dbh->prepare(
        "INSERT INTO ventas
          (nro_boleta, descripcion, total, cliente_id, observa_venta, fecha_entrega,
           vendedorID, tipoPago, docuVenta, usuarioID, fecha_e)
         VALUES
          (:nro_boleta, :descripcion, :total, :cliente_id, :observaciones, :fecha_entrega,
           :vendedor_id, 1, 1, :usuario_id, :fecha_e)"
      );
      $stmtVenta->execute([
        ':nro_boleta' => $nroVenta,
        ':descripcion' => $descripcion,
        ':total' => number_format((float)$proforma['total_proforma'], 2, '.', ''),
        ':cliente_id' => $clienteId,
        ':observaciones' => $observaciones,
        ':fecha_entrega' => $fechaActual,
        ':vendedor_id' => $proforma['vendedor_id'],
        ':usuario_id' => $usuarioId,
        ':fecha_e' => $fechaActual
      ]);
      $ventaId = (int)$dbh->lastInsertId();

      $stmtDetalleVenta = $dbh->prepare(
        "INSERT INTO detalle_ventas
          (venta_id, producto_id, cantidad, precio, descuento_porcentual,
           nro_boleta, codigo_producto, codProducto, total_producto)
         VALUES
          (:venta_id, :producto_id, :cantidad, :precio, 0,
           :nro_boleta, :codigo_producto, :producto_id, :total_producto)"
      );
      $stmtKardex = $dbh->prepare(
        "CALL prc_registrar_kardex_ventas(
          :codigo_producto, :concepto, :comprobante, :cantidad, :precio
        )"
      );
      foreach ($detalles as $detalle) {
        $stmtDetalleVenta->execute([
          ':venta_id' => $ventaId,
          ':producto_id' => $detalle['producto_id'],
          ':cantidad' => $detalle['cantidad'],
          ':precio' => $detalle['precio'],
          ':nro_boleta' => $nroVenta,
          ':codigo_producto' => $detalle['codigo_producto'],
          ':total_producto' => $detalle['total_producto']
        ]);
        $stmtKardex->execute([
          ':codigo_producto' => $detalle['codigo_producto'],
          ':concepto' => 'VENTAS',
          ':comprobante' => $nroVenta,
          ':cantidad' => $detalle['cantidad'],
          ':precio' => $detalle['precio']
        ]);
        while ($stmtKardex->nextRowset()) {
        }
      }

      $stmtActualizarNumero = $dbh->prepare(
        "UPDATE empresa SET nro_correlativo_venta = :nro_venta"
      );
      $stmtActualizarNumero->execute([':nro_venta' => $nroVenta]);

      $stmtActualizarProforma = $dbh->prepare(
        "UPDATE proformas SET estado = 2 WHERE proforma_id = :proforma_id"
      );
      $stmtActualizarProforma->execute([':proforma_id' => $proforma['proforma_id']]);
      $dbh->commit();

      return ['nro_boleta' => $nroVenta];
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
