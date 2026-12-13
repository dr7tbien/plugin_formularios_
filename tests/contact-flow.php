<?php

/**
 * Pruebas del flujo 0.7.0: envío directo, clave por email y rechazo, más ALTCHA y antispam.
 *
 * Se incluye desde tests/run.php, que ya define los stubs y `expect_true()`.
 */

$test_filters['formularios_pw_altcha_cost'] = static function () {
    return 100;
};

/**
 * solve_altcha - Resuelve un reto como lo haría el widget en el navegador.
 *
 * @param array $challenge Reto con `parameters` y `signature`.
 * @return string Payload en base64.
 */
function solve_altcha(array $challenge): string
{
    $parameters = $challenge['parameters'];
    for ($counter = 0; $counter < 1000000; $counter++) {
        $key = bin2hex(hash_pbkdf2('sha256', hex2bin($parameters['nonce']) . pack('N', $counter), hex2bin($parameters['salt']), $parameters['cost'], $parameters['keyLength'], true));
        if (0 === strpos($key, $parameters['keyPrefix'])) {
            return base64_encode(json_encode(array(
                'challenge' => array('parameters' => $parameters, 'signature' => $challenge['signature']),
                'solution' => array('counter' => $counter, 'derivedKey' => $key, 'time' => 12.5),
            ), JSON_UNESCAPED_SLASHES));
        }
    }

    return '';
}

/**
 * test_uuid - Genera un UUID v4 válido para cada envío de prueba.
 *
 * @return string UUID.
 */
function test_uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * test_form_token - Firma una marca de inicio de formulario con la antigüedad indicada.
 *
 * @param int $age Segundos transcurridos desde el renderizado.
 * @return string Token firmado.
 */
function test_form_token(int $age): string
{
    $timestamp = time() - $age;
    return $timestamp . '.' . hash_hmac('sha256', 'formularios_pw_submit_contact|' . $timestamp, wp_salt('nonce'));
}

/**
 * contact_post - Construye un envío limpio con ALTCHA resuelto y aplica cambios.
 *
 * @param array $overrides Campos que se sustituyen.
 * @return array Datos para `$_POST`.
 */
function contact_post(array $overrides = array()): array
{
    $altcha = new Formularios_PW_Altcha();
    return array_merge(
        array(
            'nonce' => 'valid',
            'codepty_contact_nonce' => 'valid',
            'submission_id' => test_uuid(),
            'name' => 'Emilio Álvarez',
            'phone' => '+507 6000 0000',
            'email' => 'cliente@example.com',
            'message' => 'Hola, necesito una web para mi restaurante en Panamá. ¿Podemos hablar?',
            'website' => '',
            'form_started' => test_form_token(30),
            'origin_url' => 'https://codepty.com/contacto/',
            'antispam_payload' => solve_altcha($altcha->create_challenge()),
        ),
        $overrides
    );
}

/**
 * run_handler - Ejecuta un manejador AJAX con un `$_POST` limpio y captura su respuesta.
 *
 * @param string $method Método público del formulario.
 * @param array  $post Datos enviados.
 * @param bool   $reset Indica si se vacían transients y correos antes de ejecutar.
 * @return Test_Json_Response|null Respuesta capturada.
 */
function run_handler(string $method, array $post, bool $reset = true): ?Test_Json_Response
{
    global $test_cache, $test_mails;
    if ($reset) {
        $test_cache = array();
    }
    $test_mails = array();
    $_POST = $post;
    try {
        (new Formularios_PW_Contact_Form())->{$method}();
    } catch (Test_Json_Response $response) {
        return $response;
    }

    return null;
}

/**
 * mails_to - Filtra los correos simulados por destinatario.
 *
 * @param string $recipient Email del destinatario.
 * @return array Correos enviados a esa dirección.
 */
function mails_to(string $recipient): array
{
    global $test_mails;
    return array_values(array_filter($test_mails, static function (array $mail) use ($recipient): bool {
        return $mail['recipient'] === $recipient;
    }));
}

// --- Camino 1: envío directo -------------------------------------------------------------
$response = run_handler('handle_start', contact_post());
expect_true($response && $response->success === true && ($response->data['mode'] ?? '') === 'sent', 'Un envío limpio con ALTCHA válido debe enviarse directamente.');
$direct_mails = mails_to('contacto@example.com');
expect_true(count($direct_mails) === 1 && count($test_mails) === 1, 'El envío directo debe mandar un único correo al destinatario y ninguna clave.');
expect_true(strpos($direct_mails[0]['subject'], 'Nueva consulta general en Mi Web & Panamá de Emilio Álvarez') !== false, 'El asunto del envío directo debe usar el nombre de la web.');
expect_true(strpos($direct_mails[0]['body'], 'necesito una web para mi restaurante') !== false, 'El cuerpo debe contener el mensaje.');

// --- Camino 2: clave por email ante la duda -----------------------------------------------
$fingerprint = Formularios_PW_Rate_Limit::fingerprint_from_request('general-contact');
$doubt_cases = array(
    'sin respuesta de ALTCHA' => array('post' => array('antispam_payload' => ''), 'reason' => 'antispam_missing'),
    'ALTCHA alterado' => array('post' => array('antispam_payload' => base64_encode('{"challenge":{},"solution":{}}')), 'reason' => 'antispam_failed'),
    'envío demasiado rápido' => array('post' => array('form_started' => test_form_token(2)), 'reason' => 'too_fast'),
    'mensaje con enlace' => array('post' => array('message' => 'Mira https://ejemplo.test/oferta'), 'reason' => 'links'),
    'dominio sin protocolo' => array('post' => array('message' => 'Visita mi-oferta.xyz hoy mismo'), 'reason' => 'links'),
    'alfabeto cirílico' => array('post' => array('message' => 'Здравствуйте, хочу заказать сайт'), 'reason' => 'foreign_script'),
    'alfabeto chino' => array('post' => array('name' => '王小明'), 'reason' => 'foreign_script'),
    'palabra de spam' => array('post' => array('message' => 'Best Casino bonus for your clients'), 'reason' => 'spam_words'),
);
foreach ($doubt_cases as $label => $case) {
    $response = run_handler('handle_start', contact_post($case['post']));
    expect_true($response && $response->success === true && ($response->data['mode'] ?? '') === 'code', 'Debe pedirse la clave por email: ' . $label . '.');
    $code_mails = mails_to('cliente@example.com');
    expect_true(count($code_mails) === 1 && !mails_to('contacto@example.com'), 'Solo debe enviarse la clave al visitante: ' . $label . '.');
    expect_true((bool) preg_match('/^\[Mi Web & Panamá\] [A-Z0-9]{4} es tu clave para enviar la consulta$/u', $code_mails[0]['subject']), 'El asunto de la clave debe usar el nombre de la web: ' . $label . '.');
    $assessment = Formularios_PW_Antispam::assess(array(
        'antispam' => 'pass',
        'fill_seconds' => 30,
        'name' => $case['post']['name'] ?? 'Emilio',
        'message' => $case['post']['message'] ?? 'Hola',
    ));
    if (in_array($case['reason'], array('links', 'foreign_script', 'spam_words'), true)) {
        expect_true(in_array($case['reason'], $assessment['reasons'], true), 'El motivo debe identificarse: ' . $label . '.');
    }
}

// Intentos recientes desde la misma IP y el mismo email.
$test_cache = array();
run_handler('handle_start', contact_post(), false);
run_handler('handle_start', contact_post(array('email' => 'otra@example.com')), false);
$response = run_handler('handle_start', contact_post(array('email' => 'tercera@example.com')), false);
expect_true($response && ($response->data['mode'] ?? '') === 'code', 'Varios intentos recientes desde la misma IP deben pedir la clave.');
$test_cache = array();
run_handler('handle_start', contact_post(), false);
$_SERVER['REMOTE_ADDR'] = '203.0.113.20';
run_handler('handle_start', contact_post(), false);
$_SERVER['REMOTE_ADDR'] = '203.0.113.30';
$response = run_handler('handle_start', contact_post(), false);
expect_true($response && ($response->data['mode'] ?? '') === 'code', 'Varios intentos recientes con el mismo email deben pedir la clave.');
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

// El camino de la clave termina enviando la consulta tras verificarla.
$post = contact_post(array('antispam_payload' => ''));
$response = run_handler('handle_start', $post);
$code_subject = mails_to('cliente@example.com')[0]['subject'] ?? '';
preg_match('/\] ([A-Z0-9]{4}) es tu clave/u', $code_subject, $code_match);
$response = run_handler('handle_verify_code', array_merge($post, array('code' => $code_match[1] ?? '')), false);
expect_true($response && $response->success === true && ($response->data['submitAction'] ?? '') === 'formularios_pw_submit_contact', 'La clave correcta debe autorizar el envío.');
$response = run_handler('handle_submit', $post, false);
expect_true($response && $response->success === true && count(mails_to('contacto@example.com')) === 1, 'Tras verificar la clave la consulta debe llegar al destinatario.');

// --- Camino 3: rechazo --------------------------------------------------------------------
$response = run_handler('handle_start', contact_post(array('website' => 'https://spam.test')));
expect_true($response && $response->success === true && !$test_mails, 'El honeypot debe descartar la consulta sin enviar correos y sin delatarse.');

$test_cache = array();
for ($attempt = 0; $attempt < 20; $attempt++) {
    Formularios_PW_Rate_Limit::allow('contact-attempt|' . $fingerprint, 20, 600);
}
$response = run_handler('handle_start', contact_post(), false);
expect_true($response && $response->success === false && $response->status === 429 && !$test_mails, 'Superar el límite de intentos debe rechazar sin enviar.');

$test_cache = array();
$email_hash = hash_hmac('sha256', 'cliente@example.com', wp_salt('nonce'));
for ($attempt = 0; $attempt < 3; $attempt++) {
    Formularios_PW_Rate_Limit::allow('contact-email|' . $email_hash, 3, 3600);
}
$response = run_handler('handle_start', contact_post(), false);
expect_true($response && $response->success === false && $response->status === 429 && !$test_mails, 'Superar el límite de envíos por email debe rechazar sin enviar.');

$test_cache = array();
for ($attempt = 0; $attempt < 3; $attempt++) {
    Formularios_PW_Rate_Limit::allow('contact-code-email|' . $email_hash, 3, 3600);
}
$response = run_handler('handle_start', contact_post(array('antispam_payload' => '')), false);
expect_true($response && $response->success === false && $response->status === 429 && !$test_mails, 'Superar el límite de claves debe rechazar sin enviar.');

$response = run_handler('handle_start', contact_post(array('nonce' => 'caducado')));
expect_true($response && $response->success === false && $response->status === 403 && !$test_mails, 'Un nonce inválido debe rechazarse.');

$response = run_handler('handle_start', contact_post(array('form_started' => '1700000000.' . str_repeat('a', 64))));
expect_true($response && $response->success === false && !$test_mails, 'Un token de formulario falsificado debe rechazarse.');

// --- Validación de longitudes -------------------------------------------------------------
$response = run_handler('handle_start', contact_post(array('message' => str_repeat('á', 4000))));
expect_true($response && $response->success === true, 'Un mensaje de 4.000 caracteres multibyte debe aceptarse.');
$response = run_handler('handle_start', contact_post(array('message' => str_repeat('á', 4001))));
expect_true($response && $response->success === false && strpos($response->data['message'], '4.000 caracteres') !== false, 'Un mensaje de 4.001 caracteres debe rechazarse.');
$response = run_handler('handle_start', contact_post(array('name' => str_repeat('Ñ', 190))));
expect_true($response && $response->success === true, 'Un nombre de 190 caracteres debe aceptarse.');
$response = run_handler('handle_start', contact_post(array('name' => str_repeat('Ñ', 191))));
expect_true($response && $response->success === false && strpos($response->data['message'], '190 caracteres') !== false, 'Un nombre de 191 caracteres debe rechazarse en el servidor.');

// --- ALTCHA -------------------------------------------------------------------------------
$test_cache = array();
$altcha = new Formularios_PW_Altcha();
$challenge = $altcha->create_challenge();
expect_true(array_keys($challenge['parameters']) === array('algorithm', 'cost', 'expiresAt', 'keyLength', 'keyPrefix', 'nonce', 'salt'), 'Los parámetros del reto deben ir ordenados como en la librería oficial.');
expect_true($challenge['parameters']['expiresAt'] - time() <= 300 && $challenge['parameters']['expiresAt'] > time(), 'El reto debe caducar en pocos minutos.');
$payload = solve_altcha($challenge);
expect_true($altcha->verify($payload) === 'pass', 'Un reto resuelto debe validarse.');
expect_true($altcha->verify($payload) === 'fail', 'Cada reto debe servir una sola vez.');
expect_true($altcha->verify('') === 'missing', 'Sin respuesta el resultado debe ser missing.');
expect_true($altcha->verify(base64_encode('{"challenge":null,"solution":null,"test":true}')) === 'fail', 'El modo de prueba del widget no debe aceptarse.');
expect_true($altcha->verify(solve_altcha($altcha->create_challenge(time() - 600))) === 'fail', 'Un reto caducado debe rechazarse.');
$forged = $altcha->create_challenge();
$forged['parameters']['cost'] = 1;
expect_true($altcha->verify(solve_altcha($forged)) === 'fail', 'Un reto con parámetros alterados debe rechazarse.');
$wrong = json_decode(base64_decode(solve_altcha($altcha->create_challenge())), true);
$wrong['solution']['counter']++;
expect_true($altcha->verify(base64_encode(json_encode($wrong, JSON_UNESCAPED_SLASHES))) === 'fail', 'Una solución incorrecta debe rechazarse.');
expect_true(strlen((string) get_option(Formularios_PW_Altcha::OPTION_KEY)) >= 32, 'Sin constante, la clave de firma debe generarse y guardarse.');

$widget = $altcha->render_field();
expect_true(strpos($widget, '<altcha-widget') !== false && strpos($widget, 'name="antispam_payload"') !== false, 'El widget debe escribir su respuesta en el campo antispam común.');
expect_true(strpos($widget, 'language="es-x-codepty"') !== false && strpos($widget, 'auto="onload"') !== false && strpos($widget, 'hideFooter') !== false, 'El widget debe estar en español, ser automático y discreto.');
expect_true(strpos($widget, 'challenge="https://codepty.com/wp-admin/admin-ajax.php?action=formularios_pw_altcha_challenge"') !== false, 'El reto debe pedirse al propio sitio, sin CDN.');
$module_tag = $altcha->filter_script_tag('<script type="text/javascript" src="x.js" id="formularios-pw-altcha-js"></script>', 'formularios-pw-altcha');
expect_true(strpos($module_tag, 'type="module"') !== false && strpos($module_tag, 'text/javascript') === false, 'El widget debe cargarse como módulo.');
expect_true($altcha->filter_script_tag('<script src="y.js"></script>', 'otro') === '<script src="y.js"></script>', 'Los demás scripts no deben modificarse.');

try {
    $altcha->handle_challenge();
} catch (Test_Json_Response $challenge_response) {
    expect_true(isset($challenge_response->data['parameters'], $challenge_response->data['signature']), 'El endpoint debe devolver un reto firmado.');
}

// --- Antispam extensible ------------------------------------------------------------------
expect_true(Formularios_PW_Antispam::provider() instanceof Formularios_PW_Antispam_Provider && Formularios_PW_Antispam::provider()->id() === 'altcha', 'ALTCHA debe ser el proveedor por defecto.');
$clean = Formularios_PW_Antispam::assess(array('antispam' => 'pass', 'fill_seconds' => 30, 'name' => 'Ana', 'message' => 'Escríbeme a ana@gmail.com, gracias'));
expect_true($clean['decision'] === 'direct', 'Un email dentro del mensaje no debe contarse como enlace.');
$test_filters['formularios_pw_spam_words'] = static function (array $words): array {
    $words[] = 'oferta milagrosa';
    return $words;
};
expect_true(Formularios_PW_Antispam::has_spam_word('Tenemos una OFERTA MILAGROSA para ti'), 'La lista de spam debe poder ampliarse con un filtro.');
expect_true(!Formularios_PW_Antispam::has_spam_word('Mi casinoteca favorita'), 'Las palabras de spam deben buscarse como términos completos.');
unset($test_filters['formularios_pw_spam_words']);
$test_filters['formularios_pw_antispam_provider'] = static function () {
    return null;
};
Formularios_PW_Antispam::reset_provider();
$_POST = array('antispam_payload' => 'x');
expect_true(Formularios_PW_Antispam::verify_request() === 'missing' && Formularios_PW_Antispam::render_field() === '', 'Sin proveedor la consulta debe tratarse como dudosa.');
unset($test_filters['formularios_pw_antispam_provider']);
Formularios_PW_Antispam::reset_provider();

// --- Aviso de DR Sendmail -----------------------------------------------------------------
expect_true(strpos(Formularios_PW_Contact_Form::mail_transport_issue(), 'no está activo') !== false, 'Debe avisarse si DR Sendmail no está activo.');
if (!class_exists('DR_Sendmail_Config')) {
    // Declaración condicional para que la clase no exista en la comprobación anterior.
    final class DR_Sendmail_Config
    {
        public static $ready = false;

        public function is_ready(): bool
        {
            return self::$ready;
        }
    }
}
expect_true(strpos(Formularios_PW_Contact_Form::mail_transport_issue(), 'no tiene el SMTP configurado') !== false, 'Debe avisarse si DR Sendmail no tiene SMTP.');
DR_Sendmail_Config::$ready = true;
expect_true(Formularios_PW_Contact_Form::mail_transport_issue() === '', 'Sin problemas no debe mostrarse aviso.');

// --- Clave de firma desde wp-config.php ---------------------------------------------------
$option_challenge = $altcha->create_challenge();
define('CODEPTY_ALTCHA_HMAC_KEY', str_repeat('k', 40));
expect_true(Formularios_PW_Altcha::hmac_key() === CODEPTY_ALTCHA_HMAC_KEY, 'La constante de wp-config.php debe tener prioridad.');
expect_true($altcha->verify(solve_altcha($option_challenge)) === 'fail', 'Un reto firmado con otra clave debe rechazarse.');
expect_true($altcha->verify(solve_altcha($altcha->create_challenge())) === 'pass', 'Los retos firmados con la constante deben validarse.');
