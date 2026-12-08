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
