<?php

/**
 * Pruebas de la 0.8.0: ajustes, botones, leyenda, falta de email y constantes antiguas.
 *
 * Se carga desde tests/run.php después de contact-flow.php.
 */

/**
 * set_test_settings - Sustituye la opción de ajustes del plugin.
 *
 * @param array $settings Ajustes simulados.
 * @return void
 */
function set_test_settings(array $settings): void
{
    global $test_options;
    $test_options[Formularios_PW_Settings::OPTION] = $settings;
}

/**
 * render_contact_form - Pinta el shortcode completo con los ajustes actuales.
 *
 * @return string HTML del formulario.
 */
function render_contact_form(): string
{
    return (new Formularios_PW_Contact_Form())->render();
}

/**
 * capture_output - Devuelve lo que imprime una función.
 *
 * @param callable $callback Función que imprime.
 * @return string Salida capturada.
 */
function capture_output(callable $callback): string
{
    ob_start();
    $callback();
    return (string) ob_get_clean();
}

// --- Botones: combinaciones de teléfono y WhatsApp -----------------------------------------

$same = Formularios_PW_Contact_Buttons::resolve('+507 6672-6470', ' +507 6672-6470 ');
expect_true(count($same) === 1 && $same[0]['type'] === 'combined', 'Números iguales (tras recortar) deben dar un único botón combinado.');
expect_true($same[0]['display'] === '+507 6672-6470', 'El número debe mostrarse tal como se escribió.');
expect_true($same[0]['tel_url'] === 'tel:+50766726470' && $same[0]['whatsapp_url'] === 'https://wa.me/50766726470', 'Los enlaces deben construirse solo con los dígitos.');

$different = Formularios_PW_Contact_Buttons::resolve('6123-4567', '+507 6672 6470');
expect_true(count($different) === 2, 'Números distintos deben dar dos botones.');
expect_true($different[0]['type'] === 'whatsapp' && $different[1]['type'] === 'phone', 'Con números distintos debe haber un botón de WhatsApp y otro de teléfono.');
expect_true($different[1]['tel_url'] === 'tel:61234567' && $different[1]['display'] === '6123-4567', 'Un número sin prefijo no debe recibir uno inventado.');

$only_phone = Formularios_PW_Contact_Buttons::resolve('+507 6123 4567', '');
expect_true(count($only_phone) === 1 && $only_phone[0]['type'] === 'phone', 'Solo teléfono debe dar solo el botón de teléfono.');

$only_whatsapp = Formularios_PW_Contact_Buttons::resolve('   ', '+507 6672 6470');
expect_true(count($only_whatsapp) === 1 && $only_whatsapp[0]['type'] === 'whatsapp', 'Solo WhatsApp debe dar solo el botón de WhatsApp.');

expect_true(Formularios_PW_Contact_Buttons::resolve('', '') === array(), 'Sin números no debe haber botones.');

set_test_settings(array('email' => 'contacto@example.com', 'phone' => '+507 6672 6470', 'whatsapp' => '+507 6672 6470'));
$html = Formularios_PW_Contact_Buttons::render();
$mobile = substr($html, strpos($html, 'alternatives-list--mobile'), strpos($html, 'alternatives-list--desktop') - strpos($html, 'alternatives-list--mobile'));
expect_true(strpos($mobile, 'codepty-contact__alternative--combined') !== false && substr_count($mobile, '<a ') === 2, 'El combinado móvil debe tener dos enlaces hermanos.');
$first_close = strpos($mobile, '</a>');
expect_true($first_close !== false && $first_close < strpos($mobile, '<a ', strpos($mobile, '<a ') + 1), 'El combinado no debe anidar enlaces.');
expect_true(strpos($html, 'class="codepty-contact__number" data-contact-method="combined">+507 6672 6470</span>') !== false, 'En escritorio el número debe verse como texto para copiar.');
expect_true(strpos($html, 'Teléfono') === false && strpos($html, '>WhatsApp<') === false && strpos($html, 'WhatsApp:') === false && strpos($html, 'Llamar al +') === false, 'Los botones solo deben mostrar iconos y números, sin textos visibles.');
expect_true(substr_count($html, 'codepty-contact__alternative-icon--phone') === 2 && substr_count($html, 'codepty-contact__alternative-icon--whatsapp') === 2 && substr_count($html, '>+507 6672 6470</span>') === 2, 'Con números iguales deben verse los dos iconos y un único número (móvil y escritorio).');
expect_true(strpos($html, 'class="codepty-contact__alternative-icon-link" href="https://wa.me/50766726470"') !== false, 'En escritorio el icono de WhatsApp debe enlazar a wa.me.');
expect_true(strpos($html, 'También puedes contactarnos') === false && strpos($html, 'alternatives-intro') === false, 'Los botones ya no llevan el texto «También puedes contactarnos aquí».');

set_test_settings(array('email' => 'contacto@example.com', 'phone' => '+507 6123 4567', 'whatsapp' => '+507 6672 6470'));
$html = Formularios_PW_Contact_Buttons::render();
expect_true(strpos($html, 'codepty-contact__alternative--combined') === false, 'Números distintos no deben mostrar el combinado.');
expect_true(strpos($html, 'href="tel:+50761234567"') !== false && strpos($html, 'href="https://wa.me/50766726470"') !== false, 'Cada botón debe usar su propio número.');
expect_true(substr_count($html, 'codepty-contact__alternative-number') === 2 && strpos($html, 'Teléfono') === false, 'Con números distintos deben mantenerse dos botones, solo con iconos y números.');
expect_true(strpos($html, 'data-contact-method="phone">+507 6123 4567</span>') !== false && strpos($html, 'data-contact-method="whatsapp">+507 6672 6470</span>') !== false, 'En escritorio deben verse los dos números como texto.');

set_test_settings(array('email' => 'contacto@example.com', 'phone' => '+507 6123 4567'));
$html = Formularios_PW_Contact_Buttons::render();
expect_true(strpos($html, 'tel:+50761234567') !== false && strpos($html, 'wa.me') === false, 'Solo teléfono no debe mostrar WhatsApp.');

set_test_settings(array('email' => 'contacto@example.com', 'whatsapp' => '+507 6672 6470'));
$html = Formularios_PW_Contact_Buttons::render();
expect_true(strpos($html, 'wa.me/50766726470') !== false && strpos($html, 'tel:') === false, 'Solo WhatsApp no debe mostrar el teléfono.');

set_test_settings(array('email' => 'contacto@example.com'));
expect_true(Formularios_PW_Contact_Buttons::render() === '', 'Sin números no debe pintarse la zona de botones.');
expect_true(strpos(render_contact_form(), 'codepty-contact__alternatives') === false, 'El formulario sin números no debe incluir botones.');

set_test_settings(array('email' => 'contacto@example.com', 'phone' => '<b>+507</b> 6123 4567'));
expect_true(strpos(Formularios_PW_Contact_Buttons::render(), '<b>') === false, 'El número debe escaparse al pintarlo.');

// Botones visibles en móvil y en escritorio.
$contact_css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/contact-form.css');
$contact_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/contact-form.js');
expect_true(!preg_match('/\.codepty-contact__alternatives\s*\{[^}]*display:\s*none/s', $contact_css), 'La zona de botones ya no debe ocultarse en escritorio.');
expect_true((bool) preg_match('/\.codepty-contact\.is-smartphone \.codepty-contact__alternatives-list--mobile\s*\{[^}]*display:\s*grid/s', $contact_css), 'En smartphone deben verse los enlaces.');
expect_true((bool) preg_match('/\.codepty-contact\.is-smartphone \.codepty-contact__alternatives-list--desktop\s*\{[^}]*display:\s*none/s', $contact_css), 'En smartphone deben ocultarse los números como texto.');
expect_true(strpos($contact_js, "contact.classList.add('is-smartphone')") !== false, 'El JS debe seguir marcando los smartphones.');

// Medición en Google Analytics.
expect_true(strpos($contact_js, "window.gtag('event', 'contact_click'") !== false, 'Debe enviarse contact_click con gtag.');
expect_true(strpos($contact_js, 'window.dataLayer.push(params)') !== false, 'Sin gtag debe usarse dataLayer.');
expect_true(strpos($contact_js, "typeof window.gtag === 'function'") !== false && strpos($contact_js, 'catch (error)') !== false, 'Sin GA no debe haber errores.');

// --- Leyenda ---------------------------------------------------------------------------------

set_test_settings(array('email' => 'contacto@example.com'));
expect_true(Formularios_PW_Contact_Form::render_legend() === '', 'Sin texto no debe haber leyenda.');
expect_true(strpos(render_contact_form(), 'codepty-contact__legend') === false, 'El formulario sin texto de leyenda no debe incluirla.');
set_test_settings(array('email' => 'contacto@example.com', 'legend_html' => " <p> </p>\n"));
expect_true(Formularios_PW_Contact_Form::render_legend() === '', 'Una leyenda solo con etiquetas vacías no debe mostrarse.');

set_test_settings(array('email' => 'contacto@example.com', 'legend_html' => 'La oferta del <strong>mes</strong>'));
$legend = Formularios_PW_Contact_Form::render_legend();
expect_true($legend === '<div class="codepty-contact__legend"><p>La oferta del <strong>mes</strong></p></div>', 'La leyenda debe mostrar el HTML del editor con párrafos (wpautop).');
$form_html = render_contact_form();
expect_true(strpos($form_html, 'codepty-contact__legend') !== false && strpos($form_html, 'codepty-contact__legend') < strpos($form_html, '<form'), 'La leyenda debe ir arriba del todo.');
expect_true(strpos($form_html, 'codepty-contact__alternatives') === false, 'La leyenda no debe añadir botones.');
expect_true(strpos($legend, 'style=') === false, 'El contenedor de la leyenda no debe llevar estilos propios.');
expect_true(!preg_match('/\.codepty-contact__legend\s*\{[^}]*(background|color|font-size|font-weight|text-align)/s', $contact_css), 'El CSS no debe imponer fondo, color ni tamaño a la leyenda.');

// Migración desde la leyenda de la 0.8.x.
set_test_settings(array('email' => 'contacto@example.com', 'legend_text' => 'Todos tus servicios web por $200', 'legend_background' => '#d71920', 'legend_color' => '#ffffff', 'legend_size' => ''));
Formularios_PW_Settings::migrate_legend();
$stored = $test_options[Formularios_PW_Settings::OPTION];
expect_true(!isset($stored['legend_text']) && !isset($stored['legend_background']) && !isset($stored['legend_color']) && !isset($stored['legend_size']), 'La migración debe borrar las claves antiguas.');
expect_true($stored['email'] === 'contacto@example.com', 'La migración debe conservar el resto de ajustes.');
expect_true(strpos($stored['legend_html'], 'background-color:#d71920;color:#ffffff') !== false && strpos($stored['legend_html'], '>Todos tus servicios web por $200</p>') !== false, 'La migración debe generar HTML con el texto y los colores.');
expect_true(strpos($stored['legend_html'], 'text-align:center') !== false && strpos($stored['legend_html'], 'font-weight:700') !== false, 'La migración debe conservar el aspecto (centrado y negrita).');
Formularios_PW_Settings::migrate_legend();
expect_true($test_options[Formularios_PW_Settings::OPTION] === $stored, 'La migración solo debe hacerse una vez.');

set_test_settings(array('legend_text' => '<b>x</b>', 'legend_size' => '1.5', 'legend_color' => 'azul'));
Formularios_PW_Settings::migrate_legend();
$stored = $test_options[Formularios_PW_Settings::OPTION];
expect_true(strpos($stored['legend_html'], '&lt;b&gt;x&lt;/b&gt;') !== false && strpos($stored['legend_html'], 'font-size:1.5rem') !== false && strpos($stored['legend_html'], 'azul') === false, 'La migración debe escapar el texto y descartar colores no válidos.');

set_test_settings(array('legend_text' => '', 'legend_background' => '#fff'));
Formularios_PW_Settings::migrate_legend();
expect_true($test_options[Formularios_PW_Settings::OPTION] === array('legend_html' => ''), 'Una leyenda antigua vacía debe migrar a vacía.');

// --- Saneado de los ajustes -------------------------------------------------------------------

set_test_settings(array());
$test_settings_errors = array();
$test_denied_capabilities = array();
$clean = Formularios_PW_Settings::sanitize(array(
    'email' => ' contacto@example.com ',
    'whatsapp' => "  +507 6672-6470\n",
    'phone' => '  (507) 6123 4567 ',
    'legend_html' => ' <p style="background:#d71920">Oferta</p><script>x</script> ',
    'legend_background' => '#FFCC00',
    'otra' => 'x',
));
expect_true($clean['email'] === 'contacto@example.com', 'El email debe guardarse saneado.');
expect_true($clean['whatsapp'] === '+507 6672-6470' && $clean['phone'] === '(507) 6123 4567', 'Los números solo deben recortarse, sin reinterpretarlos.');
expect_true($clean['legend_html'] === '<p style="background:#d71920">Oferta</p><script>x</script>', 'Con unfiltered_html la leyenda debe guardarse tal cual.');
expect_true(array_keys($clean) === array_keys(Formularios_PW_Settings::defaults()) && !$test_settings_errors, 'Solo deben guardarse claves conocidas y sin errores.');

$test_denied_capabilities = array('unfiltered_html');
$clean = Formularios_PW_Settings::sanitize(array('legend_html' => '<p>Oferta</p><script>x</script>'));
expect_true($clean['legend_html'] === '<p>Oferta</p>', 'Sin unfiltered_html la leyenda debe limpiarse con wp_kses_post.');
$test_denied_capabilities = array();

set_test_settings(array('email' => 'bueno@example.com', 'phone' => '+507 1'));
$test_settings_errors = array();
$clean = Formularios_PW_Settings::sanitize(array('email' => 'no-es-email', 'phone' => 'sin dígitos', 'whatsapp' => ''));
expect_true($clean['email'] === 'bueno@example.com' && $clean['phone'] === '+507 1', 'Un valor no válido debe conservar el anterior.');
expect_true(count($test_settings_errors) === 2, 'Cada valor no válido debe avisar al administrador.');

$clean = Formularios_PW_Settings::sanitize('basura');
expect_true($clean['email'] === 'bueno@example.com' && $clean['whatsapp'] === '', 'Una entrada que no es un array no debe romper los ajustes.');

// --- Sin email: aviso en el panel y formulario sin envíos -----------------------------------

set_test_settings(array('phone' => '+507 6123 4567'));
expect_true(Formularios_PW_Settings::recipient() === '', 'Sin email configurado no debe haber destinatario.');
$form_html = render_contact_form();
expect_true(strpos($form_html, '<form') === false && strpos($form_html, 'El formulario de contacto no está disponible en este momento.') !== false, 'Sin email el formulario debe sustituirse por un mensaje claro.');
expect_true(strpos($form_html, 'tel:+50761234567') !== false, 'Sin email deben seguir viéndose los botones.');
$notice = capture_output(array(Formularios_PW_Settings::class, 'render_missing_email_notice'));
expect_true(strpos($notice, 'falta el email que recibe las consultas') !== false && strpos($notice, 'options-general.php?page=formularios-pw-settings') !== false, 'Sin email debe avisarse en el panel con enlace a Ajustes.');
$test_denied_capabilities = array('manage_options');
expect_true(capture_output(array(Formularios_PW_Settings::class, 'render_missing_email_notice')) === '', 'El aviso solo debe verse con manage_options.');
$test_denied_capabilities = array();

$response = run_handler('handle_start', contact_post());
expect_true($response && $response->success === false && $response->status === 503 && !$test_mails, 'Sin email el servidor debe rechazar las consultas con 503.');
$response = run_handler('handle_send_code', contact_post());
expect_true($response && $response->status === 503, 'Sin email tampoco deben enviarse claves.');

set_test_settings(array('email' => 'no-valido'));
expect_true(strpos(render_contact_form(), '<form') === false, 'Un email no válido equivale a no tenerlo.');

set_test_settings(array('email' => 'contacto@example.com'));
expect_true(capture_output(array(Formularios_PW_Settings::class, 'render_missing_email_notice')) === '', 'Con email no debe avisarse.');
expect_true(strpos(render_contact_form(), '<form') !== false, 'Con email el formulario debe pintarse.');

// --- Enlace «Ajustes» en la lista de plugins --------------------------------------------------

$links = Formularios_PW_Settings::action_links(array('deactivate' => '<a href="#">Desactivar</a>'));
expect_true(count($links) === 2 && strpos(reset($links), 'options-general.php?page=formularios-pw-settings') !== false, 'Debe añadirse «Ajustes» junto a «Desactivar».');

// --- Constantes antiguas ----------------------------------------------------------------------

expect_true(Formularios_PW_Settings::old_constants() === array(), 'Sin constantes antiguas no debe avisarse.');
expect_true(capture_output(array(Formularios_PW_Settings::class, 'render_old_constants_notice')) === '', 'Sin constantes antiguas no debe haber aviso.');
define('CODEPTY_CONTACT_EMAIL', 'antiguo@example.com');
define('CODEPTY_SHOW_PHONE_WHATSAPP_BUTTON_ON_SMARTPHONES', true);
$notice = capture_output(array(Formularios_PW_Settings::class, 'render_old_constants_notice'));
expect_true(strpos($notice, 'Estas constantes ya no se usan; configura el plugin en') !== false && strpos($notice, 'y bórralas') !== false, 'Debe avisarse de las constantes antiguas.');
expect_true(strpos($notice, '<code>CODEPTY_CONTACT_EMAIL</code>') !== false && strpos($notice, '<code>CODEPTY_SHOW_PHONE_WHATSAPP_BUTTON_ON_SMARTPHONES</code>') !== false && strpos($notice, 'CODEPTY_CONTACT_PHONE') === false, 'El aviso debe nombrar solo las constantes definidas.');
expect_true(Formularios_PW_Settings::recipient() === 'contacto@example.com', 'La constante antigua no debe usarse como destinatario.');
set_test_settings(array());
expect_true(Formularios_PW_Settings::recipient() === '' && Formularios_PW_Contact_Buttons::render() === '', 'Sin ajustes no se usa ninguna constante antigua (sin migración ni valores por defecto).');
$test_denied_capabilities = array('manage_options');
expect_true(capture_output(array(Formularios_PW_Settings::class, 'render_old_constants_notice')) === '', 'El aviso de constantes solo debe verse con manage_options.');
$test_denied_capabilities = array();
set_test_settings(array('email' => 'contacto@example.com'));
