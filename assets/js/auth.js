/* ==================================================================
   auth.js — Controlador OOP de login y registro con validación + AJAX
   ================================================================== */
(function ($) {
  'use strict';

  class AuthController {
    constructor($form) {
      this.$form = $form;
      this.soloLetras = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s'-]{2,60}$/;
      this.reglas = {
        nombre: (v) => v.length < 2 ? 'El nombre debe tener al menos 2 letras.' : (this.soloLetras.test(v) || 'El nombre solo debe contener letras.'),
        apellido: (v) => v.length < 2 ? 'El apellido debe tener al menos 2 letras.' : (this.soloLetras.test(v) || 'El apellido solo debe contener letras.'),
        email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Ingrese un correo válido.',
        telefono: (v) => v === '' || /^[0-9+\-\s()]{7,20}$/.test(v) || 'Teléfono no válido. Ej.: 0414-1234567',
        password: (v) => {
          if (this.$form.data('accion') === 'login') { return v !== '' || 'Ingrese su contraseña.'; }
          return (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'Mínimo 8 caracteres, con letras y números.';
        },
        password2: (v) => v === this.$form.find('[name="password"]').val() || 'Las contraseñas no coinciden.'
      };
      this.enlazarEventos();
    }

    validar() {
      var errores = {};
      var self = this;
      this.$form.find('input[name]').each(function () {
        var regla = self.reglas[this.name];
        if (!regla) { return; }
        var res = regla($.trim($(this).val()));
        if (res !== true) { errores[this.name] = res; }
      });
      return errores;
    }

    enlazarEventos() {
      var self = this;
      this.$form.on('input', '.control', function () {
        $(this).removeClass('invalido');
        self.$form.find('[data-error="' + this.name + '"]').text('');
      });

      this.$form.on('submit', function (evento) {
        evento.preventDefault();
        var errores = self.validar();
        if (!$.isEmptyObject(errores)) {
          Tienda.mostrarErrores(self.$form, errores);
          return;
        }

        var $boton = self.$form.find('[type="submit"]');
        Tienda.limpiarErrores(self.$form);
        Tienda.cargando($boton, true);

        $.ajax({
          url: Tienda.url('api/auth.php?accion=' + self.$form.data('accion')),
          method: 'POST',
          data: self.$form.serialize()
        })
          .done(function (r) {
            Tienda.alerta(self.$form, r.mensaje, 'exito');
            setTimeout(function () { window.location.href = r.redirigir; }, 600);
          })
          .fail(function (xhr) {
            var r = xhr.responseJSON || {};
            if (r.errores) { Tienda.mostrarErrores(self.$form, r.errores); }
            Tienda.alerta(self.$form, r.mensaje || 'No se pudo conectar con el servidor.', 'error');
            Tienda.cargando($boton, false);
          });
      });
    }
  }

  $('#form-login, #form-registro').each(function () {
    new AuthController($(this));
  });
})(jQuery);
