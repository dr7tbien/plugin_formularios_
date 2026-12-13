/**
 * altcha-strings.js - Textos del widget ALTCHA: solo «No soy un robot» y «Verificado».
 *
 * ALTCHA elige sus textos (strings) por idioma. Se registra el diccionario «es-x-codepty»,
 * basado en «es-es», para que el widget tenga solo dos vistas: casilla desmarcada con
 * «No soy un robot» (sin verificar, verificando, caducada o error) y casilla marcada con
 * «Verificado». Los avisos de caducidad y error quedan vacíos y su globo se oculta por CSS.
 */
(function () {
    'use strict';

    var i18n = globalThis.$altcha && globalThis.$altcha.i18n;
    if (!i18n || typeof i18n.get !== 'function' || typeof i18n.set !== 'function') {
        return;
    }

    var notRobot = 'No soy un robot';

    i18n.set('es-x-codepty', Object.assign({}, i18n.get('es-es') || {}, {
        label: notRobot,
        verifying: notRobot,
        verificationRequired: notRobot,
        verified: 'Verificado',
        expired: '',
        error: ''
    }));
}());
