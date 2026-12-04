<?php

class ProformasControlador
{

  static public function ctrObtenerNroProforma()
  {

    $nroProforma = ProformasModelo::mdlObtenerNroProforma();

    return $nroProforma;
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
