# Arquitectura i18n — Woo Broadcast Mailer (wc-pbm)

Rol: Arquitecto. Estado: plan técnico cerrado, listo para Desarrollador.

## Hechos confirmados (evidencia leída)

- Text domain: `wc-pbm` (header `woo-broadcast-mailer.php:15`).
- `load_plugin_textdomain('wc-pbm', false, dirname(plugin_basename(__FILE__)) . '/languages')` YA existe en `woo-broadcast-mailer.php:230` (función `load_textdomain()`), llamada desde `init()` en `woo-broadcast-mailer.php:176`, hook `plugins_loaded` (`woo-broadcast-mailer.php:221`).
- No existe carpeta `languages/` todavía (`ls languages` → no existe).
- Strings PHP ya usan `__()` con dominio `wc-pbm` (ej. `includes/ajax-handlers.php`, `woo-broadcast-mailer.php`). Ya hay un caso con placeholders: `ajax-handlers.php:1269-1270` usa `sprintf(__('Se programaron %1$d lotes para %2$d destinatarios...', 'wc-pbm'), ...)` — candidato directo a convertir en plural con `_n()`.
- No hay ningún uso de `_n()` en todo el plugin (`grep -rn "_n(" includes/ woo-broadcast-mailer.php` → vacío). Los plurales hay que introducirlos, no solo traducirlos.
- React usa `@wordpress/i18n` (`import { __ } from '@wordpress/i18n'` implícito vía dependencia `wp-i18n`) en `src/admin/App.js`, `src/admin/components/*.js`, `src/admin/email-editor/EmailStringEditorApp.js`. Ningún archivo JS usa `_n()` todavía.
- Build JS: `package.json` usa `@wordpress/scripts` `^32.1.0` (`wp-scripts build src/admin/index.js --output-path=build`). Salida en `build/index.js` + `build/index.asset.php`.
- Dos puntos de enqueue del script `pbm-admin-react`, ambos dependen de `wp-i18n`:
  - `woo-broadcast-mailer.php:280-289` (panel principal).
  - `includes/email-string-editor/class-admin-page.php:108-115` (Email String Editor).
  - **Ninguno de los dos llama `wp_set_script_translations()` actualmente.** Sin esto, las traducciones JS nunca llegarán al navegador aunque exista el `.json`.
- WP-CLI disponible en el entorno (`/usr/local/bin/wp`). Es la herramienta a usar para `make-pot`, `make-json`, `make-mo` (evita depender de Poedit o gettext del sistema).
- No hay `composer.json` con dependencias (archivo vacío/inexistente) — no usar `php-cli` de terceros para extracción.
- Los strings fuente están escritos en **español** (ej. `'Permisos insuficientes'`, `'Fuente inválida'`). Esto es relevante para el fallback (ver sección 6): el idioma "por defecto" del código no es inglés.

## 1. Directorios y archivos

```
Woo-Broadcast-Mailer/
├── languages/
│   ├── wc-pbm.pot                          ← plantilla maestra (no se distribuye traducida)
│   ├── wc-pbm-es_ES.po
│   ├── wc-pbm-es_ES.mo
│   ├── wc-pbm-en_US.po
│   ├── wc-pbm-en_US.mo
│   ├── wc-pbm-es_ES-{md5_del_handle}.json  ← generado por `wp i18n make-json` (strings JS)
│   └── wc-pbm-en_US-{md5_del_handle}.json
```

- El hash `{md5_del_handle}` lo calcula `wp i18n make-json` a partir del **handle del script registrado más la ruta**, no hay que inventarlo a mano.
- `languages/` va DENTRO del plugin (ya referenciado por `load_textdomain()` con esa ruta relativa). No usar `wp-content/languages/plugins/` (eso es solo para plugins en el repo oficial de WordPress.org, que este no lo es).
- Añadir `languages/` al control de versiones (no es un build artifact descartable: es contenido traducido a mano).

## 2. Extracción `.pot`

Herramienta: **WP-CLI i18n command** (`wp i18n make-pot`), ya disponible en el entorno.

Comando exacto, ejecutado desde la raíz del plugin:

```bash
wp i18n make-pot . languages/wc-pbm.pot \
  --domain=wc-pbm \
  --exclude=node_modules,build,vendor,_dev,.git,tests \
  --headers='{"Report-Msgid-Bugs-To":"https://22mw.online"}'
```

Notas:
- `wp i18n make-pot` escanea **PHP y JS** (`.php`, `.js`, `.jsx`) por defecto. Detecta `__()`, `_e()`, `_n()`, `esc_html__()`, etc. en PHP, y `__()`, `_n()` de `@wordpress/i18n` en JS/JSX siempre que el import se resuelva de forma estática (patrón estándar `import { __ } from '@wordpress/i18n'`, ya usado en `src/`).
- Ejecutar el comando ANTES de `npm run build` o DESPUÉS es indiferente para el `.pot`, porque escanea `src/`, no `build/`. Pero `--exclude=build` es obligatorio para no duplicar strings ya minificadas del bundle.
- `--exclude=_dev` obligatorio: los `.md` de `_dev/` no son código pero evita falsos positivos si algún día hay ejemplos de código con `__()` en documentación.
- No hace falta `--include`: el plugin no tiene subcarpetas fuera de `includes/` y `src/` con código traducible.

## 3. Traducción — crear `.po` es_ES y en_US con plurales

Paso manual, sin automatización (decisión aprobada). Proceso:

1. Copiar `wc-pbm.pot` → `wc-pbm-es_ES.po` y → `wc-pbm-en_US.po`.
2. Editar cabecera de cada `.po`:
   - `es_ES.po`: `"Language: es_ES\n"`, `"Plural-Forms: nplurals=2; plural=(n != 1);\n"`.
   - `en_US.po`: `"Language: en_US\n"`, `"Plural-Forms: nplurals=2; plural=(n != 1);\n"` (mismo esquema, ambos idiomas usan singular/plural estándar).
3. Como el código fuente ya está en español, `wc-pbm-es_ES.po` es prácticamente 1:1 con el `msgid` (traducción idéntica al original). Aun así se genera el `.po`/`.mo` completo por consistencia del sistema (para no depender del fallback silencioso a los strings crudos).
4. `wc-pbm-en_US.po` requiere traducción real de cada `msgid` español → inglés.
5. Editor recomendado: **Poedit** (gratuito, gestiona `msgid_plural`/`msgstr[0]`/`msgstr[1]` con UI) o edición manual del `.po`.

### Formato plural en `.po` (ejemplo real del plugin)

Origen PHP a convertir (`includes/ajax-handlers.php:1269-1270`, actualmente `sprintf()` simple sin `_n()` — el Desarrollador debe introducir `_n()` aquí, ver sección 8 paso 1):

```po
#: includes/ajax-handlers.php:1270
msgid "Se programó %1$d lote para %2$d destinatario."
msgid_plural "Se programaron %1$d lotes para %2$d destinatarios."
msgstr[0] "Se programó %1$d lote para %2$d destinatario."
msgstr[1] "Se programaron %1$d lotes para %2$d destinatarios."
```

En `en_US.po`:

```po
msgid "Se programó %1$d lote para %2$d destinatario."
msgid_plural "Se programaron %1$d lotes para %2$d destinatarios."
msgstr[0] "Scheduled %1$d batch for %2$d recipient."
msgstr[1] "Scheduled %1$d batches for %2$d recipients."
```

### Plural en React (patrón a usar, ej. contador de emails)

```js
import { _n, sprintf } from '@wordpress/i18n';

sprintf(
    _n( '%d email', '%d emails', count, 'wc-pbm' ),
    count
);
```

`_n(singular, plural, number, domain)` — WP resuelve automáticamente `nplurals`/`plural` de la cabecera del `.mo`/`.json` activo, no hace falta lógica if/else manual en el componente.

## 4. Compilación `.mo`

WP-CLI, un comando por carpeta (procesa todos los `.po` dentro):

```bash
wp i18n make-mo languages/
```

Esto genera `wc-pbm-es_ES.mo` y `wc-pbm-en_US.mo` junto a cada `.po`. Alternativa sin WP-CLI: `msgfmt languages/wc-pbm-es_ES.po -o languages/wc-pbm-es_ES.mo` (gettext), pero usar `wp i18n make-mo` por consistencia con el resto del pipeline.

### JSON para strings de React (obligatorio, distinto del `.mo`)

Los `.mo` **no** cubren las strings de `build/index.js` (JS empaquetado). WordPress traduce scripts JS vía archivos `.json` por handle, generados con:

```bash
wp i18n make-json languages/ --no-purge
```

`--no-purge` conserva los `.po` de origen (por defecto `make-json` los borra tras generar el json, que no es lo que queremos ya que son la fuente editable).

Esto produce `wc-pbm-{locale}-{md5}.json` por cada script handle que declare el dominio `wc-pbm` vía `wp_set_script_translations()` (ver sección 5). Debe re-ejecutarse cada vez que cambien las strings JS o el nombre del handle.

## 5. Integración `load_plugin_textdomain()` / `wp_set_script_translations()`

### PHP (ya implementado, no tocar la llamada existente)

`woo-broadcast-mailer.php:228-231`:

```php
function load_textdomain()
{
    load_plugin_textdomain('wc-pbm', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
```

Llamada desde `init()` (`woo-broadcast-mailer.php:176`), colgada de `plugins_loaded` (`woo-broadcast-mailer.php:221`). Esto es válido y suficiente para los `.mo` de PHP — no requiere cambios. (Nota: desde WP 4.6 el momento recomendado es `init`, pero `plugins_loaded` sigue funcionando correctamente para `load_plugin_textdomain` con path explícito; no es un bug, no se toca sin motivo).

### JS — falta añadir `wp_set_script_translations()` en los DOS puntos de enqueue

**Punto 1** — `woo-broadcast-mailer.php`, justo después del bloque `wp_enqueue_script('pbm-admin-react', ...)` (línea ~289, antes de `wp_localize_script('pbm-admin-react', 'pbmAdminApp', ...)`):

```php
wp_set_script_translations('pbm-admin-react', 'wc-pbm', plugin_dir_path(__FILE__) . 'languages');
```

**Punto 2** — `includes/email-string-editor/class-admin-page.php`, justo después de `wp_enqueue_script('pbm-admin-react', ...)` en `enqueue_assets()` (línea ~115, antes de `wp_localize_script`):

```php
wp_set_script_translations('pbm-admin-react', 'wc-pbm', dirname(__DIR__, 2) . '/languages');
```

**Riesgo detectado (no es tarea de este documento resolverlo, se deja anotado para Desarrollador/QA):** ambos puntos registran el **mismo handle** `pbm-admin-react` en páginas de admin distintas. Si alguna vez ambas páginas cargan en el mismo request, `wp_set_script_translations` solo necesita llamarse una vez por handle por request (WP lo deduplica internamente), así que no rompe nada, pero confirma que el `.json` generado por `wp i18n make-json` debe cubrir el handle `pbm-admin-react` una sola vez.

## 6. Fallback a inglés (locale ≠ es_ES y ≠ en_US → en_US)

**Importante:** el fallback nativo de WordPress si no encuentra `.mo`/`.json` de un locale es mostrar el `msgid` crudo — y el `msgid` aquí está en **español**, no en inglés. Por tanto el fallback a en_US no es automático: hay que forzarlo con un filtro.

### PHP: filtro `plugin_locale`

Añadir en `woo-broadcast-mailer.php`, a nivel de archivo (fuera de cualquier función/hook, para que se registre antes de que `plugins_loaded` dispare `load_textdomain()`):

```php
add_filter('plugin_locale', function ($locale, $domain) {
    if ($domain === 'wc-pbm' && !in_array($locale, array('es_ES', 'en_US'), true)) {
        return 'en_US';
    }
    return $locale;
}, 10, 2);
```

Ubicación sugerida: cerca de la declaración de `load_textdomain()` (línea ~226), antes de `add_action('plugins_loaded', ...)` en el flujo de lectura del archivo. Como es código de nivel de archivo (no dentro de una función colgada de un hook posterior), se ejecuta durante la carga del plugin, garantizado antes de que `plugins_loaded` dispare.

### JS: filtro `load_script_translation_file`

`plugin_locale` **no** aplica a las traducciones de scripts JS (`wp_set_script_translations` resuelve el locale vía `determine_locale()`, no vía `plugin_locale`). Para replicar el mismo fallback en JS, añadir:

```php
add_filter('load_script_translation_file', function ($file, $handle, $domain) {
    if ($domain !== 'wc-pbm' || !$file) {
        return $file;
    }
    $locale = determine_locale();
    if (!in_array($locale, array('es_ES', 'en_US'), true)) {
        $file = str_replace('-' . $locale . '-', '-en_US-', $file);
    }
    return $file;
}, 10, 3);
```

Ubicación: mismo archivo, junto al filtro `plugin_locale` anterior.

## 7. Orden de implementación

1. Crear carpeta `languages/`.
2. Convertir a `_n()` los strings PHP con conteos numéricos ya identificados (mínimo: `includes/ajax-handlers.php:1270`) y revisar el resto de `includes/*.php` en busca de otros mensajes con cantidad variable (ej. resultados de envío, conteos de destinatarios en `functions-scheduled.php`, `functions-products.php`) antes de extraer el `.pot` — si se extrae antes, esos `msgid` quedarán como texto plano sin plural y habrá que re-extraer.
3. Convertir a `_n()` los strings JS equivalentes en React (contadores de emails, destinatarios, logs — revisar `ScheduledLogsPanel.js` y `AudienceBuilder.js` como candidatos, ya que manejan listas/contadores).
4. Añadir filtro `plugin_locale` y filtro `load_script_translation_file` en `woo-broadcast-mailer.php` (sección 6).
5. Añadir las dos llamadas a `wp_set_script_translations()` (sección 5).
6. Ejecutar `wp i18n make-pot . languages/wc-pbm.pot --domain=wc-pbm --exclude=node_modules,build,vendor,_dev,.git,tests`.
7. Crear `wc-pbm-es_ES.po` y `wc-pbm-en_US.po` a partir del `.pot`, traducir (incluye plurales).
8. Compilar: `wp i18n make-mo languages/`.
9. Generar JSON de scripts: `npm run build` (regenerar `build/index.js` con los `_n()` nuevos) → `wp i18n make-json languages/ --no-purge`.
10. Validar (sección 8).

## 8. Validación técnica

- `php -l` en cada archivo PHP modificado (`woo-broadcast-mailer.php`, `includes/ajax-handlers.php`, cualquier otro tocado).
- Confirmar que `languages/wc-pbm-es_ES.mo`, `languages/wc-pbm-en_US.mo` existen y no están vacíos (`ls -la languages/`).
- Confirmar que existen los `.json` con nombre `wc-pbm-{locale}-{hash}.json` para el handle `pbm-admin-react`.
- Cambiar el locale de WordPress (`Ajustes > General > Idioma del sitio`, o `switch_to_locale()` en un script de prueba de solo lectura) a:
  - `es_ES` → strings PHP y React deben verse en español (idénticas al original).
  - `en_US` → strings deben verse en inglés.
  - un locale no soportado (ej. `fr_FR`, si está instalado) → strings deben caer en inglés, NO en español ni en el `msgid` crudo. Esta es la prueba crítica del fallback (sección 6).
- Probar un caso plural real (ej. programar 1 envío vs. varios) y confirmar singular/plural correcto en es_ES y en_US.
- `git diff --check` antes de cerrar cambios.
- No activar/desactivar plugins ni tocar opciones reales sin permiso — el cambio de idioma de sitio para pruebas debe hacerse en entorno local/staging, avisando antes si se toca `Ajustes > General`.

## Riesgos

- Cambiar el idioma del sitio en `Ajustes > General` es un cambio de opción real (`WPLANG`) — pedir permiso explícito antes de tocarlo, aunque sea reversible.
- Si se extrae el `.pot` antes de introducir los `_n()` que faltan, hay que repetir la extracción y volver a traducir los `msgid` afectados — seguir el orden de la sección 7 evita rehacer trabajo.
- El handle duplicado `pbm-admin-react` en dos puntos de enqueue (sección 5) no es un problema de i18n en sí, pero si Desarrollador cambia el nombre del handle en un punto y no en el otro, el `.json` generado dejará de aplicar en la página no actualizada.

## Siguiente paso

Relevo a **Desarrollador**: implementar en el orden de la sección 7. No requiere Seguridad (no hay superficie de nonces/capabilities/SQL nueva; los filtros añadidos son de solo lectura sobre locale, sin input de usuario). Si al identificar más strings con `_n()` aparecen mensajes que exponen datos sensibles en logs o respuestas AJAX, marcarlo y pasar a Seguridad antes de traducir.
