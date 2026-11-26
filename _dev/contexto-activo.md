# Contexto activo

## Multiidioma Admin React (2026-07-07) — RELEASE 2.9.0

**Status:** IMPLEMENTADO Y EN RELEASE
**Versión:** 2.9.0 (cabecera, readme.txt Stable tag y CHANGELOG.md sincronizados)

### HECHO (estado final real)

**Archivos PHP modificados:**

- `woo-broadcast-mailer.php`:
  - Filtro `plugin_locale` con fallback a `en_US` para cualquier locale ≠ `es_ES` (scoped al domain `wc-pbm`, no afecta el resto de WordPress)
  - `wp_set_script_translations('pbm-admin-react', 'wc-pbm', plugin_dir_path(__FILE__) . 'languages')` en el enqueue del panel principal
  - `load_textdomain()` llamado una sola vez (dentro de `init()`, hook `plugins_loaded`) — se eliminó una llamada duplicada que también estaba enganchada al hook `init`
- `includes/email-string-editor/class-admin-page.php`:
  - `wp_set_script_translations()` en el enqueue del Email String Editor (mismo handle/domain, reutiliza el mismo JSON)

**Bug crítico encontrado y corregido durante QA:**

- `wp_set_script_translations()` espera el archivo de traducción JS como `{domain}-{locale}-{handle}.json` (ej. `wc-pbm-en_US-pbm-admin-react.json`) **directamente en la carpeta pasada como `$path`** — no en una subcarpeta `js/`, y no con el orden `{handle}-{locale}.json` que se usó al principio. Verificado leyendo el código fuente real de `wp-includes/l10n.php` de esta instalación. Corregido moviendo y renombrando los archivos.
- Un filtro que se había añadido (`load_script_translation_file_locale`) no existe en WordPress — fue un error, no tiene efecto. Se dejó el filtro `plugin_locale` (válido, solo afecta textdomain PHP) porque `determine_locale()` en admin ya usa `get_user_locale()` directamente sin necesitar filtro JS adicional.

**Archivos de traducción (estado final):**

- `languages/wc-pbm.pot` — 329 strings (React + PHP combinados)
- `languages/wc-pbm-es_ES.po` / `wc-pbm-en_US.po` — 329 strings, 100% traducidas
- `languages/wc-pbm-es_ES.mo` / `wc-pbm-en_US.mo` — compilados por el usuario, verificados (330 entradas, magic number correcto)
- `languages/wc-pbm-es_ES-pbm-admin-react.json` / `wc-pbm-en_US-pbm-admin-react.json` — para el admin React, en la ruta correcta (`languages/`, no `languages/js/`)

### Validación

- `git diff --check`: ok
- `.mo`: verificados con Python (estructura binaria válida, 330 entradas)
- `php -l`: NO ejecutado (sin PHP disponible en el entorno del agente; usuario lo valida en su WP local)
- QA visual: pendiente confirmación final del usuario tras el fix de nomenclatura del JSON

### No incluido (fuera de alcance, decisión de usuario)

- Idioma francés (solo es_ES + en_US)
- Plurales `_n()` (no hay casos en el admin actual)
- Automatización de extracción (proceso manual, sin wp-cli por falta de PHP en el entorno)

### Pendiente

- Confirmación visual del usuario: Broadcast Mailer + Ajustes + Email String Editor en inglés y español
- 8 archivos borrados en `_dev/departamentos/*.md` y `_dev/arquitectura-email-string-editor.md` quedaron **fuera de este commit** (no relacionados con i18n, pendientes de decisión del usuario)
- `_dev/visual.html` y `_dev/comercial/woo-broadcast-mailer-landing.html` tienen cambios sin commitear de una tarea anterior, tampoco incluidos en este release

---
