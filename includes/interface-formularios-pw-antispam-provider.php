<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formularios_PW_Antispam_Provider - Contrato común de los proveedores antispam del formulario.
 *
 * ALTCHA es el proveedor actual. Un proveedor futuro (por ejemplo Cloudflare Turnstile)
 * solo necesita implementar esta interfaz y depositar su respuesta en el campo
 * `Formularios_PW_Antispam::RESPONSE_FIELD` del formulario.
 */
interface Formularios_PW_Antispam_Provider
{
    /**
     * id - Devuelve el identificador corto del proveedor.
     *
     * @return string Identificador en minúsculas, por ejemplo `altcha`.
     */
    public function id(): string;

    /**
     * register - Registra endpoints y filtros propios del proveedor.
     *
     * @return void
     */
    public function register(): void;

    /**
     * register_assets - Declara los recursos del widget y devuelve sus handles.
     *
     * @return array Handles de scripts de los que depende el JavaScript del formulario.
     */
    public function register_assets(): array;

    /**
     * render_field - Genera el marcado del widget dentro del formulario.
     *
     * @return string HTML seguro del widget.
     */
    public function render_field(): string;

    /**
     * verify - Comprueba en el servidor la respuesta enviada por el widget.
     *
     * @param string $response Valor recibido en el campo de respuesta antispam.
     * @return string `pass`, `fail` o `missing`.
     */
    public function verify(string $response): string;
}
