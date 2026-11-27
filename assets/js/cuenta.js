/* ==================================================================
   cuenta.js — historial de pedidos, detalle en modal y cancelación
   ================================================================== */
(function ($) {
  'use strict';

  var $lista = $('#lista-pedidos');
  var $modal = $('#modal-pedido');
  var $cuerpo = $('#modal-pedido-cuerpo');

  var clasesEstado = {
    pendiente: 'insignia-aviso',
    pagado: 'insignia-info',
    enviado: 'insignia-acento',
    entregado: 'insignia-exito',
    cancelado: 'insignia-error'
  };

  function badgeEstado(estado, texto) {
    var cls = clasesEstado[estado] || '';
    return '<span class="insignia ' + cls + '">' + Tienda.escapar(texto) + '</span>';
  }

  function cargarPedidos() {
    Tienda.api('pedidos.php', 'listar', {}, 'GET')
      .done(function (r) {
        if (!r.pedidos.length) {
          $lista.html(
            '<p class="texto-mutado">Aún no has realizado ningún pedido.</p>' +
            '<a class="btn btn-primario btn-sm" href="' + Tienda.url('catalogo.php') + '">Explorar catálogo</a>'
          );
          return;
        }

        var filas = $.map(r.pedidos, function (p) {
          var btnCancelar = p.estado === 'pendiente'
            ? '<button class="btn btn-texto texto-pequeno" type="button" data-cancelar="' + p.id + '">Cancelar</button>'
            : '';

          return (
            '<tr class="pedido-fila" data-ver="' + p.id + '">' +
              '<td><strong>#' + p.id + '</strong></td>' +
              '<td>' + Tienda.escapar(p.fecha) + '</td>' +
              '<td>' + p.articulos + ' art.</td>' +
              '<td>' + Tienda.escapar(p.metodo_pago) + '</td>' +
              '<td>' + badgeEstado(p.estado, p.estado_txt) + '</td>' +
              '<td class="precio">' + Tienda.dinero(p.total) + '</td>' +
              '<td class="texto-derecha">' +
                '<button class="btn btn-claro btn-sm" type="button" data-ver="' + p.id + '">Ver</button> ' +
                btnCancelar +
              '</td>' +
            '</tr>'
          );
        }).join('');

        $lista.html(
          '<div class="tabla-envoltura"><table class="tabla">' +
            '<thead><tr>' +
              '<th>Pedido</th><th>Fecha</th><th>Artículos</th><th>Pago</th><th>Estado</th><th>Total</th><th></th>' +
            '</tr></thead>' +
            '<tbody>' + filas + '</tbody>' +
          '</table></div>'
        );
      });
  }

  function verDetalle(id) {
    $('#modal-pedido-titulo').text('Pedido #' + id);
    $cuerpo.html('<div class="spinner"></div>');
    $modal.addClass('abierto');

    Tienda.api('pedidos.php', 'detalle', { id: id }, 'GET')
      .done(function (r) {
        var p = r.pedido;
        var lineas = $.map(p.lineas, function (l) {
          return (
            '<tr>' +
              '<td>' + Tienda.escapar(l.nombre) + ' <span class="texto-mutado texto-pequeno">(' + Tienda.escapar(l.presentacion) + ')</span></td>' +
              '<td>' + l.cantidad + '</td>' +
              '<td>' + Tienda.dinero(l.precio) + '</td>' +
              '<td class="texto-derecha negrita">' + Tienda.dinero(l.subtotal) + '</td>' +
            '</tr>'
          );
        }).join('');

        var notas = p.notas
          ? '<p class="texto-pequeno mt-2 m-0"><strong>Notas:</strong> ' + Tienda.escapar(p.notas) + '</p>'
          : '';

        $cuerpo.html(
          '<div class="flex entre items-centro mb-3">' +
            '<span class="texto-pequeno texto-mutado">' + Tienda.escapar(p.fecha) + ' · ' + Tienda.escapar(p.metodo_pago) + '</span>' +
            badgeEstado(p.estado, p.estado_txt) +
          '</div>' +
          '<p class="texto-pequeno mb-3"><strong>Dirección de envío:</strong> ' + Tienda.escapar(p.direccion) + '</p>' +
          '<div class="tabla-envoltura"><table class="tabla">' +
            '<thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th class="texto-derecha">Subtotal</th></tr></thead>' +
            '<tbody>' + lineas + '</tbody>' +
          '</table></div>' +
          '<div class="mt-3 texto-derecha">' +
            '<div class="texto-pequeno texto-mutado">Subtotal: ' + Tienda.dinero(p.subtotal) + '</div>' +
            '<div class="texto-pequeno texto-mutado">Envío: ' + (p.envio > 0 ? Tienda.dinero(p.envio) : 'Gratis') + '</div>' +
            '<div class="precio" style="font-size:1.25rem">Total: ' + Tienda.dinero(p.total) + '</div>' +
          '</div>' +
          notas
        );
      })
      .fail(function () {
        $modal.removeClass('abierto');
      });
  }

  $lista.on('click', '[data-ver]', function (evento) {
    if ($(evento.target).is('[data-cancelar]')) { return; }
    verDetalle($(this).data('ver'));
  });

  $lista.on('click', '[data-cancelar]', function (evento) {
    evento.stopPropagation();
    var id = $(this).data('cancelar');
    if (!window.confirm('¿Deseas cancelar el pedido #' + id + '? Se devolverá el stock.')) { return; }

    Tienda.api('pedidos.php', 'cancelar', { id: id })
      .done(function (r) {
        Tienda.toast(r.mensaje, 'exito');
        cargarPedidos();
      });
  });

  cargarPedidos();
})(jQuery);
