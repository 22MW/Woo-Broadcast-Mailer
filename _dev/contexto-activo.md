# Contexto activo

## En desarrollo: Integración Newsletter (2026-07-07)

**Status:** IMPLEMENTADO — pendiente QA manual y decisión de commit/versión
**Target versión:** 2.8.0-dev

### Archivos tocados
- `includes/functions-products.php`: 5 funciones nuevas (`is_newsletter_available`, `get_newsletter_list_max`, `get_newsletter_lists_for_selector`, `get_recipients_from_newsletter_list`, `get_newsletter_subscribers_count`) + rama `newsletter` en `get_recipient_sources()` y `get_recipients_by_source()`.
- `includes/ajax-handlers.php`: rama `newsletter` en `resolve_global_recipients()`, `build_global_audience_meta()`, `ajax_preview_recipients()`, `ajax_count_recipients()`, `ajax_resolve_audience_item()`, `ajax_search_selectors()` + nueva `search_newsletter_selectors()`, `ajax_send_broadcast()`, `get_single_audience_selector_value()`, `get_source_audience_label()` (firmas actualizadas con parámetro `$newsletter_list_id`).
- `includes/functions-scheduled.php`: rama `newsletter` en `get_delivery_audience_label()`, `get_delivery_audience_selector_label()`, `get_delivery_audience_item_count()`.
- `src/admin/components/DependentSelector.js`: entrada `newsletter` en `SOURCE_CONFIG`.
- `src/admin/App.js`: `newsletter_list_id` añadido en los 3 bloques de `URLSearchParams` (count, preview reset, send_broadcast reset).
- `build/index.js`, `build/index.asset.php`: regenerados con `npm run build` (confirmado `newsletter_list_id` presente en el bundle).

### Validación técnica ejecutada
- `php -l` en los 3 archivos PHP tocados: OK (sin errores).
- `npm run build`: compiló correctamente (webpack 5.106.2, sin errores).
- `git diff --check` en archivos tocados (`includes/`, `src/admin/`, `build/`): sin problemas. (Los avisos de trailing whitespace son de `_dev/contexto-activo.md`, preexistentes, formato markdown intencional con salto de línea de doble espacio — no forman parte del alcance de esta tarea).

### Pendiente (QA manual, no ejecutado — requiere Newsletter activo con lista + suscriptor confirmado)
1. Newsletter inactivo → fuente no debe aparecer.
2. Newsletter activo sin listas → fuente no debe aparecer.
3. Newsletter activo con listas → selector debe mostrar nombres reales.
4. Lista con 0 confirmados → preview/conteo en 0, envío rechazado.
5. Lista con confirmados → preview con emails reales, conteo cruzado con SQL manual.
6. Combinar Newsletter + Producto Woo → deduplicación por email.
7. Envío real a lista pequeña en entorno de prueba.
8. Verificar en Network tab que `newsletter_list_id` viaja en los 3 POST relevantes.

No cubierto en este alcance (documentado en arquitectura, no es bloqueador): envíos programados dinámicos con Newsletter (ciclo completo Action Scheduler no probado) y multi-idioma de listas Newsletter.

### Bloqueadores
Ninguno. No se encontró superficie no documentada en la arquitectura durante la implementación.

### Siguiente paso
→ **Tester QA:** ejecutar checklist manual anterior con Newsletter activo.
→ Usuario: decidir si autoriza commit (rama `devWooBM`, sin push) y bump de versión dev.

---

## Histórico de esta tarea

**Status (planificación):** PLANIFICACIÓN
**Inicio:** 2026-07-07
**Target versión:** 2.8.0-dev

### Plugin objetivo
- Nombre: Woo Broadcast Mailer
- Ruta: `/Users/22mw/Local Sites/plugins/app/public/wp-content/plugins/Woo-Broadcast-Mailer/`
- Rama: `devWooBM`
- Versión actual: `2.7.0` → `2.8.0-dev`

### Descripción
Agregar Newsletter como fuente de audiencia en WBM (selector de listas, conteo, preview, envío masivo).

### Plan completado
Fichero: `_dev/plan-newsletter.md`
- MVP definido: selector, conteo, preview, envío
- Alcance: listas públicas + privadas, suscriptores confirmados (estado `C`)
- Casos límite: newsletter desactivado, lista vacía, validación permisos
- Criterios de aceptación: 18 criterios específicos
- Patrón: igual a MailPoet/FluentCRM/AcyMailing

---

## Hechos confirmados

- MailPoet, AcyMailing, FluentCRM: patrón de fuente externa comprobado ✓
- Newsletter: estructura con tablas `wp_newsletter`, opciones `list_N`, estados `C`/`S`/`U` ✓
- Patrón aplicable: `is_*_available()` + `get_*_lists_for_selector()` + `get_recipients_by_source()` ✓
- WBM está en rama `devWooBM` limpia, versión 2.7.0 estable ✓

## No volver a investigar

- Patrón de fuentes en WBM: ya mapeado en plan-newsletter.md
- Estructura Newsletter: ya confirmada (tablas, opciones, estados)
- Detalles de FluentCRM: aplican solo a FluentCRM, no a Newsletter

## Hallazgos críticos del arquitecto (evidencia real Newsletter)

- Tabla: `NEWSLETTER_USERS_TABLE` (= `$wpdb->prefix.'newsletter'`), NO `wp_newsletter_users`
- Columnas: email, name, surname, status, list_1...list_40
- Estados: C (confirmed), S (S pending), U (unsub), B (bounce), P (complaint) — solo usar **C**
- API listas: `\Newsletter::instance()->get_lists()` retorna array de objetos `TNP_List` (con ->id, ->name, ->status)
- Límite: constante `NEWSLETTER_LIST_MAX` (no hardcodeado)
- Patrón: SQL directo con `$wpdb->prepare()` (como Mail Mint, no MailPoet que tiene API)
- Seguridad: `list_id` validado como `1..40` ANTES de interpolación en nombre columna

## Arquitectura completada

Fichero: `_dev/arquitecto-newsletter.md`
- 5 funciones nuevas en `functions-products.php`
- 8 puntos de edición en `ajax-handlers.php` (incluyendo nueva búsqueda)
- 3 puntos de edición en `functions-scheduled.php`
- 2 ficheros JS: `DependentSelector.js` + `App.js` (3 bloques cada uno)
- Build posterior: `npm run build`
- Orden de implementación: PHP primero (3 archivos), después JS, build, pruebas manuales

## Próximo paso

→ **ARQUITECTO:** Detallar implementación técnica en `_dev/arquitecto-newsletter.md`  
→ **DESARROLLADOR:** Implementar según plan arquitectura  
→ **TESTER:** Validar criterios de aceptación

---

## Histórico

### Release 2.7.0 (2026-07-05) - COMPLETADO ✓

Estado: release estable publicado en `devWooBM` y tag `v2.7.0`.

**Hechos confirmados:**
- MailPoet, AcyMailing y FluentCRM integrados correctamente
- FluentCRM con Lists y Tags como fuentes separadas
- Patrón de fuente de audiencia validado

**Última actualización:** 2026-07-05, Jefe de Proyecto
