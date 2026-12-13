<?php
/**
 * uninstall.php - Retira el cron heredado, los ajustes y la clave de ALTCHA sin borrar datos históricos.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * formularios_pw_uninstall_cleanup - Elimina el cron de retención, los ajustes y la clave de ALTCHA.
 */
function formularios_pw_uninstall_cleanup(): void
{
    $hook = 'formularios_pw_retention_cleanup';
    $timestamp = wp_next_scheduled($hook);

    if ($timestamp) {
        wp_unschedule_event($timestamp, $hook);
    }

    // La clave de firma de ALTCHA no es un dato histórico: se regenera si se reinstala.
    delete_option('formularios_pw_altcha_key');
    delete_option('formularios_pw_settings');
}

formularios_pw_uninstall_cleanup();
