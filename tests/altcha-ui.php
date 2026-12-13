<?php

/**
 * Pruebas de ALTCHA en el formulario: dos vistas, botón condicionado y lectura del campo oculto.
 *
 * Se carga desde tests/run.php después de settings.php.
 */

$altcha_strings = (string) file_get_contents(dirname(__DIR__) . '/assets/js/altcha-strings.js');
$contact_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/contact-form.js');
$contact_css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/contact-form.css');

// Solo dos vistas, con los textos (strings) de ALTCHA.
expect_true(strpos($altcha_strings, "i18n.set('es-x-codepty'") !== false, 'Debe registrarse el diccionario propio de ALTCHA.');
expect_true(strpos($altcha_strings, "var notRobot = 'No soy un robot';") !== false && preg_match('/label: notRobot,\s*verifying: notRobot,\s*verificationRequired: notRobot,\s*verified: \'Verificado\',\s*expired: \'\',\s*error: \'\'/', $altcha_strings), 'Solo debe haber «No soy un robot» y «Verificado»; caducidad y error sin texto.');
expect_true(strpos((new Formularios_PW_Altcha())->render_field(), 'language="es-x-codepty"') !== false && strpos((new Formularios_PW_Altcha())->render_field(), 'auto="onload"') !== false, 'El widget debe usar el diccionario propio y verificarse al cargar.');

// Sin avisos y con la casilla desmarcada mientras verifica; con clases, sin estilos en línea.
expect_true((bool) preg_match('/\.codepty-contact__antispam \.altcha-popover\s*\{[^}]*display:\s*none/s', $contact_css), 'No debe mostrarse ningún globo de aviso de ALTCHA.');
expect_true((bool) preg_match('/\.codepty-contact__antispam \.altcha-checkbox\[data-loading=true\] \.altcha-checkbox-spinner\s*\{[^}]*display:\s*none/s', $contact_css), 'Mientras verifica debe verse la casilla desmarcada, no el spinner.');
expect_true(strpos($contact_css, 'has-alert') === false && strpos($contact_js, 'es-x-codepty-expired') === false, 'No deben quedar restos del aviso rojo de la 0.8.1.');
expect_true(strpos($contact_js, '.style.') === false, 'Sin estilos en línea.');

// Botón «Enviar consulta»: no depende de ALTCHA; al enviar decide el servidor.
expect_true(strpos($contact_js, 'antispamVerified') === false && strpos($contact_js, 'is-awaiting-verification') === false && strpos($contact_css, 'is-awaiting-verification') === false, 'El botón no debe desactivarse por el estado de ALTCHA.');
expect_true(strpos($contact_js, 'return waitForAntispam(4000).then(function () {') !== false, 'Al enviar se espera brevemente a ALTCHA y se envía igualmente (el servidor decide).');
expect_true(strpos($contact_js, "antispamWidget.addEventListener('statechange'") !== false, 'El JS debe seguir el estado de ALTCHA.');
expect_true(strpos($contact_js, 'form.reportValidity()') === false && strpos($contact_js, "!field.closest('altcha-widget')") !== false, 'La casilla obligatoria de ALTCHA no debe bloquear el envío.');

// Al caducar se repite la verificación en segundo plano.
expect_true(strpos($contact_js, "if (state === 'expired') {\n                reverifyAntispam();") !== false && strpos($contact_js, 'antispamWidget.reset();') !== false && strpos($contact_js, 'antispamWidget.verify();') !== false, 'Al caducar debe volver a verificarse automáticamente.');

// El campo de ALTCHA se lee del input oculto, no del <altcha-widget> con el mismo name.
expect_true(strpos($contact_js, "form.querySelector('input[name=\"' + formulariosPWContact.antispamField + '\"]')") !== false, 'La espera debe leer el campo oculto de ALTCHA.');
expect_true(strpos($contact_js, "form.querySelector('input[name=\"' + name + '\"], textarea[name=\"' + name + '\"]')") !== false, 'El envío debe leer solo controles, no el widget.');
expect_true(strpos($contact_js, "form.querySelector('[name=\"'") === false, 'Ningún selector por name debe poder devolver el widget.');

// Los tres scripts de ALTCHA son módulos, en orden: textos, textos propios y widget.
$altcha = new Formularios_PW_Altcha();
$tag = $altcha->filter_script_tag("<script src='x.js' id='formularios-pw-altcha-strings-js'></script>", 'formularios-pw-altcha-strings');
expect_true(strpos($tag, '<script type="module"') === 0, 'Los textos propios de ALTCHA deben cargarse como módulo, tras los de «es-es».');

// Duración del reto filtrable (para probar la caducidad) y limitada.
$test_filters['formularios_pw_altcha_lifetime'] = static function () {
    return 20;
};
$challenge = $altcha->create_challenge(1000);
expect_true($challenge['parameters']['expiresAt'] === 1020, 'La duración del reto debe poder acortarse con un filtro.');
$test_filters['formularios_pw_altcha_lifetime'] = static function () {
    return 1;
};
expect_true($altcha->create_challenge(1000)['parameters']['expiresAt'] === 1010, 'La duración mínima del reto debe ser de 10 segundos.');
unset($test_filters['formularios_pw_altcha_lifetime']);
expect_true($altcha->create_challenge(1000)['parameters']['expiresAt'] === 1300, 'Por defecto el reto debe durar 5 minutos.');
