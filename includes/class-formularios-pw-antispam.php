<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formularios_PW_Antispam - Elige el proveedor antispam y decide si hace falta la clave por email.
 *
 * El proveedor actual es ALTCHA. Para añadir Cloudflare Turnstile en el futuro basta con
 * crear una clase que implemente `Formularios_PW_Antispam_Provider` y seleccionarla en
 * `provider()` cuando existan `CODEPTY_TURNSTILE_SITE_KEY` y `CODEPTY_TURNSTILE_SECRET_KEY`.
 */
final class Formularios_PW_Antispam
{
    public const RESPONSE_FIELD = 'antispam_payload';
    public const RESULT_PASS = 'pass';
    public const RESULT_FAIL = 'fail';
    public const RESULT_MISSING = 'missing';
    public const DECISION_DIRECT = 'direct';
    public const DECISION_CODE = 'code';
    public const DIRECT_MIN_FILL_SECONDS = 8;
    public const RECENT_WINDOW = HOUR_IN_SECONDS;
    public const RECENT_IP_THRESHOLD = 2;
    public const RECENT_EMAIL_THRESHOLD = 2;

    /**
     * $provider - Proveedor resuelto para la petición actual.
     *
     * @var Formularios_PW_Antispam_Provider|null|false
     */
    private static $provider = false;

    /**
     * provider - Devuelve el proveedor antispam activo.
     *
     * Punto de extensión para Turnstile: cuando exista su clase, se elegirá aquí si
     * `CODEPTY_TURNSTILE_SITE_KEY` y `CODEPTY_TURNSTILE_SECRET_KEY` están definidas.
     * El filtro `formularios_pw_antispam_provider` permite sustituirlo o desactivarlo.
     *
     * @return Formularios_PW_Antispam_Provider|null Proveedor activo o `null`.
     */
    public static function provider(): ?Formularios_PW_Antispam_Provider
    {
        if (false === self::$provider) {
            $provider = apply_filters('formularios_pw_antispam_provider', new Formularios_PW_Altcha());
            self::$provider = $provider instanceof Formularios_PW_Antispam_Provider ? $provider : null;
        }

        return self::$provider;
    }

    /**
     * reset_provider - Olvida el proveedor resuelto; útil en pruebas.
     *
     * @return void
     */
    public static function reset_provider(): void
    {
        self::$provider = false;
    }

    /**
     * register - Registra los endpoints del proveedor activo.
     *
     * @return void
     */
    public static function register(): void
    {
        $provider = self::provider();
        if ($provider) {
            $provider->register();
        }
    }

    /**
     * register_assets - Declara los recursos del proveedor activo.
     *
     * @return array Handles de los que depende el script del formulario.
     */
    public static function register_assets(): array
    {
        $provider = self::provider();

        return $provider ? $provider->register_assets() : array();
    }

    /**
     * render_field - Devuelve el widget del proveedor activo.
     *
     * @return string HTML seguro o cadena vacía.
     */
    public static function render_field(): string
    {
        $provider = self::provider();

        return $provider ? $provider->render_field() : '';
    }

    /**
     * verify_request - Verifica la respuesta antispam recibida por POST.
     *
     * @return string `pass`, `fail` o `missing`.
     */
    public static function verify_request(): string
    {
        $provider = self::provider();
        $response = isset($_POST[self::RESPONSE_FIELD]) && is_string($_POST[self::RESPONSE_FIELD])
            ? (string) wp_unslash($_POST[self::RESPONSE_FIELD])
            : '';
        if (!$provider) {
            return self::RESULT_MISSING;
        }

        return $provider->verify($response);
    }

    /**
     * assess - Decide si la consulta puede enviarse directamente o requiere clave por email.
     *
     * @param array $context Claves: `antispam` (resultado), `fill_seconds`, `name`, `message`,
     *                       `recent_ip` y `recent_email` (intentos previos en la ventana).
     * @return array `decision` (`direct` o `code`) y `reasons` (motivos detectados).
     */
    public static function assess(array $context): array
    {
        $reasons = array();
        $antispam = (string) ($context['antispam'] ?? self::RESULT_MISSING);
        if (self::RESULT_MISSING === $antispam) {
            $reasons[] = 'antispam_missing';
        } elseif (self::RESULT_PASS !== $antispam) {
            $reasons[] = 'antispam_failed';
        }

        $min_seconds = (int) apply_filters('formularios_pw_direct_min_fill_seconds', self::DIRECT_MIN_FILL_SECONDS);
        if ((int) ($context['fill_seconds'] ?? 0) < $min_seconds) {
            $reasons[] = 'too_fast';
        }

        $text = (string) ($context['name'] ?? '') . "\n" . (string) ($context['message'] ?? '');
        if (self::has_link($text)) {
            $reasons[] = 'links';
        }
        if (self::has_suspicious_script($text)) {
            $reasons[] = 'foreign_script';
        }
        if (self::has_spam_word($text)) {
            $reasons[] = 'spam_words';
        }
        if ((int) ($context['recent_ip'] ?? 0) >= self::RECENT_IP_THRESHOLD) {
            $reasons[] = 'recent_ip';
        }
        if ((int) ($context['recent_email'] ?? 0) >= self::RECENT_EMAIL_THRESHOLD) {
            $reasons[] = 'recent_email';
        }

        $requires_code = (bool) apply_filters('formularios_pw_requires_email_code', !empty($reasons), $reasons, $context);

        return array(
            'decision' => $requires_code ? self::DECISION_CODE : self::DECISION_DIRECT,
            'reasons' => $reasons,
        );
    }

    /**
     * has_link - Detecta URLs, enlaces BBCode/HTML o dominios escritos sin protocolo.
     *
     * @param string $text Texto que se analizará.
     * @return bool Indica si contiene algún enlace.
     */
    public static function has_link(string $text): bool
    {
        if (preg_match('/(?:https?:\/\/|www\.|\[url|\[link|<a\s|href\s*=)/i', $text)) {
            return true;
        }

        return (bool) preg_match('/(?<![@\w.-])[a-z0-9-]+\.(?:com|net|org|info|biz|ru|cn|xyz|top|click|link|online|site|shop|store|io|co|me)(?![\w-])/i', $text);
    }

    /**
     * has_suspicious_script - Detecta alfabetos poco habituales en consultas en español.
     *
     * @param string $text Texto que se analizará.
     * @return bool Indica si aparece alguno de los alfabetos configurados.
     */
    public static function has_suspicious_script(string $text): bool
    {
        $scripts = array_filter(
            (array) apply_filters('formularios_pw_suspicious_scripts', self::default_scripts()),
            static function ($script): bool {
                return is_string($script) && (bool) preg_match('/^[A-Za-z_]+$/', $script);
            }
        );
        if (!$scripts) {
            return false;
        }

        $class = implode('', array_map(static function (string $script): string {
            return '\p{' . $script . '}';
        }, $scripts));

        return (bool) @preg_match('/[' . $class . ']/u', $text);
    }

    /**
     * has_spam_word - Busca palabras o frases típicas de spam como términos completos.
     *
     * @param string $text Texto que se analizará.
     * @return bool Indica si aparece alguna palabra de la lista.
     */
    public static function has_spam_word(string $text): bool
    {
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $words = (array) apply_filters('formularios_pw_spam_words', self::default_spam_words());
        foreach ($words as $word) {
            if (!is_string($word) || '' === trim($word)) {
                continue;
            }
            $word = function_exists('mb_strtolower') ? mb_strtolower(trim($word), 'UTF-8') : strtolower(trim($word));
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u', $text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * default_scripts - Devuelve los alfabetos Unicode que se consideran sospechosos.
     *
     * @return array Nombres de scripts Unicode válidos para `\p{...}`.
     */
    public static function default_scripts(): array
    {
        return array('Cyrillic', 'Han', 'Hiragana', 'Katakana', 'Hangul', 'Arabic', 'Hebrew', 'Greek', 'Thai', 'Devanagari');
    }

    /**
     * default_spam_words - Devuelve la lista base de palabras y frases típicas de spam.
     *
     * @return array Términos en minúsculas; ampliable con `formularios_pw_spam_words`.
     */
    public static function default_spam_words(): array
    {
        return array(
            'viagra', 'cialis', 'casino', 'porn', 'porno', 'xxx', 'escort', 'bitcoin', 'crypto',
            'forex', 'backlinks', 'guest post', 'link building', 'first page of google',
            'primera página de google', 'rank your website', 'seo services', 'loan', 'payday',
            'betting', 'lottery', 'unsubscribe',
        );
    }
}
