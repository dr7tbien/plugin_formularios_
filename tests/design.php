<?php

/**
 * Pruebas de la 0.10.0: título, botón de envío, orden de los bloques y formulario compacto.
 *
 * Se carga desde tests/run.php después de altcha-ui.php.
 */

/**
 * block_positions - Devuelve la posición de cada bloque presente en el HTML del shortcode.
 *
 * @param string $html HTML del formulario.
 * @return array<string,int> Posiciones de los bloques encontrados, ordenadas.
 */
function block_positions(string $html): array
{
    $markers = array(
        'legend' => 'class="codepty-contact__legend"',
        'form' => 'class="codepty-contact__form"',
        'buttons' => 'class="codepty-contact__alternatives"',
    );
    $positions = array();
    foreach ($markers as $block => $marker) {
        $position = strpos($html, $marker);
        if (false !== $position) {
            $positions[$block] = $position;
        }
    }
    asort($positions);

    return $positions;
}

/**
 * section_inner - Devuelve el contenido del contenedor del shortcode sin espacios en los extremos.
 *
 * @param string $html HTML del formulario.
 * @return string Contenido entre la etiqueta <section> y su cierre.
 */
function section_inner(string $html): string
{
    $start = strpos($html, '>', strpos($html, '<section')) + 1;

    return trim(substr($html, $start, strrpos($html, '</section>') - $start));
}

$design_css = (string) file_get_contents(dirname(__DIR__) . '/assets/css/contact-form.css');
$design_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/contact-form.js');
$admin_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/admin-settings.js');
$test_denied_capabilities = array();

// --- Valores predeterminados (instalación nueva) ----------------------------------------------

set_test_settings(array());
$defaults = Formularios_PW_Settings::all();
expect_true($defaults['form_title'] === 'Cuéntanos qué necesitas' && $defaults['button_text'] === 'Enviar consulta', 'Una instalación nueva debe tener el título y el texto del botón predeterminados.');
expect_true($defaults['button_background'] === '#d71920' && $defaults['button_color'] === '#ffffff', 'Los colores predeterminados deben ser el rojo actual y blanco.');
expect_true(Formularios_PW_Settings::block_order() === array('legend', 'form', 'buttons'), 'El orden predeterminado debe ser leyenda, formulario y botones.');

set_test_settings(array('email' => 'contacto@example.com'));
$html = render_contact_form();
expect_true(strpos($html, '>Cuéntanos qué necesitas</h2>') !== false, 'Por defecto debe verse el título.');
expect_true(strpos($html, '<span class="codepty-contact__start-label">Enviar consulta</span>') !== false, 'Por defecto el botón debe decir «Enviar consulta».');
expect_true(strpos($html, 'style="--codepty-button-bg:#d71920;--codepty-button-color:#ffffff;') !== false, 'Los colores del botón deben ir como variables CSS en el contenedor.');
expect_true(strpos($html, 'Usaremos estos datos') === false && strpos($html, 'codepty-contact__privacy') === false, 'Debe eliminarse el texto «Usaremos estos datos solamente para atender tu consulta».');

// --- Conservar la configuración de una instalación existente (0.9.0) --------------------------

$old = array('email' => 'contacto@example.com', 'whatsapp' => '', 'phone' => '91 545 6750', 'legend_html' => '<p>Oferta</p>');
set_test_settings($old);
$settings = Formularios_PW_Settings::all();
expect_true(array_intersect_key($settings, $old) === $old, 'Al actualizar deben conservarse los ajustes existentes.');
expect_true($settings['form_title'] === 'Cuéntanos qué necesitas' && $settings['block_order'] === 'legend,form,buttons', 'Al actualizar, lo nuevo toma los valores que reproducen el aspecto anterior.');
$positions = array_keys(block_positions(render_contact_form()));
expect_true($positions === array('legend', 'form', 'buttons'), 'Al actualizar debe conservarse el orden existente.');

// --- Las seis ordenaciones ----------------------------------------------------------------------

$orders = array(
    array('legend', 'form', 'buttons'),
    array('legend', 'buttons', 'form'),
    array('form', 'legend', 'buttons'),
    array('form', 'buttons', 'legend'),
    array('buttons', 'legend', 'form'),
    array('buttons', 'form', 'legend'),
);
foreach ($orders as $order) {
    set_test_settings(array_merge($old, array('block_order' => implode(',', $order))));
    $html = render_contact_form();
    expect_true(array_keys(block_positions($html)) === $order, 'Los bloques deben mostrarse en el orden ' . implode(', ', $order) . '.');
    expect_true(substr_count($html, 'codepty-contact__legend"') === 1 && substr_count($html, 'class="codepty-contact__form"') === 1 && substr_count($html, 'class="codepty-contact__alternatives"') === 1, 'Cada bloque debe aparecer una sola vez (' . implode(', ', $order) . ').');
}

foreach (array('form,buttons', 'legend,form,form', 'legend,form,buttons,legend', 'legend,form,otro', '', 'x') as $invalid) {
    set_test_settings(array_merge($old, array('block_order' => $invalid)));
    expect_true(Formularios_PW_Settings::block_order() === array('legend', 'form', 'buttons'), 'Un orden guardado no válido («' . $invalid . '») debe usar el predeterminado.');
}

// --- Bloques vacíos ------------------------------------------------------------------------------

set_test_settings(array('email' => 'contacto@example.com', 'block_order' => 'buttons,legend,form'));
$inner = section_inner(render_contact_form());
expect_true(strpos($inner, '<form class="codepty-contact__form"') === 0 && substr($inner, -7) === '</form>', 'Sin leyenda ni números solo debe quedar el formulario, sin huecos.');

set_test_settings(array('legend_html' => '<p>Oferta</p>', 'phone' => '91 545 6750', 'block_order' => 'buttons,form,legend'));
$inner = section_inner(render_contact_form());
expect_true(array_keys(block_positions($inner)) === array('buttons', 'legend') && strpos($inner, 'codepty-contact__unavailable') !== false, 'Sin email el bloque del formulario es el aviso de no disponible, en su posición.');
expect_true(strpos($inner, '<aside class="codepty-contact__alternatives"') === 0, 'El primer bloque no debe ir precedido de nada.');

set_test_settings(array('legend_html' => '<p> </p>'));
$inner = section_inner(render_contact_form());
expect_true(strpos($inner, '<p class="codepty-contact__unavailable"') === 0 && substr($inner, -4) === '</p>', 'Sin leyenda, sin email y sin números solo debe quedar el aviso.');
expect_true(strpos($design_css, 'gap: 14px;') !== false && !preg_match('/\.codepty-contact__alternatives\s*\{[^}]*border-top/s', $design_css), 'La separación entre bloques debe venir del contenedor, sin separadores propios.');
expect_true((bool) preg_match('/\.codepty-contact__legend\s*\{\s*margin:\s*0;/s', $design_css), 'La leyenda no debe tener margen propio.');

// --- Título del formulario -----------------------------------------------------------------------

set_test_settings(array('email' => 'contacto@example.com', 'form_title' => 'Pide <b>cita</b> & resuelve dudas'));
$html = render_contact_form();
expect_true(strpos($html, '>Pide &lt;b&gt;cita&lt;/b&gt; &amp; resuelve dudas</h2>') !== false, 'El título editado debe mostrarse escapado.');

set_test_settings(array('email' => 'contacto@example.com', 'form_title' => ''));
$html = render_contact_form();
expect_true(strpos($html, '-title"') === false && strpos($html, 'Cuéntanos qué necesitas') === false, 'Con el título vacío no debe mostrarse ni ocupar espacio.');
expect_true(strpos($html, '<div class="codepty-contact__initial">') !== false && preg_match('/<div class="codepty-contact__initial">\s*<div class="codepty-contact__field">/', $html), 'Sin título el primer elemento debe ser el campo Nombre.');

// --- Botón de envío --------------------------------------------------------------------------------

set_test_settings(array('email' => 'contacto@example.com', 'button_text' => 'Pedir <i>cita</i>', 'button_background' => '#0057B8', 'button_color' => '#000'));
$html = render_contact_form();
expect_true(strpos($html, '<span class="codepty-contact__start-label">Pedir &lt;i&gt;cita&lt;/i&gt;</span>') !== false, 'El texto del botón debe poder personalizarse y escaparse.');
expect_true(strpos($html, 'style="--codepty-button-bg:#0057b8;--codepty-button-color:#000;') !== false, 'Los colores personalizados deben llegar a las variables CSS.');

set_test_settings(array('email' => 'contacto@example.com', 'button_text' => '  ', 'button_background' => 'red;background:url(x)', 'button_color' => '#fff" onload="x'));
$html = render_contact_form();
expect_true(strpos($html, '>Enviar consulta</span>') !== false, 'Un texto del botón vacío debe usar el predeterminado.');
expect_true(strpos($html, 'style="--codepty-button-bg:#d71920;--codepty-button-color:#ffffff;') !== false && strpos($html, 'url(x)') === false && strpos($html, 'onload="x') === false, 'Un color guardado no válido no debe llegar al HTML.');

expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__submit\s*\{[^}]*background:\s*var\(--codepty-button-bg, #d71920\);[^}]*color:\s*var\(--codepty-button-color, #fff\);[^}]*box-shadow:\s*none;/s', $design_css), 'El botón debe usar las variables y no tener sombra.');
expect_true(strpos($design_css, 'rgba(215, 25, 32, 0.24)') === false, 'Debe eliminarse la sombra roja del botón.');
expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__submit:disabled,\s*\.codepty-contact \.codepty-contact__submit:disabled:hover\s*\{[^}]*background:\s*#c5cbd3;/s', $design_css), 'Desactivado, el botón debe verse gris aunque tenga colores propios.');
expect_true(strpos($design_js, "setBusy(startButton, true, 'Enviando…', startText)") !== false && strpos($design_js, "setBusy(startButton, false, 'Enviando…', startText)") !== false, 'Tras enviar, el botón debe recuperar su texto configurado.');

expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__number,\s*\.codepty-contact \.codepty-contact__alternative-number\s*\{[^}]*color:\s*var\(--codepty-number-color, #263650\);[^}]*font-size:\s*var\(--codepty-contact-size, 1\.5rem\);[^}]*font-weight:\s*700;[^}]*overflow-wrap:\s*anywhere;/s', $design_css), 'Los números deben usar el tamaño y el color configurados, en negrita y sin desbordar.');
expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__alternative-icon\s*\{\s*width:\s*var\(--codepty-contact-size, 1\.5rem\);\s*height:\s*var\(--codepty-contact-size, 1\.5rem\);\s*flex:\s*0 0 var\(--codepty-contact-size, 1\.5rem\);/s', $design_css), 'Los iconos deben usar el tamaño configurado en width, height y flex-basis.');
expect_true((bool) preg_match('/\.codepty-contact__alternative-icon--phone\s*\{\s*color:\s*var\(--codepty-phone-color, #1261a6\);/s', $design_css) && (bool) preg_match('/\.codepty-contact__alternative-icon--whatsapp\s*\{\s*color:\s*var\(--codepty-whatsapp-color, #25d366\);/s', $design_css), 'Los iconos deben usar sus colores configurados.');
expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__alternative\s*\{[^}]*align-items:\s*center;[^}]*justify-content:\s*center;/s', $design_css), 'Iconos y números deben ir centrados.');

// --- Formulario compacto -----------------------------------------------------------------------

expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__field\s*\{\s*margin:\s*0 0 10px;/s', $design_css), 'Los campos deben tener el mismo espacio vertical.');
expect_true((bool) preg_match('/\.codepty-contact \.codepty-contact__field input,\s*\.codepty-contact \.codepty-contact__field textarea\s*\{[^}]*margin:\s*0;/s', $design_css), 'Los márgenes del tema en los campos no deben descuadrar el espaciado.');

// --- Saneado y persistencia de los ajustes nuevos --------------------------------------------

set_test_settings(array());
$test_settings_errors = array();
$clean = Formularios_PW_Settings::sanitize(array(
    'email' => 'contacto@example.com',
    'form_title' => "  Pide <script>x</script>cita\n ",
    'button_text' => str_repeat('a', 80),
    'button_background' => ' #00AA55 ',
    'button_color' => '#FFF',
    'block_order' => 'buttons,form,legend',
));
expect_true($clean['form_title'] === 'Pide xcita' && strlen($clean['button_text']) === Formularios_PW_Settings::MAX_BUTTON_TEXT_LENGTH, 'El título y el texto del botón deben sanearse y limitarse.');
expect_true($clean['button_background'] === '#00aa55' && $clean['button_color'] === '#fff' && $clean['block_order'] === 'buttons,form,legend' && !$test_settings_errors, 'Colores y orden válidos deben guardarse sin errores.');
set_test_settings($clean);
expect_true(Formularios_PW_Settings::all() === $clean && Formularios_PW_Settings::block_order() === array('buttons', 'form', 'legend'), 'Los ajustes guardados deben persistir.');

$clean = Formularios_PW_Settings::sanitize(array('form_title' => '', 'button_text' => '', 'button_background' => '', 'button_color' => ''));
expect_true($clean['form_title'] === '' && $clean['button_text'] === 'Enviar consulta', 'El título puede vaciarse; el texto del botón vacío vuelve al predeterminado.');
expect_true($clean['button_background'] === '#d71920' && $clean['button_color'] === '#ffffff', 'Un color vacío debe volver al predeterminado.');

set_test_settings(array('email' => 'contacto@example.com', 'button_background' => '#123456', 'block_order' => 'form,legend,buttons'));
$test_settings_errors = array();
$clean = Formularios_PW_Settings::sanitize(array('button_background' => 'rojo', 'button_color' => 'url(x)', 'block_order' => 'form,form,legend'));
expect_true($clean['button_background'] === '#123456' && $clean['button_color'] === '#ffffff' && $clean['block_order'] === 'form,legend,buttons', 'Un valor no válido debe conservar el anterior.');
expect_true(count($test_settings_errors) === 3, 'Cada color u orden no válido debe avisar al administrador.');

$clean = Formularios_PW_Settings::sanitize(array('email' => 'contacto@example.com'));
expect_true($clean['button_background'] === '#123456' && $clean['block_order'] === 'form,legend,buttons' && $clean['form_title'] === 'Cuéntanos qué necesitas', 'Los ajustes de diseño que no se envían deben conservarse.');

// --- Pantalla de ajustes -------------------------------------------------------------------------

expect_true(strpos($admin_js, ".wpColorPicker()") !== false && strpos($admin_js, '.sortable(') !== false, 'Los ajustes deben usar el selector de colores de WordPress y arrastrar y soltar.');
expect_true(strpos($admin_js, 'formularios-pw-block-up') !== false && strpos($admin_js, 'formularios-pw-block-down') !== false && strpos($admin_js, "$('.formularios-pw-block-order').val(order.join(','))") !== false, 'Las flechas deben mover los bloques y actualizar el orden guardado.');
set_test_settings(array('block_order' => 'buttons,legend,form'));
$page = capture_output(array(Formularios_PW_Settings::class, 'render_design_sections'));
expect_true(strpos($page, 'Título del formulario') !== false && strpos($page, 'Botón de envío') !== false && strpos($page, 'Orden de los bloques') !== false, 'La pantalla debe tener las secciones nuevas.');
expect_true(strpos($page, 'value="buttons,legend,form"') !== false && strpos($page, 'data-block="buttons"') < strpos($page, 'data-block="legend"') && strpos($page, 'data-block="legend"') < strpos($page, 'data-block="form"'), 'La lista debe mostrar el orden guardado.');
expect_true(strpos($page, 'data-default-color="#d71920"') !== false && strpos($page, 'data-default-color="#ffffff"') !== false, 'El selector de colores debe conocer los colores predeterminados.');
set_test_settings(array('email' => 'contacto@example.com'));

// --- Iconos y números de contacto (0.11.0) ---------------------------------------------------

set_test_settings(array('email' => 'contacto@example.com', 'phone' => '91 545 6750'));
$style = Formularios_PW_Settings::contact_style();
expect_true($style === array('size' => '1.5rem', 'phone' => '#1261a6', 'whatsapp' => '#25d366', 'number' => '#263650'), 'Iconos y números deben tener los valores predeterminados.');
expect_true(strpos(render_contact_form(), ';--codepty-contact-size:1.5rem;--codepty-phone-color:#1261a6;--codepty-whatsapp-color:#25d366;--codepty-number-color:#263650"') !== false, 'Tamaño y colores deben llegar como variables CSS.');

set_test_settings(array('email' => 'contacto@example.com', 'contact_size' => '1.25', 'contact_phone_color' => '#ABCDEF', 'contact_whatsapp_color' => '#000', 'contact_number_color' => '#112233'));
expect_true(strpos(render_contact_form(), '--codepty-contact-size:1.25rem;--codepty-phone-color:#abcdef;--codepty-whatsapp-color:#000;--codepty-number-color:#112233') !== false, 'Los valores personalizados deben aplicarse.');

set_test_settings(array('email' => 'contacto@example.com', 'contact_size' => '9;color:red', 'contact_phone_color' => 'url(x)'));
$html = render_contact_form();
expect_true(strpos($html, '--codepty-contact-size:1.5rem;--codepty-phone-color:#1261a6') !== false && strpos($html, 'url(x)') === false && strpos($html, 'color:red') === false, 'Un valor guardado no válido no debe llegar al HTML.');

foreach (array('1.5' => '1.5', '1,75' => '1.75', ' 2 ' => '2', '0.8' => '0.8', '3' => '3', '1.50' => '1.5') as $raw => $expected) {
    expect_true(Formularios_PW_Settings::sanitize_contact_size((string) $raw) === $expected, 'El tamaño «' . $raw . '» debe admitirse como ' . $expected . '.');
}
foreach (array('0.7', '3.1', 'abc', '-1', '1e1', '1.5rem', '1.5;x') as $raw) {
    expect_true(Formularios_PW_Settings::sanitize_contact_size($raw) === null, 'El tamaño «' . $raw . '» debe rechazarse.');
}

set_test_settings(array('email' => 'contacto@example.com', 'contact_size' => '2', 'contact_number_color' => '#111111'));
$test_settings_errors = array();
$clean = Formularios_PW_Settings::sanitize(array('contact_size' => '1,2', 'contact_phone_color' => '#FF0000', 'contact_whatsapp_color' => '', 'contact_number_color' => 'negro'));
expect_true($clean['contact_size'] === '1.2' && $clean['contact_phone_color'] === '#ff0000' && $clean['contact_whatsapp_color'] === '#25d366' && $clean['contact_number_color'] === '#111111', 'Tamaño y colores deben sanearse; vacío vuelve al predeterminado y no válido conserva el anterior.');
expect_true(count($test_settings_errors) === 1, 'Un color no válido debe avisar al administrador.');
$clean = Formularios_PW_Settings::sanitize(array('contact_size' => '5'));
expect_true($clean['contact_size'] === '2' && count($test_settings_errors) === 2, 'Un tamaño fuera de rango no debe guardarse y debe avisar.');

// Restaurar valores predeterminados: solo los cuatro ajustes de iconos y números.
$saved = array('email' => 'contacto@example.com', 'phone' => '91 545 6750', 'whatsapp' => '', 'legend_html' => '<p>Oferta</p>', 'form_title' => 'Título', 'button_text' => 'Pedir cita', 'button_background' => '#0057b8', 'button_color' => '#000000', 'block_order' => 'buttons,form,legend', 'contact_size' => '2.2', 'contact_phone_color' => '#ff0000', 'contact_whatsapp_color' => '#00ff00', 'contact_number_color' => '#0000ff');
set_test_settings($saved);
$test_settings_errors = array();
$clean = Formularios_PW_Settings::sanitize(array('email' => 'otro@example.com', 'form_title' => 'Cambiado sin guardar', 'contact_size' => '2.9', 'reset_contact_style' => '1'));
$expected = array_merge($saved, array('contact_size' => '1.5', 'contact_phone_color' => '#1261a6', 'contact_whatsapp_color' => '#25d366', 'contact_number_color' => '#263650'));
ksort($clean);
ksort($expected);
expect_true($clean === $expected && !$test_settings_errors, 'Restaurar debe devolver a los valores predeterminados solo iconos y números, sin tocar el resto.');
$clean = Formularios_PW_Settings::sanitize(array_merge($saved, array('reset_contact_style' => '')));
expect_true($clean['contact_size'] === '2.2' && !isset($clean['reset_contact_style']), 'Sin pulsar Restaurar se guarda normalmente y la marca no se guarda.');

$page = capture_output(array(Formularios_PW_Settings::class, 'render_design_sections'));
expect_true(strpos($page, 'Iconos y números de contacto') !== false && strpos($page, 'Tamaño de iconos y números (rem)') !== false && strpos($page, 'Restaurar valores predeterminados') !== false, 'La pantalla debe tener la sección de iconos y números con su botón.');
expect_true(strpos($page, 'data-default-color="#1261a6"') !== false && strpos($page, 'data-default-color="#25d366"') !== false && strpos($page, 'data-default-color="#263650"') !== false && strpos($page, 'step="any"') !== false, 'Colores con el selector de WordPress y tamaño con decimales.');
expect_true(strpos($admin_js, "form.find('.formularios-pw-reset-contact-style').val('1')") !== false, 'El botón Restaurar debe enviar la marca de restauración.');
set_test_settings(array('email' => 'contacto@example.com'));
