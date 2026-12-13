<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formularios_PW_Altcha - Proveedor ALTCHA autoalojado: genera y verifica retos en PHP.
 *
 * Implementa el formato de reto v2 del widget `altcha` (PBKDF2/SHA-256). Cada reto va
 * firmado con HMAC, caduca en pocos minutos y solo puede usarse una vez.
 */
final class Formularios_PW_Altcha implements Formularios_PW_Antispam_Provider
{
    public const CHALLENGE_ACTION = 'formularios_pw_altcha_challenge';
    public const OPTION_KEY = 'formularios_pw_altcha_key';
    public const WIDGET_VERSION = '3.9.0';
    private const ALGORITHM = 'PBKDF2/SHA-256';
    private const KEY_LENGTH = 32;
    private const KEY_PREFIX = '00';
    private const DEFAULT_COST = 5000;
    private const CHALLENGE_LIFETIME = 5 * MINUTE_IN_SECONDS;
    private const MAX_PAYLOAD_LENGTH = 4096;
    private const SCRIPT_HANDLE = 'formularios-pw-altcha';
    private const I18N_HANDLE = 'formularios-pw-altcha-es';
    private const STRINGS_HANDLE = 'formularios-pw-altcha-strings';

    /**
     * id - Devuelve el identificador del proveedor.
     *
     * @return string Identificador `altcha`.
     */
    public function id(): string
    {
        return 'altcha';
    }

    /**
     * register - Registra el endpoint público de retos y la carga como módulo del widget.
     *
     * @return void
     */
    public function register(): void
    {
        add_action('wp_ajax_' . self::CHALLENGE_ACTION, array($this, 'handle_challenge'));
        add_action('wp_ajax_nopriv_' . self::CHALLENGE_ACTION, array($this, 'handle_challenge'));
        add_filter('script_loader_tag', array($this, 'filter_script_tag'), 10, 2);
    }

    /**
     * register_assets - Declara el widget incluido en el plugin y su traducción española.
     *
     * @return array Handles que deben cargarse junto al formulario.
     */
    public function register_assets(): array
    {
        wp_register_script(self::I18N_HANDLE, FORMULARIOS_PW_URL . 'assets/vendor/altcha/altcha-es-es.js', array(), self::WIDGET_VERSION, true);
        wp_register_script(self::STRINGS_HANDLE, FORMULARIOS_PW_URL . 'assets/js/altcha-strings.js', array(self::I18N_HANDLE), (string) filemtime(FORMULARIOS_PW_DIR . 'assets/js/altcha-strings.js'), true);
        wp_register_script(self::SCRIPT_HANDLE, FORMULARIOS_PW_URL . 'assets/vendor/altcha/altcha.min.js', array(self::STRINGS_HANDLE), self::WIDGET_VERSION, true);

        return array(self::SCRIPT_HANDLE);
    }

    /**
     * filter_script_tag - Carga los scripts de ALTCHA como módulos ES.
     *
     * @param string $tag Etiqueta `<script>` generada por WordPress.
     * @param string $handle Handle del script.
     * @return string Etiqueta con `type="module"` para los handles de ALTCHA.
     */
    public function filter_script_tag(string $tag, string $handle): string
    {
        // Los tres deben ser módulos para ejecutarse en orden: textos, textos propios y widget.
        if (!in_array($handle, array(self::SCRIPT_HANDLE, self::I18N_HANDLE, self::STRINGS_HANDLE), true)) {
            return $tag;
        }

        $tag = (string) preg_replace('/\stype=([\'"])[^\'"]*\1/', '', $tag);

        return (string) preg_replace('/<script\b/', '<script type="module"', $tag, 1);
    }

    /**
     * render_field - Genera un widget discreto que se resuelve mientras el visitante escribe.
     *
     * @return string HTML seguro del widget.
     */
    public function render_field(): string
    {
        $configuration = array(
            'hideLogo' => true,
            'hideFooter' => true,
            'humanInteractionSignature' => false,
        );

        return '<div class="codepty-contact__antispam" data-antispam="altcha">'
            . '<altcha-widget'
            . ' name="' . esc_attr(Formularios_PW_Antispam::RESPONSE_FIELD) . '"'
            . ' challenge="' . esc_url(admin_url('admin-ajax.php?action=' . self::CHALLENGE_ACTION)) . '"'
            . ' auto="onload"'
            . ' language="es-x-codepty"'
            . ' type="checkbox"'
            . " configuration='" . esc_attr((string) wp_json_encode($configuration)) . "'"
            . '></altcha-widget>'
            . '</div>';
    }

    /**
     * handle_challenge - Devuelve un reto nuevo en JSON aplicando un límite por IP.
     *
     * @return void Finaliza con JSON.
     */
    public function handle_challenge(): void
    {
        $fingerprint = Formularios_PW_Rate_Limit::fingerprint_from_request('altcha-challenge');
        if (!Formularios_PW_Rate_Limit::allow('altcha-challenge|' . $fingerprint, 60, 10 * MINUTE_IN_SECONDS)) {
            wp_send_json(array('error' => 'Demasiadas solicitudes.'), 429);
        }

        nocache_headers();
        wp_send_json($this->create_challenge());
    }

    /**
     * create_challenge - Crea y firma un reto PBKDF2/SHA-256 de un solo uso.
     *
     * @param int|null $now Marca Unix de referencia; `null` usa la hora actual.
     * @return array Reto con `parameters` y `signature`.
     */
    public function create_challenge(?int $now = null): array
    {
        $now = null === $now ? time() : $now;
        $parameters = $this->canonical_parameters(
            array(
                'algorithm' => self::ALGORITHM,
                'cost' => $this->cost(),
                'expiresAt' => $now + $this->lifetime(),
                'keyLength' => self::KEY_LENGTH,
                'keyPrefix' => self::KEY_PREFIX,
                'nonce' => bin2hex(random_bytes(16)),
                'salt' => bin2hex(random_bytes(16)),
            )
        );

        return array(
            'parameters' => $parameters,
            'signature' => $this->sign((array) $parameters),
        );
    }

    /**
     * verify - Valida firma, caducidad, solución y uso único del payload del widget.
     *
     * @param string $response Payload en base64 generado por el widget.
     * @return string `pass`, `fail` o `missing`.
     */
    public function verify(string $response): string
    {
        $response = trim($response);
        if ('' === $response) {
            return Formularios_PW_Antispam::RESULT_MISSING;
        }
        if (strlen($response) > self::MAX_PAYLOAD_LENGTH) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        $decoded = base64_decode($response, true);
        $payload = is_string($decoded) ? json_decode($decoded, true) : null;
        if (!is_array($payload) || !isset($payload['challenge'], $payload['solution'])
            || !is_array($payload['challenge']) || !is_array($payload['solution'])) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        $parameters = $this->canonical_parameters($payload['challenge']['parameters'] ?? null);
        $signature = $payload['challenge']['signature'] ?? null;
        if (null === $parameters || !is_string($signature) || !preg_match('/^[a-f0-9]{64}$/', $signature)) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        if (!hash_equals($this->sign($parameters), $signature)) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        if ($parameters['expiresAt'] < time()) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        $counter = $payload['solution']['counter'] ?? null;
        $derived_key = $payload['solution']['derivedKey'] ?? null;
        if (!is_int($counter) || $counter < 0 || $counter > 4294967295
            || !is_string($derived_key) || !preg_match('/^[a-f0-9]{' . (self::KEY_LENGTH * 2) . '}$/', $derived_key)) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        $used_key = 'fpw_altcha_used_' . md5($signature);
        if (get_transient($used_key)) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        $expected = bin2hex(
            hash_pbkdf2(
                'sha256',
                (string) hex2bin($parameters['nonce']) . pack('N', $counter),
                (string) hex2bin($parameters['salt']),
                $parameters['cost'],
                $parameters['keyLength'],
                true
            )
        );
        if (!hash_equals($expected, $derived_key) || 0 !== strpos($expected, $parameters['keyPrefix'])) {
            return Formularios_PW_Antispam::RESULT_FAIL;
        }

        set_transient($used_key, 1, max(1, $parameters['expiresAt'] - time()));

        return Formularios_PW_Antispam::RESULT_PASS;
    }

    /**
     * canonical_parameters - Valida tipos y ordena los parámetros firmados del reto.
     *
     * Solo se aceptan exactamente las claves que este servidor emite, de modo que la
     * firma se recalcula siempre sobre la misma representación JSON canónica.
     *
     * @param mixed $parameters Parámetros recibidos o generados.
     * @return array|null Parámetros ordenados o `null` si no son válidos.
     */
    private function canonical_parameters($parameters): ?array
    {
        $keys = array('algorithm', 'cost', 'expiresAt', 'keyLength', 'keyPrefix', 'nonce', 'salt');
        if (!is_array($parameters) || count($parameters) !== count($keys) || array_diff($keys, array_keys($parameters))) {
            return null;
        }

        if (self::ALGORITHM !== $parameters['algorithm']
            || !is_int($parameters['cost']) || $parameters['cost'] < 1 || $parameters['cost'] > 1000000
            || !is_int($parameters['expiresAt']) || $parameters['expiresAt'] < 1
            || self::KEY_LENGTH !== $parameters['keyLength']
            || !is_string($parameters['keyPrefix']) || !preg_match('/^(?:[a-f0-9]{2}){1,8}$/', $parameters['keyPrefix'])
            || !is_string($parameters['nonce']) || !preg_match('/^[a-f0-9]{32}$/', $parameters['nonce'])
            || !is_string($parameters['salt']) || !preg_match('/^[a-f0-9]{32}$/', $parameters['salt'])) {
            return null;
        }

        $canonical = array();
        foreach ($keys as $key) {
            $canonical[$key] = $parameters[$key];
        }

        return $canonical;
    }

    /**
     * sign - Firma los parámetros canónicos igual que la librería oficial de ALTCHA.
     *
     * @param array $parameters Parámetros ya ordenados alfabéticamente.
     * @return string HMAC SHA-256 en hexadecimal.
     */
    private function sign(array $parameters): string
    {
        $json = (string) json_encode($parameters, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash_hmac('sha256', $json, self::hmac_key());
    }

    /**
     * lifetime - Devuelve los segundos de validez del reto (filtro `formularios_pw_altcha_lifetime`).
     *
     * @return int Segundos entre 10 y 1800; 300 por defecto.
     */
    private function lifetime(): int
    {
        $lifetime = (int) apply_filters('formularios_pw_altcha_lifetime', self::CHALLENGE_LIFETIME);

        return max(10, min(30 * MINUTE_IN_SECONDS, $lifetime));
    }

    /**
     * cost - Devuelve las iteraciones PBKDF2 que fijan la dificultad del reto.
     *
     * @return int Iteraciones entre 100 y 100000.
     */
    private function cost(): int
    {
        $cost = (int) apply_filters('formularios_pw_altcha_cost', self::DEFAULT_COST);

        return max(100, min(100000, $cost));
    }

    /**
     * hmac_key - Obtiene la clave de firma desde wp-config.php o la genera y la guarda.
     *
     * Usa `CODEPTY_ALTCHA_HMAC_KEY` si existe y tiene al menos 32 caracteres; si no, la
     * opción `formularios_pw_altcha_key`, que se crea con `random_bytes()` la primera vez.
     *
     * @return string Clave secreta de firma.
     */
    public static function hmac_key(): string
    {
        if (defined('CODEPTY_ALTCHA_HMAC_KEY') && is_string(CODEPTY_ALTCHA_HMAC_KEY) && strlen(CODEPTY_ALTCHA_HMAC_KEY) >= 32) {
            return CODEPTY_ALTCHA_HMAC_KEY;
        }

        $stored = get_option(self::OPTION_KEY, '');
        if (is_string($stored) && strlen($stored) >= 32) {
            return $stored;
        }

        $generated = bin2hex(random_bytes(32));
        if (add_option(self::OPTION_KEY, $generated, '', 'no')) {
            return $generated;
        }

        // Otra petición pudo crearla a la vez: se reutiliza para no invalidar sus retos.
        $stored = get_option(self::OPTION_KEY, '');
        if (is_string($stored) && strlen($stored) >= 32) {
            return $stored;
        }

        update_option(self::OPTION_KEY, $generated, false);

        return $generated;
    }
}
