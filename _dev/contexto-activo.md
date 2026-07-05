# Contexto activo

## Plugin objetivo

- Nombre: Woo Broadcast Mailer
- Ruta: `/Users/22mw/Local Sites/plugins/app/public/wp-content/plugins/Woo-Broadcast-Mailer/`
- Rama: `devWooBM`
- Versión actual: `2.7.0`

## Estado actual

- Estado: release estable `2.7.0` en preparación.
- En curso: consolidar MailPoet, AcyMailing y FluentCRM en release estable.
- Último cambio confirmado: `2.6.0.1` pusheado a `devWooBM` con FluentCRM.

## Hechos confirmados

- MailPoet, AcyMailing y FluentCRM usan el patrón de fuente de audiencia externa en selector, búsqueda, conteo, preview, audiencia global y envíos programados.
- FluentCRM detectado en local con API/modelos: `FluentCrmApi`, `Lists`, `Tag`, `Subscriber`.
- FluentCRM debe limitar destinatarios a contactos con estado `subscribed`.
- Las colecciones de FluentCRM deben convertirse con `toArray()` o `all()` antes de iterar.

## No volver a investigar

- No usar casteo directo `(array)` sobre colecciones FluentCRM: rompe resultados.
- FluentCRM listas y tags son fuentes separadas: `fluentcrm_list` y `fluentcrm_tag`.
- AcyMailing debía figurar en changelog/dev release notes junto a MailPoet y FluentCRM.
- Antes de push a `devWooBM`, comprobar versión dev, changelog/release-notes y validaciones.

## Riesgos abiertos

- QA funcional real de envío queda pendiente si no se ejecuta prueba manual en WordPress.
- No publicar ZIP/deploy sin excluir `_dev/`.

## Próximo paso recomendado

- Validar, commitear, etiquetar y publicar `2.7.0`.

## Lectura recomendada

- Leer solo:
  - `_dev/contexto-activo.md`
  - `CHANGELOG.md`
  - `woo-broadcast-mailer.php`

## Última actualización

- Fecha: 2026-07-05
- Responsable: Jefe de Proyecto
