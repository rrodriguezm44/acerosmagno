<!-- Content Header (Page header) -->
<div class="content-header pb-1">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h2 class="m-0 fw-bold">Administrar Ofertas | Proformas</h2>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
          <li class="breadcrumb-item active">Administrar Ofertas</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="content">
  <div class="col-12">
    <div class="row">
      <div class="col-md-12">
        <table id="tbl_ofertas" class="table table-info w-100 shadow border border-secondary">
          <thead class="text-center">
            <tr>
              <th>Acciones</th>
              <th>Id</th>
              <th>Nro. Proforma</th>
              <th>Cliente</th>
              <th>Vendedor</th>
              <th>Fec. Registro</th>
              <th>Total Proforma (Bs.)</th>
              <th>Estado</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalEditarOferta" tabindex="-1" role="dialog" aria-labelledby="modalEditarProformaLabel"
  aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="modalEditarProformaLabel">
          Editar Proforma <span id="lblNroProforma"></span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="btnCerrarModal">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <table id="tblDetalleOferta" class="table table-bordered table-striped w-100">
          <thead>
            <tr>
              <th>Id</th>
              <th>Nro. Proforma</th>
              <th>Cod. Producto</th>
              <th>Categoria</th>
              <th>Producto</th>
              <th>Cantidad</th>
              <th>Precio</th>
              <th>Total</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
        <div class="card-footer pb-0">
          <h4 class="float-right">Total Proforma Bs. <span id="spnTotalProforma">0.00</span></h4>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" id="btnCloseModal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script src="vistas/assets/plugins/jquery-tabledit/jquery.tabledit.min.js"></script>

<script>
  let tablaProformas;
  let tablaDetalleProforma;
  let nroProformaActual = '';
  let tableditActivo = false;
  let productosEditables = [];
  const ToastProforma = Swal.mixin({
    toast: true,
    position: 'top',
    showConfirmButton: false,
    timer: 3000
  });

  $(document).ready(function() {
    fnc_CargarDataTableProformas();

    $('#tbl_ofertas tbody').on('click', '.btnMostrarProforma', function() {
      const data = tablaProformas.row($(this).closest('tr')).data();
      if (data) {
        fnc_MostrarProforma(data);
      }
    });

    $('#tbl_ofertas tbody').on('click', '.btnInhabilitarProforma', function() {
      const data = tablaProformas.row($(this).closest('tr')).data();
      if (data) {
        fnc_InhabilitarProforma(data);
      }
    });

    $('#btnCerrarModal, #btnCloseModal').on('click', function() {
      $('#modalEditarOferta').modal('hide');
    });

    $('#modalEditarOferta').on('shown.bs.modal', function() {
      if (tablaDetalleProforma) {
        tablaDetalleProforma.columns.adjust();
      }
    });
  });

  function fnc_CargarDataTableProformas() {
    tablaProformas = $('#tbl_ofertas').DataTable({
      dom: 'Bfrtip',
      buttons: [{
          extend: 'excelHtml5',
          title: 'LISTADO DE PROFORMAS',
          exportOptions: {
            columns: [2, 3, 4, 5, 6, 7]
          }
        },
        {
          extend: 'pdfHtml5',
          title: 'LISTADO DE PROFORMAS',
          orientation: 'landscape',
          pageSize: 'LEGAL',
          exportOptions: {
            columns: [2, 3, 4, 5, 6, 7]
          }
        },
        'pageLength'
      ],
      scrollX: true,
      scrollCollapse: true,
      order: [
        [2, 'desc']
      ],
      ajax: {
        url: 'ajax/proforma.ajax.php',
        type: 'POST',
        data: {
          accion: 'listar_proformas'
        },
        dataSrc: 'data'
      },
      columns: [{
          data: null,
          defaultContent: ''
        },
        {
          data: 'id'
        },
        {
          data: 'nro_boleta_pro'
        },
        {
          data: 'nombre_cliente'
        },
        {
          data: 'vendedor'
        },
        {
          data: 'fecha_registro'
        },
        {
          data: 'total_proforma',
          render: function(value, type) {
            return type === 'display' ? Number(value).toFixed(2) : value;
          }
        },
        {
          data: 'estado_texto'
        }
      ],
      columnDefs: [{
          targets: [0, 1],
          orderable: false
        },
        {
          targets: 1,
          visible: false
        },
        {
          targets: 0,
          createdCell: function(td, cellData, rowData) {
            const actions = $('<div class="text-nowrap text-center"></div>');
            actions.append(
              $('<button type="button" class="btn btn-link btnMostrarProforma p-1" title="Previsualizar proforma"></button>')
              .append('<i class="fas fa-eye fs-5 text-primary"></i>')
            );

            if (Number(rowData.estado) === 1) {
              actions.append(
                $('<button type="button" class="btn btn-link btnInhabilitarProforma p-1" title="Inhabilitar proforma"></button>')
                .append('<i class="far fa-trash-alt fs-5 text-danger"></i>')
              );
            }

            $(td).empty().append(actions);
          }
        },
        {
          targets: 7,
          createdCell: function(td, cellData, rowData) {
            const estadoClass = Number(rowData.estado) === 1 ?
              'bg-warning text-white' :
              (Number(rowData.estado) === 2 ? 'bg-success' : 'bg-secondary');
            $(td).empty().append(
              $('<span></span>').addClass(estadoClass + ' px-2 py-1 rounded-pill fw-bold').text(cellData)
            );
          }
        },
        {
          targets: '_all',
          className: 'dt-center'
        }
      ],
      language: {
        processing: 'Procesando...',
        lengthMenu: 'Mostrar _MENU_ registros',
        zeroRecords: 'No se encontraron resultados',
        emptyTable: 'Ninguna proforma disponible',
        info: 'Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros',
        infoEmpty: 'Mostrando registros del 0 al 0 de un total de 0 registros',
        infoFiltered: '(filtrado de un total de _MAX_ registros)',
        search: 'Buscar:',
        loadingRecords: 'Cargando...',
        paginate: {
          first: 'Primero',
          last: 'Último',
          next: 'Siguiente',
          previous: 'Anterior'
        }
      }
    });
  }

  function fnc_MostrarProforma(data) {
    const url = 'ajax/extensiones/fpdf/proforma.php?codigo=' +
      encodeURIComponent(data.nro_boleta_pro);
    window.open(url, '_blank');
  }

  function fnc_EditarProforma(data) {
    nroProformaActual = String(data.nro_boleta_pro);
    tableditActivo = false;
    $('#lblNroProforma').text(nroProformaActual);
    $('#spnTotalProforma').text('0.00');

    if ($.fn.DataTable.isDataTable('#tblDetalleOferta')) {
      $('#tblDetalleOferta').DataTable().destroy();
    }
    $('#tblDetalleOferta tbody').empty();

    tablaDetalleProforma = $('#tblDetalleOferta').DataTable({
      columns: [{
          data: 0
        },
        {
          data: 1
        },
        {
          data: 2
        },
        {
          data: 3
        },
        {
          data: 4
        },
        {
          data: 5
        },
        {
          data: 6
        },
        {
          data: 7
        }
      ],
      processing: true,
      paging: false,
      searching: false,
      info: false,
      ajax: {
        url: 'ajax/proforma.ajax.php',
        type: 'POST',
        data: function(request) {
          request.accion = 'detalle_proforma';
          request.nro_boleta_pro = nroProformaActual;
        },
        dataSrc: function(response) {
          productosEditables = response.productos;
          const total = response.data.reduce(function(sum, row) {
            return sum + (Number(row[7]) || 0);
          }, 0);
          $('#spnTotalProforma').text(total.toFixed(2));
          return response.data;
        }
      },
      language: {
        processing: 'Procesando...',
        zeroRecords: 'La proforma no tiene productos',
        emptyTable: 'La proforma no tiene productos'
      },
      drawCallback: function() {
        if (
          tableditActivo ||
          productosEditables.length === 0 ||
          tablaDetalleProforma.rows().count() === 0
        ) {
          return;
        }
        if (!$.fn.Tabledit) {
          ToastProforma.fire({
            icon: 'error',
            title: 'No se pudo cargar el editor de proformas.'
          });
          return;
        }
        tableditActivo = true;
        $('#tblDetalleOferta').Tabledit({
          url: 'ajax/proforma.ajax.php',
          dataType: 'json',
          columns: {
            identifier: [0, 'detalle_proforma_id'],
            editable: [
              [4, 'codigo_producto', '{"0":"0"}'],
              [5, 'cantidad'],
              [6, 'precio']
            ]
          },
          deleteButton: false,
          restoreButton: false,
          buttons: {
            edit: {
              class: 'btn btn-sm btn-default',
              html: '<i class="fas fa-edit text-warning fs-6"></i>',
              action: 'edit'
            }
          },
          onDraw: function() {
            $('#tblDetalleOferta .tabledit-edit-button')
              .prop('disabled', true)
              .addClass('disabled')
              .attr('aria-disabled', 'true')
              .attr('title', 'Edición de detalle deshabilitada');

            $('#tblDetalleOferta tbody tr').each(function() {
              const detalle = tablaDetalleProforma.row(this).data();
              const $selector = $(this).find('select[name="codigo_producto"]');
              if (!detalle || !$selector.length) {
                return;
              }

              const codigoActual = String(detalle[2]);
              let productoActualDisponible = false;
              $selector.empty();
              productosEditables.forEach(function(producto) {
                const codigo = String(producto.codigo_producto);
                const opcion = $('<option></option>')
                  .val(codigo)
                  .text(codigo + ' - ' + producto.nombre);
                if (codigo === codigoActual) {
                  opcion.prop('selected', true);
                  productoActualDisponible = true;
                }
                $selector.append(opcion);
              });

              if (!productoActualDisponible) {
                $selector.append(
                  $('<option></option>')
                    .val(codigoActual)
                    .text(detalle[4])
                    .prop('selected', true)
                );
              }
            });
          },
          onSuccess: function(response) {
            if (!response || !response.ok) {
              ToastProforma.fire({
                icon: 'error',
                title: response && response.mensaje ? response.mensaje : 'No se pudo actualizar la proforma.'
              });
              return;
            }
            ToastProforma.fire({
              icon: 'success',
              title: response.mensaje
            });
            tableditActivo = false;
            tablaDetalleProforma.ajax.reload(null, false);
            tablaProformas.ajax.reload(null, false);
          },
          onFail: function(xhr) {
            const response = xhr && xhr.responseJSON;
            ToastProforma.fire({
              icon: 'error',
              title: response && response.mensaje ? response.mensaje : 'No se pudo actualizar la proforma.'
            });
          }
        });
      }
    });
    $('#modalEditarOferta').modal('show');
  }

  function fnc_InhabilitarProforma(data) {
    Swal.fire({
      title: '¿Inhabilitar la proforma?',
      text: 'La proforma no se eliminará permanentemente.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, inhabilitar',
      cancelButtonText: 'Cancelar'
    }).then(function(result) {
      if (!result.isConfirmed) {
        return;
      }
      $.ajax({
        url: 'ajax/proforma.ajax.php',
        method: 'POST',
        dataType: 'json',
        data: {
          accion: 'inhabilitar_proforma',
          nro_boleta_pro: data.nro_boleta_pro
        }
      }).done(function(response) {
        ToastProforma.fire({
          icon: response.ok ? 'success' : 'error',
          title: response.mensaje
        });
        if (response.ok) {
          tablaProformas.ajax.reload(null, false);
        }
      }).fail(mostrarErrorProforma);
    });
  }

  function mostrarErrorProforma(xhr) {
    const response = xhr && xhr.responseJSON;
    ToastProforma.fire({
      icon: 'error',
      title: response && response.mensaje ? response.mensaje : 'No se pudo completar la operación.'
    });
  }
</script>
