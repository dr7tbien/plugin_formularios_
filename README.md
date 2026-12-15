# Formularios CodePTY

Plugin dedicado exclusivamente a enviar por email el formulario de contacto publicado con
el shortcode `[codepty_formulario_contacto]`.

## Formulario de contacto general

El shortcode `[codepty_formulario_contacto]` envía cada consulta directamente mediante
`wp_mail()` al email configurado en **Ajustes > Formularios CodePTY**. DR Sendmail gestiona
el transporte SMTP de forma independiente.

WordPress no guarda el contenido de la consulta en base de datos, transients, sesiones ni
archivos. Los datos escritos permanecen en el navegador mientras el visitante completa la
verificación y el envío.

Desde la versión 0.7.0 la protección principal es **ALTCHA**, integrado en el propio plugin.
Si el reto de ALTCHA se resuelve y no hay señales sospechosas, la consulta se envía
directamente al pulsar **Enviar consulta**. Solo ante la duda se pide verificar el email con
una clave temporal de cuatro caracteres. El correo de la clave permite leerla directamente
desde el asunto, que empieza por el nombre de la web (título del sitio en WordPress):

```text
[CodePTY] 4R5Y es tu clave para enviar la consulta
```

Cuando se pide la clave, el formulario se sustituye por cuatro casillas. Al pulsar
**Confirmar y enviar mensaje**, el servidor valida la clave y envía la consulta. El servidor
conserva temporalmente solo hashes, caducidad, intentos y contadores necesarios para la
verificación y la protección contra abuso; nunca conserva el contenido del mensaje.

Además de ALTCHA se mantienen el nonce de WordPress, el campo honeypot, la comprobación
firmada del tiempo de llenado y los límites por IP y email. El servidor valida que el nombre
tenga como máximo 190 caracteres y el mensaje 4.000 caracteres (caracteres, no bytes).

### Protección antispam: envío directo, clave o rechazo

| Situación | Resultado |
|---|---|
| ALTCHA resuelto y sin señales sospechosas | Envío directo |
| ALTCHA no carga, falla, caduca o se reutiliza | Clave por email |
| Envío en menos de 8 segundos desde que se cargó el formulario | Clave por email |
| Enlaces en nombre o mensaje (`http://`, `www.`, `[url`, dominios como `oferta.xyz`) | Clave por email |
| Otro alfabeto (cirílico, chino, japonés, coreano, árabe, hebreo, griego, tailandés, devanagari) | Clave por email |
| Palabras típicas de spam | Clave por email |
| Dos o más intentos en la última hora desde la misma IP o con el mismo email | Clave por email |
| Honeypot relleno | Rechazo silencioso (el bot recibe una respuesta de éxito) |
| Límites de intentos, envíos o claves superados | Rechazo (HTTP 429) |

Las direcciones de email escritas dentro del mensaje no cuentan como enlaces.

### ALTCHA integrado

- El widget oficial `altcha` (licencia MIT, versión 3.9.0) se incluye en
  `assets/vendor/altcha/` junto con su traducción `es-es` y su licencia. No se usa ningún CDN.
- El reto se genera y verifica en PHP (`Formularios_PW_Altcha`) con el formato v2 de ALTCHA
  (`PBKDF2/SHA-256`) y firma HMAC-SHA256. El endpoint es
  `admin-ajax.php?action=formularios_pw_altcha_challenge`, limitado por IP.
- Cada reto caduca a los 5 minutos y solo puede usarse una vez (se guarda temporalmente el
  hash de su firma hasta que caduca).
- El widget se resuelve solo mientras el visitante escribe (`auto="onload"`), sin logo ni
  pie, en español. ALTCHA necesita HTTPS (o `localhost`): sin contexto seguro no puede
  verificar y el servidor pide la clave por email.
- El widget tiene solo dos vistas: casilla desmarcada con «No soy un robot» (sin verificar,
  verificando, caducada o con error) y casilla marcada con «Verificado». No muestra ningún
  aviso más. Los textos son el diccionario propio `es-x-codepty` de ALTCHA, registrado en
  `assets/js/altcha-strings.js`; el resto se resuelve con clases CSS.
- «Enviar consulta» está siempre activo y no depende de ALTCHA. Al pulsarlo, si ALTCHA aún
  no ha verificado, se le da hasta 4 segundos y se envía igualmente: el servidor decide entre
  el envío directo (ALTCHA válido y sin señales sospechosas) y la clave por email (cualquier
  otro caso). Al caducar el reto se repite la verificación en segundo plano. Si un envío
  falla, se pide otra verificación porque cada respuesta es de un solo uso.

La clave de firma se define en `wp-config.php` (mínimo 32 caracteres):

```php
define('CODEPTY_ALTCHA_HMAC_KEY', 'una-cadena-aleatoria-larga-y-secreta');
```

Si no existe, el plugin genera una con `random_bytes()` y la guarda en la opción
`formularios_pw_altcha_key` (sin autoload). `uninstall.php` borra esa opción.

### Filtros

| Filtro | Uso |
|---|---|
| `formularios_pw_spam_words` | Ampliar o cambiar la lista de palabras de spam. |
| `formularios_pw_suspicious_scripts` | Cambiar los alfabetos Unicode sospechosos (`Cyrillic`, `Han`…). |
| `formularios_pw_direct_min_fill_seconds` | Segundos mínimos para el envío directo (8 por defecto). |
| `formularios_pw_requires_email_code` | Decisión final: recibe `bool`, motivos y contexto. |
| `formularios_pw_altcha_cost` | Iteraciones PBKDF2 del reto (5000 por defecto). |
| `formularios_pw_altcha_lifetime` | Segundos de validez del reto (300 por defecto, entre 10 y 1800). Útil para probar la caducidad. |
| `formularios_pw_antispam_provider` | Sustituir o desactivar el proveedor antispam. |
| `formularios_pw_contact_email` | Cambiar el email que recibe las consultas (parte del de Ajustes). |

Ejemplo para ampliar la lista de spam desde el theme o un plugin propio:

```php
add_filter('formularios_pw_spam_words', function (array $words): array {
    $words[] = 'oferta milagrosa';
    return $words;
});
```

### Preparado para Cloudflare Turnstile

El antispam está organizado alrededor de la interfaz `Formularios_PW_Antispam_Provider`
(`id`, `register`, `register_assets`, `render_field`, `verify`). ALTCHA es el proveedor
actual. Para añadir Turnstile habrá que crear su clase, que escriba su respuesta en el campo
`antispam_payload`, y seleccionarla en `Formularios_PW_Antispam::provider()` cuando existan
estas constantes en `wp-config.php`:

```php
define('CODEPTY_TURNSTILE_SITE_KEY', '...');
define('CODEPTY_TURNSTILE_SECRET_KEY', '...');
```

Turnstile todavía no está implementado: hoy esas constantes no tienen efecto.

### Página de origen

Cada correo incluye la **Página de origen**, es decir, la página
interna de CodePTY que contenía el shortcode cuando el visitante inició el envío. El
navegador coloca `window.location.href` en un campo oculto y lo incluye en las peticiones
del formulario; así la captura no depende de `HTTP_REFERER`, que puede perderse en AJAX.

El servidor no confía directamente en ese campo: admite únicamente URLs HTTP o HTTPS cuyo
host y puerto coincidan con WordPress y elimina parámetros de consulta y fragmentos. Si el
valor está vacío, malformado o pertenece a otro dominio, el correo indica **No identificado**.

El correo final contiene nombre, teléfono, email, mensaje, página de origen y fecha/hora.
El asunto comienza con una referencia generada exclusivamente por el servidor:

```text
[1787710178-A4XD] Nueva consulta general en CodePTY de Emilio Álvarez
```

El identificador `TIMESTAMP-XXXX` combina el timestamp Unix producido por `time()` y cuatro
caracteres aleatorios del alfabeto `ABCDEFGHJKMNPQRSTUVWXYZ23456789`. El sufijo se genera
con `random_int()` para reducir el riesgo de colisiones entre formularios procesados durante
el mismo segundo. Ningún campo del visitante interviene en el identificador. El nombre se
sanea por separado, conserva tildes y apóstrofos seguros, elimina controles y saltos de línea
y se limita a 80 caracteres antes de incorporarlo al asunto. El cuerpo no cambia. «CodePTY»
es el nombre de la web configurado en **Ajustes > Generales > Título del sitio**; si está
vacío se usa el dominio.

### Ajustes (desde la 0.8.0)

Toda la configuración está en **Ajustes > Formularios CodePTY** (también hay un enlace
**Ajustes** junto a **Desactivar** en la lista de plugins). Solo la ven y la guardan los
administradores (`manage_options`), con nonce de la Settings API y todo saneado. Se guarda
en la opción `formularios_pw_settings`, que se borra al desinstalar el plugin.

El email, los números y la leyenda empiezan vacíos: no hay valores por defecto ni se copian
las antiguas constantes. El título, el botón y el orden de los bloques (desde la 0.10.0)
empiezan con los valores que reproducen el aspecto anterior.

| Ajuste | Uso |
|---|---|
| Email que recibe las consultas | Privado, no se muestra en la web. Obligatorio para que el formulario funcione. |
| Número de WhatsApp | Botón de WhatsApp. Vacío: sin botón. |
| Número de teléfono | Botón de llamada. Vacío: sin botón. |
| Título del formulario | Por defecto «Cuéntanos qué necesitas». Vacío: sin título y sin hueco. |
| Botón de envío | Texto (por defecto «Enviar consulta»; vacío vuelve a ese), color de fondo (`#d71920`) y color del texto (`#ffffff`), con el selector de colores de WordPress. Mientras se envía, el botón se ve gris. |
| Iconos y números de contacto | Tamaño común de iconos y números en rem (por defecto 1.5; decimales; entre 0.8 y 3) y colores del icono de teléfono (`#1261a6`), del icono de WhatsApp (`#25d366`) y de los números (`#263650`). «Restaurar valores predeterminados» restablece solo estos cuatro ajustes. |
| Orden de los bloques | Leyenda, formulario (título, campos, ALTCHA y botón) y botones de teléfono/WhatsApp, en cualquier orden, arrastrando o con flechas. Por defecto: leyenda, formulario, botones. |
| Leyenda | Editor de WordPress (pestañas Visual y de código) con negrita, cursiva, enlace, listas y color de texto. El fondo, el tamaño y la alineación se ponen con HTML en la pestaña de código. Se muestra con sus párrafos y saltos de línea; vacía: sin leyenda. |

La leyenda se guarda tal cual si quien guarda tiene `unfiltered_html` (administradores en un
sitio normal); si no, se limpia con `wp_kses_post`. Su contenedor no impone fondo, color ni
tamaño. Al actualizar desde la 0.8.x, la leyenda antigua (texto, colores y tamaño) se
convierte una sola vez en HTML equivalente, para que se vea igual.

Si un valor no es válido no se guarda: se conserva el anterior y se muestra un aviso.

Los colores del botón se escriben en el contenedor del formulario como variables CSS
(`--codepty-button-bg` y `--codepty-button-color`), igual que el tamaño y los colores de
iconos y números (`--codepty-contact-size`, `--codepty-phone-color`,
`--codepty-whatsapp-color` y `--codepty-number-color`), solo con valores validados;
la estructura y el resto del diseño van en clases. Los bloques vacíos no se pintan y la
separación entre bloques la pone el contenedor (`gap`), así que no quedan huecos.

**Sin email** (o con uno no válido), el formulario se sustituye por el mensaje «El
formulario de contacto no está disponible en este momento», el servidor rechaza las
consultas con un 503 y los administradores ven un aviso con enlace a los ajustes. La leyenda
y los botones siguen viéndose.

**Constantes antiguas.** Hasta la 0.7.1 la configuración estaba en `wp-config.php`. Si
siguen definidas `CODEPTY_CONTACT_EMAIL`, `CODEPTY_CONTACT_PHONE`,
`CODEPTY_CONTACT_WHATSAPP` o alguna `CODEPTY_SHOW_*_ON_SMARTPHONES`, el panel avisa: «Estas
constantes ya no se usan; configura el plugin en Ajustes y bórralas». El plugin las ignora.
`CODEPTY_ALTCHA_HMAC_KEY` sí se sigue usando.

DR Sendmail es responsable del transporte SMTP. `formularios_` no contiene credenciales
SMTP ni configura el servidor de correo. Los administradores ven un aviso en el panel si
DR Sendmail no está activo o si está activo pero sin el SMTP configurado.

### Botones de teléfono y WhatsApp

El formulario por email funciona siempre de manera independiente. Los botones forman su
propio bloque (sin texto introductorio desde la 0.10.0), cuya posición se elige en «Orden de
los bloques». Se muestran los que tengan número:

| Números | Resultado |
|---|---|
| Iguales (mismo texto tras quitar espacios de los extremos) | Un botón combinado: el icono de teléfono llama y el resto abre WhatsApp. |
| Distintos | Dos botones apilados: WhatsApp y teléfono. |
| Solo uno | Ese botón. |
| Ninguno | Nada. |

Se muestran en móvil y en escritorio. En smartphones son enlaces para llamar (`tel:`) o
abrir WhatsApp (`wa.me`). En escritorio, tabletas o sin JavaScript, el número se ve como
texto que se selecciona con un clic para copiarlo, y el icono de WhatsApp enlaza a `wa.me`.
Desde la 0.10.1 solo se ven los iconos y los números (1.3rem, negrita, centrados), sin los
textos «Teléfono» ni «WhatsApp».

El plugin no modifica ni interpreta los números: se muestran tal como se escriben (solo se
quitan espacios de los extremos). Los enlaces se construyen con sus dígitos; `tel:` conserva
el `+` inicial si lo hay. Para WhatsApp hay que incluir el prefijo del país.

### Medición en Google Analytics

Los clics en los botones envían el evento `contact_click` con los parámetros
`contact_method` (`phone`, `whatsapp` o `combined`) y `contact_action` (`call`, `open` o
`copy`, este último al copiar el número en escritorio). Se usa `gtag` si existe (con
`transport_type: 'beacon'`); si no, se añade a `dataLayer` (Tag Manager). Sin ninguno de
los dos no se hace nada y no hay errores. Para verlo en los informes de GA4 conviene
registrar ambos parámetros como dimensiones personalizadas.

## Actualizaciones desde GitHub

El plugin consulta la última release pública estable de:

```text
https://github.com/dr7tbien/plugin_formularios_
```

WordPress compara la etiqueta normalizada de la release con la versión instalada mediante
`version_compare()`. Solo muestra una actualización cuando la versión remota es superior.
Las respuestas se guardan temporalmente durante seis horas en el transient de sitio
`formularios_pw_github_release`; los errores se recuerdan durante treinta minutos para no
insistir contra GitHub. La caché se elimina al terminar una actualización del plugin y,
desde la 0.7.1, al pulsar **Comprobar de nuevo** en **Escritorio > Actualizaciones**
(`update-core.php?force-check=1`, solo con el permiso `update_plugins`). En ese caso también
se borra el transient `update_plugins` para que WordPress repita la comprobación de plugins
aunque la última sea de hace menos de un minuto.

En versiones anteriores a la 0.7.1, «Comprobar de nuevo» no renovaba esta caché: la nueva
release podía tardar hasta seis horas en aparecer. Para forzarla en una instalación antigua
basta con borrar el transient, por ejemplo con
`wp transient delete formularios_pw_github_release --network`, y volver a comprobar.

Se ignoran drafts, prereleases, etiquetas distintas de `vX.Y.Z`/`X.Y.Z`, releases sin el
asset exacto `formularios_.zip` y enlaces que no pertenezcan a la ruta de releases de este
repositorio en `github.com`. Si GitHub no responde, el formulario sigue funcionando.

La instalación que actualmente funciona en `codepty.com` debe actualizarse manualmente una
última vez con una versión que ya incluya este actualizador. Las releases posteriores podrán
instalarse desde **Plugins > Actualizaciones**.

## Publicación manual de una versión

Esta es la receta completa para publicar cada mejora. En el ejemplo se publica `0.6.9`;
cambiar ese valor por la versión que corresponda.

### 1. Actualizar versión y documentación

Editar manualmente `formularios_.php` y escribir la misma versión en ambos lugares:

```php
 * Version: 0.6.9
define('FORMULARIOS_PW_VERSION', '0.6.9');
```

Añadir la nueva entrada a `CHANGELOG.md`, actualizar `README.md` cuando proceda y regenerar
el árbol documental:

```bash
cd "/home/torpedo/Local Sites/codepty/app/public/wp-content/plugins/formularios_"
wp dr-readme update --target="$(pwd)" --block=TREE
```

### 2. Ejecutar pruebas y generar el ZIP

```bash
php tests/run.php
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
node --check assets/js/contact-form.js
./scripts/build-release.sh /tmp/formularios_.zip
unzip -t /tmp/formularios_.zip
```

El resultado debe indicar la versión nueva y `No errors detected`. El ZIP debe contener
`formularios_/formularios_.php`; ninguna ruta puede quedar fuera de `formularios_/`.

### 3. Publicar código, tag y release

Definir una sola vez la versión de esta publicación:

```bash
VERSION=0.6.9
```

Revisar, confirmar y subir los cambios:

```bash
git status --short
git add -A
git commit -m "Preparar versión $VERSION"
git push origin main
```

Crear y publicar el tag:

```bash
git tag --list "v$VERSION"
git tag -a "v$VERSION" -m "Formularios CodePTY $VERSION"
git push origin "v$VERSION"
```

El primer comando no debe devolver un tag existente. Si ya existe, detenerse y revisar la
versión en lugar de sobrescribirlo.

Crear la release pública y adjuntar el ZIP:

```bash
gh release create "v$VERSION" /tmp/formularios_.zip \
  --repo dr7tbien/plugin_formularios_ \
  --title "Formularios CodePTY $VERSION" \
  --notes "Publicación de Formularios CodePTY $VERSION."
```

Comprobar la release:

```bash
gh release view "v$VERSION" --repo dr7tbien/plugin_formularios_
```

La release no debe ser draft ni prerelease y debe contener un asset llamado exactamente
`formularios_.zip`.

### 4. Actualizar WordPress

En `codepty.com`, abrir **Escritorio > Actualizaciones**, pulsar **Comprobar de nuevo** y
actualizar **Formularios CodePTY**. Después, confirmar en **Plugins instalados** que aparece
la nueva versión.

La comprobación equivalente mediante WP-CLI es:

```bash
wp plugin list --update=available
wp plugin update formularios_
wp plugin get formularios_ --field=version
```

El script solo crea un ZIP local. No cambia versiones, no ejecuta Git y no publica nada.
Excluye `.git`, pruebas, scripts y `CLAUDE.md`; además bloquea nombres de archivos privados y patrones
habituales de claves antes de empaquetar.

## Pruebas y diagnóstico

Ejecutar las pruebas aisladas:

```bash
php tests/run.php
```

Cubren el actualizador (ausencia de releases, versiones igual/inferior/superior, drafts,
prereleases, errores remotos, URL de descarga no autorizada, caché, limpieza y comprobación
forzada con «Comprobar de nuevo»); en `tests/settings.php`, los ajustes (saneado, botones
con números iguales, distintos, uno o ninguno, leyenda (HTML, vacía, migración y saneado con y sin `unfiltered_html`), falta de email y
aviso de constantes antiguas); en `tests/design.php`, el título, el botón de envío
(texto, colores, saneado y gris al desactivarse), las seis ordenaciones de los bloques, los
bloques vacíos, los valores predeterminados, la conservación de ajustes al actualizar y los
iconos y números de contacto (tamaño, colores y restauración); y, en `tests/contact-flow.php`, los tres caminos del formulario (envío directo,
clave por email y rechazo), ALTCHA (uso único, caducidad, firma y solución alteradas, clave
desde constante u opción), las señales antispam, los límites de longitud y el aviso de
DR Sendmail.

Si WordPress no muestra una actualización, comprobar:

- que la release sea pública y estable;
- que la etiqueta sea exactamente `vX.Y.Z` y superior a la versión instalada;
- que exista el asset `formularios_.zip`;
- que el ZIP tenga una única carpeta raíz llamada `formularios_`;
- que WordPress pueda realizar solicitudes HTTPS a `api.github.com` y `github.com`;
- que se haya pulsado **Comprobar de nuevo** (0.7.1 o posterior) o, en versiones
  anteriores, que hayan transcurrido seis horas o se haya limpiado el transient
  `formularios_pw_github_release` antes de repetir la consulta.

Una respuesta 404 significa normalmente que aún no existe una release pública. Los errores
o timeouts de GitHub no se muestran al visitante y no impiden enviar formularios.

## Datos históricos

Versiones anteriores gestionaban expedientes, adjuntos y consultas almacenadas. El código
de esas funciones ya no forma parte del plugin. La actualización no elimina automáticamente:

- tablas o filas históricas de WordPress
- archivos de `app/private/codepty-presencia-web`
- la clave maestra anterior

Estos elementos pueden revisarse y limpiarse posteriormente mediante una operación de
mantenimiento expresamente autorizada. El plugin actual no los lee ni escribe y ya no
depende de `CODEPTY_PW_STORAGE_DIR` ni de `CODEPTY_PW_MASTER_KEY_FILE`.

## Comando dr-readme

Desde este directorio:

```bash
wp dr-readme update --target="$(pwd)" --block=TREE
```

<!-- TREE:START -->
├── assets
│   └── js
│       ├── admin-settings.js
│       │   + syncOrder()
│       │   │   # Ajustes de Formularios CodePTY: selector de colores y orden de los bloques.
│       │   + move()
│       │   │   # Sube o baja un bloque una posición y conserva el foco en la flecha pulsada.
│       ├── altcha-strings.js
│       └── contact-form.js
│           + isSmartphone()
│           │   # Detecta teléfonos sin clasificar tabletas como smartphones.
│           + initializeForms()
│           │   # Prepara los formularios y botones nuevos dentro de un contenedor.
│           + reverifyAntispam()
│           │   # Repite la verificación de ALTCHA en segundo plano con un reto nuevo.
│           + showAntispamState()
│           │   # Marca la caja de ALTCHA según su estado y repite la verificación al caducar.
│           + setBusy()
│           │   # Sincroniza el estado ocupado, el texto y la accesibilidad de un botón.
│           + setInitialError()
│           │   # Muestra un error asociado al formulario inicial.
│           + setVerificationStatus()
│           │   # Actualiza el aviso y el aspecto de las casillas de clave.
│           + commonRequestBody()
│           │   # Construye la carga común para las operaciones AJAX del formulario.
│           + request()
│           │   # Ejecuta una operación AJAX y normaliza las respuestas de WordPress.
│           + clearCode()
│           │   # Vacía y rehabilita las cuatro casillas de verificación.
│           + showVerification()
│           │   # Sustituye el formulario inicial por la pantalla de la clave.
│           + showSuccess()
│           │   # Presenta la confirmación tras el procesamiento real del servidor.
│           + waitForAntispam()
│           │   # Espera brevemente a que el widget antispam deje su respuesta.
│           + startContact()
│           │   # Envía la consulta; el servidor la entrega o pide la clave por email.
│           + reportFieldsValidity()
│           │   # Valida los campos de la consulta, sin la casilla de ALTCHA.
│           + submitAuthorized()
│           │   # Envía la consulta después de que el servidor autorizó el email.
│           + trackContact()
│           │   # Envía a Google Analytics el evento `contact_click`, si GA está presente.
│           + closestElement()
│           │   # Devuelve el elemento más cercano que cumple el selector, partiendo de un nodo.
├── formularios_.php
│   + autoload_formularios_pw_files()
│   │   # Carga manualmente las clases base del plugin.
├── includes
│   ├── class-formularios-pw-altcha.php
│   │   + Formularios_PW_Altcha()
│   │   │   # Proveedor ALTCHA autoalojado: genera y verifica retos en PHP.
│   │   + id()
│   │   │   # Devuelve el identificador del proveedor.
│   │   + register()
│   │   │   # Registra el endpoint público de retos y la carga como módulo del widget.
│   │   + register_assets()
│   │   │   # Declara el widget incluido en el plugin y su traducción española.
│   │   + filter_script_tag()
│   │   │   # Carga los scripts de ALTCHA como módulos ES.
│   │   + render_field()
│   │   │   # Genera un widget discreto que se resuelve mientras el visitante escribe.
│   │   + handle_challenge()
│   │   │   # Devuelve un reto nuevo en JSON aplicando un límite por IP.
│   │   + create_challenge()
│   │   │   # Crea y firma un reto PBKDF2/SHA-256 de un solo uso.
│   │   + verify()
│   │   │   # Valida firma, caducidad, solución y uso único del payload del widget.
│   │   + canonical_parameters()
│   │   │   # Valida tipos y ordena los parámetros firmados del reto.
│   │   + sign()
│   │   │   # Firma los parámetros canónicos igual que la librería oficial de ALTCHA.
│   │   + lifetime()
│   │   │   # Devuelve los segundos de validez del reto (filtro `formularios_pw_altcha_lifetime`).
│   │   + cost()
│   │   │   # Devuelve las iteraciones PBKDF2 que fijan la dificultad del reto.
│   │   + hmac_key()
│   │   │   # Obtiene la clave de firma desde wp-config.php o la genera y la guarda.
│   ├── class-formularios-pw-antispam.php
│   │   + Formularios_PW_Antispam()
│   │   │   # Elige el proveedor antispam y decide si hace falta la clave por email.
│   │   + provider()
│   │   │   # Devuelve el proveedor antispam activo.
│   │   + reset_provider()
│   │   │   # Olvida el proveedor resuelto; útil en pruebas.
│   │   + register()
│   │   │   # Registra los endpoints del proveedor activo.
│   │   + register_assets()
│   │   │   # Declara los recursos del proveedor activo.
│   │   + render_field()
│   │   │   # Devuelve el widget del proveedor activo.
│   │   + verify_request()
│   │   │   # Verifica la respuesta antispam recibida por POST.
│   │   + assess()
│   │   │   # Decide si la consulta puede enviarse directamente o requiere clave por email.
│   │   + has_link()
│   │   │   # Detecta URLs, enlaces BBCode/HTML o dominios escritos sin protocolo.
│   │   + has_suspicious_script()
│   │   │   # Detecta alfabetos poco habituales en consultas en español.
│   │   + has_spam_word()
│   │   │   # Busca palabras o frases típicas de spam como términos completos.
│   │   + default_scripts()
│   │   │   # Devuelve los alfabetos Unicode que se consideran sospechosos.
│   │   + default_spam_words()
│   │   │   # Devuelve la lista base de palabras y frases típicas de spam.
│   ├── class-formularios-pw-contact-buttons.php
│   │   + Formularios_PW_Contact_Buttons()
│   │   │   # Botones de teléfono y WhatsApp configurados en Ajustes.
│   │   + render()
│   │   │   # Devuelve los botones configurados en versión móvil y de escritorio.
│   │   + resolve()
│   │   │   # Decide qué botones mostrar a partir de los números guardados.
│   │   + number_data()
│   │   │   # Prepara un número para mostrarlo y enlazarlo sin reinterpretarlo.
│   │   + phone_icon()
│   │   │   # Devuelve el icono vectorial de teléfono.
│   │   + whatsapp_icon()
│   │   │   # Devuelve el icono vectorial de WhatsApp.
│   ├── class-formularios-pw-contact-form.php
│   │   + Formularios_PW_Contact_Form()
│   │   │   # Coordina renderizado, verificación y envío del contacto público.
│   │   + register()
│   │   │   # Registra shortcode, endpoints públicos y carga de recursos.
│   │   + register_assets()
│   │   │   # Declara CSS, JavaScript y configuración pública del formulario.
│   │   + render()
│   │   │   # Genera una instancia accesible con estados inicial, verificación y éxito.
│   │   + render_form_block()
│   │   │   # Devuelve el bloque del formulario: título, campos, ALTCHA y botón.
│   │   + input()
│   │   │   # Imprime un campo de texto común preservando valores devueltos tras un error.
│   │   + handle_start()
│   │   │   # Recibe la consulta y la envía directamente o pide la clave por email.
│   │   + handle_submit()
│   │   │   # Valida y entrega por email una consulta autorizada sin almacenarla.
│   │   + deliver_contact()
│   │   │   # Aplica los límites de envío y entrega la consulta al destinatario.
│   │   + handle_send_code()
│   │   │   # Genera y envía al visitante una clave temporal de cuatro caracteres.
│   │   + issue_code()
│   │   │   # Crea la clave temporal, la guarda como hash y la envía al visitante.
│   │   + handle_invalidate_code()
│   │   │   # Revoca clave y autorización al regresar para cambiar el email.
│   │   + handle_verify_code()
│   │   │   # Valida la clave y autoriza temporalmente la consulta y el email.
│   │   + validate()
│   │   │   # Comprueba los datos obligatorios del recorrido de email.
│   │   + text_length()
│   │   │   # Cuenta caracteres Unicode, no bytes.
│   │   + posted_values()
│   │   │   # Extrae y sanitiza los campos públicos recibidos por POST.
│   │   + submit_failure()
│   │   │   # Devuelve un fallo JSON uniforme sin conservar los campos recibidos.
│   │   + submit_success()
│   │   │   # Devuelve éxito JSON sin crear estado persistente adicional.
│   │   + guard_verification_ajax()
│   │   │   # Rechaza operaciones de clave con nonce ausente o caducado.
│   │   + posted_submission_id()
│   │   │   # Recupera y valida el UUID que identifica esta instancia.
│   │   + generate_code()
│   │   │   # Crea una clave de cuatro caracteres sin símbolos visualmente ambiguos.
│   │   + send_verification_email()
│   │   │   # Envía la clave de un solo uso al email del visitante.
│   │   + email_fingerprint()
│   │   │   # Seudonimiza un email para límites y vinculaciones temporales.
│   │   + code_transient_key()
│   │   │   # Deriva la clave de transient que guarda el desafío temporal.
│   │   + verified_transient_key()
│   │   │   # Deriva la clave de transient de la autorización verificada.
│   │   + is_submission_verified()
│   │   │   # Confirma que UUID y email comparten autorización vigente.
│   │   + form_started_token()
│   │   │   # Firma la hora de renderizado para detectar envíos instantáneos.
│   │   + form_age()
│   │   │   # Comprueba la firma del formulario y devuelve los segundos transcurridos.
│   │   + resolve_origin()
│   │   │   # Valida y describe la página interna declarada por el navegador.
│   │   + normalize_origin_url()
│   │   │   # Reduce una URL al esquema, host, puerto y ruta del sitio actual.
│   │   + send_email()
│   │   │   # Entrega la consulta al destinatario operativo configurado.
│   │   + generate_message_identifier()
│   │   │   # Crea una referencia temporal aleatoria para el envío.
│   │   + sanitize_subject_name()
│   │   │   # Prepara un nombre Unicode seguro para una cabecera de correo.
│   │   + site_name()
│   │   │   # Devuelve el nombre de la web preparado para el asunto del correo.
│   │   + sanitize_header_text()
│   │   │   # Reduce un texto a una línea segura para una cabecera de correo.
│   │   + configured_recipient()
│   │   │   # Devuelve el email de Ajustes que recibe las consultas, si es válido.
│   │   + render_configuration_notice()
│   │   │   # Avisa a administradores si falta el destinatario.
│   │   + render_legend()
│   │   │   # Devuelve la leyenda configurada en Ajustes, o nada si está vacía.
│   │   + mail_transport_issue()
│   │   │   # Describe el problema de DR Sendmail, si lo hay.
│   │   + render_mail_transport_notice()
│   │   │   # Avisa en el panel si DR Sendmail no está listo.
│   ├── class-formularios-pw-plugin.php
│   │   + Formularios_PW_Plugin()
│   │   │   # Coordina el formulario público enviado exclusivamente por email.
│   │   + instance()
│   │   │   # Devuelve la instancia única del coordinador del plugin.
│   │   + run()
│   │   │   # Registra los ajustes, el formulario público, el antispam y el actualizador.
│   ├── class-formularios-pw-rate-limit.php
│   │   + Formularios_PW_Rate_Limit()
│   │   │   # Aplica límites temporales para reducir abuso automatizado.
│   │   + allow()
│   │   │   # Evalúa si una clave supera el umbral dentro de una ventana temporal.
│   │   + count()
│   │   │   # Devuelve cuántas veces se registró una clave en su ventana vigente.
│   │   + hit()
│   │   │   # Registra un intento sin bloquear y devuelve el total acumulado.
│   │   + fingerprint_from_request()
│   │   │   # Construye huella de cliente a partir de IP y token hash.
│   ├── class-formularios-pw-settings.php
│   │   + Formularios_PW_Settings()
│   │   │   # Pantalla «Ajustes > Formularios CodePTY» y lectura de la configuración.
│   │   + register()
│   │   │   # Engancha la página, la Settings API, el enlace «Ajustes» y los avisos.
│   │   + migrate_legend()
│   │   │   # Convierte una sola vez la leyenda antigua (texto, colores y tamaño) en HTML.
│   │   + legacy_legend_html()
│   │   │   # Genera el HTML equivalente a una leyenda de la 0.8.x.
│   │   + all()
│   │   │   # Devuelve todos los ajustes guardados, con su valor predeterminado en los que falten.
│   │   + defaults()
│   │   │   # Devuelve los valores predeterminados de todos los ajustes.
│   │   + block_order()
│   │   │   # Devuelve el orden de los bloques, o el predeterminado si el guardado no es válido.
│   │   + parse_block_order()
│   │   │   # Convierte «legend,form,buttons» en lista si contiene cada bloque una vez.
│   │   + contact_style()
│   │   │   # Devuelve tamaño y colores de iconos y números de contacto, ya validados.
│   │   + sanitize_contact_size()
│   │   │   # Valida el tamaño de iconos y números en rem (admite coma decimal).
│   │   + button_colors()
│   │   │   # Devuelve los colores del botón de envío, validados como hexadecimales.
│   │   + get()
│   │   │   # Devuelve un ajuste concreto o cadena vacía.
│   │   + recipient()
│   │   │   # Devuelve el email que recibe las consultas, o cadena vacía si no es válido.
│   │   + settings_url()
│   │   │   # Devuelve la URL de la pantalla de ajustes.
│   │   + old_constants()
│   │   │   # Lista las constantes antiguas que siguen definidas en wp-config.php.
│   │   + add_page()
│   │   │   # Añade «Formularios CodePTY» al menú Ajustes.
│   │   + register_setting()
│   │   │   # Declara la opción en la Settings API con su saneado.
│   │   + action_links()
│   │   │   # Añade el enlace «Ajustes» junto a «Desactivar» en la lista de plugins.
│   │   + sanitize()
│   │   │   # Sanea lo enviado desde la pantalla de ajustes.
│   │   + enqueue_assets()
│   │   │   # Carga el selector de colores y la ordenación de bloques en la pantalla de ajustes.
│   │   + sanitize_number()
│   │   │   # Quita etiquetas, saltos de línea y espacios de los extremos.
│   │   + sanitize_size()
│   │   │   # Valida el tamaño de la leyenda antigua en rem (solo para migrarla).
│   │   + render_page()
│   │   │   # Pinta la pantalla de ajustes.
│   │   + render_design_sections()
│   │   │   # Pinta las secciones «Formulario», «Botón de envío» y «Orden de los bloques».
│   │   + render_old_constants_notice()
│   │   │   # Avisa si wp-config.php conserva constantes que ya no se usan.
│   │   + render_missing_email_notice()
│   │   │   # Avisa si falta el email que recibe las consultas.
│   │   + settings_error()
│   │   │   # Registra un error de validación si la Settings API está disponible.
│   │   + limit_length()
│   │   │   # Recorta un texto a un número de caracteres Unicode.
│   │   + format_size()
│   │   │   # Formatea un tamaño en rem sin ceros sobrantes.
│   ├── class-formularios-pw-updater.php
│   │   + Formularios_PW_Updater()
│   │   │   # Integra releases públicas de GitHub con el actualizador de WordPress.
│   │   + register()
│   │   │   # Conecta comprobación, información y limpieza de caché con WordPress.
│   │   + handle_forced_check()
│   │   │   # Hace que «Comprobar de nuevo» consulte GitHub de verdad.
│   │   + filter_update()
│   │   │   # Devuelve una actualización solo cuando la release estable es superior.
│   │   + filter_plugin_information()
│   │   │   # Muestra información básica de la release en WordPress.
│   │   + clear_cache_after_upgrade()
│   │   │   # Invalida la release guardada después de actualizar el plugin.
│   │   + clear_release_cache()
│   │   │   # Permite que una comprobación manual consulte nuevamente GitHub.
│   │   + get_release()
│   │   │   # Obtiene y almacena temporalmente la última release pública válida.
│   │   + normalize_release()
│   │   │   # Valida y reduce una respuesta remota a campos confiables.
│   │   + is_allowed_package_url()
│   │   │   # Limita descargas al ZIP esperado dentro del repositorio.
│   │   + is_repository_url()
│   │   │   # Comprueba que una URL informativa pertenece al repositorio público.
│   │   + cache_failure()
│   │   │   # Evita repetir inmediatamente una consulta fallida a GitHub.
│   └── interface-formularios-pw-antispam-provider.php
│       + id()
│       │   # Devuelve el identificador corto del proveedor.
│       + register()
│       │   # Registra endpoints y filtros propios del proveedor.
│       + register_assets()
│       │   # Declara los recursos del widget y devuelve sus handles.
│       + render_field()
│       │   # Genera el marcado del widget dentro del formulario.
│       + verify()
│       │   # Comprueba en el servidor la respuesta enviada por el widget.
├── tests
│   ├── altcha-ui.php
│   ├── contact-flow.php
│   │   + solve_altcha()
│   │   │   # Resuelve un reto como lo haría el widget en el navegador.
│   │   + test_uuid()
│   │   │   # Genera un UUID v4 válido para cada envío de prueba.
│   │   + test_form_token()
│   │   │   # Firma una marca de inicio de formulario con la antigüedad indicada.
│   │   + contact_post()
│   │   │   # Construye un envío limpio con ALTCHA resuelto y aplica cambios.
│   │   + run_handler()
│   │   │   # Ejecuta un manejador AJAX con un `$_POST` limpio y captura su respuesta.
│   │   + mails_to()
│   │   │   # Filtra los correos simulados por destinatario.
│   │   + DR_Sendmail_Config()
│   │   + is_ready()
│   ├── design.php
│   │   + block_positions()
│   │   │   # Devuelve la posición de cada bloque presente en el HTML del shortcode.
│   │   + section_inner()
│   │   │   # Devuelve el contenido del contenedor del shortcode sin espacios en los extremos.
│   ├── run.php
│   │   + WP_Error()
│   │   + add_filter()
│   │   + add_action()
│   │   + get_site_transient()
│   │   + set_site_transient()
│   │   + delete_site_transient()
│   │   + wp_remote_get()
│   │   + is_wp_error()
│   │   + wp_remote_retrieve_response_code()
│   │   + wp_remote_retrieve_body()
│   │   + sanitize_text_field()
│   │   + sanitize_textarea_field()
│   │   + sanitize_email()
│   │   + is_email()
│   │   + apply_filters()
│   │   + wp_mail()
│   │   + esc_url_raw()
│   │   + wp_parse_url()
│   │   + wpautop()
│   │   + esc_html()
│   │   + esc_attr()
│   │   + esc_url()
│   │   + test_release()
│   │   + test_response()
│   │   + reset_test_state()
│   │   + expect_true()
│   ├── settings.php
│   │   + set_test_settings()
│   │   │   # Sustituye la opción de ajustes del plugin.
│   │   + render_contact_form()
│   │   │   # Pinta el shortcode completo con los ajustes actuales.
│   │   + capture_output()
│   │   │   # Devuelve lo que imprime una función.
│   └── wp-stubs-contact.php
│       + Test_Json_Response()
│       │   # Sustituye la salida JSON de WordPress para poder inspeccionarla.
│       + wp_send_json_success()
│       + wp_send_json_error()
│       + wp_send_json()
│       + get_transient()
│       + set_transient()
│       + delete_transient()
│       + get_option()
│       + add_option()
│       + update_option()
│       + wp_salt()
│       + wp_unslash()
│       + wp_verify_nonce()
│       + wp_is_uuid()
│       + wp_date()
│       + url_to_postid()
│       + get_the_title()
│       + home_url()
│       + admin_url()
│       + get_bloginfo()
│       + wp_specialchars_decode()
│       + wp_json_encode()
│       + nocache_headers()
│       + current_user_can()
│       + esc_html__()
│       + sanitize_hex_color()
│       + wp_kses_post()
│       + wp_strip_all_tags()
│       + add_settings_error()
│       + wp_enqueue_style()
│       + wp_enqueue_script()
│       + did_action()
│       + wp_style_is()
│       + get_privacy_policy_url()
│       + wp_nonce_field()
│       + wp_generate_uuid4()
│       + esc_textarea()
└── uninstall.php
    + formularios_pw_uninstall_cleanup()
    │   # Elimina el cron de retención, los ajustes y la clave de ALTCHA.
<!-- TREE:END -->


## Formularios dentro de paneles (0.6.10)

El script escucha `panelspty:loaded` e inicializa únicamente formularios nuevos,
conservando los eventos de los ya activos. El theme debe cargar los recursos
del formulario en la página base antes de abrir paneles. La URL de origen
se toma del panel correspondiente o de Home durante su restauración.

El widget de ALTCHA es un web component: los scripts del widget son dependencias del script
del formulario, así que se cargan junto a él en la página base, y cada `<altcha-widget>`
insertado después dentro de un panel se inicializa solo y pide su propio reto.
