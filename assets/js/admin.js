/* ==================================================================
   admin.js — gestión de productos y pedidos por AJAX
   ================================================================== */
(function ($) {
  'use strict';

  var productosCache = {};
  var $modal = $('#modal-producto');
  var $form = $('#form-producto');

  function cargarResumen() {
    Tienda.api('admin.php', 'resumen', {}, 'GET').done(function (r) {
      var m = r.metricas;
      $('[data-metrica="productos"]').text(m.productos);
      $('[data-metrica="bajo_stock"]').text(m.bajo_stock);
      $('[data-metrica="pedidos"]').text(m.pedidos);
      $('[data-metrica="ingresos"]').text(Tienda.dinero(m.ingresos));
    });
  }

  function cargarProductos() {
    Tienda.api('admin.php', 'productos', {}, 'GET').done(function (r) {
      productosCache = {};
      var filas = $.map(r.productos, function (p) {
        productosCache[p.id] = p;
        var estado = p.activo
          ? '<span class="insignia insignia-exito">Activo</span>'
          : '<span class="insignia insignia-error">Inactivo</span>';

        return (
          '<tr>' +
            '<td><img class="miniatura" src="' + p.imagen_url + '" alt=""></td>' +
            '<td><strong>' + Tienda.escapar(p.nombre) + '</strong><br>' +
              '<span class="texto-pequeno texto-mutado">' + Tienda.escapar(p.marca) + ' · ' + Tienda.escapar(p.presentacion) + '</span></td>' +
            '<td>' + Tienda.escapar(p.categoria) + '</td>' +
            '<td>' + Tienda.precioHtml(p.precio) + '</td>' +
            '<td>' + p.stock + '</td>' +
            '<td>' + estado + '</td>' +
            '<td class="texto-derecha">' +
              '<button class="btn btn-claro btn-sm" type="button" data-editar="' + p.id + '">Editar</button> ' +
              (p.activo ? '<button class="btn btn-texto texto-pequeno" type="button" data-desactivar="' + p.id + '">Desactivar</button>' : '') +
            '</td>' +
          '</tr>'
        );
      }).join('');

      $('#tabla-productos').html(
        '<div class="tabla-envoltura"><table class="tabla">' +
          '<thead><tr><th></th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th><th></th></tr></thead>' +
          '<tbody>' + filas + '</tbody>' +
        '</table></div>'
      );
    });
  }

  function cargarPedidos() {
    Tienda.api('admin.php', 'pedidos', {}, 'GET').done(function (r) {
      if (!r.pedidos.length) {
        $('#tabla-pedidos').html('<p class="texto-mutado m-0">No hay pedidos registrados.</p>');
        return;
      }

      var filas = $.map(r.pedidos, function (p) {
        var opciones = '';
        $.each(window.ESTADOS_PEDIDO, function (clave, etiqueta) {
          opciones += '<option value="' + clave + '"' + (p.estado === clave ? ' selected' : '') + '>' +
            Tienda.escapar(etiqueta) + '</option>';
        });

        return (
          '<tr>' +
            '<td><strong>#' + p.id + '</strong></td>' +
            '<td>' + Tienda.escapar(p.fecha) + '</td>' +
            '<td>' + Tienda.escapar(p.cliente) + '<br><span class="texto-pequeno texto-mutado">' + Tienda.escapar(p.email) + '</span></td>' +
            '<td>' + Tienda.escapar(p.destino) + '</td>' +
            '<td>' + Tienda.escapar(p.metodo_pago) + '</td>' +
            '<td>' + Tienda.precioHtml(p.total) + '</td>' +
            '<td><select class="control" data-estado-pedido="' + p.id + '">' + opciones + '</select></td>' +
          '</tr>'
        );
      }).join('');

      $('#tabla-pedidos').html(
        '<div class="tabla-envoltura"><table class="tabla">' +
          '<thead><tr><th>ID</th><th>Fecha</th><th>Cliente</th><th>Destino</th><th>Pago</th><th>Total</th><th>Estado</th></tr></thead>' +
          '<tbody>' + filas + '</tbody>' +
        '</table></div>'
      );
    });
  }

  /* ---------- Pestañas ---------- */
  $('.pestana').on('click', function () {
    var tab = $(this).data('pestana');
    $('.pestana').removeClass('activo');
    $(this).addClass('activo');
    $('#tab-productos, #tab-pedidos').addClass('oculto');
    $('#tab-' + tab).removeClass('oculto');
    if (tab === 'pedidos') { cargarPedidos(); }
  });

  /* ---------- Modal de producto ---------- */
  function abrirProducto(p) {
    Tienda.limpiarErrores($form);
    $form[0].reset();

    if (p) {
      $('#modal-prod-titulo').text('Editar producto #' + p.id);
      $form.find('[name="id"]').val(p.id);
      $form.find('[name="nombre"]').val(p.nombre);
      $form.find('[name="categoria_id"]').val(p.categoria_id);
      $form.find('[name="marca_id"]').val(p.marca_id);
      $form.find('[name="precio"]').val(p.precio);
      $form.find('[name="stock"]').val(p.stock);
      $form.find('[name="presentacion"]').val(p.presentacion);
      $form.find('[name="tueste"]').val(p.tueste);
      $form.find('[name="imagen"]').val(p.imagen);
      $form.find('[name="descripcion"]').val(p.descripcion);
      $form.find('[name="destacado"]').prop('checked', p.destacado);
      $form.find('[name="activo"]').prop('checked', p.activo);
    } else {
      $('#modal-prod-titulo').text('Nuevo producto');
      $form.find('[name="id"]').val(0);
      $form.find('[name="activo"]').prop('checked', true);
    }
    $modal.addClass('abierto');
  }

  $('#btn-nuevo-producto').on('click', function () { abrirProducto(null); });

  $('#tabla-productos').on('click', '[data-editar]', function () {
    abrirProducto(productosCache[$(this).data('editar')]);
  });

  $('#tabla-productos').on('click', '[data-desactivar]', function () {
    var id = $(this).data('desactivar');
    if (!window.confirm('¿Desactivar este producto del catálogo?')) { return; }
    Tienda.api('admin.php', 'eliminar_producto', { id: id }).done(function (r) {
      Tienda.toast(r.mensaje, 'exito');
      cargarProductos();
      cargarResumen();
    });
  });

  function validarProducto() {
    var errores = {};
    var nombre = $.trim($form.find('[name="nombre"]').val());
    var precio = parseFloat($form.find('[name="precio"]').val());
    var stock = parseInt($form.find('[name="stock"]').val(), 10);
    var pres = $.trim($form.find('[name="presentacion"]').val());
    var desc = $.trim($form.find('[name="descripcion"]').val());

    if (nombre.length < 3) { errores.nombre = 'El nombre debe tener al menos 3 caracteres.'; }
    if (isNaN(precio) || precio <= 0 || precio > 10000) { errores.precio = 'Precio referencial USD entre 0.01 y 10000.'; }
    if (isNaN(stock) || stock < 0 || stock > 100000) { errores.stock = 'Stock entero entre 0 y 100000.'; }
    if (pres.length < 2) { errores.presentacion = 'Indique la presentación (ej.: 250 g).'; }
    if (desc.length < 10) { errores.descripcion = 'La descripción debe tener al menos 10 caracteres.'; }
    return errores;
  }

  $form.on('input change', '.control', function () {
    $(this).removeClass('invalido');
    $form.find('[data-error="' + this.name + '"]').text('');
  });

  $form.on('submit', function (evento) {
    evento.preventDefault();
    var errores = validarProducto();
    if (!$.isEmptyObject(errores)) {
      Tienda.mostrarErrores($form, errores);
      return;
    }

    var $boton = $form.find('[type="submit"]');
    Tienda.limpiarErrores($form);
    Tienda.cargando($boton, true);

    $.ajax({
      url: Tienda.url('api/admin.php?accion=guardar_producto'),
      method: 'POST',
      data: $form.serialize()
    })
      .done(function (r) {
        $modal.removeClass('abierto');
        Tienda.toast(r.mensaje, 'exito');
        cargarProductos();
        cargarResumen();
      })
      .fail(function (xhr) {
        var r = xhr.responseJSON || {};
        if (r.errores) { Tienda.mostrarErrores($form, r.errores); }
        Tienda.alerta($form, r.mensaje || 'No se pudo guardar el producto.', 'error');
      })
      .always(function () { Tienda.cargando($boton, false); });
  });

  $('#tabla-pedidos').on('change', '[data-estado-pedido]', function () {
    var $select = $(this);
    Tienda.api('admin.php', 'estado_pedido', {
      id: $select.data('estado-pedido'),
      estado: $select.val()
    }).done(function (r) {
      Tienda.toast(r.mensaje, 'exito');
      cargarResumen();
    }).fail(cargarPedidos);
  });

  cargarResumen();
  cargarProductos();
})(jQuery);
