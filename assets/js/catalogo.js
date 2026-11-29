/* ==================================================================
   catalogo.js — Controlador OOP de filtros, orden y paginación AJAX
   ================================================================== */
(function ($) {
  'use strict';

  class CatalogoController {
    constructor() {
      this.$form = $('#form-filtros');
      this.$lista = $('#lista-productos');
      this.$paginacion = $('#paginacion');
      this.$resumen = $('#resumen-resultados');
      this.paginaActual = 1;
      this.peticion = null;
      this.temporizador = null;
      this.enlazarEventos();
      this.cargar(1);
    }

    tarjeta(p) {
      var insignia = '';
      if (p.stock <= 0) {
        insignia = '<span class="insignia insignia-error">Agotado</span>';
      } else if (p.destacado) {
        insignia = '<span class="insignia insignia-acento">Favorito</span>';
      }

      return (
        '<article class="tarjeta tarjeta-elevable producto">' +
          '<a class="producto-imagen" href="' + p.url + '">' + insignia +
            '<img src="' + p.imagen + '" alt="' + Tienda.escapar(p.nombre) + '" loading="lazy">' +
          '</a>' +
          '<div class="producto-cuerpo">' +
            '<span class="producto-marca">' + Tienda.escapar(p.marca) + ' · ' + Tienda.escapar(p.presentacion) + '</span>' +
            '<h3 class="producto-nombre"><a href="' + p.url + '">' + Tienda.escapar(p.nombre) + '</a></h3>' +
            '<div class="producto-pie">' +
              '<div>' + Tienda.precioHtml(p.precio) + '</div>' +
              '<button class="btn btn-primario btn-sm" type="button" data-agregar="' + p.id + '"' +
                (p.stock <= 0 ? ' disabled' : '') + '>Agregar</button>' +
            '</div>' +
          '</div>' +
        '</article>'
      );
    }

    esqueletos() {
      var html = '';
      for (var i = 0; i < 6; i++) {
        html += '<div class="esqueleto" style="height:340px"></div>';
      }
      this.$lista.html(html);
    }

    pintarPaginacion(pagina, paginas) {
      if (paginas <= 1) { this.$paginacion.empty(); return; }
      var html = '<button class="btn btn-claro btn-sm" data-pagina="' + (pagina - 1) + '"' +
        (pagina === 1 ? ' disabled' : '') + '>&laquo;</button>';
      for (var i = 1; i <= paginas; i++) {
        html += '<button class="btn btn-claro btn-sm' + (i === pagina ? ' activo' : '') +
          '" data-pagina="' + i + '">' + i + '</button>';
      }
      html += '<button class="btn btn-claro btn-sm" data-pagina="' + (pagina + 1) + '"' +
        (pagina === paginas ? ' disabled' : '') + '>&raquo;</button>';
      this.$paginacion.html(html);
    }

    actualizarUrl() {
      var parametros = new URLSearchParams();
      var categoria = this.$form.find('[name="categoria"]:checked').val();
      var q = this.$form.find('[name="q"]').val();
      if (categoria) { parametros.set('categoria', categoria); }
      if (q) { parametros.set('q', q); }
      var consulta = parametros.toString();
      history.replaceState(null, '', window.location.pathname + (consulta ? '?' + consulta : ''));
    }

    cargar(pagina) {
      var self = this;
      this.paginaActual = pagina || 1;
      if (this.peticion) { this.peticion.abort(); }
      this.esqueletos();

      this.peticion = $.ajax({
        url: Tienda.url('api/productos.php?accion=listar'),
        method: 'GET',
        data: this.$form.serialize() + '&pagina=' + this.paginaActual
      })
        .done(function (r) {
          if (!r.productos.length) {
            self.$lista.html('<div class="sin-resultados" style="grid-column:1/-1">' +
              '<h3>No encontramos productos</h3><p>Prueba con otros filtros.</p></div>');
          } else {
            self.$lista.html($.map(r.productos, function (p) { return self.tarjeta(p); }).join(''));
          }
          self.$resumen.text(r.total + (r.total === 1 ? ' producto' : ' productos'));
          self.pintarPaginacion(r.pagina, r.paginas);
          self.actualizarUrl();
        })
        .fail(function (xhr, estado) {
          if (estado === 'abort') { return; }
          self.$lista.html('<div class="alerta alerta-error" style="grid-column:1/-1">' +
            'No se pudo cargar el catálogo. Intente de nuevo.</div>');
        });
    }

    enlazarEventos() {
      var self = this;
      this.$form.on('change', 'input[type="radio"], input[type="checkbox"], select', function () {
        var $radio = self.$form.find('[name="categoria"]:checked');
        $('[data-titulo-categoria]').text($radio.data('nombre') || 'Todo el catálogo');
        self.cargar(1);
      });

      this.$form.on('input', 'input[type="number"]', function () {
        clearTimeout(self.temporizador);
        var min = parseFloat(self.$form.find('[name="precio_min"]').val());
        var max = parseFloat(self.$form.find('[name="precio_max"]').val());
        var $err = $('#error-rango-precio');

        if ((!isNaN(min) && min < 0) || (!isNaN(max) && max < 0)) {
          $err.text('Los precios no pueden ser negativos.');
          return;
        }
        if (!isNaN(min) && !isNaN(max) && min > max) {
          $err.text('El mínimo no puede superar al máximo.');
          return;
        }
        $err.text('');
        self.temporizador = setTimeout(function () { self.cargar(1); }, 450);
      });

      $('#orden').on('change', function () { self.cargar(1); });

      this.$form.on('reset', function () {
        setTimeout(function () {
          self.$form.find('[name="categoria"][value=""]').prop('checked', true);
          $('[data-titulo-categoria]').text('Todo el catálogo');
          $('#error-rango-precio').text('');
          self.cargar(1);
        }, 0);
      });

      this.$form.on('submit', function (evento) { evento.preventDefault(); });

      $('#quitar-busqueda').on('click', function () {
        self.$form.find('[name="q"]').val('');
        $('#busqueda-global').val('');
        $('#aviso-busqueda').slideUp(200);
        self.cargar(1);
      });

      this.$paginacion.on('click', '[data-pagina]', function () {
        self.cargar(parseInt($(this).data('pagina'), 10));
        $('html, body').animate({ scrollTop: $('.catalogo').offset().top - 90 }, 250);
      });

      $('#boton-filtros').on('click', function () {
        $('#filtros').toggleClass('abierto');
      });
    }
  }

  new CatalogoController();
})(jQuery);
