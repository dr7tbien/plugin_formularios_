<?php

/**
 * Pruebas de la 0.8.1: aviso de ALTCHA en la propia casilla y lectura del campo oculto.
 *
 * Se carga desde tests/run.php después de settings.php.
 */

$altcha_strings = (string) file_get_contents(dirname(__DIR__) . '/assets/js/altcha-strings.js');
$contact_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/contact-form.js');
$contact_css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/contact-form.css');

// Textos de ALTCHA (strings) para la casilla.
expect_true(strpos($altcha_strings, "i18n.set('es-x-codepty-expired'") !== false && strpos($altcha_strings, "label: 'Verificación caducada. Vuelve a pulsar la casilla'") !== false, 'Debe registrarse el texto de verificación caducada como etiqueta de ALTCHA.');
expect_true(strpos($altcha_strings, "i18n.set('es-x-codepty-error'") !== false && strpos($altcha_strings, 'Vuelve a pulsar la casilla') !== false, 'El estado de error debe tener el mismo tratamiento.');
expect_true(strpos($contact_js, "antispamWidget.addEventListener('statechange'") !== false && strpos($contact_js, "configure({language: alertLanguage || 'es-es'})") !== false, 'El JS debe cambiar los textos según el estado y volver a «es-es» al verificar.');

// Sin aviso aparte y con clases, sin estilos en línea.
expect_true((bool) preg_match('/\.codepty-contact__antispam \.altcha-popover\[data-variant="error"\]\s*\{[^}]*display:\s*none/s', $contact_css), 'No debe mostrarse el aviso aparte de ALTCHA.');
expect_true((bool) preg_match('/\.codepty-contact__antispam\.has-alert \.altcha-main\s*\{[^}]*border-color:[^}]*background-color:/s', $contact_css), 'La caja caducada o con error debe tener borde y fondo rojos.');
expect_true((bool) preg_match('/\.codepty-contact__antispam\.has-alert \.altcha-main label\s*\{[^}]*color:/s', $contact_css), 'El texto de la casilla debe ir en rojo.');
expect_true(strpos($contact_js, "classList.toggle('has-alert'") !== false && strpos($contact_js, '.style.') === false, 'El estado debe marcarse con clases, sin estilos en línea.');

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
