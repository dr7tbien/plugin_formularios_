<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formularios_PW_Contact_Buttons - Botones de teléfono y WhatsApp configurados en Ajustes.
 *
 * Los números se muestran tal como los escribe el administrador; los enlaces `tel:` y
 * `wa.me` se construyen solo con sus dígitos (y el «+» inicial en `tel:`).
 */
final class Formularios_PW_Contact_Buttons
{
    /**
     * render - Devuelve los botones configurados en versión móvil y de escritorio.
     *
     * En móvil son enlaces para llamar o abrir WhatsApp; en escritorio el número se muestra
     * como texto seleccionable. El JS añade `is-smartphone` para elegir la versión.
     *
     * @return string HTML seguro o cadena vacía cuando no hay números.
     */
    public static function render(): string
    {
        $buttons = self::resolve(Formularios_PW_Settings::get('phone'), Formularios_PW_Settings::get('whatsapp'));
        if (!$buttons) {
            return '';
        }

        ob_start();
        ?>
        <aside class="codepty-contact__alternatives" aria-label="Otras formas de contacto">
            <p class="codepty-contact__alternatives-intro">También puedes contactarnos aquí:</p>
            <div class="codepty-contact__alternatives-list codepty-contact__alternatives-list--mobile">
                <?php foreach ($buttons as $button) : ?>
                    <?php if ('whatsapp' === $button['type']) : ?>
                        <a class="codepty-contact__alternative codepty-contact__alternative--whatsapp" href="<?php echo esc_url($button['whatsapp_url']); ?>" target="_blank" rel="noopener noreferrer" data-contact-method="whatsapp" aria-label="<?php echo esc_attr('Abrir WhatsApp con el número ' . $button['display']); ?>">
                            <?php echo self::whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <span>WhatsApp <?php echo esc_html($button['display']); ?></span>
                        </a>
                    <?php elseif ('phone' === $button['type']) : ?>
                        <a class="codepty-contact__alternative codepty-contact__alternative--phone" href="<?php echo esc_url($button['tel_url'], array('tel')); ?>" data-contact-method="phone" aria-label="<?php echo esc_attr('Llamar al número ' . $button['display']); ?>">
                            <?php echo self::phone_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <span>Llamar al <?php echo esc_html($button['display']); ?></span>
                        </a>
                    <?php else : ?>
                        <div class="codepty-contact__alternative codepty-contact__alternative--combined">
                            <a class="codepty-contact__combined-phone" href="<?php echo esc_url($button['tel_url'], array('tel')); ?>" data-contact-method="phone" aria-label="<?php echo esc_attr('Llamar al número ' . $button['display']); ?>">
                                <?php echo self::phone_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </a>
                            <a class="codepty-contact__combined-whatsapp" href="<?php echo esc_url($button['whatsapp_url']); ?>" target="_blank" rel="noopener noreferrer" data-contact-method="whatsapp" aria-label="<?php echo esc_attr('Abrir WhatsApp con el número ' . $button['display']); ?>">
                                <?php echo self::whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span><?php echo esc_html($button['display']); ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="codepty-contact__alternatives-list codepty-contact__alternatives-list--desktop">
                <?php foreach ($buttons as $button) : ?>
                    <p class="codepty-contact__alternative codepty-contact__alternative--text codepty-contact__alternative--<?php echo esc_attr($button['type']); ?>">
                        <?php if ('whatsapp' !== $button['type']) : ?>
                            <?php echo self::phone_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php endif; ?>
                        <?php if ('phone' !== $button['type']) : ?>
                            <?php echo self::whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php endif; ?>
                        <span class="codepty-contact__alternative-label">
                            <?php if ('phone' === $button['type']) : ?>
                                Teléfono:
                            <?php elseif ('whatsapp' === $button['type']) : ?>
                                <a href="<?php echo esc_url($button['whatsapp_url']); ?>" target="_blank" rel="noopener noreferrer" data-contact-method="whatsapp">WhatsApp</a>:
                            <?php else : ?>
                                Teléfono y <a href="<?php echo esc_url($button['whatsapp_url']); ?>" target="_blank" rel="noopener noreferrer" data-contact-method="whatsapp">WhatsApp</a>:
                            <?php endif; ?>
                        </span>
                        <span class="codepty-contact__number" data-contact-method="<?php echo esc_attr($button['type']); ?>"><?php echo esc_html($button['display']); ?></span>
                    </p>
                <?php endforeach; ?>
            </div>
        </aside>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * resolve - Decide qué botones mostrar a partir de los números guardados.
     *
     * Iguales (mismo texto tras recortar) → un botón combinado. Distintos → dos botones.
     * Solo uno → ese botón. Ninguno → nada.
     *
     * @param string $phone Número de teléfono tal como se guardó.
     * @param string $whatsapp Número de WhatsApp tal como se guardó.
     * @return array<int,array<string,string>> Botones con tipo, texto y enlaces.
     */
    public static function resolve(string $phone, string $whatsapp): array
    {
        $phone = self::number_data($phone);
        $whatsapp = self::number_data($whatsapp);

        if ($phone && $whatsapp && $phone['display'] === $whatsapp['display']) {
            return array(array_merge(array('type' => 'combined'), $whatsapp));
        }

        $buttons = array();
        if ($whatsapp) {
            $buttons[] = array_merge(array('type' => 'whatsapp'), $whatsapp);
        }
        if ($phone) {
            $buttons[] = array_merge(array('type' => 'phone'), $phone);
        }

        return $buttons;
    }

    /**
     * number_data - Prepara un número para mostrarlo y enlazarlo sin reinterpretarlo.
     *
     * @param string $raw Número tal como se guardó.
     * @return array|null Texto visible, enlace tel y enlace wa.me, o null si no hay dígitos.
     */
    public static function number_data(string $raw): ?array
    {
        $display = trim($raw);
        $digits = (string) preg_replace('/[^0-9]+/', '', $display);
        if ('' === $digits) {
            return null;
        }

        return array(
            'display' => $display,
            'tel_url' => 'tel:' . ('+' === substr($display, 0, 1) ? '+' : '') . $digits,
            'whatsapp_url' => 'https://wa.me/' . $digits,
        );
    }

    /**
     * phone_icon - Devuelve el icono vectorial de teléfono.
     *
     * @return string SVG decorativo.
     */
    private static function phone_icon(): string
    {
        return '<svg class="codepty-contact__alternative-icon codepty-contact__alternative-icon--phone" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.24 11.4 11.4 0 0 0 3.6.58 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.61 21 3 13.39 3 4a1 1 0 0 1 1-1h3.46a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .58 3.6 1 1 0 0 1-.24 1Z"/></svg>';
    }

    /**
     * whatsapp_icon - Devuelve el icono vectorial de WhatsApp.
     *
     * @return string SVG decorativo.
     */
    private static function whatsapp_icon(): string
    {
        return '<svg class="codepty-contact__alternative-icon codepty-contact__alternative-icon--whatsapp" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13.6 2.33A7.85 7.85 0 0 0 7.99 0C3.63 0 .07 3.56.06 7.93c0 1.4.37 2.76 1.06 3.96L0 16l4.2-1.1a7.93 7.93 0 0 0 3.79.96h.01c4.37 0 7.93-3.56 7.93-7.93a7.9 7.9 0 0 0-2.33-5.6ZM8 14.52a6.57 6.57 0 0 1-3.36-.92l-.24-.14-2.5.65.67-2.43-.16-.25A6.56 6.56 0 0 1 1.4 7.92 6.6 6.6 0 0 1 8 1.34a6.56 6.56 0 0 1 4.66 1.93 6.56 6.56 0 0 1 1.93 4.66A6.59 6.59 0 0 1 8 14.52Zm3.61-4.93c-.2-.1-1.17-.58-1.35-.65-.18-.06-.32-.1-.45.1-.13.2-.51.65-.63.78-.11.13-.23.15-.43.05-.2-.1-.84-.31-1.59-.99-.59-.52-.99-1.17-1.1-1.37-.12-.2-.01-.3.08-.4.09-.09.2-.23.3-.35.1-.11.13-.2.2-.33.06-.13.03-.25-.02-.35-.05-.1-.44-1.07-.61-1.47-.16-.39-.32-.33-.44-.34h-.38a.73.73 0 0 0-.53.25c-.18.2-.69.68-.69 1.65 0 .98.71 1.92.81 2.05.1.13 1.4 2.13 3.38 2.99.47.2.84.33 1.13.42.48.15.9.13 1.25.08.38-.06 1.17-.48 1.34-.94.16-.47.16-.86.11-.95-.05-.08-.18-.13-.38-.23Z"/></svg>';
    }
}
