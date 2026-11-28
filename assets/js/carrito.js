/* ==================================================================
   carrito.js — ver, modificar y vaciar el carrito sin recargar
   ================================================================== */
(function ($) {
  'use strict';

  var $lineas = $('#lineas-carrito');
  var temporizadores = {};

  function linea(item) {
    return (
      '<div class="linea-carrito" data-id="' + item.id + '">' +
        '<img src="' + item.imagen + '" alt="">' +
        '<div>' +
          '<a class="negrita" href="' + Tienda.url('producto.php?slug=' + encodeURIComponent(item.slug)) + '">' +
            Tienda.escapar(item.nombre) + '</a>' +
          '<div class="texto-pequeno texto-mutado">' + Tienda.escapar(item.marca) + ' · ' +
            Tienda.escapar(item.presentacion) + ' · ' + Tienda.dinero(item.precio) + ' c/u</div>' +
          '<button class="btn-texto texto-pequeno" type="button" data-eliminar="' + item.id + '">Eliminar</button>' +
        '</div>' +
        '<div class="cantidad">' +
          '<button type="button" data-paso="-1" aria-label="Restar">&minus;</button>' +
          '<input type="number" value="' + item.cantidad + '" min="1" max="' + Math.min(item.stock, 20) +
            '" aria-label="Cantidad de ' + Tienda.escapar(item.nombre) + '">' +
          '<button type="button" data-paso="1" aria-label="Sumar">+</button>' +
        '</div>' +
        '<div class="total-linea">' + Tienda.precioHtml(item.total) + '</div>' +
      '</div>'
    );
  }

  function pintar(carrito) {
    Tienda.actualizarContador(carrito.cantidad);

    if (!carrito.lineas.length) {
      $('#carrito-contenido').addClass('oculto');
      $('#carrito-vacio').removeClass('oculto');
      return;
    }

    $lineas.html($.map(carrito.lineas, linea).join(''));
    $('[data-resumen="subtotal"]').text(Tienda.dinero(carrito.subtotal));
    $('[data-resumen="envio"]').text(carrito.envio > 0 ? Tienda.dinero(carrito.envio) : 'Gratis');
    $('[data-resumen="total"]').html(Tienda.precioHtml(carrito.total));

    var aviso = carrito.faltante_envio_gratis > 0
      ? 'Agrega ' + Tienda.dinero(carrito.faltante_envio_gratis) + ' más para obtener envío gratis.'
      : '¡Tienes envío gratis!';
    var progreso = Math.min(100, (carrito.subtotal / window.ENVIO_GRATIS_DESDE) * 100);
    $('[data-resumen="aviso-envio"]').text(aviso);
    $('[data-resumen="barra"]').css('width', progreso + '%');
  }

  function cargar() {
    Tienda.api('carrito.php', 'ver', {}, 'GET').done(function (r) { pintar(r.carrito); });
  }

  // Cambio de cantidad: se espera un momento para agrupar varios clics
  $lineas.on('change', '.cantidad input', function () {
    var $input = $(this);
    var id = $input.closest('.linea-carrito').data('id');
    var cantidad = parseInt($input.val(), 10);

    if (!cantidad || cantidad < 1) { $input.val(1); cantidad = 1; }

    clearTimeout(temporizadores[id]);
    temporizadores[id] = setTimeout(function () {
      Tienda.api('carrito.php', 'actualizar', { producto_id: id, cantidad: cantidad })
        .done(function (r) { pintar(r.carrito); })
        .fail(cargar);
    }, 350);
  });

  $lineas.on('click', '[data-eliminar]', function () {
    var id = $(this).data('eliminar');
    $(this).closest('.linea-carrito').fadeTo(150, 0.4);
    Tienda.api('carrito.php', 'eliminar', { producto_id: id }).done(function (r) {
      pintar(r.carrito);
      Tienda.toast(r.mensaje);
    });
  });

  $('#vaciar-carrito').on('click', function () {
    if (!window.confirm('¿Seguro que desea vaciar el carrito?')) { return; }
    Tienda.api('carrito.php', 'vaciar').done(function (r) { pintar(r.carrito); });
  });

  cargar();
})(jQuery);
