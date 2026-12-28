# Gestión de Pedidos Internos — Contexto del Proyecto

## Descripción
Plugin de WordPress para gestión interna de pedidos. Permite crear, editar y hacer seguimiento de pedidos con historial de estados, resguardos imprimibles y página de tracking pública para clientes.

## Stack
- PHP (WordPress plugin)
- jQuery (sin frameworks JS adicionales)
- CSS puro
- MySQL vía `$wpdb`

## Estructura de archivos
```
gestion-pedidos-internos.php        Plugin entry point, constants, hooks
includes/
  class-gpi-activator.php           Activación, tablas DB, migraciones (maybe_upgrade)
  class-gpi-database.php            Toda la lógica de acceso a datos (estático)
  class-gpi-estados.php             Helper para badges de estado (contraste color)
  class-gpi-pedido.php              Generación de número de pedido, URL tracking, enlace de WhatsApp
  class-gpi-qr.php                  Generación de QR para tickets
  class-gpi-print.php               Renderizado del ticket de impresión
  class-gpi-rest.php                API REST (wc-gpi/v1) para el TPV de la tienda: pedidos, stock y tiques
admin/
  class-gpi-admin.php               Menús WP, AJAX handlers, lógica admin
  views/
    lista-pedidos.php               Vista principal con tabla + filtros
    nuevo-pedido.php                Formulario de creación
    editar-pedido.php               Formulario de edición + historial
    ajustes.php                     Config general + gestión estados + etiquetas
    stock.php                       Stock que sube el TPV (gpi_stock)
    tickets.php                     Tiques que sube el TPV (gpi_ventas)
    ticket-detalle.php              Detalle de un tique (líneas y formas de pago)
    informes.php                    Totales, por día, por forma de pago y más vendidos
public/
  class-gpi-public.php              Shortcode [gpi_estado_pedido] para tracking
templates/
  shortcode-tracking.php            Plantilla pública del shortcode
  ticket.php                        Plantilla del ticket imprimible
assets/
  css/admin.css                     Estilos admin
  css/public.css                    Estilos frontend
  js/admin.js                       JS admin (jQuery AJAX)
  js/gpi-escpos.js                  Generador ESC/POS (ticket real + página de prueba, mismo código)
  js/gpi-qz.js                      Conexión QZ Tray, reconexión, errores traducidos
  vendor/qz-tray/qz-tray.js         Librería QZ Tray 2.2.6 (local, sin CDN)
```

## Tablas en la BD
- `{prefix}gpi_pedidos` — pedidos con campos: id, numero, solicitante, descripcion, estado_id, etiqueta_id, notas, creado_por, creado_en, actualizado_en, presupuesto, pagado, telefono, email, wc_customer_id (nullable, enlaza con un cliente de WooCommerce), wc_product_id (nullable, enlaza con un producto)
- `{prefix}gpi_estados` — estados con: id, nombre, slug, color, orden, activo, ocultar_por_defecto
- `{prefix}gpi_etiquetas` — etiquetas con: id, nombre, color, activo
- `{prefix}gpi_historial` — historial de cambios de estado por pedido
- `{prefix}gpi_stock` — stock que sube el TPV, por SKU: sku (único), nombre, stock, precio, actualizado_en
- `{prefix}gpi_ventas` — tiques que sube el TPV: tpv_id (único, evita duplicados si se repite el envío), numero, creado_en, total, es_devolucion, metodos (JSON), lineas (JSON)

## Constantes
- `GPI_VERSION` — versión del plugin
- `GPI_PLUGIN_DIR` — ruta absoluta del directorio
- `GPI_PLUGIN_URL` — URL del directorio

## Permisos
- Capacidad requerida: `manage_woocommerce`
- Rol personalizado `gpi_viewer` para visualización

## AJAX actions (admin)
- `gpi_crear_pedido` — crear pedido nuevo
- `gpi_editar_pedido` — actualizar datos de pedido
- `gpi_cambiar_estado` — cambiar estado de un pedido (registra historial)
- `gpi_eliminar_pedido` — eliminar pedido y su historial
- `gpi_imprimir_ticket` — renderizar ticket (ventana popup)
- `gpi_toggle_pagado` — alterna el campo pagado; si llega `presupuesto` lo guarda también (pedido sin precio aún) y si llega `pagado` fija ese valor en vez de alternar
- `gpi_save_etiqueta` — crear/actualizar etiqueta
- `gpi_delete_etiqueta` — eliminar etiqueta
- `gpi_save_estado_item` — crear/actualizar estado
- `gpi_delete_estado_item` — eliminar estado (rechaza si tiene pedidos)
- `gpi_mover_estado` — reordenar estado (up/down)
- `gpi_buscar_solicitantes` — autocompletar en «Nuevo pedido»/«Editar pedido»: mezcla el historial propio con clientes reales de WooCommerce (`GPI_Database::search_wc_clientes`), marcando los de la tienda para enlazarlos (`wc_customer_id`)
- `gpi_buscar_productos` — autocompletar de producto a enlazar (`wc_product_id`), vía `wc_get_products()`; al elegir uno rellena el presupuesto con su precio si está vacío
- `gpi_ticket_data` — datos JSON de un pedido para el ticket ESC/POS
- `gpi_qz_certificado` / `gpi_qz_firmar` — firma de QZ Tray (certificado de wp-config.php o de Ajustes, ver `GPI_Admin::get_qz_credentials()`)

## admin-post actions
- `gpi_save_settings` — guardar ajustes generales
- `gpi_export_csv` — descargar CSV de pedidos filtrados
- `gpi_qz_cert` — generar / guardar / borrar certificado QZ (`manage_options`)
- `gpi_qz_descargar_cert` — descargar `override.crt` (`manage_options`)

## API REST
- Espacio `wc-gpi/v1` (el prefijo `wc-` hace que valgan las claves REST de WooCommerce)
- La usa el TPV: cambiar rutas o campos rompe la integración
- `POST /stock` — el TPV sube de una vez el stock de los artículos modificados (`GPI_Database::upsert_stock`)
- `POST /ventas` — el TPV sube un tique a la vez; repetir el mismo `id` solo lo actualiza, no lo duplica (`GPI_Database::upsert_venta`)
- `POST /pedidos/{id}` — edita un pedido ya creado (cliente, descripción, presupuesto, teléfono, email, notas, etiqueta): lo mismo que «Editar pedido» en el escritorio, para que el TPV no tenga que entrar en la web (`GPI_Rest::editar`, desde la versión 1.8.0)
- `POST /productos/imagen` — el TPV sube la foto de un artículo (`sku`, `imagen` en base64, `tipo` MIME: jpeg/png/webp); se enlaza por SKU = código de barras con un producto de WooCommerce y se pone como su imagen destacada, sustituyendo a la anterior sin acumular versiones (`GPI_Rest::subir_imagen_producto`, vía `media_handle_sideload`, desde la versión 1.9.0)
- Cada pedido que devuelve la API (`lista`, `detalle`, `crear`, `editar`...) trae un campo `whatsapp` con la URL `wa.me` ya montada (`GPI_Pedido::whatsapp_url`), o `null` si no tiene teléfono

## Flujo de datos principal
1. `plugins_loaded` → `gpi_run()` → `GPI_Activator::maybe_upgrade()` (migraciones) + init Admin + Public
2. Admin pages: `GPI_Admin::page_*()` carga datos con `GPI_Database::*()` e incluye la vista PHP correspondiente
3. AJAX: JS en admin.js envía POST a admin-ajax.php → handler en `GPI_Admin` → `GPI_Database` → JSON response

## Opciones de WordPress (wp_options)
- `gpi_ticket_ancho` — ancho del ticket: '58mm', '80mm', '112mm'
- `gpi_tracking_page_id` — ID de página con el shortcode de tracking
- `gpi_print_metodo` — 'qz' (ESC/POS vía QZ Tray) o 'navegador'
- `gpi_qz_impresora`, `gpi_qz_columnas` (vacío = automático según `gpi_ticket_ancho`), `gpi_qz_codificacion` (cp858|cp850|cp1252), `gpi_qz_codepage` (override ESC t), `gpi_qz_cajon`, `gpi_qz_copias`, `gpi_qz_auto`, `gpi_qz_barcode`, `gpi_qz_iva`
- `gpi_ticket_comercio`, `gpi_ticket_cabecera`, `gpi_ticket_pie` — textos del ticket ESC/POS
- `gpi_qz_cert`, `gpi_qz_key` — certificado y clave privada PEM (autoload = no; la clave nunca se envía al navegador)
- `gpi_whatsapp_mensaje` — plantilla del botón 💬 de un pedido; placeholders `{solicitante}`, `{numero}`, `{descripcion}`, `{presupuesto}`, `{url}` (`GPI_Pedido::whatsapp_url()`)

## Patrones a seguir
- Todo acceso a DB pasa por `GPI_Database` (métodos estáticos)
- Nonce para AJAX: `gpi_nonce` (verificado con `check_ajax_referer`)
- Nonce para admin-post: nombre de la acción
- Sanitización: `sanitize_text_field`, `sanitize_textarea_field`, `sanitize_email`, `absint`, `floatval`
- No usar `echo` directo en vistas — usar `esc_html()`, `esc_attr()`, `esc_url()`
- Migraciones de columnas en `GPI_Activator::maybe_upgrade()`

## Comportamiento especial
- Los estados con `ocultar_por_defecto = 1` (ej. "Listo") se ocultan de la lista por defecto
- Para verlos: usar filtro de estado específico o checkbox "Mostrar listos" en la lista
- El CSV exportado respeta los mismos filtros que la vista actual (estado, etiqueta, búsqueda, mostrar_listos)
- Las etiquetas son opcionales en los pedidos (etiqueta_id nullable)

## Impresión térmica (QZ Tray)
- `GPI_Admin::get_print_settings()` normaliza los ajustes y se exponen al JS como `GPI.qz`
- QZ Tray solo se encola en lista, editar y ajustes (y en nuevo pedido si hay impresión automática)
- Cualquier cambio en el formato del ticket va en `assets/js/gpi-escpos.js` (bloques compartidos por `ticketPedido` y `paginaPrueba`)
- Si QZ falla se muestra un aviso con botón "Imprimir con el navegador" (popup HTML clásico de `GPI_Print`)
