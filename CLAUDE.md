# CLAUDE.md — Formularios CodePTY (`formularios_`)

Guía de contexto y forma de trabajar para Claude en este plugin. No forma parte del paquete
de instalación: `scripts/build-release.sh` lo excluye del ZIP.

## Contexto

- Plugin de WordPress para `codepty.com` que publica el formulario de contacto
  `[codepty_formulario_contacto]` y lo envía **solo por email** mediante `wp_mail()`.
- La configuración está en **Ajustes > Formularios CodePTY** (opción `formularios_pw_settings`):
  email que recibe las consultas, números de WhatsApp y teléfono, y leyenda. No hay
  constantes de configuración ni valores por defecto; las antiguas `CODEPTY_*` solo generan
  un aviso para borrarlas. La única constante que se usa es `CODEPTY_ALTCHA_HMAC_KEY`
  (opcional). El transporte SMTP lo gestiona otro plugin (DR Sendmail); aquí nunca hay
  credenciales SMTP.
- El contenido de las consultas **no se almacena** (ni BD, ni transients, ni archivos). Solo
  se guardan temporalmente hashes, caducidades, intentos y contadores anti-abuso.
- Flujo: con ALTCHA resuelto y sin señales sospechosas la consulta se envía directamente;
  ante la duda el visitante recibe una clave de 4 caracteres por email y la introduce.
  Sin email configurado el formulario no admite consultas.
- Protecciones: nonce, honeypot, token firmado de tiempo de llenado, límites por IP y email,
  validación estricta de la página de origen (mismo host/puerto, sin query ni fragmento).
- Botones de teléfono/WhatsApp según los números de Ajustes (iguales → combinado), en móvil
  como enlaces y en escritorio como texto copiable. Clics medidos con `contact_click` (GA).
- Integración con el theme y los paneles móviles (Panels PTY): el JS escucha
  `panelspty:loaded` e inicializa solo formularios nuevos.
- Actualizaciones automáticas desde releases públicas de GitHub
  (`dr7tbien/plugin_formularios_`), con asset exacto `formularios_.zip` y tag `vX.Y.Z`.
- Entorno local: Local (by Flywheel), sitio `codepty`. Requisitos: WordPress ≥ 6.4, PHP ≥ 7.4.

## Estructura

| Ruta | Función |
|---|---|
| `formularios_.php` | Cabecera, constantes del plugin, carga manual de clases y arranque. |
| `includes/class-formularios-pw-settings.php` | Pantalla de ajustes, lectura de la opción y avisos. |
| `includes/class-formularios-pw-plugin.php` | Coordinador (singleton). |
| `includes/class-formularios-pw-contact-form.php` | Shortcode, AJAX, verificación y envío. |
| `includes/class-formularios-pw-contact-buttons.php` | Botones de teléfono/WhatsApp. |
| `includes/class-formularios-pw-altcha.php`, `…-antispam.php` | ALTCHA y decisión antispam. |
| `includes/class-formularios-pw-rate-limit.php` | Límites temporales. |
| `includes/class-formularios-pw-updater.php` | Actualizador desde GitHub. |
| `assets/js/contact-form.js`, `assets/css/contact-form.css` | Front-end del formulario. |
| `tests/run.php` | Pruebas aisladas con stubs de WordPress (sin PHPUnit); carga `tests/*.php`. |
| `scripts/build-release.sh` | Genera el ZIP de instalación (lista blanca de archivos). |
| `uninstall.php` | Limpia el cron heredado, los ajustes y la clave de ALTCHA; no borra datos históricos. |

## Convenciones de código

- Prefijo de clases `Formularios_PW_`, constantes `FORMULARIOS_PW_*`, text domain
  `formularios-pw`. La configuración del sitio va en Ajustes, no en constantes.
- Sin Composer ni autoloader: cada clase nueva debe añadirse a
  `autoload_formularios_pw_files()` en `formularios_.php` y copiarse en el build
  (`includes/*.php` ya se incluye completo).
- PHP compatible con 7.4. Indentación de 4 espacios. Llave de funciones y clases en línea
  nueva. Tipos de retorno declarados.
- Cada función lleva un docblock con el formato `nombre - Descripción breve.`: el comando
  `wp dr-readme` lo usa para generar el árbol del README. Mantenerlo en funciones PHP y JS.
- Sanitizar toda entrada (`sanitize_*`), escapar toda salida (`esc_*`), validar nonces.
  Nada del visitante debe llegar a cabeceras de correo sin sanear.
- Textos, comentarios, mensajes de commit y documentación en **español** con ortografía
  correcta (tildes incluidas).

## Forma de trabajar

1. Leer el código implicado antes de cambiarlo y respetar el diseño existente: no
   introducir almacenamiento del contenido de las consultas ni dependencias externas.
2. Cambios pequeños y verificables. Añadir o ajustar pruebas en `tests/run.php` cuando el
   cambio afecte a lógica de servidor.
3. Verificar siempre antes de dar algo por terminado:

   ```bash
   php tests/run.php
   find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
   node --check assets/js/contact-form.js
   ./scripts/build-release.sh /tmp/formularios_.zip
   unzip -t /tmp/formularios_.zip
   ```

4. Al preparar una versión:
   - Misma versión en la cabecera `Version:` y en `FORMULARIOS_PW_VERSION` (el build falla
     si no coinciden).
   - Nueva entrada en `CHANGELOG.md`; actualizar `README.md` cuando proceda.
   - Regenerar el árbol: `wp dr-readme update --target="$(pwd)" --block=TREE`.
   - Si cambian JS/CSS, comprobar que la caché del navegador se invalida (`filemtime`).
5. Git y publicación: `commit`, `push`, tags y `gh release` **solo cuando el usuario lo
   pida expresamente**. Nunca sobrescribir un tag existente. La receta completa de
   publicación está en `README.md` (sección «Publicación manual de una versión»).
6. Nunca incluir en el repositorio ni en el ZIP secretos, `wp-config.php`, volcados SQL,
   logs ni copias de seguridad. No tocar los datos históricos de versiones antiguas
   (`app/private/codepty-presencia-web`, tablas antiguas) sin autorización explícita.
7. Probar en el navegador sobre el sitio local cuando el cambio afecte al front-end,
   incluidos los formularios cargados dentro de paneles móviles.
