/* ==================================================================
   checkout.js — dirección, método de pago y confirmación por AJAX
   ================================================================== */
(function ($) {
  'use strict';

  var $form = $('#form-checkout');
  var $nueva = $('#nueva-direccion');

  function usaDireccionNueva() {
    return $form.find('[name="direccion_id"]:checked').val() === '0';
  }

  // Muestra el formulario de dirección nueva solo cuando se elige esa opción
  $form.on('change', '[name="direccion_id"]', function () {
    if (usaDireccionNueva()) {
      $nueva.removeClass('oculto').hide().slideDown(200);
    } else {
      $nueva.slideUp(200, function () { $nueva.addClass('oculto'); });
    }
    $form.find('[data-error="direccion_id"]').text('');
  });

  $form.on('change', '[name="metodo_pago"]', function () {
    $form.find('[data-error="metodo_pago"]').text('');
  });

  $form.on('input', '.control', function () {
    $(this).removeClass('invalido');
    $form.find('[data-error="' + this.name + '"]').text('');
  });

  function validar() {
    var errores = {};
    if (!$form.find('[name="metodo_pago"]:checked').length) {
      errores.metodo_pago = 'Seleccione un método de pago.';
    }
    if (usaDireccionNueva()) {
      if ($.trim($('#direccion').val()).length < 8) { errores.direccion = 'Indique la dirección completa.'; }
      if ($.trim($('#ciudad').val()).length < 2) { errores.ciudad = 'Indique la ciudad.'; }
      if ($.trim($('#estado').val()).length < 2) { errores.estado = 'Indique el estado.'; }
      var cp = $.trim($('#codigo_postal').val());
      if (cp && !/^\d{4,6}$/.test(cp)) { errores.codigo_postal = 'Código postal de 4 a 6 dígitos.'; }
    }
    return errores;
  }

  $form.on('submit', function (evento) {
    evento.preventDefault();

    var errores = validar();
    if (!$.isEmptyObject(errores)) {
      Tienda.mostrarErrores($form, errores);
      return;
    }

    var $boton = $form.find('[type="submit"]');
    Tienda.limpiarErrores($form);
    Tienda.cargando($boton, true);

    $.ajax({
      url: Tienda.url('api/pedidos.php?accion=crear'),
      method: 'POST',
      data: $form.serialize()
    })
      .done(function (r) {
        Tienda.actualizarContador(0);
        Tienda.alerta($form, r.mensaje, 'exito');
        window.location.href = r.redirigir;
      })
      .fail(function (xhr) {
        var r = xhr.responseJSON || {};
        if (r.errores) { Tienda.mostrarErrores($form, r.errores); }
        Tienda.alerta($form, r.mensaje || 'No se pudo registrar el pedido.', 'error');
        $('html, body').animate({ scrollTop: $form.offset().top - 100 }, 250);
        Tienda.cargando($boton, false);
      });
  });
})(jQuery);
