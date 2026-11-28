/* ==================================================================
   app.js — utilidades comunes con jQuery para toda la tienda
   ================================================================== */
(function ($) {
  'use strict';

  var csrf = $('meta[name="csrf-token"]').attr('content');
  var base = $('meta[name="base-url"]').attr('content') || '/';
  var tasaBs = parseFloat($('meta[name="tasa-bs"]').attr('content')) || 928.5454;

  // Todas las peticiones AJAX envían el token CSRF y esperan JSON
  $.ajaxSetup({
    headers: { 'X-CSRF-Token': csrf },
    dataType: 'json'
  });

  var formatoDinero = new Intl.NumberFormat('es-VE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });

  var Tienda = {
    url: function (ruta) {
      return base + String(ruta || '').replace(/^\//, '');
    },

    /**
     * Llama a un endpoint de /api y devuelve la promesa de jQuery.
     * Los errores se muestran automáticamente en un toast.
     */
    api: function (endpoint, accion, datos, metodo) {
      return $.ajax({
        url: Tienda.url('api/' + endpoint + '?accion=' + encodeURIComponent(accion)),
        method: metodo || 'POST',
        data: datos || {}
      }).fail(function (xhr) {
        var respuesta = xhr.responseJSON || {};
        if (xhr.status === 401) {
          var volver = window.location.pathname.split('/').pop() || 'index.php';
          window.location.href = Tienda.url('login.php?volver=' + encodeURIComponent(volver));
          return;
        }
        if (!respuesta.errores) {
          Tienda.toast(respuesta.mensaje || 'No se pudo conectar con el servidor.', 'error');
        }
      });
    },

    tasa: tasaBs,

    bs: function (montoUsd) {
      return 'BsS ' + formatoDinero.format((Number(montoUsd) || 0) * tasaBs);
    },

    usd: function (montoUsd) {
      return '$' + formatoDinero.format(Number(montoUsd) || 0);
    },

    dinero: function (montoUsd) {
      return Tienda.bs(montoUsd);
    },

    precioHtml: function (montoUsd, enLinea) {
      var cls = enLinea ? 'precio-ref precio-ref-inline' : 'precio-ref';
      return '<span class="precio">' + Tienda.bs(montoUsd) + '</span>' +
        '<span class="' + cls + '">Ref. ' + Tienda.usd(montoUsd) + '</span>';
    },

    escapar: function (texto) {
      return $('<div>').text(texto == null ? '' : String(texto)).html();
    },

    toast: function (mensaje, tipo) {
      var $toast = $('<div class="toast" role="status">')
        .addClass(tipo ? 'toast-' + tipo : '')
        .text(mensaje)
        .appendTo('#toasts');
      setTimeout(function () {
        $toast.fadeOut(300, function () { $toast.remove(); });
      }, 3200);
    },

    actualizarContador: function (cantidad) {
      $('[data-carrito-contador]')
        .text(cantidad)
        .removeClass('rebote')
        .each(function () { void this.offsetWidth; })
        .addClass('rebote');
    },

    cargando: function ($boton, activo) {
      $boton.toggleClass('cargando', activo).prop('disabled', activo);
    },

    /** Pinta los errores de validación devueltos por el servidor. */
    mostrarErrores: function ($form, errores) {
      Tienda.limpiarErrores($form);
      $.each(errores || {}, function (campo, mensaje) {
        var $control = $form.find('[name="' + campo + '"]');
        $control.addClass('invalido');
        $form.find('[data-error="' + campo + '"]').text(mensaje);
      });
      $form.find('.invalido').first().trigger('focus');
    },

    limpiarErrores: function ($form) {
      $form.find('.invalido').removeClass('invalido');
      $form.find('[data-error]').text('');
      $form.find('[data-alerta]').addClass('oculto').text('');
    },

    alerta: function ($form, mensaje, tipo) {
      $form.find('[data-alerta]')
        .removeClass('oculto alerta-error alerta-exito alerta-info')
        .addClass('alerta-' + (tipo || 'error'))
        .text(mensaje);
    }
  };

  window.Tienda = Tienda;

  /* ---------- Menú móvil ---------- */
  $('.navbar-toggle').on('click', function () {
    var $menu = $('#menu-principal').toggleClass('abierto');
    $(this).attr('aria-expanded', $menu.hasClass('abierto'));
  });

  /* ---------- Botones "Agregar al carrito" (en cualquier página) ---------- */
  $(document).on('click', '[data-agregar]', function () {
    var $boton = $(this);
    var $cantidad = $($boton.data('cantidad') || null);
    var cantidad = $cantidad.length ? parseInt($cantidad.val(), 10) || 1 : 1;

    Tienda.cargando($boton, true);
    Tienda.api('carrito.php', 'agregar', {
      producto_id: $boton.data('agregar'),
      cantidad: cantidad
    })
      .done(function (r) {
        Tienda.actualizarContador(r.carrito.cantidad);
        Tienda.toast(r.mensaje, 'exito');
      })
      .always(function () { Tienda.cargando($boton, false); });
  });

  /* ---------- Selectores de cantidad (− / +) ---------- */
  $(document).on('click', '.cantidad [data-paso]', function () {
    var $input = $(this).siblings('input');
    var max = parseInt($input.attr('max'), 10) || 99;
    var valor = (parseInt($input.val(), 10) || 1) + parseInt($(this).data('paso'), 10);
    $input.val(Math.min(Math.max(valor, 1), max)).trigger('change');
  });

  /* ---------- Cerrar modales ---------- */
  $(document).on('click', '[data-cerrar-modal]', function () {
    $(this).closest('.modal').removeClass('abierto');
  });
  $(document).on('click', '.modal', function (evento) {
    if (evento.target === this) { $(this).removeClass('abierto'); }
  });
  $(document).on('keydown', function (evento) {
    if (evento.key === 'Escape') { $('.modal.abierto').removeClass('abierto'); }
  });
})(jQuery);
