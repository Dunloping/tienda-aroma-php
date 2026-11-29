/* ==================================================================
   app.js — Núcleo OOP (ES6 Class + jQuery AJAX) para toda la tienda
   ================================================================== */
(function ($) {
  'use strict';

  class TiendaApp {
    constructor() {
      this.csrf = $('meta[name="csrf-token"]').attr('content') || '';
      this.base = $('meta[name="base-url"]').attr('content') || '/';
      this.tasa = parseFloat($('meta[name="tasa-bs"]').attr('content')) || 928.5454;
      this.formatoDinero = new Intl.NumberFormat('es-VE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });

      $.ajaxSetup({
        headers: { 'X-CSRF-Token': this.csrf },
        dataType: 'json'
      });

      this.inicializarEventosGlobales();
    }

    url(ruta) {
      return this.base + String(ruta || '').replace(/^\//, '');
    }

    api(endpoint, accion, datos, metodo) {
      var self = this;
      return $.ajax({
        url: self.url('api/' + endpoint + '?accion=' + encodeURIComponent(accion)),
        method: metodo || 'POST',
        data: datos || {}
      }).fail(function (xhr) {
        var respuesta = xhr.responseJSON || {};
        if (xhr.status === 401) {
          var volver = window.location.pathname.split('/').pop() || 'index.php';
          window.location.href = self.url('login.php?volver=' + encodeURIComponent(volver));
          return;
        }
        if (!respuesta.errores) {
          self.toast(respuesta.mensaje || 'No se pudo conectar con el servidor.', 'error');
        }
      });
    }

    bs(montoUsd) {
      return 'BsS ' + this.formatoDinero.format((Number(montoUsd) || 0) * this.tasa);
    }

    usd(montoUsd) {
      return '$' + this.formatoDinero.format(Number(montoUsd) || 0);
    }

    dinero(montoUsd) {
      return this.bs(montoUsd);
    }

    precioHtml(montoUsd, enLinea) {
      var cls = enLinea ? 'precio-ref precio-ref-inline' : 'precio-ref';
      return '<span class="precio">' + this.bs(montoUsd) + '</span>' +
        '<span class="' + cls + '">Ref. ' + this.usd(montoUsd) + '</span>';
    }

    escapar(texto) {
      return $('<div>').text(texto == null ? '' : String(texto)).html();
    }

    toast(mensaje, tipo) {
      var $toast = $('<div class="toast" role="status">')
        .addClass(tipo ? 'toast-' + tipo : '')
        .text(mensaje)
        .appendTo('#toasts');
      setTimeout(function () {
        $toast.fadeOut(300, function () { $toast.remove(); });
      }, 3200);
    }

    actualizarContador(cantidad) {
      $('[data-carrito-contador]')
        .text(cantidad)
        .removeClass('rebote')
        .each(function () { void this.offsetWidth; })
        .addClass('rebote');
    }

    cargando($boton, activo) {
      $boton.toggleClass('cargando', activo).prop('disabled', activo);
    }

    mostrarErrores($form, errores) {
      this.limpiarErrores($form);
      $.each(errores || {}, function (campo, mensaje) {
        $form.find('[name="' + campo + '"]').addClass('invalido');
        $form.find('[data-error="' + campo + '"]').text(mensaje);
      });
      $form.find('.invalido').first().trigger('focus');
    }

    limpiarErrores($form) {
      $form.find('.invalido').removeClass('invalido');
      $form.find('[data-error]').text('');
      $form.find('[data-alerta]').addClass('oculto').text('');
    }

    alerta($form, mensaje, tipo) {
      $form.find('[data-alerta]')
        .removeClass('oculto alerta-error alerta-exito alerta-info')
        .addClass('alerta-' + (tipo || 'error'))
        .text(mensaje);
    }

    inicializarEventosGlobales() {
      var self = this;

      $('.navbar-toggle').on('click', function () {
        var $menu = $('#menu-principal').toggleClass('abierto');
        $(this).attr('aria-expanded', $menu.hasClass('abierto'));
      });

      $(document).on('click', '[data-agregar]', function () {
        var $boton = $(this);
        var $cantidad = $($boton.data('cantidad') || null);
        var cantidad = $cantidad.length ? parseInt($cantidad.val(), 10) || 1 : 1;

        self.cargando($boton, true);
        self.api('carrito.php', 'agregar', {
          producto_id: $boton.data('agregar'),
          cantidad: cantidad
        })
          .done(function (r) {
            self.actualizarContador(r.carrito.cantidad);
            self.toast(r.mensaje, 'exito');
          })
          .always(function () { self.cargando($boton, false); });
      });

      $(document).on('click', '.cantidad [data-paso]', function () {
        var $input = $(this).siblings('input');
        var max = parseInt($input.attr('max'), 10) || 99;
        var valor = (parseInt($input.val(), 10) || 1) + parseInt($(this).data('paso'), 10);
        $input.val(Math.min(Math.max(valor, 1), max)).trigger('change');
      });

      $(document).on('click', '[data-cerrar-modal]', function () {
        $(this).closest('.modal').removeClass('abierto');
      });
      $(document).on('click', '.modal', function (evento) {
        if (evento.target === this) { $(this).removeClass('abierto'); }
      });
      $(document).on('keydown', function (evento) {
        if (evento.key === 'Escape') { $('.modal.abierto').removeClass('abierto'); }
      });
    }
  }

  window.TiendaApp = TiendaApp;
  window.Tienda = new TiendaApp();
})(jQuery);
