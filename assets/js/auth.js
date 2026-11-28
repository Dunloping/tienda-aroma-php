/* ==================================================================
   auth.js — login y registro por AJAX con validación en el cliente
   ================================================================== */
(function ($) {
  'use strict';

  var soloLetras = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s'-]{2,60}$/;

  var reglas = {
    nombre: function (v) {
      if (v.length < 2) { return 'El nombre debe tener al menos 2 letras.'; }
      return soloLetras.test(v) || 'El nombre solo debe contener letras.';
    },
    apellido: function (v) {
      if (v.length < 2) { return 'El apellido debe tener al menos 2 letras.'; }
      return soloLetras.test(v) || 'El apellido solo debe contener letras.';
    },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Ingrese un correo válido.'; },
    telefono: function (v) { return v === '' || /^[0-9+\-\s()]{7,20}$/.test(v) || 'Teléfono no válido. Ej.: 0414-1234567'; },
    password: function (v, $form) {
      if ($form.data('accion') === 'login') { return v !== '' || 'Ingrese su contraseña.'; }
      return (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'Mínimo 8 caracteres, con letras y números.';
    },
    password2: function (v, $form) {
      return v === $form.find('[name="password"]').val() || 'Las contraseñas no coinciden.';
    }
  };

  /** Valida en el navegador antes de enviar; el servidor vuelve a validar. */
  function validar($form) {
    var errores = {};
    $form.find('input[name]').each(function () {
      var regla = reglas[this.name];
      if (!regla) { return; }
      var resultado = regla($.trim($(this).val()), $form);
      if (resultado !== true) { errores[this.name] = resultado; }
    });
    return errores;
  }

  $('#form-login, #form-registro').each(function () {
    var $form = $(this);

    // Quita el error de un campo en cuanto el usuario lo corrige
    $form.on('input', '.control', function () {
      $(this).removeClass('invalido');
      $form.find('[data-error="' + this.name + '"]').text('');
    });

    $form.on('submit', function (evento) {
      evento.preventDefault();
      var errores = validar($form);
      if (!$.isEmptyObject(errores)) {
        Tienda.mostrarErrores($form, errores);
        return;
      }

      var $boton = $form.find('[type="submit"]');
      Tienda.limpiarErrores($form);
      Tienda.cargando($boton, true);

      $.ajax({
        url: Tienda.url('api/auth.php?accion=' + $form.data('accion')),
        method: 'POST',
        data: $form.serialize()
      })
        .done(function (r) {
          Tienda.alerta($form, r.mensaje, 'exito');
          setTimeout(function () { window.location.href = r.redirigir; }, 600);
        })
        .fail(function (xhr) {
          var r = xhr.responseJSON || {};
          if (r.errores) { Tienda.mostrarErrores($form, r.errores); }
          Tienda.alerta($form, r.mensaje || 'No se pudo conectar con el servidor.', 'error');
          Tienda.cargando($boton, false);
        });
    });
  });
})(jQuery);
