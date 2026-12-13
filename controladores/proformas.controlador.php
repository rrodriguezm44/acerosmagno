<?php

class ProformasControlador
{

  static public function ctrObtenerNroProforma()
  {

    $nroProforma = ProformasModelo::mdlObtenerNroProforma();

    return $nroProforma;
  }

  static public function ctrRegistrarProforma($datos, $vendedorId)
  {
    $vendedorId = filter_var($vendedorId, FILTER_VALIDATE_INT);
    if ($vendedorId === false || $vendedorId <= 0) {
      throw new InvalidArgumentException("La sesión de usuario no contiene un vendedor válido.");
    }

    $nombreCliente = isset($datos['nombre_cliente']) && is_string($datos['nombre_cliente'])
      ? trim($datos['nombre_cliente'])
      : '';
    if ($nombreCliente === '') {
      $nombreCliente = 'ANONIMO';
    }

    $longitudNombre = function_exists('mb_strlen')
      ? mb_strlen($nombreCliente, 'UTF-8')
      : strlen($nombreCliente);
    if ($longitudNombre > 100) {
      throw new InvalidArgumentException("El nombre del cliente no puede exceder 100 caracteres.");
    }

    $observaciones = isset($datos['observaciones']) && is_string($datos['observaciones'])
      ? trim($datos['observaciones'])
      : '';
    $observaciones = $observaciones === '' ? null : $observaciones;

    $nroBoleta = isset($datos['nro_boleta_pro']) && is_scalar($datos['nro_boleta_pro'])
      ? (string)$datos['nro_boleta_pro']
      : '';
    if (!preg_match('/^\d{8}$/', $nroBoleta)) {
      throw new InvalidArgumentException("El número de proforma no es válido.");
    }

    $fechaRegistro = isset($datos['fecha_registro']) && is_string($datos['fecha_registro'])
      ? $datos['fecha_registro']
      : '';
    if (
      !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fechaRegistro, $fechaPartes) ||
      !checkdate((int)$fechaPartes[2], (int)$fechaPartes[3], (int)$fechaPartes[1])
    ) {
      throw new InvalidArgumentException("La fecha de registro no es válida.");
    }

    if (!isset($datos['productos']) || !is_array($datos['productos']) || count($datos['productos']) === 0) {
      throw new InvalidArgumentException("Debe agregar al menos un producto a la proforma.");
    }

    $productos = [];
    $codigosRegistrados = [];
    foreach ($datos['productos'] as $producto) {
      if (!is_array($producto) || !isset($producto['codigo_producto'], $producto['cantidad'])) {
        throw new InvalidArgumentException("La información de un producto está incompleta.");
      }

      if (!is_string($producto['codigo_producto'])) {
        throw new InvalidArgumentException("El código de un producto no es válido.");
      }

      $codigoProducto = trim($producto['codigo_producto']);
      if ($codigoProducto === '' || strlen($codigoProducto) > 50) {
        throw new InvalidArgumentException("El código de un producto no es válido.");
      }

      if (!is_scalar($producto['cantidad'])) {
        throw new InvalidArgumentException("La cantidad de un producto no es válida.");
      }

      $cantidad = filter_var((string)$producto['cantidad'], FILTER_VALIDATE_INT);
      if ($cantidad === false || $cantidad <= 0) {
        throw new InvalidArgumentException("Las cantidades deben ser números enteros mayores que cero.");
      }

      if (isset($codigosRegistrados[$codigoProducto])) {
        throw new InvalidArgumentException("No se puede incluir el mismo producto más de una vez.");
      }

      $codigosRegistrados[$codigoProducto] = true;
      $productos[] = [
        'codigo_producto' => $codigoProducto,
        'cantidad' => $cantidad
      ];
    }

    return ProformasModelo::mdlRegistrarProforma(
      $nombreCliente,
      $vendedorId,
      $observaciones,
      $nroBoleta,
      $fechaRegistro,
      $productos
    );
  }

  static public function ctrListarProformas()
  {
    return ProformasModelo::mdlListarProformas();
  }

  static public function ctrObtenerDetalleProforma($nroBoleta)
  {
    if (!is_string($nroBoleta) || !preg_match('/^\d{8}$/', $nroBoleta)) {
      throw new InvalidArgumentException("El número de proforma no es válido.");
    }

    return ProformasModelo::mdlObtenerDetalleProforma($nroBoleta);
  }

  static public function ctrListarProductosProforma()
  {
    return ProformasModelo::mdlListarProductosProforma();
  }

  static public function ctrActualizarDetalleProforma($detalleId, $codigoProducto, $cantidad, $precio)
  {
    if (!is_scalar($detalleId)) {
      throw new InvalidArgumentException("El detalle de la proforma no es válido.");
    }

    $detalleId = filter_var($detalleId, FILTER_VALIDATE_INT);
    if ($detalleId === false || $detalleId <= 0) {
      throw new InvalidArgumentException("El detalle de la proforma no es válido.");
    }

    if ($codigoProducto !== null) {
      if (!is_scalar($codigoProducto) || trim((string)$codigoProducto) === '') {
        throw new InvalidArgumentException("El código de producto ingresado no es válido.");
      }
      $codigoProducto = trim((string)$codigoProducto);
    }

    if ($cantidad !== null) {
      if (!is_scalar($cantidad)) {
        throw new InvalidArgumentException("La cantidad ingresada no es válida.");
      }
      $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);
      if ($cantidad === false || $cantidad <= 0) {
        throw new InvalidArgumentException("La cantidad ingresada no es válida.");
      }
    }

    if ($precio !== null) {
      if (!is_scalar($precio) || !is_numeric($precio) || !is_finite((float)$precio) || (float)$precio < 0) {
        throw new InvalidArgumentException("El precio ingresado no es válido.");
      }
      $precio = (float)$precio;
    }

    if ($codigoProducto === null && $cantidad === null && $precio === null) {
      throw new InvalidArgumentException("Debe modificar al menos un campo del detalle.");
    }

    return ProformasModelo::mdlActualizarDetalleProforma($detalleId, $codigoProducto, $cantidad, $precio);
  }

  static public function ctrInhabilitarProforma($nroBoleta)
  {
    if (!is_string($nroBoleta) || !preg_match('/^\d{8}$/', $nroBoleta)) {
      throw new InvalidArgumentException("El número de proforma no es válido.");
    }

    return ProformasModelo::mdlInhabilitarProforma($nroBoleta);
  }

  static public function ctrExtenderNotaVenta($nroBoleta, $usuarioId)
  {
    if (!is_string($nroBoleta) || !preg_match('/^\d{8}$/', $nroBoleta)) {
      throw new InvalidArgumentException("El número de proforma no es válido.");
    }

    $usuarioId = filter_var($usuarioId, FILTER_VALIDATE_INT);
    if ($usuarioId === false || $usuarioId <= 0) {
      throw new InvalidArgumentException("La sesión de usuario no es válida.");
    }

    return ProformasModelo::mdlExtenderNotaVenta($nroBoleta, $usuarioId);
  }

  // static public function ctrRegistrarVenta($datos, $nro_boleta, $total_venta, $descripcion_venta, $id_cliente, $vendedor, $obs_venta, $fechaEntrega, $tipoPago, $docVenta, $usuarioID)
  // {

  //   $productos = VentasModelo::mdlRegistrarVenta($datos, $nro_boleta, $total_venta, $descripcion_venta, $id_cliente, $vendedor, $obs_venta, $fechaEntrega, $tipoPago, $docVenta, $usuarioID);

  //   return $productos;
  // }

  // static public function ctrListarVentas($fechaDesde, $fechaHasta, $idUsuario = null, $idPerfil = null)
  // {

  //   $ventas = VentasModelo::mdlListarVentas($fechaDesde, $fechaHasta, $idUsuario, $idPerfil);

  //   return $ventas;
  // }

  // static public function ctrObtenerVentaPorNroBoleta($nroBoleta)
  // {

  //   $venta = VentasModelo::mdlObtenerVentaPorNroBoleta($nroBoleta);

  //   return $venta;
  // }

  // static public function ctrActualizarVenta($nro_boleta, $descripcion_venta, $id_cliente, $obs_venta, $fechaEntrega, $vendedor, $tipoPago, $docVenta)
  // {

  //   $respuesta = VentasModelo::mdlActualizarVenta($nro_boleta, $descripcion_venta, $id_cliente, $obs_venta, $fechaEntrega, $vendedor, $tipoPago, $docVenta);

  //   return $respuesta;
  // }

  // static public function ctrEliminarVenta($nroBoleta)
  // {

  //   $respuesta = VentasModelo::mdlEliminarVenta($nroBoleta);

  //   return $respuesta;
  // }
}
