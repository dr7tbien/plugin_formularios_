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
     * MIN_LEGEND_SIZE - Tamaño mínimo en rem de la leyenda antigua (migración).
     */
    private const MIN_LEGEND_SIZE = 0.5;

    /**
     * MAX_LEGEND_SIZE - Tamaño máximo en rem de la leyenda antigua (migración).
     */
    private const MAX_LEGEND_SIZE = 3.0;

    /**
     * EDITOR_ID - Identificador del editor de la leyenda (solo minúsculas y guiones bajos).
     */
    private const EDITOR_ID = 'formularios_pw_legend';

    /**
     * OLD_LEGEND_KEYS - Claves de la leyenda de la 0.8.x anteriores al editor.
     */
    private const OLD_LEGEND_KEYS = array('legend_text', 'legend_background', 'legend_color', 'legend_size');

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
     * MAX_TITLE_LENGTH - Longitud máxima del título del formulario.
     */
    public const MAX_TITLE_LENGTH = 120;

    /**
     * MAX_BUTTON_TEXT_LENGTH - Longitud máxima del texto del botón de envío.
     */
    public const MAX_BUTTON_TEXT_LENGTH = 60;

    /**
     * BLOCKS - Bloques del shortcode que pueden ordenarse, con su nombre en Ajustes.
     */
    public const BLOCKS = array(
        'legend' => 'Leyenda',
        'form' => 'Formulario de contacto',
        'buttons' => 'Botones de teléfono y WhatsApp',
    );

    /**
     * DEFAULTS - Claves admitidas dentro de la opción y su valor si no están guardadas.
     *
     * Los valores del diseño reproducen el aspecto anterior a la 0.10.0, así que una
     * instalación existente se ve igual hasta que el administrador cambie algo.
     */
    private const DEFAULTS = array(
        'email' => '',
        'whatsapp' => '',
        'phone' => '',
        'legend_html' => '',
        'form_title' => 'Cuéntanos qué necesitas',
        'button_text' => 'Enviar consulta',
        'button_background' => '#d71920',
        'button_color' => '#ffffff',
        'block_order' => 'legend,form,buttons',
        'contact_size' => '1.5',
        'contact_phone_color' => '#1261a6',
        'contact_whatsapp_color' => '#25d366',
        'contact_number_color' => '#263650',
    );

    /**
     * CONTACT_STYLE_KEYS - Ajustes de «Iconos y números de contacto», con su nombre para los avisos.
     */
    private const CONTACT_STYLE_KEYS = array(
        'contact_size' => 'El tamaño de iconos y números',
        'contact_phone_color' => 'El color del icono de teléfono',
        'contact_whatsapp_color' => 'El color del icono de WhatsApp',
        'contact_number_color' => 'El color de los números',
    );

    /**
     * MIN_CONTACT_SIZE - Tamaño mínimo en rem de iconos y números de contacto.
     */
    public const MIN_CONTACT_SIZE = 0.8;

    /**
     * MAX_CONTACT_SIZE - Tamaño máximo en rem de iconos y números de contacto.
     */
    public const MAX_CONTACT_SIZE = 3.0;

    /**
     * register - Engancha la página, la Settings API, el enlace «Ajustes» y los avisos.
     *
     * @return void
     */
    public static function register(): void
    {
        add_action('admin_menu', array(__CLASS__, 'add_page'));
        add_action('admin_init', array(__CLASS__, 'register_setting'));
        add_action('admin_notices', array(__CLASS__, 'render_old_constants_notice'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_filter('plugin_action_links_' . FORMULARIOS_PW_BASENAME, array(__CLASS__, 'action_links'));
        self::migrate_legend();
    }

    /**
     * migrate_legend - Convierte una sola vez la leyenda antigua (texto, colores y tamaño) en HTML.
     *
     * El HTML reproduce el aspecto que tenía la leyenda, para que se vea igual que antes.
     *
     * @return void
     */
    public static function migrate_legend(): void
    {
        $stored = get_option(self::OPTION, array());
        if (!is_array($stored) || !array_intersect(self::OLD_LEGEND_KEYS, array_keys($stored))) {
            return;
        }

        $old = array();
        foreach (self::OLD_LEGEND_KEYS as $key) {
            $old[$key] = isset($stored[$key]) && is_scalar($stored[$key]) ? trim((string) $stored[$key]) : '';
            unset($stored[$key]);
        }

        if (!isset($stored['legend_html']) || '' === trim((string) $stored['legend_html'])) {
            $stored['legend_html'] = self::legacy_legend_html($old['legend_text'], $old['legend_background'], $old['legend_color'], $old['legend_size']);
        }

        update_option(self::OPTION, $stored);
    }

    /**
     * legacy_legend_html - Genera el HTML equivalente a una leyenda de la 0.8.x.
     *
     * @param string $text Texto plano.
     * @param string $background Color de fondo hexadecimal o vacío.
     * @param string $color Color del texto hexadecimal o vacío.
     * @param string $size Tamaño en rem o vacío.
     * @return string HTML de la leyenda o cadena vacía si no había texto.
     */
    public static function legacy_legend_html(string $text, string $background, string $color, string $size): string
    {
        if ('' === $text) {
            return '';
        }

        $styles = array('margin:0', 'padding:10px 14px', 'border-radius:12px', 'font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica Neue,Arial,sans-serif', 'font-weight:700', 'line-height:1.35', 'text-align:center');
        $background = (string) sanitize_hex_color($background);
        $color = (string) sanitize_hex_color($color);
        $size = (string) self::sanitize_size($size);
        if ('' !== $background) {
            $styles[] = 'background-color:' . $background;
        }
        if ('' !== $color) {
            $styles[] = 'color:' . $color;
        }
        if ('' !== $size) {
            $styles[] = 'font-size:' . $size . 'rem';
        }

        return '<p style="' . esc_attr(implode(';', $styles)) . '">' . esc_html($text) . '</p>';
    }

    /**
     * all - Devuelve todos los ajustes guardados, con su valor predeterminado en los que falten.
     *
     * @return array<string,string> Ajustes indexados por clave.
     */
    public static function all(): array
    {
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $settings = array();
        foreach (self::DEFAULTS as $key => $default) {
            $settings[$key] = isset($stored[$key]) && is_scalar($stored[$key]) ? (string) $stored[$key] : $default;
        }

        return $settings;
    }

    /**
     * defaults - Devuelve los valores predeterminados de todos los ajustes.
     *
     * @return array<string,string> Valores indexados por clave.
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * block_order - Devuelve el orden de los bloques, o el predeterminado si el guardado no es válido.
     *
     * @return string[] Claves de BLOCKS en el orden en que se muestran.
     */
    public static function block_order(): array
    {
        $order = self::parse_block_order(self::get('block_order'));

        return $order ?? self::parse_block_order(self::DEFAULTS['block_order']);
    }

    /**
     * parse_block_order - Convierte «legend,form,buttons» en lista si contiene cada bloque una vez.
     *
     * @param string $raw Orden separado por comas.
     * @return string[]|null Lista de bloques o null si no es una ordenación válida.
     */
    public static function parse_block_order(string $raw): ?array
    {
        $order = array_map('trim', explode(',', $raw));
        $expected = array_keys(self::BLOCKS);
        $sorted = $order;
        sort($sorted);
        sort($expected);

        return $sorted === $expected ? $order : null;
    }

    /**
     * contact_style - Devuelve tamaño y colores de iconos y números de contacto, ya validados.
     *
     * @return array{size:string,phone:string,whatsapp:string,number:string} Valores listos para el CSS.
     */
    public static function contact_style(): array
    {
        $size = self::sanitize_contact_size(self::get('contact_size'));
        $style = array('size' => (null !== $size && '' !== $size ? $size : self::DEFAULTS['contact_size']) . 'rem');
        foreach (array('phone' => 'contact_phone_color', 'whatsapp' => 'contact_whatsapp_color', 'number' => 'contact_number_color') as $name => $key) {
            $color = (string) sanitize_hex_color(self::get($key));
            $style[$name] = '' !== $color ? strtolower($color) : self::DEFAULTS[$key];
        }

        return $style;
    }

    /**
     * sanitize_contact_size - Valida el tamaño de iconos y números en rem (admite coma decimal).
     *
     * @param string $raw Valor escrito.
     * @return string|null Tamaño normalizado, cadena vacía o null si no es válido o está fuera de rango.
     */
    public static function sanitize_contact_size(string $raw): ?string
    {
        $raw = trim(str_replace(',', '.', $raw));
        if ('' === $raw) {
            return '';
        }

        if (!preg_match('/^\d+(\.\d+)?$/', $raw)) {
            return null;
        }

        $size = (float) $raw;
        if ($size < self::MIN_CONTACT_SIZE || $size > self::MAX_CONTACT_SIZE) {
            return null;
        }

        return self::format_size($size);
    }

    /**
     * button_colors - Devuelve los colores del botón de envío, validados como hexadecimales.
     *
     * @return array{background:string,color:string} Colores listos para el CSS.
     */
    public static function button_colors(): array
    {
        $colors = array();
        foreach (array('background' => 'button_background', 'color' => 'button_color') as $name => $key) {
            $color = (string) sanitize_hex_color(self::get($key));
            $colors[$name] = '' !== $color ? strtolower($color) : self::DEFAULTS[$key];
        }

        return $colors;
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

        // «Restaurar valores predeterminados» solo toca los cuatro ajustes de iconos y números.
        if (!empty($input['reset_contact_style'])) {
            $clean = $previous;
            foreach (array_keys(self::CONTACT_STYLE_KEYS) as $key) {
                $clean[$key] = self::DEFAULTS[$key];
            }

            return $clean;
        }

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

        // Con unfiltered_html el HTML se guarda tal cual; sin ese permiso se limpia.
        $legend = trim((string) ($input['legend_html'] ?? ''));
        $clean['legend_html'] = current_user_can('unfiltered_html') ? $legend : wp_kses_post($legend);

        // Los ajustes de diseño que no lleguen en el envío conservan su valor actual.
        $clean['form_title'] = array_key_exists('form_title', $input)
            ? self::limit_length(trim(sanitize_text_field((string) $input['form_title'])), self::MAX_TITLE_LENGTH)
            : $previous['form_title'];

        if (array_key_exists('button_text', $input)) {
            $text = self::limit_length(trim(sanitize_text_field((string) $input['button_text'])), self::MAX_BUTTON_TEXT_LENGTH);
            $clean['button_text'] = '' !== $text ? $text : self::DEFAULTS['button_text'];
        } else {
            $clean['button_text'] = $previous['button_text'];
        }

        foreach (array('button_background' => 'El color de fondo del botón', 'button_color' => 'El color del texto del botón') as $key => $label) {
            $clean[$key] = $previous[$key];
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $raw = trim((string) $input[$key]);
            $color = (string) sanitize_hex_color($raw);
            if ('' === $raw) {
                $clean[$key] = self::DEFAULTS[$key];
            } elseif ('' === $color) {
                self::settings_error($key, $label . ' no es un color válido; no se ha guardado.');
            } else {
                $clean[$key] = strtolower($color);
            }
        }

        $clean['block_order'] = $previous['block_order'];
        if (array_key_exists('block_order', $input)) {
            $order = self::parse_block_order((string) $input['block_order']);
            if (null === $order) {
                self::settings_error('block_order', 'El orden de los bloques no es válido; no se ha guardado.');
            } else {
                $clean['block_order'] = implode(',', $order);
            }
        }

        foreach (self::CONTACT_STYLE_KEYS as $key => $label) {
            $clean[$key] = $previous[$key];
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $raw = trim((string) $input[$key]);
            $value = 'contact_size' === $key ? self::sanitize_contact_size($raw) : (string) sanitize_hex_color($raw);
            if ('' === $raw) {
                $clean[$key] = self::DEFAULTS[$key];
            } elseif (null === $value || '' === $value) {
                $message = 'contact_size' === $key
                    ? $label . ' debe ser un número entre ' . self::format_size(self::MIN_CONTACT_SIZE) . ' y ' . self::format_size(self::MAX_CONTACT_SIZE) . ' rem; no se ha guardado.'
                    : $label . ' no es un color válido; no se ha guardado.';
                self::settings_error($key, $message);
            } else {
                $clean[$key] = strtolower($value);
            }
        }

        return $clean;
    }

    /**
     * enqueue_assets - Carga el selector de colores y la ordenación de bloques en la pantalla de ajustes.
     *
     * @param string $hook Pantalla del panel que se está cargando.
     * @return void
     */
    public static function enqueue_assets(string $hook): void
    {
        if ('settings_page_' . self::PAGE !== $hook) {
            return;
        }

        $path = 'assets/js/admin-settings.js';
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('formularios-pw-admin-settings', FORMULARIOS_PW_URL . $path, array('jquery', 'jquery-ui-sortable', 'wp-color-picker'), (string) filemtime(FORMULARIOS_PW_DIR . $path), true);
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
     * sanitize_size - Valida el tamaño de la leyenda antigua en rem (solo para migrarla).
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

                <?php self::render_design_sections(); ?>

                <h2>Leyenda</h2>
                <p>Texto destacado, por ejemplo una oferta. Su posición se elige en «Orden de los bloques». Vacía: no se muestra.</p>
                <?php
                wp_editor(
                    $settings['legend_html'],
                    self::EDITOR_ID,
                    array(
                        'textarea_name' => $name . '[legend_html]',
                        'textarea_rows' => 6,
                        'media_buttons' => false,
                        'teeny' => false,
                        'wpautop' => true,
                        'tinymce' => array(
                            'toolbar1' => 'bold,italic,link,unlink,bullist,numlist,forecolor,undo,redo',
                            'toolbar2' => '',
                        ),
                        'quicktags' => array('buttons' => 'strong,em,link,ul,ol,li,close'),
                    )
                );
                ?>
                <p class="description">El fondo, el tamaño y la alineación se ajustan con HTML en la pestaña de código («Texto» o «Código»), por ejemplo <code>&lt;p style="background:#d71920;color:#fff;font-size:1.25rem"&gt;…&lt;/p&gt;</code>.</p>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * render_design_sections - Pinta las secciones «Formulario», «Botón de envío» y «Orden de los bloques».
     *
     * @return void
     */
    public static function render_design_sections(): void
    {
        $settings = self::all();
        $name = self::OPTION;
        ?>
                <h2>Formulario</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-form-title">Título del formulario</label></th>
                        <td>
                            <input id="formularios-pw-form-title" class="regular-text" type="text" name="<?php echo esc_attr($name); ?>[form_title]" value="<?php echo esc_attr($settings['form_title']); ?>" maxlength="<?php echo esc_attr((string) self::MAX_TITLE_LENGTH); ?>">
                            <p class="description">Vacío: el formulario se muestra sin título.</p>
                        </td>
                    </tr>
                </table>

                <h2>Botón de envío</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-button-text">Texto del botón</label></th>
                        <td>
                            <input id="formularios-pw-button-text" class="regular-text" type="text" name="<?php echo esc_attr($name); ?>[button_text]" value="<?php echo esc_attr($settings['button_text']); ?>" maxlength="<?php echo esc_attr((string) self::MAX_BUTTON_TEXT_LENGTH); ?>">
                            <p class="description">Vacío: «<?php echo esc_html(self::DEFAULTS['button_text']); ?>».</p>
                        </td>
                    </tr>
                    <?php foreach (array('button_background' => 'Color de fondo', 'button_color' => 'Color del texto') as $key => $label) : ?>
                    <tr>
                        <th scope="row"><label for="formularios-pw-<?php echo esc_attr(str_replace('_', '-', $key)); ?>"><?php echo esc_html($label); ?></label></th>
                        <td>
                            <input id="formularios-pw-<?php echo esc_attr(str_replace('_', '-', $key)); ?>" class="formularios-pw-color" type="text" name="<?php echo esc_attr($name . '[' . $key . ']'); ?>" value="<?php echo esc_attr($settings[$key]); ?>" data-default-color="<?php echo esc_attr(self::DEFAULTS[$key]); ?>" maxlength="7">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <p class="description">Mientras se envía la consulta, el botón se ve gris.</p>

                <h2>Iconos y números de contacto</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="formularios-pw-contact-size">Tamaño de iconos y números (rem)</label></th>
                        <td>
                            <input id="formularios-pw-contact-size" class="small-text" type="number" name="<?php echo esc_attr($name); ?>[contact_size]" value="<?php echo esc_attr($settings['contact_size']); ?>" min="<?php echo esc_attr(self::format_size(self::MIN_CONTACT_SIZE)); ?>" max="<?php echo esc_attr(self::format_size(self::MAX_CONTACT_SIZE)); ?>" step="any">
                            <p class="description">Común a iconos y números de teléfono y WhatsApp. Entre <?php echo esc_html(self::format_size(self::MIN_CONTACT_SIZE)); ?> y <?php echo esc_html(self::format_size(self::MAX_CONTACT_SIZE)); ?>; admite decimales.</p>
                        </td>
                    </tr>
                    <?php foreach (array('contact_phone_color' => 'Color del icono de teléfono', 'contact_whatsapp_color' => 'Color del icono de WhatsApp', 'contact_number_color' => 'Color de los números') as $key => $label) : ?>
                    <tr>
                        <th scope="row"><label for="formularios-pw-<?php echo esc_attr(str_replace('_', '-', $key)); ?>"><?php echo esc_html($label); ?></label></th>
                        <td>
                            <input id="formularios-pw-<?php echo esc_attr(str_replace('_', '-', $key)); ?>" class="formularios-pw-color" type="text" name="<?php echo esc_attr($name . '[' . $key . ']'); ?>" value="<?php echo esc_attr($settings[$key]); ?>" data-default-color="<?php echo esc_attr(self::DEFAULTS[$key]); ?>" maxlength="7">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <input type="hidden" class="formularios-pw-reset-contact-style" name="<?php echo esc_attr($name); ?>[reset_contact_style]" value="">
                <p><button type="button" class="button formularios-pw-reset-contact-style-button">Restaurar valores predeterminados</button></p>
                <p class="description">Restablece solo el tamaño y los colores de esta sección y guarda. El resto de ajustes no cambia.</p>

                <h2>Orden de los bloques</h2>
                <p>Arrastra los bloques o usa las flechas. Los bloques vacíos no se muestran.</p>
                <input type="hidden" class="formularios-pw-block-order" name="<?php echo esc_attr($name); ?>[block_order]" value="<?php echo esc_attr(implode(',', self::block_order())); ?>">
                <ol class="formularios-pw-blocks" style="max-width:420px;margin:0 0 1em;padding:0;list-style:none">
                    <?php foreach (self::block_order() as $block) : ?>
                    <li class="formularios-pw-block" data-block="<?php echo esc_attr($block); ?>" style="display:flex;align-items:center;gap:8px;margin:0 0 6px;padding:8px 10px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;cursor:move">
                        <span class="dashicons dashicons-menu" aria-hidden="true"></span>
                        <span class="formularios-pw-block-name" style="flex:1"><?php echo esc_html(self::BLOCKS[$block]); ?></span>
                        <button type="button" class="button button-small formularios-pw-block-up" aria-label="<?php echo esc_attr('Subir «' . self::BLOCKS[$block] . '»'); ?>">↑</button>
                        <button type="button" class="button button-small formularios-pw-block-down" aria-label="<?php echo esc_attr('Bajar «' . self::BLOCKS[$block] . '»'); ?>">↓</button>
                    </li>
                    <?php endforeach; ?>
                </ol>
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
