/**
 * altcha-strings.js - Textos propios del widget ALTCHA para los estados caducado y error.
 *
 * ALTCHA elige sus textos (strings) por idioma. Para que la propia casilla diga qué ha
 * pasado, se registran dos diccionarios basados en «es-es» que solo cambian la etiqueta;
 * contact-form.js cambia el idioma del widget a uno de ellos según su estado.
 */
(function () {
    'use strict';

    var i18n = globalThis.$altcha && globalThis.$altcha.i18n;
    if (!i18n || typeof i18n.get !== 'function' || typeof i18n.set !== 'function') {
        return;
    }

    var base = i18n.get('es-es') || {};

    i18n.set('es-x-codepty-expired', Object.assign({}, base, {
        label: 'Verificación caducada. Vuelve a pulsar la casilla'
    }));
    i18n.set('es-x-codepty-error', Object.assign({}, base, {
        label: 'La verificación ha fallado. Vuelve a pulsar la casilla'
    }));
}());
