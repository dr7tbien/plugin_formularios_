<?php

/**
 * Stubs mínimos de WordPress para probar el formulario, ALTCHA y el antispam sin WordPress.
 */

$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

/**
 * Test_Json_Response - Sustituye la salida JSON de WordPress para poder inspeccionarla.
 */
final class Test_Json_Response extends Exception
{
    public $success;
    public $data;
    public $status;

    /**
     * __construct - Guarda el resultado de la respuesta simulada.
     *
     * @param bool|null $success Éxito de `wp_send_json_*` o `null` para `wp_send_json`.
     * @param mixed     $data Datos enviados.
     * @param int|null  $status Código HTTP.
     */
    public function __construct($success, $data, $status)
    {
        parent::__construct('json');
        $this->success = $success;
        $this->data = $data;
        $this->status = $status;
    }
}

function wp_send_json_success($data = null, $status = null)
{
    throw new Test_Json_Response(true, $data, $status);
}

function wp_send_json_error($data = null, $status = null)
{
    throw new Test_Json_Response(false, $data, $status);
}

function wp_send_json($data = null, $status = null)
{
    throw new Test_Json_Response(null, $data, $status);
}

function get_transient($key)
{
    global $test_cache;
    return $test_cache['t_' . $key] ?? false;
}

function set_transient($key, $value, $ttl = 0)
{
    global $test_cache;
    unset($ttl);
    $test_cache['t_' . $key] = $value;
    return true;
}

function delete_transient($key)
{
    global $test_cache;
    unset($test_cache['t_' . $key]);
    return true;
}

function get_option($name, $default = false)
{
    global $test_options;
    return array_key_exists($name, $test_options) ? $test_options[$name] : $default;
}

function add_option($name, $value = '', $deprecated = '', $autoload = 'yes')
{
    global $test_options;
    unset($deprecated, $autoload);
    if (array_key_exists($name, $test_options)) {
        return false;
    }
    $test_options[$name] = $value;
    return true;
}

function update_option($name, $value, $autoload = null)
{
    global $test_options;
    unset($autoload);
    $test_options[$name] = $value;
    return true;
}

function wp_salt($scheme = 'auth')
{
    return 'sal-de-prueba-' . $scheme;
}

function wp_unslash($value)
{
    return $value;
}

function wp_verify_nonce($nonce, $action = -1)
{
    unset($action);
    return 'valid' === $nonce ? 1 : false;
}

function wp_is_uuid($uuid)
{
    return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', (string) $uuid);
}

function wp_date($format)
{
    return gmdate($format);
}

function url_to_postid($url)
{
    unset($url);
    return 0;
}

function get_the_title($post_id)
{
    unset($post_id);
    return '';
}

function home_url($path = '')
{
    return 'https://codepty.com' . $path;
}

function admin_url($path = '')
{
    return 'https://codepty.com/wp-admin/' . $path;
}

function get_bloginfo($show = '')
{
    return 'name' === $show ? 'Mi Web &amp; Panamá' : '';
}

function wp_specialchars_decode($text, $quote_style = ENT_NOQUOTES)
{
    return htmlspecialchars_decode((string) $text, $quote_style);
}

function wp_json_encode($data)
{
    return json_encode($data);
}

function nocache_headers()
{
}

function current_user_can($capability)
{
    global $test_denied_capabilities;
    return !in_array($capability, (array) $test_denied_capabilities, true);
}

function esc_html__($text, $domain = 'default')
{
    unset($domain);
    return $text;
}
