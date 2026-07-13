# Changelog

## 2.10.0

- Añadidas acciones reutilizables en envíos programados y completados: usar como plantilla, visualizar email, copiar auditoría y ver logs.
- Reducido el payload de Action Scheduler para envíos programados con emails grandes.
- Reorganizado el panel de envío para mostrar configuración, estimación y acciones junto al editor.
- Movido el botón de visualizar email actual junto a la acción de envío.
- Ocultado el label visible del campo de fecha y hora programada.

## 2.9.1

- Añadido botón Cancelar en el listado React de envíos programados pendientes.
- La cancelación usa el endpoint AJAX existente y recarga el listado para permitir borrar después.

## 2.9.0

- Añadido soporte multiidioma (i18n) al panel admin: español (es_ES) e inglés (en_US), con inglés como fallback para locales no soportados.
- Integrado `wp_set_script_translations()` en los dos puntos de enqueue del admin React (panel principal y Editor de emails).
- Corregido `load_plugin_textdomain()` con filtros `plugin_locale` (PHP) para el fallback de idioma.
- Traducidas 329 strings del admin (React y PHP) con archivos `.pot`, `.po`, `.mo` y `.json` en `languages/`.

## 2.8.0

- Añadida fuente de audiencia Newsletter: integración con listas públicas y privadas del plugin Newsletter.
- Integrada Newsletter en selector, búsqueda, conteo, preview, audiencia global y envíos masivos.
- Limitada la resolución de destinatarios Newsletter a suscriptores con estado confirmado (`C`).
- QA completada: 8 puntos de validación con Newsletter activo.

## 2.7.0

- Consolidada la versión dev `2.6.0.1` con nuevas fuentes de audiencia externas.
- Añadida fuente de audiencia MailPoet usando la API pública de MailPoet.
- Incluidas listas MailPoet normales y listas predeterminadas/privadas de usuarios WordPress y clientes WooCommerce.
- Limitada la resolución de destinatarios MailPoet a suscriptores con estado `subscribed`.
- Integrada MailPoet en selector, búsqueda, conteo, preview, audiencia global y envíos dinámicos.
- Añadida fuente de audiencia AcyMailing usando listas y suscriptores activos.
- Integrada AcyMailing en selector, búsqueda, conteo, preview, audiencia global y envíos dinámicos.
- Añadidas fuentes de audiencia FluentCRM para listas y tags, limitadas a contactos con estado `subscribed`.

## 2.6.0

- Añadido sistema de toasts en el admin React para mensajes principales del panel.
- Sustituidas alertas bloqueantes en preview, envío y logs por notificaciones no intrusivas.
- Añadidos estilos `.pbm-admin-toast` con namespace propio y estados `success`, `error` y `warning`.
- Añadida accesibilidad básica con `aria-live`, `aria-atomic` y `role="alert"`.

## 2.5.0

- Añadida audiencia programada fija/dinámica: el modo dinámico recalcula destinatarios al ejecutar y conserva el snapshot final.
- Añadido resumen legible de audiencia en `pbm_delivery_meta_{id}` con modo, conteos, fuentes, manuales, exclusiones y resumen final.
- Añadido log básico por destinatario en `pbm_delivery_events_{id}` con email, estado, timestamp, error técnico básico y lote.
- Mejorada la vista de logs para mostrar resumen por lote y eventos por destinatario.
- Añadida limpieza de eventos al borrar envíos individuales o en masa.

## 2.4.0

- Añadidos shortcodes de broadcast: `{customer_name}`, `{first_name}`, `{last_name}`, `{email}` y `{current_date}`.
- `{customer_name}` ahora intenta resolver datos del usuario por email cuando la fuente no trae nombre.
- Añadidos selectores TinyMCE de fuente, tamaño, color de texto y color de fondo.
- Corregida la toolbar del editor para evitar selector de color duplicado/separado.
- Añadidos estilos inline para `h1` y `h2` en emails HTML.

## 2.3.0

- Mejorado el tratamiento de HTML de broadcast para conservar mejor el espaciado visual en clientes de email.
- Añadida limpieza de saltos automáticos entre bloques HTML y listas.
- Añadida conversión de espacios manuales del editor en espaciadores inline seguros para email.
- Ajustado el margen de párrafos en emails HTML.
- Añadido estado `failed` para envíos con fallo de registro de logs.
- Permitido borrar envíos fallidos y envíos en ejecución sin acciones pendientes.
- Las plantillas de mensaje ahora guardan y cargan asunto + body.

## 2.2.0

- Consolidada la gestión de Broadcast Lists reutilizables.
- Consolidada la exclusión temporal de destinatarios desde la vista previa.
- Corregido el cierre de envíos instantáneos para que lleguen a Completado.
- Añadida opción para enviar HTML sin plantilla global de WP HTML Mail.
- Añadidas plantillas de mensaje para guardar, cargar y borrar solo el body del email.
- Añadidos bloques rápidos para insertar imagen, botón, bloque destacado y separador en el editor.
- Añadida selección de imagen desde la biblioteca de medios de WordPress.
- Añadidos selectores de color para botones, bloques destacados y separadores.
- Añadida configuración de altura y margen para separadores.
- Reorganizada la UI de plantillas debajo del botón Enviar Emails.

## 2.1.2

- Añadidas plantillas de mensaje para guardar, cargar y borrar solo el body del email.
- Añadidos bloques rápidos para insertar imagen, botón, bloque destacado y separador en el editor.
- Añadida selección de imagen desde la biblioteca de medios de WordPress.
- Añadidos selectores de color para botones, bloques destacados y separadores.
- Añadida configuración de altura y margen para separadores.
- Reorganizada la UI de plantillas debajo del botón Enviar Emails.

## 2.1.1

- Añadida gestión de Broadcast Lists para guardar, reutilizar, renombrar y actualizar listas de destinatarios.
- Añadida exclusión temporal de emails desde la vista previa antes de enviar.
- Ocultadas fuentes no disponibles o sin datos, incluyendo Mail Mint y Broadcast Lists vacías.
- Corregido el cierre de envíos instantáneos para que pasen de En ejecución a Completado al finalizar los lotes.
- Añadida opción para enviar HTML sin plantilla global, evitando el wrapper de WP HTML Mail cuando se marque.
- Movido el checkbox de HTML sin plantilla global justo antes del botón Enviar Emails.

## 2.1.0

- Añadida documentación comercial interna con landing visual para posicionar Woo Broadcast Mailer con más claridad.
- El mensaje comercial separa el plugin en dos bloques: broadcast puntual y editor de strings de emails WooCommerce.
- Aclarado el posicionamiento: no es un plugin de newsletter, sino una capa operativa para envíos puntuales y control de textos.
- Incluidos casos de uso reales para compradores, listas externas, emails manuales y comunicación operativa.

## 2.0.3

- Consolidada la versión dev `2.0.2.1` como release estable.
- Mejorado el Email String Editor para localizar strings de emails WooCommerce en plantillas block y clases de email.
- Añadido soporte para overrides de `additional_content` en emails WooCommerce, incluyendo textos con `{store_email}` y `%s`.
- Corregida la aplicación del texto dinámico del footer de emails WooCommerce.
- Añadido modo ocultar texto en overrides del editor de emails.
- Mejorada la UI de resultados del editor con tarjetas por string y build actualizado.

## 2.0.2

- Consolidada la serie dev `2.0.1.1` a `2.0.1.9` en una release estable.
- Añadidas comprobaciones obligatorias de Action Scheduler y aviso de estado en admin.
- Mejorada la gestión real de estados/logs de envíos programados.
- Conservado el snapshot de destinatarios hasta completar o eliminar el envío.
- Añadida protección de preview obsoleta cuando cambia audiencia o configuración relevante.
- Corregida la invalidación de preview al activar programación o cambiar fecha/hora.
- Escapado seguro de `{customer_name}` y validación de email destino.
- Borrado seguro de envíos limitado a estados completados o cancelados.
- Añadido fallback HPOS para destinatarios por producto cuando la tabla lookup no devuelve resultados.
- Añadido Email String Editor bajo WooCommerce con interfaz React, búsqueda multiidioma, edición por idioma y compatibilidad de lectura legacy.
- Activada aplicación real de overrides del Email String Editor solo durante render de emails WooCommerce.
- Ajustada la UI admin: layout de audiencia, acceso al Editor de emails, headers y coherencia visual.
- Endurecido el workflow de release para generar un ZIP limpio sin `_dev/`, `node_modules/`, `src/`, `package.json`, `package-lock.json`, cachés ni archivos locales.

## 2.0.0

- Migración principal del panel admin a React para el flujo operativo completo.
- Limpieza del bloque legacy de selector/preview/envío en el admin.
- Flujo de audiencia global combinada: producto, rol, Mail Mint y emails manuales.
- Selector por fuente con multi-selección y búsqueda AJAX.
- Lista global de audiencias con recuentos por origen.
- Resumen dinámico de audiencia: bruto, únicos y duplicados.
- Vista previa React de destinatarios únicos mediante endpoint AJAX.
- Flujo React de envío instantáneo y programado.
- Integración estable del editor clásico `wp_editor` dentro del panel React.
- Validaciones backend para audiencia global sin exigir selectores legacy.
- Gestión de envíos y logs en cards React.
- Ordenación, selección por página, borrado masivo y paginación de logs.
- Badges de estado para `pending`, `running`, `completed` y `cancelled`.
- Total de mensajes por card con fallback para históricos.
- Ajustes visuales alineados con estilo 22MW.

## 1.1.0

- Flujo unificado de envío instantáneo/programado en una sola pantalla.
- Capa extensible de fuentes de destinatarios.
- Integración Mail Mint fase 1.
- Vista previa por fuente con emails únicos.
- Gestión básica de envíos y logs.
- Refuerzo de seguridad y validaciones.

## 1.0.9

- Filtrado de destinatarios por idioma de pedido usando WPML.

## 1.0.8.4

- Filtro de compradores por idioma WPML.

## 1.0.8.3

- Reversión de vista previa sin AJAX.

## 1.0.8.2

- Vista previa sin AJAX para evitar límites del servidor.

## 1.0.8.1

- Soporte WPML para IDs traducidos y etiqueta de idioma.

## 1.0.8

- Prueba de flujo de actualización automática.

## 1.0.7

- Release de prueba para asset automático.

## 1.0.6

- Uso del ZIP de release para conservar el nombre de carpeta.

## 1.0.5

- Descarga por ZIP de tag GitHub para actualizaciones.

## 1.0.4

- Versión visible en el título del admin.

## 1.0.3

- Updater mediante GitHub Releases.

## 1.0.2

- Limpieza opcional al desinstalar.

## 1.0.1

- Preparación de publicación pública.
- Requisitos, licencia y text domain alineados.
- Saltos de línea preservados en emails.
