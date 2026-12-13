<?php

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once "../controladores/proformas.controlador.php";
require_once "../modelos/proformas.modelo.php";

function responderProforma($respuesta, $codigoEstado = 200)
{
  http_response_code($codigoEstado);
  echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

$accion = isset($_POST['accion']) ? (string)$_POST['accion'] : '';

if (isset($_POST['action'])) {
  if (!isset($_SESSION['usuario']) || !is_object($_SESSION['usuario'])) {
    responderProforma(['ok' => false, 'mensaje' => 'La sesión expiró. Inicie sesión nuevamente.'], 401);
  }

  if ((string)$_POST['action'] !== 'edit') {
    responderProforma(['ok' => false, 'mensaje' => 'La acción solicitada no es válida.'], 400);
  }

  try {
    $detalleId = isset($_POST['detalle_proforma_id']) ? $_POST['detalle_proforma_id'] : null;
    $codigoProducto = isset($_POST['codigo_producto']) ? $_POST['codigo_producto'] : null;
    $cantidad = isset($_POST['cantidad']) ? $_POST['cantidad'] : null;
    $precio = isset($_POST['precio']) ? $_POST['precio'] : null;
    ProformasControlador::ctrActualizarDetalleProforma($detalleId, $codigoProducto, $cantidad, $precio);
    responderProforma([
      'ok' => true,
      'action' => 'edit',
      'detalle_proforma_id' => $detalleId,
      'mensaje' => 'El detalle de la proforma se actualizó correctamente.'
    ]);
  } catch (InvalidArgumentException $exception) {
    responderProforma(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
  } catch (DomainException $exception) {
    responderProforma(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
  } catch (PDOException $exception) {
    error_log('Error al editar detalle de proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible actualizar el detalle de la proforma.'], 500);
  } catch (RuntimeException $exception) {
    error_log('Error al editar detalle de proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible actualizar el detalle de la proforma.'], 500);
  }
}

if (in_array($accion, ['listar_proformas', 'detalle_proforma', 'inhabilitar_proforma', 'extender_nota_venta'], true)) {
  if (!isset($_SESSION['usuario']) || !is_object($_SESSION['usuario'])) {
    responderProforma(['ok' => false, 'mensaje' => 'La sesión expiró. Inicie sesión nuevamente.'], 401);
  }

  try {
    if ($accion === 'listar_proformas') {
      responderProforma(['data' => ProformasControlador::ctrListarProformas()]);
    }

    if ($accion === 'detalle_proforma') {
      $nroBoleta = isset($_POST['nro_boleta_pro']) ? (string)$_POST['nro_boleta_pro'] : '';
      $detalle = ProformasControlador::ctrObtenerDetalleProforma($nroBoleta);
      responderProforma([
        'draw' => isset($_POST['draw']) ? (int)$_POST['draw'] : 0,
        'recordsTotal' => count($detalle),
        'recordsFiltered' => count($detalle),
        'productos' => ProformasControlador::ctrListarProductosProforma(),
        'data' => $detalle
      ]);
    }

    if ($accion === 'inhabilitar_proforma') {
      $nroBoleta = isset($_POST['nro_boleta_pro']) ? (string)$_POST['nro_boleta_pro'] : '';
      ProformasControlador::ctrInhabilitarProforma($nroBoleta);
      responderProforma(['ok' => true, 'mensaje' => 'La proforma se inhabilitó correctamente.']);
    }

    $usuario = $_SESSION['usuario'];
    $usuarioId = isset($usuario->id_usuario) ? $usuario->id_usuario : null;
    $nroBoleta = isset($_POST['nro_boleta_pro']) ? (string)$_POST['nro_boleta_pro'] : '';
    $venta = ProformasControlador::ctrExtenderNotaVenta($nroBoleta, $usuarioId);
    responderProforma([
      'ok' => true,
      'nro_boleta' => $venta['nro_boleta'],
      'mensaje' => 'Se extendió la nota de venta N° ' . $venta['nro_boleta'] . '.'
    ]);
  } catch (InvalidArgumentException $exception) {
    responderProforma(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
  } catch (DomainException $exception) {
    responderProforma(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
  } catch (PDOException $exception) {
    error_log('Error en administración de proformas: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible completar la operación de la proforma.'], 500);
  } catch (RuntimeException $exception) {
    error_log('Error en administración de proformas: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible completar la operación de la proforma.'], 500);
  }
}

if ($accion === '1') {
  try {
    $nroProforma = ProformasControlador::ctrObtenerNroProforma();
    responderProforma($nroProforma);
  } catch (PDOException $exception) {
    error_log('Error al obtener el número de proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible obtener el número de proforma.'], 500);
  } catch (RuntimeException $exception) {
    error_log('Error al obtener el número de proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'No fue posible obtener el número de proforma.'], 500);
  }
}

if ($accion === '2') {
  $usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
  $vendedorId = is_object($usuario) && isset($usuario->id_usuario)
    ? $usuario->id_usuario
    : null;

  if ($vendedorId === null) {
    responderProforma(['ok' => false, 'mensaje' => 'La sesión expiró. Inicie sesión nuevamente.'], 401);
  }

  $productos = isset($_POST['productos'])
    ? json_decode($_POST['productos'], true)
    : null;
  $datos = [
    'nombre_cliente' => isset($_POST['nombre_cliente']) ? $_POST['nombre_cliente'] : '',
    'observaciones' => isset($_POST['observaciones']) ? $_POST['observaciones'] : '',
    'nro_boleta_pro' => isset($_POST['nro_boleta_pro']) ? $_POST['nro_boleta_pro'] : '',
    'fecha_registro' => isset($_POST['fecha_registro']) ? $_POST['fecha_registro'] : '',
    'productos' => $productos
  ];

  try {
    $registro = ProformasControlador::ctrRegistrarProforma($datos, $vendedorId);
    responderProforma([
      'ok' => true,
      'mensaje' => 'La proforma se registró correctamente.',
      'proforma_id' => $registro['proforma_id'],
      'nro_boleta_pro' => $registro['nro_boleta_pro'],
      'total_proforma' => $registro['total_proforma']
    ], 201);
  } catch (InvalidArgumentException $exception) {
    responderProforma(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
  } catch (DomainException $exception) {
    $respuesta = [
      'ok' => false,
      'mensaje' => $exception->getMessage()
    ];

    try {
      $numeroActualizado = ProformasControlador::ctrObtenerNroProforma();
      if (isset($numeroActualizado->nro_boleta)) {
        $respuesta['nro_boleta_pro'] = $numeroActualizado->nro_boleta;
      }
    } catch (PDOException $numeroException) {
      error_log('Error al actualizar el número de proforma: ' . $numeroException->getMessage());
    }

    responderProforma($respuesta, 409);
  } catch (PDOException $exception) {
    error_log('Error al registrar proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'Ocurrió un error al guardar la proforma. No se guardaron cambios parciales.'], 500);
  } catch (RuntimeException $exception) {
    error_log('Error al registrar proforma: ' . $exception->getMessage());
    responderProforma(['ok' => false, 'mensaje' => 'Ocurrió un error al guardar la proforma. No se guardaron cambios parciales.'], 500);
  }
}

responderProforma(['ok' => false, 'mensaje' => 'La acción solicitada no es válida.'], 400);
