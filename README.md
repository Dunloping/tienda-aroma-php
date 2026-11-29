# Aroma & Código — Tienda Online en PHP + MySQL

Portal de comercio electrónico para venta de café de especialidad, molinos y métodos de preparación, desarrollado en **PHP 8 + PDO**, **MySQL/MariaDB** (7 tablas relacionadas), **framework CSS propio** (`assets/css/aroma.css`), **jQuery AJAX** y **JavaScript**.

## Estructura de la base de datos (7 tablas relacionadas)

1. `categorias` — categorías del catálogo (`1:N` con `productos`).
2. `marcas` — tostadores/marcas (`1:N` con `productos`).
3. `productos` — catálogo de productos (`FK` a `categorias` y `marcas`).
4. `clientes` — usuarios registrados y administradores (`1:N` con `direcciones` y `pedidos`).
5. `direcciones` — direcciones de envío por cliente (`FK` a `clientes`).
6. `pedidos` — órdenes de compra (`FK` a `clientes` y `direcciones`).
7. `detalle_pedido` — líneas de cada pedido (`FK` a `pedidos` y `productos`, relación `N:M`).

El script completo con datos de ejemplo se encuentra en `database/tienda_aroma.sql`.

## Instalación en XAMPP (Windows / Linux / macOS)

1. Copie la carpeta `tienda-aroma-php` dentro de `htdocs/` (por ejemplo `C:\xampp\htdocs\tienda-aroma-php`).
2. Inicie **Apache** y **MySQL** en el panel de control de XAMPP.
3. Abra **phpMyAdmin** (`http://localhost/phpmyadmin`), vaya a la pestaña **Importar**, seleccione `database/tienda_aroma.sql` y ejecute. Esto crea la base de datos `tienda_aroma`, las 7 tablas y los datos de prueba.
4. Si su usuario de MySQL tiene contraseña o puerto distinto a `3306`, edite `config/config.php`.
5. Visite `http://localhost/tienda-aroma-php/`.

## Cuentas de prueba

- **Cliente:** `cliente@demo.com` / `Cliente123!`
- **Administrador:** `admin@aromaycodigo.com` / `Admin123!`

## Arquitectura Orientada a Objetos (Unidad III — Expo 360)

- **Backend OOP (`src/` con autocargador `src/autoload.php`):**
  - `Aroma\Core\Conexion`: Singleton PDO para MySQL/MariaDB.
  - `Aroma\Core\Validador`: validación reutilizable de tipos, longitudes, correos, teléfonos, contraseñas y rangos.
  - `Aroma\Core\RespuestaJson`: respuestas HTTP JSON estandarizadas.
  - `Aroma\Models\ProductoRepositorio`, `ClienteRepositorio`: encapsulación de consultas PDO preparadas.
  - `Aroma\Services\TasaBcvService`: consumo del portal oficial del BCV (`https://www.bcv.org.ve/`) con caché de 6 horas.
- **Frontend OOP (`assets/js/`):**
  - `TiendaApp` (`app.js`), `CatalogoController` (`catalogo.js`), `AuthController` (`auth.js`) usando clases ES6 + jQuery AJAX.
- **APIs JSON (`api/`):**
  - `api/productos.php`, `api/carrito.php`, `api/auth.php`, `api/pedidos.php`, `api/admin.php` y `api/tasa.php` (tasa oficial BCV en tiempo real).

## Funcionalidades principales

- **Framework CSS propio (`assets/css/aroma.css`):** sistema de tokens (variables CSS), grid responsive, utilidades, botones, tarjetas, formularios, alertas, insignias, tablas, navbar, modales, toasts y skeletons.
- **Catálogo dinámico (jQuery AJAX):** filtros por categoría, marca, tipo de tueste, rango de precio, búsqueda, ordenamiento y paginación sin recargar (`api/productos.php`).
- **Carrito en sesión (jQuery AJAX):** agregar, actualizar cantidad, eliminar y vaciar con cálculo de envío gratis (`api/carrito.php`).
- **Autenticación y checkout:** registro/login con `password_hash` y protección CSRF; confirmación de pedido en transacción SQL (`FOR UPDATE`) que descuenta stock (`api/auth.php`, `api/pedidos.php`).
- **Mi cuenta y Panel Admin:** historial de pedidos con detalle en modal y cancelación con devolución de stock; CRUD de productos y actualización de estado de pedidos (`admin/index.php`, `api/admin.php`).
