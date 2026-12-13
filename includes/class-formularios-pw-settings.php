<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formularios_PW_Settings - Pantalla «Ajustes > Formularios CodePTY» y lectura de la configuración.
 *
 * Toda la configuración del sitio vive en la opción `formularios_pw_settings`. No hay valores
 * por defecto ni migración desde las antiguas constantes de wp-config.php.
 */
final class Formularios_PW_Settings
{
    /**
     * OPTION - Nombre de la opción que guarda todos los ajustes.
     */
    public const OPTION = 'formularios_pw_settings';

    /**
     * GROUP - Grupo de la Settings API.
     */
    public const GROUP = 'formularios_pw_settings_group';

    /**
     * PAGE - Slug de la página de ajustes.
     */
    public const PAGE = 'formularios-pw-settings';

    /**
     * CAPABILITY - Permiso necesario para ver y guardar los ajustes.
     */
    public const CAPABILITY = 'manage_options';

    /**
     * MAX_NUMBER_LENGTH - Longitud máxima de un número de teléfono o WhatsApp.
     */
    public const MAX_NUMBER_LENGTH = 40;

    /**
     * MAX_LEGEND_LENGTH - Longitud máxima del texto de la leyenda.
     */
    public const MAX_LEGEND_LENGTH = 300;

    /**
     * MIN_LEGEND_SIZE - Tamaño mínimo de la leyenda en rem.
     */
    public const MIN_LEGEND_SIZE = 0.5;

    /**
     * MAX_LEGEND_SIZE - Tamaño máximo de la leyenda en rem.
     */
    public const MAX_LEGEND_SIZE = 3.0;

    /**
     * OLD_CONSTANTS - Constantes de wp-config.php que el plugin ya no usa desde la 0.8.0.
     */
    public const OLD_CONSTANTS = array(
        'CODEPTY_CONTACT_EMAIL',
        'CODEPTY_CONTACT_PHONE',
        'CODEPTY_CONTACT_WHATSAPP',
        'CODEPTY_SHOW_WHATSAPP_BUTTON_ON_SMARTPHONES',
        'CODEPTY_SHOW_PHONE_BUTTON_ON_SMARTPHONES',
        'CODEPTY_SHOW_PHONE_WHATSAPP_BUTTON_ON_SMARTPHONES',
    );

    /**
     * KEYS - Claves admitidas dentro de la opción.
     */
    private const KEYS = array(
        'email',
        'whatsapp',
        'phone',
        'legend_text',
        'legend_background',
        'legend_color',
        'legend_size',
    );

    /**
     * register - Engancha la página, la Settings API, el enlace «Ajustes» y los avisos.
     *
     * @return void
     */
    public static function register(): void
    {
        add_action('admin_menu', array(__CLASS__, 'add_page'));
        add_action('admin_init', array(__CLASS__, 'register_setting'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_notices', array(__CLASS__, 'render_old_constants_notice'));
        add_filter('plugin_action_links_' . FORMULARIOS_PW_BASENAME, array(__CLASS__, 'action_links'));
    }

    /**
     * all - Devuelve todos los ajustes guardados, con cadena vacía en los que falten.
     *
     * @return array<string,string> Ajustes indexados por clave.
     */
    public static function all(): array
    {
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $settings = array();
        foreach (self::KEYS as $key) {
            $settings[$key] = isset($stored[$key]) && is_scalar($stored[$key]) ? (string) $stored[$key] : '';
        }

        return $settings;
    }

    /**
     * get - Devuelve un ajuste concreto o cadena vacía.
     *
     * @param string $key Clave del ajuste.
     * @return string Valor guardado.
     */
    public static function get(string $key): string
    {
        $settings = self::all();

        return $settings[$key] ?? '';
    }

    /**
     * recipient - Devuelve el email que recibe las consultas, o cadena vacía si no es válido.
     *
     * @return string Email saneado.
     */
    public static function recipient(): string
    {
        $recipient = sanitize_email((string) apply_filters('formularios_pw_contact_email', self::get('email')));

        return is_email($recipient) ? $recipient : '';
    }

    /**
     * settings_url - Devuelve la URL de la pantalla de ajustes.
     *
     * @return string URL del panel.
     */
    public static function settings_url(): string
    {
        return admin_url('options-general.php?page=' . self::PAGE);
    }

    /**
     * old_constants - Lista las constantes antiguas que siguen definidas en wp-config.php.
     *
     * @return string[] Nombres de constante.
     */
    public static function old_constants(): array
    {
        return array_values(array_filter(self::OLD_CONSTANTS, 'defined'));
    }

    /**
     * add_page - Añade «Formularios CodePTY» al menú Ajustes.
     *
     * @return void
     */
    public static function add_page(): void
    {
        add_options_page(
            'Formularios CodePTY',
            'Formularios CodePTY',
            self::CAPABILITY,
            self::PAGE,
            array(__CLASS__, 'render_page')
        );
    }

    /**
     * register_setting - Declara la opción en la Settings API con su saneado.
     *
     * @return void
     */
    public static function register_setting(): void
    {
        register_setting(
            self::GROUP,
            self::OPTION,
            array(
                'type' => 'array',
                'sanitize_callback' => array(__CLASS__, 'sanitize'),
                'default' => array(),
            )
        );
    }

    /**
     * action_links - Añade el enlace «Ajustes» junto a «Desactivar» en la lista de plugins.
     *
     * @param array $links Enlaces existentes.
     * @return array Enlaces con «Ajustes» delante.
     */
    public static function action_links(array $links): array
    {
        if (!current_user_can(self::CAPABILITY)) {
            return $links;
        }

        array_unshift($links, '<a href="' . esc_url(self::settings_url()) . '">' . esc_html__('Ajustes', 'formularios-pw') . '</a>');

        return $links;
    }

    /**
     * enqueue_assets - Carga el selector de color de WordPress solo en la pantalla de ajustes.
     *
     * @param string $hook_suffix Pantalla actual del panel.
     * @return void
     */
    public static function enqueue_assets(string $hook_suffix): void
    {
        if ('settings_page_' . self::PAGE !== $hook_suffix) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_add_inline_script('wp-color-picker', 'jQuery(function ($) { $(".formularios-pw-color").wpColorPicker(); });');
    }

    /**
     * sanitize - Sanea lo enviado desde la pantalla de ajustes.
     *
     * Los números solo se recortan: el plugin no los modifica ni interpreta.
     *
     * @param mixed $input Valores enviados.
     * @return array<string,string> Ajustes listos para guardar.
     */
    public static function sanitize($input): array
    {
        // Si un valor no es válido se conserva el anterior, como indica el aviso «no se ha guardado».
        $previous = self::all();
        if (!is_array($input)) {
            return $previous;
        }

        $input = wp_unslash($input);
        $clean = array();

        $raw_email = trim((string) ($input['email'] ?? ''));
        $email = sanitize_email($raw_email);
        if ('' !== $raw_email && ('' === $email || !is_email($email))) {
            self::settings_error('email', 'El email que recibe las consultas no es válido; no se ha guardado.');
            $email = $previous['email'];
        }
        $clean['email'] = $email;

        foreach (array('whatsapp' => 'WhatsApp', 'phone' => 'teléfono') as $key => $label) {
            $number = self::sanitize_number((string) ($input[$key] ?? ''));
            if (null === $number) {
                self::settings_error($key, 'El número de ' . $label . ' debe contener al menos un dígito; no se ha guardado.');
                $number = $previous[$key];
            }
            $clean[$key] = $number;
        }

        $clean['legend_text'] = self::limit_length(sanitize_text_field((string) ($input['legend_text'] ?? '')), self::MAX_LEGEND_LENGTH);
        $clean['legend_background'] = (string) sanitize_hex_color((string) ($input['legend_background'] ?? ''));
        $clean['legend_color'] = (string) sanitize_hex_color((string) ($input['legend_color'] ?? ''));

        $size = self::sanitize_size((string) ($input['legend_size'] ?? ''));
        if (null === $size) {
            self::settings_error('legend_size', sprintf('El tamaño de la leyenda debe estar entre %s y %s rem; no se ha guardado.', self::format_size(self::MIN_LEGEND_SIZE), self::format_size(self::MAX_LEGEND_SIZE)));
            $size = $previous['legend_size'];
        }
        $clean['legend_size'] = $size;

        return $clean;
    }

    /**
     * sanitize_number - Quita etiquetas, saltos de línea y espacios de los extremos.
     *
     * @param string $raw Número escrito por el administrador.
     * @return string|null Número tal cual (recortado), cadena vacía o null si no tiene dígitos.
     */
    public static function sanitize_number(string $raw): ?string
    {
        $number = trim((string) preg_replace('/[\r\n\t]+/', ' ', wp_strip_all_tags($raw)));
        if ('' === $number) {
            return '';
        }

        if (!preg_match('/[0-9]/', $number)) {
            return null;
        }

        return self::limit_length($number, self::MAX_NUMBER_LENGTH);
    }

    /**
     * sanitize_size - Valida el tamaño de la leyenda en rem.
     *
     * @param string $raw Valor escrito (admite coma decimal).
     * @return string|null Tamaño normalizado, cadena vacía o null si está fuera de rango.
     */
    public static function sanitize_size(string $raw): ?string
    {
        $raw = trim(str_replace(',', '.', $raw));
        if ('' === $raw) {
            return '';
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $size = (float) $raw;
        if ($size < self::MIN_LEGEND_SIZE || $size > self::MAX_LEGEND_SIZE) {
            return null;
        }

        return self::format_size($size);
    }

    /**
     * render_page - Pinta la pantalla de ajustes.
     *
     * @return void
     */
    public static function render_page(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $settings = self::all();
        $name = self::OPTION;
        ?>
        <div class="wrap">
            <h1>Formularios CodePTY</h1>
            <form method="post" action="options.php">
                <?php settings_fields(self::GROUP); ?>

                <h2>Consultas</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-email">Email que recibe las consultas</label></th>
                        <td>
                            <input id="formularios-pw-email" class="regular-text" type="email" name="<?php echo esc_attr($name); ?>[email]" value="<?php echo esc_attr($settings['email']); ?>" autocomplete="off">
                            <p class="description">Privado: no se muestra en la web. Sin él, el formulario no admite consultas.</p>
                        </td>
                    </tr>
                </table>

                <h2>Botones de contacto</h2>
                <p>Se muestran los que tengan número. Si los dos números son iguales, se muestra un único botón combinado. En el ordenador el número se ve como texto para copiarlo.</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-whatsapp">Número de WhatsApp</label></th>
                        <td>
                            <input id="formularios-pw-whatsapp" class="regular-text" type="text" name="<?php echo esc_attr($name); ?>[whatsapp]" value="<?php echo esc_attr($settings['whatsapp']); ?>" maxlength="<?php echo esc_attr((string) self::MAX_NUMBER_LENGTH); ?>" placeholder="+507 6000 0000">
                            <p class="description">Se muestra tal cual lo escribas. Incluye el prefijo del país para que WhatsApp funcione. Vacío: sin botón.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="formularios-pw-phone">Número de teléfono</label></th>
                        <td>
                            <input id="formularios-pw-phone" class="regular-text" type="text" name="<?php echo esc_attr($name); ?>[phone]" value="<?php echo esc_attr($settings['phone']); ?>" maxlength="<?php echo esc_attr((string) self::MAX_NUMBER_LENGTH); ?>" placeholder="+507 6000 0000">
                            <p class="description">Se muestra tal cual lo escribas. Vacío: sin botón.</p>
                        </td>
                    </tr>
                </table>

                <h2>Leyenda</h2>
                <p>Texto destacado encima del formulario, por ejemplo una oferta. Vacío: no se muestra.</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-legend-text">Texto</label></th>
                        <td>
                            <input id="formularios-pw-legend-text" class="large-text" type="text" name="<?php echo esc_attr($name); ?>[legend_text]" value="<?php echo esc_attr($settings['legend_text']); ?>" maxlength="<?php echo esc_attr((string) self::MAX_LEGEND_LENGTH); ?>">
                            <p class="description">Texto sin formato.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="formularios-pw-legend-background">Color de fondo</label></th>
                        <td><input id="formularios-pw-legend-background" class="formularios-pw-color" type="text" name="<?php echo esc_attr($name); ?>[legend_background]" value="<?php echo esc_attr($settings['legend_background']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="formularios-pw-legend-color">Color del texto</label></th>
                        <td><input id="formularios-pw-legend-color" class="formularios-pw-color" type="text" name="<?php echo esc_attr($name); ?>[legend_color]" value="<?php echo esc_attr($settings['legend_color']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="formularios-pw-legend-size">Tamaño del texto (rem)</label></th>
                        <td>
                            <input id="formularios-pw-legend-size" class="small-text" type="number" name="<?php echo esc_attr($name); ?>[legend_size]" value="<?php echo esc_attr($settings['legend_size']); ?>" min="<?php echo esc_attr(self::format_size(self::MIN_LEGEND_SIZE)); ?>" max="<?php echo esc_attr(self::format_size(self::MAX_LEGEND_SIZE)); ?>" step="0.05">
                            <p class="description">Entre <?php echo esc_html(self::format_size(self::MIN_LEGEND_SIZE)); ?> y <?php echo esc_html(self::format_size(self::MAX_LEGEND_SIZE)); ?>. Vacío: tamaño normal. La leyenda usa la fuente del sistema.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * render_old_constants_notice - Avisa si wp-config.php conserva constantes que ya no se usan.
     *
     * @return void
     */
    public static function render_old_constants_notice(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $constants = self::old_constants();
        if (!$constants) {
            return;
        }

        echo '<div class="notice notice-warning"><p><strong>Formularios CodePTY:</strong> '
            . 'Estas constantes ya no se usan; configura el plugin en '
            . '<a href="' . esc_url(self::settings_url()) . '">Ajustes</a> y bórralas de wp-config.php: '
            . '<code>' . implode('</code>, <code>', array_map('esc_html', $constants)) . '</code>.</p></div>';
    }

    /**
     * render_missing_email_notice - Avisa si falta el email que recibe las consultas.
     *
     * @return void
     */
    public static function render_missing_email_notice(): void
    {
        if (self::recipient() || !current_user_can(self::CAPABILITY)) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>Formularios CodePTY:</strong> '
            . 'falta el email que recibe las consultas, así que el formulario no las admite. '
            . '<a href="' . esc_url(self::settings_url()) . '">Configúralo en Ajustes</a>.</p></div>';
    }

    /**
     * settings_error - Registra un error de validación si la Settings API está disponible.
     *
     * @param string $code Código del error.
     * @param string $message Mensaje para el administrador.
     * @return void
     */
    private static function settings_error(string $code, string $message): void
    {
        if (function_exists('add_settings_error')) {
            add_settings_error(self::OPTION, 'formularios-pw-' . $code, $message);
        }
    }

    /**
     * limit_length - Recorta un texto a un número de caracteres Unicode.
     *
     * @param string $text Texto original.
     * @param int    $max Máximo de caracteres.
     * @return string Texto recortado.
     */
    private static function limit_length(string $text, int $max): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $max, 'UTF-8');
        }

        preg_match_all('/./us', $text, $characters);

        return implode('', array_slice($characters[0], 0, $max));
    }

    /**
     * format_size - Formatea un tamaño en rem sin ceros sobrantes.
     *
     * @param float $size Tamaño.
     * @return string Tamaño con punto decimal.
     */
    private static function format_size(float $size): string
    {
        return rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.');
    }
}
