<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Verificar si el usuario está autenticado
if (isset($_SESSION['usuario'])) {
  $nombre_usuario = $_SESSION["usuario"]->nombre_usuario;
  $usuarioID = $_SESSION["usuario"]->id_usuario;
} else {
  //header("Location: login.php");
  exit();
}

require_once __DIR__ . '/database.php';

$productosDisponibles = [];
$errorProductos = false;

if (!$connection) {
  $errorProductos = true;
} else {
  $resultadoProductos = mysqli_query(
    $connection,
    "SELECT codigo_producto, nombre, stock, precio_venta
     FROM productos
     WHERE stock > 0
     ORDER BY nombre"
  );

  if ($resultadoProductos === false) {
    error_log('Error al listar productos disponibles: ' . mysqli_error($connection));
    $errorProductos = true;
  } else {
    while ($producto = mysqli_fetch_assoc($resultadoProductos)) {
      $productosDisponibles[] = $producto;
    }
  }
}
?>
<!-- Content Header (Page header) -->
<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">Registro de Proforma</h1>
      </div><!-- /.col -->
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="#">Inicio</a></li>
          <li class="breadcrumb-item active">Proforma</li>
        </ol>
      </div><!-- /.col -->
    </div><!-- /.row -->
  </div><!-- /.container-fluid -->
</div>
<!-- /.content-header -->

<!-- Main content -->
<div class="content">
  <div class="container-fluid">
    <div class="row">
      <!-- Sección de Datos Generales de Venta -->
      <div class="col-12 col-lg-3 mb-3">
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-receipt mr-2"></i>Datos Generales Proforma
            </h3>
          </div>
          <div class="card-body">
            <form id="formDatosVenta">
              <div class="form-group mb-2">
                <label for="nombreUsuario" class="mb-1">Nombre del Usuario</label>
                <input type="text" class="form-control form-control-sm" id="nombreUsuario" placeholder="Nombre del usuario" required>
              </div>

              <div class="form-group mb-2">
                <label for="numeroNota" class="mb-1">Número de Proforma</label>
                <input type="text" class="form-control form-control-sm" id="numeroNota" name="numeroNota" placeholder="Numero Boleta" disabled>
              </div>

              <div class="form-group mb-2">
                <label for="nombreCliente" class="mb-1">Cliente</label>
                <input type="text" class="form-control form-control-sm" id="nombreCliente" placeholder="Anonimo" readonly>
              </div>

              <div class="form-group mb-2">
                <label for="fechaRegistro" class="mb-1">Fecha de Registro</label>
                <input type="text" class="form-control form-control-sm" value="" id="fechaRegistro" readonly>
              </div>

              <div class="form-group mb-2">
                <label for="observaciones" class="mb-1">Observaciones</label>
                <input type="text" class="form-control form-control-sm" id="observaciones" placeholder="Agregue observaciones de la venta">
              </div>

              <!-- <button type="button" class="btn btn-info btn-sm btn-block" id="btnAgregarCliente">
                <i class="fas fa-user-plus mr-2"></i>Agregar Cliente
              </button> -->
            </form>
          </div>
        </div>
      </div>

      <!-- Sección de Productos a Vender -->
      <div class="col-12 col-lg-9 mb-3">
        <div class="card card-success">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-shopping-cart mr-2"></i>Productos a Vender
            </h3>
          </div>
          <div class="card-body p-0">
            <!-- Tabla responsiva de productos -->
            <div class="table-responsive">
              <table class="table table-striped table-hover mb-0">
                <thead class="bg-light">
                  <tr>
                    <th style="width: 10%">Código</th>
                    <th style="width: 25%">Producto</th>
                    <th style="width: 12%">Precio</th>
                    <th style="width: 12%">Cantidad</th>
                    <th style="width: 15%">Total</th>
                    <th style="width: 10%">Acciones</th>
                  </tr>
                </thead>
                <tbody id="tablaProductos">
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                      <i class="fas fa-inbox mr-2"></i>No hay productos agregados
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer">
            <button type="button" class="btn btn-primary" id="btnAgregarProducto" data-bs-toggle="modal" data-bs-target="#modalListadoProductos" aria-controls="modalListadoProductos">
              <i class="fas fa-plus mr-2"></i>Agregar Producto
            </button>
          </div>
        </div>

        <!-- Resumen de Venta -->
        <div class="card card-outline card-info mt-3">
          <div class="card-body p-3">
            <div class="row">
              <div class="col-6 col-sm-3">
                <div class="description-block border-right">
                  <h5 class="description-header">0</h5>
                  <span class="description-text">PRODUCTOS</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block border-right">
                  <h5 class="description-header">RD$ 0.00</h5>
                  <span class="description-text">SUBTOTAL</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block border-right">
                  <h5 class="description-header">RD$ 0.00</h5>
                  <span class="description-text">DESCUENTO</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block">
                  <h5 class="description-header text-success">RD$ 0.00</h5>
                  <span class="description-text">TOTAL</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Botones de Acción -->
        <div class="mt-3">
          <button type="button" class="btn btn-success btn-lg btn-block">
            <i class="fas fa-check mr-2"></i>Registrar Venta
          </button>
          <button type="button" class="btn btn-secondary btn-lg btn-block mt-2">
            <i class="fas fa-redo mr-2"></i>Limpiar
          </button>
        </div>
      </div>
    </div>
  </div><!-- /.container-fluid -->
</div>
<!-- /.content -->

<div class="modal fade" id="modalListadoProductos" tabindex="-1" aria-labelledby="modalListadoProductosLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalListadoProductosLabel">Productos disponibles</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <?php if ($errorProductos) : ?>
          <div class="alert alert-danger mb-0" role="alert">
            No fue posible cargar el listado de productos. Intente nuevamente más tarde.
          </div>
        <?php elseif (empty($productosDisponibles)) : ?>
          <div class="alert alert-info mb-0" role="status">
            No hay productos con stock disponible.
          </div>
        <?php else : ?>
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th scope="col">Código</th>
                  <th scope="col">Descripción</th>
                  <th scope="col">Stock</th>
                  <th scope="col">Precio de venta</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($productosDisponibles as $producto) : ?>
                  <tr>
                    <td><?php echo htmlspecialchars($producto['codigo_producto'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($producto['stock'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($producto['precio_venta'], ENT_QUOTES, 'UTF-8'); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Configurar fecha de registro automático con zona horaria de La Paz, Bolivia
    function actualizarFechaRegistro() {
      const opciones = {
        timeZone: 'America/La_Paz',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
      };

      const fechaLaPaz = new Date().toLocaleString('es-BO', opciones);
      document.getElementById('fechaRegistro').value = fechaLaPaz;
    }

    // Actualizar fecha al cargar la página
    actualizarFechaRegistro();

    // Actualizar fecha cada segundo
    setInterval(actualizarFechaRegistro, 1000);

    // Evento para agregar cliente
    document.getElementById('btnAgregarCliente').addEventListener('click', function(e) {
      e.preventDefault();
      // Aquí se puede abrir un modal o redirigir a un formulario para agregar cliente
      alert('Abrir formulario para agregar nuevo cliente');
    });
  });

  $(document).ready(function() {
    //alert("bienvenido al modulo de proformas");
    CargarNroProforma();

    document.getElementById('nombreUsuario').value = "<?php echo $nombre_usuario; ?>";

    const hoy = new Date();
    fechaAct = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;

    document.getElementById('fechaRegistro').value = fechaAct;

  });

  /*===================================================================*/
  //FUNCION PARA CARGAR EL NRO DE BOLETA PROFORMA
  /*===================================================================*/
  function CargarNroProforma() {

    $.ajax({
      async: false,
      url: "ajax/proforma.ajax.php",
      method: "POST",
      data: {
        'accion': 1
      },
      dataType: 'json',
      success: function(respuesta) {

        serie_boleta = respuesta["gestion_proforma"];
        nro_boleta = respuesta["nro_boleta"];

        //$("#iptNroSerie").val(serie_boleta);
        $("#numeroNota").val(nro_boleta);
      }
    });
  }
</script>