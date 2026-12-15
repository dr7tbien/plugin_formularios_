# Changelog

Todos los cambios relevantes de Formularios CodePTY se documentan en este archivo.

## 0.11.0

- Sección «Iconos y números de contacto» en Ajustes: tamaño común de iconos y números en
  rem (por defecto 1.5, admite decimales, entre 0.8 y 3) y colores del icono de teléfono
  (`#1261a6`), del icono de WhatsApp (`#25d366`) y de los números (`#263650`), con el
  selector de colores de WordPress. Valores validados; los no válidos no se guardan.
- El tamaño se aplica al `font-size` de los números y a `width`, `height` y `flex-basis`
  de los iconos, mediante variables CSS. Números en negrita, centrados y sin desbordar el
  botón en móviles estrechos (parten de línea si hace falta).
- Botón «Restaurar valores predeterminados»: restablece solo esos cuatro ajustes.

## 0.10.1

- Botones de teléfono y WhatsApp solo con iconos y números: desaparecen los textos
  «Teléfono», «WhatsApp», «Teléfono y WhatsApp» (con sus dos puntos) y «Llamar al». Con
  números iguales se ven los dos iconos y un único número; con números distintos, dos
  botones. Iconos, colores, enlaces y medición sin cambios; en escritorio el enlace a
  WhatsApp pasa al icono.
- Números a 1.3rem y en negrita, con iconos y números centrados en móvil y escritorio.

## 0.10.0

- Formulario más compacto: desaparecen los textos «Usaremos estos datos solamente para
  atender tu consulta» (con el enlace a la política de privacidad) y «También puedes
  contactarnos aquí». Espacio vertical uniforme entre campos (10 px), también cuando el
  tema da márgenes propios a los campos, y botón de envío sin sombra.
- Ajuste «Título del formulario» (por defecto «Cuéntanos qué necesitas»). Vacío: no se
  muestra ni ocupa espacio.
- Sección «Botón de envío»: texto (por defecto «Enviar consulta»), color de fondo (rojo
  `#d71920`) y color del texto (`#ffffff`) con el selector de colores de WordPress. Los
  colores se validan como hexadecimales y llegan al CSS como variables, por encima de los
  estilos del tema. Mientras se envía, el botón se ve gris.
- Sección «Orden de los bloques»: leyenda, formulario y botones de teléfono/WhatsApp se
  ordenan arrastrando o con flechas. Los bloques vacíos no dejan hueco ni separador (la
  separación la pone el contenedor y la zona de botones ya no lleva línea superior).
- Las instalaciones existentes conservan sus ajustes; lo nuevo toma los valores que
  reproducen el aspecto anterior, incluido el orden leyenda, formulario, botones.

## 0.9.0

- Leyenda con el editor de WordPress (pestañas Visual y de código): negrita, cursiva,
  enlace, listas y color de texto. Desaparecen los campos «Color de fondo», «Color del
  texto» y «Tamaño del texto»; el fondo y el tamaño se ponen con HTML.
- Al guardar, el HTML se conserva tal cual con `unfiltered_html`; sin ese permiso se limpia
  con `wp_kses_post`. En el formulario se respetan párrafos y saltos de línea (`wpautop`).
- El contenedor de la leyenda ya no impone fondo, color, tamaño, negrita ni centrado: manda
  lo escrito en el editor. Vacía, no se muestra.
- Migración automática: la leyenda de la 0.8.x (texto, colores y tamaño) se convierte una
  vez en HTML equivalente, de modo que se ve igual que antes.

## 0.8.3

- «Enviar consulta» vuelve a estar siempre activo: ya no se pone gris ni depende de ALTCHA.
  Con ALTCHA verificado la consulta se envía directamente; si ALTCHA falla o no termina en
  4 segundos, se envía igualmente y el servidor pide la clave por email. Así nadie se queda
  sin poder contactar si ALTCHA no funciona en su navegador.
- La casilla de ALTCHA, que el widget marca como obligatoria, ya no bloquea el envío con el
  aviso del navegador: solo se validan nombre, teléfono, email y mensaje.
- La casilla mantiene sus dos vistas («No soy un robot» y «Verificado») y la reverificación
  automática al caducar.

## 0.8.2

- ALTCHA con solo dos vistas: casilla desmarcada con «No soy un robot» y casilla marcada con
  «Verificado». Se verifica solo al cargar el formulario. Sin verificar, verificando,
  caducada o con error se ve siempre la primera vista, sin avisos rojos ni mensajes de error
  (sustituye al aviso de la 0.8.1).
- Al caducar, la verificación se repite automáticamente en segundo plano.
- «Enviar consulta» está desactivado y en gris hasta que ALTCHA verifica.
- Si un envío falla, se pide una verificación nueva para el reintento.
- Textos con el diccionario propio de ALTCHA (`es-x-codepty`) y estilos con clases, sin
  estilos en línea.

## 0.8.1

- ALTCHA: si la verificación caduca o falla, el aviso ya no aparece aparte debajo de la
  casilla. La propia casilla, desmarcada, dice en rojo «Verificación caducada. Vuelve a
  pulsar la casilla» (o «La verificación ha fallado…») y la caja se marca con borde y fondo
  rojo suave para distinguirla del botón «Enviar consulta». Al verificar vuelve a su aspecto
  normal y muestra «Verificado». Textos mediante los diccionarios (strings) de ALTCHA y
  estilos con clases, sin estilos en línea.
- Corregido: el formulario no enviaba la respuesta de ALTCHA, porque leía el `<altcha-widget>`
  (que tiene el mismo `name`) en vez de su campo oculto. Desde la 0.7.0 todas las consultas
  pedían la clave por email y el envío esperaba 4 segundos. Ahora, con ALTCHA verificado y
  sin señales sospechosas, la consulta se envía directamente.
- Nuevo filtro `formularios_pw_altcha_lifetime` para la duración del reto (por defecto, 5
  minutos).

## 0.8.0

- Nueva pantalla **Ajustes > Formularios CodePTY** (y enlace **Ajustes** junto a
  **Desactivar**), solo para administradores: email que recibe las consultas (privado),
  números de WhatsApp y de teléfono, y leyenda (texto, color de fondo, color del texto y
  tamaño en rem, con la fuente del sistema). Se guarda en la opción `formularios_pw_settings`.
- Eliminadas todas las constantes de configuración (`CODEPTY_CONTACT_EMAIL`,
  `CODEPTY_CONTACT_PHONE`, `CODEPTY_CONTACT_WHATSAPP` y las `CODEPTY_SHOW_*`), sin migración
  ni valores por defecto. Si siguen en `wp-config.php`, el panel avisa para borrarlas.
  `CODEPTY_ALTCHA_HMAC_KEY` se mantiene.
- Botones: se muestran los que tengan número, en móvil y en escritorio. Números iguales: un
  botón combinado; distintos: dos botones apilados. Los números se muestran tal cual; en
  escritorio se ven como texto para copiarlos.
- Leyenda opcional arriba del todo, independiente de los botones.
- Sin email, el formulario muestra «no disponible», el servidor rechaza las consultas (503)
  y el panel avisa con enlace a los ajustes.
- Evento `contact_click` en Google Analytics (`gtag` o `dataLayer`) al pulsar los botones o
  copiar el número; sin GA no hace nada.
- Al desinstalar se borra la opción de ajustes.

## 0.7.1

- Corregido: «Comprobar de nuevo» en **Escritorio > Actualizaciones** consulta GitHub de
  verdad. Antes la release quedaba guardada hasta 6 horas (30 minutos si GitHub había
  fallado) porque ese enlace no borra el transient `update_plugins` y no se disparaba la
  limpieza de la caché del actualizador. Ahora `update-core.php?force-check=1`, solo para
  usuarios con permiso `update_plugins`, borra esa caché y `update_plugins`, de modo que
  WordPress tampoco omite la comprobación por haberla hecho hace menos de un minuto.
- Pruebas de la comprobación forzada, la caché de fallos y el permiso requerido.

## 0.7.0

- ALTCHA como protección principal, integrado en el plugin y sin CDN: el reto se genera y
  verifica en PHP, caduca a los 5 minutos y solo sirve una vez. Widget discreto y en español.
- Clave de firma en `CODEPTY_ALTCHA_HMAC_KEY`; si no existe, se genera y se guarda en la
  opción `formularios_pw_altcha_key`.
- Envío directo cuando ALTCHA se resuelve y no hay señales sospechosas. La clave por email
  solo se pide si ALTCHA no carga o falla, el envío es demasiado rápido, el mensaje tiene
  enlaces, otro alfabeto o palabras de spam (filtro `formularios_pw_spam_words`), o hay
  varios intentos recientes desde la misma IP o el mismo email.
- Rechazo solo por honeypot o por límites superados.
- Antispam organizado en proveedores (`Formularios_PW_Antispam_Provider`) para añadir
  Cloudflare Turnstile en el futuro con sus claves en `wp-config.php`.
- Aviso en el panel si DR Sendmail no está activo o no tiene el SMTP configurado.
- Corregido: los asuntos usan el nombre de la web en vez de «CodePTY»; el mensaje se limita
  a 4.000 caracteres (no bytes) y el servidor valida los 190 caracteres del nombre.
- Pruebas de los tres caminos (envío directo, clave por email y rechazo) y de ALTCHA.

## 0.6.10

- Inicializados los formularios cargados por Panels PTY sin duplicar eventos.
- Conservada la URL de origen de cada formulario, incluido Home al entrar directamente en un panel.
- Invalidada la caché del script al cambiar su archivo mediante filemtime.

## 0.6.9

- Cambiado el identificador del asunto al formato `TIMESTAMP-XXXX`, con timestamp Unix y
  cuatro caracteres generados mediante `random_int()`.
- Añadido al asunto final el nombre saneado del remitente, sin controles ni saltos de línea
  y limitado a 80 caracteres.
- Añadida la clave de cuatro caracteres al asunto del correo de validación.

## 0.6.8

- Añadido al inicio del asunto un identificador único generado por el servidor.
- El identificador combina timestamp UTC y un sufijo criptográfico para evitar colisiones.

## 0.6.7

- Añadidos botones independientes de teléfono, WhatsApp y combinado solo para smartphones.
- Añadidas validación de números, accesibilidad y advertencias administrativas.
- Añadidas pruebas para las ocho combinaciones posibles de configuración.

## 0.6.6

- Publicación de prueba para validar la actualización automática desde WordPress.
- La acción manual de comprobar actualizaciones vuelve a consultar GitHub inmediatamente.

## 0.6.5

- Añadido el actualizador manual mediante releases públicas de GitHub.
- Añadida validación estricta del asset `formularios_.zip`.
- Añadidas pruebas locales del actualizador y generación segura del paquete.
- Preparada como primera versión que incorpora el actualizador desde GitHub.

## 0.6.4

- Simplificado el plugin al formulario verificado enviado exclusivamente por email.
- Eliminado el almacenamiento permanente de consultas y el antiguo sistema de expedientes.
