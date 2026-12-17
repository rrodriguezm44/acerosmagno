<?php

// Log básico para debugging
error_log('compras.ajax.php accessed at ' . date('Y-m-d H:i:s'));
error_log('POST data received: ' . print_r($_POST, true));

require_once "../modelos/compras.modelo.php";

if ($_POST["accion"]) {

    $detalle_productos = [];
    if (isset($_POST["detalle_productos"]) && is_array($_POST["detalle_productos"])) {
        foreach ($_POST["detalle_productos"] as $producto) {
            if (is_array($producto)) {
                $detalle_productos[] = (object) $producto;
            }
        }
    }

    switch ($_POST['accion']) {

        case 'obtener_compras':

            $response = ComprasModelo::mdlObtenerCompras($_POST);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            break;


        case 'obtener_compra_x_id':

            $response = ComprasModelo::mdlObtenerCompraPorId($_POST["id_compra"]);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            break;


        case 'obtener_detalle_compra_x_id':

            $response = ComprasModelo::mdlObtenerDetalleCompraPorId($_POST["id_compra"]);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            break;

//        case 'obtener_simbolo_moneda':
//
//            $response = ComprasModelo::mdlObtenerSimboloMoneda($_POST['moneda']);
//            echo json_encode($response);
//            break;

        case 'registrar_compra':

            $formulario_compra = $_POST;
            if (isset($_POST['datos_compra'])) {
                parse_str($_POST['datos_compra'], $formulario_compra);
            }

            // Log para debug - puedes eliminar esto después
            error_log("Formulario compra: " . print_r($formulario_compra, true));
            error_log("POST data: " . print_r($_POST, true));

            $campos_requeridos = [
                'iptNroVenta',
                'selCliente',
                'selVendedor',
                'selTipoPago',
                'codUsuario',
                'iptFechaEntrega'
            ];
            $campos_faltantes = [];
            foreach ($campos_requeridos as $campo) {
                if (!array_key_exists($campo, $formulario_compra)) {
                    $campos_faltantes[] = $campo;
                }
            }

            if (!empty($campos_faltantes) || empty($detalle_productos)) {
                if (empty($detalle_productos)) {
                    $campos_faltantes[] = 'detalle_productos';
                }
                $response = [
                    "tipo_msj" => "error",
                    "msj" => "Datos incompletos. Faltan: " . implode(', ', $campos_faltantes)
                ];
            } else {
                $response = ComprasModelo::mdlRegistrarCompra(
                    $formulario_compra,
                    $detalle_productos,
                    $_POST["total_descuento"],
                    $_POST["total"]
                );
            }
            echo json_encode($response);

            break;

        case 'actualizar_compra':

            $formulario_compra = $_POST;
            if (isset($_POST['datos_compra'])) {
                parse_str($_POST['datos_compra'], $formulario_compra);
            }

            if (empty($detalle_productos)) {
                $response = [
                    "tipo_msj" => "error",
                    "msj" => "No se recibieron los productos de la compra."
                ];
            } else {
                $response = ComprasModelo::mdlActualizarCompra(
                    $formulario_compra,
                    $detalle_productos,
                    $_POST["ope_gravadas"],
                    $_POST["ope_exoneradas"],
                    $_POST["ope_inafectas"],
                    $_POST["total_igv"],
                    $_POST["total_descuento"],
                    $_POST["total"]
                );
            }

            echo json_encode($response);

            break;

        case 'confirmar_compra':

            $response = ComprasModelo::mdlConfirmarCompra($_POST["serie"],$_POST["correlativo"],$_POST["id_compra"]);
            echo json_encode($response);
            break;

        default:
            # code...
            break;
    }
}
