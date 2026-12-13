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
                <input type="text" class="form-control form-control-sm" id="nombreCliente" placeholder="ANONIMO" maxlength="100">
              </div>

              <div class="form-group mb-2">
                <label for="fechaRegistro" class="mb-1">Fecha de Registro</label>
                <input type="text" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" id="fechaRegistro" readonly>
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
              <i class="fas fa-shopping-cart mr-2"></i>Productos Seleccionados | Proforma
            </h3>
          </div>
          <div class="card-body p-0">
            <!-- Tabla responsiva de productos -->
            <div class="table-responsive">
              <table class="table table-striped table-hover mb-0" id="tblProductosProforma">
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
                  <h5 class="description-header" id="resumenCantidadProductos">0</h5>
                  <span class="description-text">PRODUCTOS</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block border-right">
                  <h5 class="description-header" id="resumenSubtotal">Bs. 0.00</h5>
                  <span class="description-text">SUBTOTAL</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block border-right">
                  <h5 class="description-header" id="resumenDescuento">Bs. 0.00</h5>
                  <span class="description-text">DESCUENTO</span>
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="description-block">
                  <h5 class="description-header text-success" id="resumenTotal">Bs. 0.00</h5>
                  <span class="description-text">TOTAL</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Botones de Acción -->
        <div class="mt-3">
          <button type="button" class="btn btn-success btn-lg btn-block" id="btnRegistrarProforma">
            <i class="fas fa-check mr-2"></i>Registrar Proforma
          </button>
          <button type="button" class="btn btn-secondary btn-lg btn-block mt-2" id="btnLimpiarProforma">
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
            <table class="table table-striped table-hover mb-0" id="tblListadoProductos">
              <thead>
                <tr>
                  <th scope="col">Seleccionar</th>
                  <th scope="col">Código</th>
                  <th scope="col">Descripción</th>
                  <th scope="col">Stock</th>
                  <th scope="col">Precio de venta</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($productosDisponibles as $producto) : ?>
                  <tr>
                    <td>
                      <input type="checkbox" class="producto-modal-check" value="<?php echo htmlspecialchars($producto['codigo_producto'], ENT_QUOTES, 'UTF-8'); ?>" data-descripcion="<?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>" data-stock="<?php echo htmlspecialchars($producto['stock'], ENT_QUOTES, 'UTF-8'); ?>" data-precio="<?php echo htmlspecialchars($producto['precio_venta'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="Seleccionar <?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                    </td>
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
        <button type="button" class="btn btn-primary" id="btnAgregarSeleccionados" data-bs-dismiss="modal" disabled>
          <i class="fas fa-check mr-2"></i>Agregar seleccionados (<span id="cantidadProductosSeleccionados">0</span>)
        </button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
  $(document).ready(function() {
    CargarNroProforma();

    document.getElementById('nombreUsuario').value = "<?php echo $nombre_usuario; ?>";

    const hoy = new Date();
    document.getElementById('fechaRegistro').value =
      `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;
    const tablaProductos = document.getElementById('tablaProductos');
    const modalProductos = document.getElementById('modalListadoProductos');
    const botonAgregarSeleccionados = document.getElementById('btnAgregarSeleccionados');
    const cantidadSeleccionados = document.getElementById('cantidadProductosSeleccionados');
    const seleccionProductos = new Map();
    const botonRegistrar = document.getElementById('btnRegistrarProforma');
    const botonLimpiar = document.getElementById('btnLimpiarProforma');
    let dataTableProductos = null;

    function formatearMoneda(valor) {
      return 'Bs. ' + Number(valor).toLocaleString('es-BO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function actualizarContadorSeleccion() {
      cantidadSeleccionados.textContent = String(seleccionProductos.size);
      botonAgregarSeleccionados.disabled = seleccionProductos.size === 0;
    }

    function sincronizarChecksModal() {
      const checkboxes = dataTableProductos ?
        dataTableProductos.$('.producto-modal-check') :
        $(modalProductos).find('.producto-modal-check');

      checkboxes.each(function() {
        this.checked = seleccionProductos.has(this.value);
      });
    }

    function limpiarSeleccionModal() {
      seleccionProductos.clear();
      sincronizarChecksModal();
      actualizarContadorSeleccion();
    }

    const tablaListado = document.getElementById('tblListadoProductos');
    if (tablaListado && $.fn.DataTable) {
      dataTableProductos = $(tablaListado).DataTable({
        pageLength: 10,
        order: [
          [2, 'asc']
        ],
        columnDefs: [{
          targets: 0,
          orderable: false,
          searchable: false
        }],
        language: {
          processing: 'Procesando...',
          lengthMenu: 'Mostrar _MENU_ registros',
          zeroRecords: 'No se encontraron productos',
          emptyTable: 'No hay productos disponibles',
          info: 'Mostrando _START_ a _END_ de _TOTAL_ productos',
          infoEmpty: 'Mostrando 0 a 0 de 0 productos',
          infoFiltered: '(filtrado de _MAX_ productos)',
          search: 'Buscar:',
          loadingRecords: 'Cargando...',
          paginate: {
            first: 'Primero',
            last: 'Último',
            next: 'Siguiente',
            previous: 'Anterior'
          },
          aria: {
            sortAscending: ': ordenar de forma ascendente',
            sortDescending: ': ordenar de forma descendente'
          }
        }
      });
      dataTableProductos.on('draw', sincronizarChecksModal);
      sincronizarChecksModal();
      modalProductos.addEventListener('shown.bs.modal', function() {
        dataTableProductos.columns.adjust();
      });
    }

    function actualizarResumenProductos() {
      const filas = tablaProductos.querySelectorAll('tr[data-codigo-producto]');
      let cantidadTotal = 0;
      let subtotal = 0;

      filas.forEach(function(fila) {
        const cantidad = Number(fila.querySelector('.cantidad-producto').value) || 0;
        const precio = Number(fila.dataset.precio) || 0;
        cantidadTotal += cantidad;
        subtotal += precio * cantidad;
      });

      document.getElementById('resumenCantidadProductos').textContent =
        cantidadTotal.toLocaleString('es-BO', {
          maximumFractionDigits: 0
        });
      document.getElementById('resumenSubtotal').textContent = formatearMoneda(subtotal);
      document.getElementById('resumenDescuento').textContent = formatearMoneda(0);
      document.getElementById('resumenTotal').textContent = formatearMoneda(subtotal);
    }

    function actualizarTotalFila(fila) {
      const cantidad = Number(fila.querySelector('.cantidad-producto').value) || 0;
      const precio = Number(fila.dataset.precio) || 0;
      fila.querySelector('.total-producto').textContent = formatearMoneda(precio * cantidad);
      actualizarResumenProductos();
    }

    function agregarProductoAFila(datosProducto) {
      const existente = Array.from(tablaProductos.querySelectorAll('tr[data-codigo-producto]'))
        .some(function(fila) {
          return fila.dataset.codigoProducto === datosProducto.codigo;
        });

      if (existente) {
        return;
      }

      const codigo = datosProducto.codigo;
      const descripcion = datosProducto.descripcion;
      const stock = Number(datosProducto.stock);
      const precio = Number(datosProducto.precio);

      if (!codigo || !Number.isFinite(stock) || stock <= 0 || !Number.isFinite(precio)) {
        return;
      }

      const filaVacia = tablaProductos.querySelector('tr:not([data-codigo-producto])');
      if (filaVacia) {
        tablaProductos.textContent = '';
      }

      const fila = document.createElement('tr');
      fila.dataset.codigoProducto = codigo;
      fila.dataset.precio = String(precio);
      fila.dataset.stock = String(stock);

      const celdaCodigo = document.createElement('td');
      celdaCodigo.textContent = codigo;

      const celdaDescripcion = document.createElement('td');
      celdaDescripcion.textContent = descripcion;

      const celdaPrecio = document.createElement('td');
      celdaPrecio.textContent = formatearMoneda(precio);

      const celdaCantidad = document.createElement('td');
      const cantidad = document.createElement('input');
      cantidad.type = 'number';
      cantidad.className = 'form-control form-control-sm text-center cantidad-producto';
      cantidad.min = '1';
      cantidad.max = String(stock);
      cantidad.step = '1';
      cantidad.value = '1';
      cantidad.setAttribute('aria-label', 'Cantidad de ' + descripcion);
      cantidad.addEventListener('input', function() {
        if (cantidad.value === '') {
          actualizarTotalFila(fila);
          return;
        }

        let valor = Number(cantidad.value);
        if (!Number.isFinite(valor)) {
          return;
        }

        valor = Math.floor(valor);
        if (valor > stock) {
          valor = stock;
        } else if (valor < 1) {
          valor = 1;
        }

        cantidad.value = String(valor);
        actualizarTotalFila(fila);
      });
      cantidad.addEventListener('change', function() {
        let valor = Number(cantidad.value);
        if (!Number.isFinite(valor) || valor < 1) {
          valor = 1;
        } else if (valor > stock) {
          valor = stock;
        }

        cantidad.value = String(Math.floor(valor));
        actualizarTotalFila(fila);
      });
      celdaCantidad.appendChild(cantidad);

      const celdaTotal = document.createElement('td');
      celdaTotal.className = 'total-producto';

      const celdaAcciones = document.createElement('td');
      const botonEliminar = document.createElement('button');
      botonEliminar.type = 'button';
      botonEliminar.className = 'btn btn-danger btn-sm btnEliminarProducto';
      botonEliminar.setAttribute('aria-label', 'Eliminar ' + descripcion);
      botonEliminar.innerHTML = '<i class="fas fa-trash"></i>';
      celdaAcciones.appendChild(botonEliminar);

      fila.append(celdaCodigo, celdaDescripcion, celdaPrecio, celdaCantidad, celdaTotal, celdaAcciones);
      tablaProductos.appendChild(fila);
      actualizarTotalFila(fila);
    }

    modalProductos.addEventListener('change', function(evento) {
      if (evento.target.matches('.producto-modal-check')) {
        if (evento.target.checked) {
          seleccionProductos.set(evento.target.value, {
            codigo: evento.target.value,
            descripcion: evento.target.dataset.descripcion,
            stock: evento.target.dataset.stock,
            precio: evento.target.dataset.precio
          });
        } else {
          seleccionProductos.delete(evento.target.value);
        }

        actualizarContadorSeleccion();
      }
    });

    botonAgregarSeleccionados.addEventListener('click', function() {
      seleccionProductos.forEach(function(producto) {
        agregarProductoAFila(producto);
      });
      limpiarSeleccionModal();
    });

    tablaProductos.addEventListener('click', function(evento) {
      const botonEliminar = evento.target.closest('.btnEliminarProducto');
      if (!botonEliminar) {
        return;
      }

      botonEliminar.closest('tr').remove();

      if (!tablaProductos.querySelector('tr[data-codigo-producto]')) {
        tablaProductos.innerHTML =
          '<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox mr-2"></i>No hay productos agregados</td></tr>';
      }

      actualizarResumenProductos();
    });

    function limpiarProductos() {
      tablaProductos.innerHTML =
        '<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox mr-2"></i>No hay productos agregados</td></tr>';
      limpiarSeleccionModal();
      actualizarResumenProductos();
    }

    botonLimpiar.addEventListener('click', function() {
      document.getElementById('nombreCliente').value = '';
      document.getElementById('observaciones').value = '';
      limpiarProductos();
    });

    function mostrarErrorRegistro(respuesta) {
      if (respuesta && respuesta.nro_boleta_pro) {
        document.getElementById('numeroNota').value = respuesta.nro_boleta_pro;
      }

      Swal.fire({
        icon: 'error',
        title: 'No se pudo registrar la proforma',
        text: respuesta && respuesta.mensaje ?
          respuesta.mensaje :
          'Ocurrió un error inesperado. Intente nuevamente.'
      });
    }

    botonRegistrar.addEventListener('click', function() {
      const filas = Array.from(tablaProductos.querySelectorAll('tr[data-codigo-producto]'));
      if (filas.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Agregue productos',
          text: 'Seleccione al menos un producto antes de registrar la proforma.'
        });
        return;
      }

      const productos = filas.map(function(fila) {
        return {
          codigo_producto: fila.dataset.codigoProducto,
          cantidad: Number(fila.querySelector('.cantidad-producto').value)
        };
      });

      if (productos.some(function(producto) {
          return !Number.isInteger(producto.cantidad) || producto.cantidad < 1;
        })) {
        Swal.fire({
          icon: 'warning',
          title: 'Cantidad no válida',
          text: 'Revise las cantidades de los productos seleccionados.'
        });
        return;
      }

      const contenidoBoton = botonRegistrar.innerHTML;
      botonRegistrar.disabled = true;
      botonLimpiar.disabled = true;
      botonRegistrar.innerHTML = '<span class="spinner-border spinner-border-sm mr-2"></span>Registrando...';

      $.ajax({
        url: 'ajax/proforma.ajax.php',
        method: 'POST',
        dataType: 'json',
        data: {
          accion: 2,
          nombre_cliente: document.getElementById('nombreCliente').value,
          observaciones: document.getElementById('observaciones').value,
          nro_boleta_pro: document.getElementById('numeroNota').value,
          fecha_registro: document.getElementById('fechaRegistro').value,
          productos: JSON.stringify(productos)
        }
      }).done(function(respuesta) {
        if (!respuesta || !respuesta.ok) {
          mostrarErrorRegistro(respuesta);
          return;
        }

        document.getElementById('nombreCliente').value = '';
        document.getElementById('observaciones').value = '';
        limpiarProductos();
        CargarNroProforma();

        Swal.fire({
          icon: 'success',
          title: 'Proforma registrada',
          text: respuesta.mensaje,
          showCancelButton: true,
          confirmButtonText: '<i class="fas fa-print mr-2"></i>Imprimir proforma',
          cancelButtonText: 'Cerrar',
          reverseButtons: true
        }).then(function(resultado) {
          if (resultado.isConfirmed) {
            const urlImpresion = 'ajax/extensiones/fpdf/proforma.php?codigo=' +
              encodeURIComponent(respuesta.nro_boleta_pro);
            window.open(urlImpresion, '_blank');
          }
        });
      }).fail(function(xhr) {
        mostrarErrorRegistro(xhr.responseJSON);
      }).always(function() {
        botonRegistrar.disabled = false;
        botonLimpiar.disabled = false;
        botonRegistrar.innerHTML = contenidoBoton;
      });
    });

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