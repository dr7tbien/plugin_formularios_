(function () {
    'use strict';

    var initialized = new WeakSet();

    /**
     * isSmartphone - Detecta teléfonos sin clasificar tabletas como smartphones.
     *
     * @return {boolean} Indica si deben mostrarse los botones móviles en vez de los números como texto.
     */
    function isSmartphone() {
        if (navigator.userAgentData && navigator.userAgentData.mobile === true) {
            return true;
        }

        return /Android.+Mobile|iPhone|iPod|Windows Phone|IEMobile|Opera Mini|webOS|BlackBerry/i.test(navigator.userAgent || '');
    }

    /**
     * initializeForms - Prepara los formularios y botones nuevos dentro de un contenedor.
     *
     * @param {ParentNode} root Documento o contenedor recién cargado.
     * @return {void}
     */
    function initializeForms(root) {
    if (isSmartphone()) {
        // También cuando no hay formulario (falta el email) pero sí botones.
        root.querySelectorAll('.codepty-contact').forEach(function (contact) {
            contact.classList.add('is-smartphone');
        });
    }

    root.querySelectorAll('.codepty-contact__form').forEach(function (form) {
        if (initialized.has(form)) return;
        initialized.add(form);
        var initialView = form.querySelector('.codepty-contact__initial');
        var verificationView = form.querySelector('.codepty-contact__verification');
        var successView = form.querySelector('.codepty-contact__success');
        var startButton = form.querySelector('.codepty-contact__start');
        var startLabel = startButton.querySelector('.codepty-contact__start-label');
        var startText = (startLabel || startButton).textContent.trim() || 'Enviar consulta';
        var confirmButton = form.querySelector('.codepty-contact__confirm');
        var changeEmailButton = form.querySelector('.codepty-contact__change-email');
        var resendButton = form.querySelector('.codepty-contact__resend');
        var restartButton = form.querySelector('.codepty-contact__restart');
        var initialStatus = form.querySelector('.codepty-contact__initial-status');
        var verificationStatus = form.querySelector('.codepty-contact__verification-status');
        var verificationEmail = form.querySelector('.codepty-contact__verification-email');
        var codeRow = form.querySelector('.codepty-contact__code-row');
        var resendHelp = form.querySelector('.codepty-contact__resend-help');
        var codeInputs = Array.prototype.slice.call(form.querySelectorAll('.codepty-contact__code'));
        var email = form.querySelector('input[name="email"]');
        var submissionId = form.querySelector('input[name="submission_id"]');
        var originUrl = form.querySelector('input[name="origin_url"]');
        var authorizedAction = '';

        if (originUrl) {
            var panel = form.closest('.panels-pty-panel');
            originUrl.value = panel ? panel.dataset.url : (document.querySelector('.panels-pty-root.has-panels') && window.PANELS_PTY_CONFIG ? window.PANELS_PTY_CONFIG.homeUrl : window.location.href);
        }

        var antispam = form.querySelector('[data-antispam]');
        var antispamWidget = antispam ? antispam.querySelector('altcha-widget') : null;

        /**
         * reverifyAntispam - Repite la verificación de ALTCHA en segundo plano con un reto nuevo.
         *
         * @return {void}
         */
        function reverifyAntispam() {
            if (!antispamWidget || typeof antispamWidget.reset !== 'function' || typeof antispamWidget.verify !== 'function') return;
            try {
                antispamWidget.reset();
                antispamWidget.verify();
            } catch (error) {
                // Sigue en la vista «No soy un robot»: el visitante puede marcar la casilla.
            }
        }

        /**
         * showAntispamState - Marca la caja de ALTCHA según su estado y repite la verificación al caducar.
         *
         * El botón «Enviar consulta» no depende de ALTCHA: al enviar, el servidor decide entre
         * el envío directo (ALTCHA válido) y la clave por email (cualquier otro caso).
         *
         * @param {string} state Estado del widget: unverified, verifying, verified, expired o error.
         * @return {void}
         */
        function showAntispamState(state) {
            antispam.classList.toggle('is-verified', state === 'verified');
            if (state === 'expired') {
                reverifyAntispam();
            }
        }

        if (antispamWidget) {
            antispamWidget.addEventListener('statechange', function (event) {
                showAntispamState(event.detail && event.detail.state ? event.detail.state : '');
            });
            // Formularios de paneles: el widget puede haberse verificado antes de llegar aquí.
            showAntispamState(typeof antispamWidget.getState === 'function' ? antispamWidget.getState() : '');
        }

        /**
         * setBusy - Sincroniza el estado ocupado, el texto y la accesibilidad de un botón.
         *
         * @param {HTMLButtonElement} button Botón cuyo estado debe actualizarse.
         * @param {boolean} busy Indica si la operación sigue en curso.
         * @param {string} busyText Texto visible durante la espera.
         * @param {string} normalText Texto restaurado al terminar.
         * @return {void}
         */
        function setBusy(button, busy, busyText, normalText) {
            button.disabled = busy;
            button.classList.toggle('is-loading', busy);
            button.setAttribute('aria-busy', busy ? 'true' : 'false');
            if (busyText && normalText) {
                var label = button.querySelector('.codepty-contact__start-label');
                if (label) {
                    label.textContent = busy ? busyText : normalText;
                } else {
                    button.textContent = busy ? busyText : normalText;
                }
            }
        }

        /**
         * setInitialError - Muestra un error asociado al formulario inicial.
         *
         * @param {string} message Mensaje que debe anunciarse al visitante.
         * @return {void}
         */
        function setInitialError(message) {
            initialStatus.textContent = message || '';
        }

        /**
         * setVerificationStatus - Actualiza el aviso y el aspecto de las casillas de clave.
         *
         * @param {string} message Texto del estado de verificación.
         * @param {string} type Tipo visual: `error`, `success` o vacío.
         * @return {void}
         */
        function setVerificationStatus(message, type) {
            verificationStatus.textContent = message || '';
            verificationStatus.classList.toggle('is-error', type === 'error');
            verificationStatus.classList.toggle('is-success', type === 'success');
            codeInputs.forEach(function (input) {
                input.classList.toggle('is-error', type === 'error');
            });
        }

        /**
         * commonRequestBody - Construye la carga común para las operaciones AJAX del formulario.
         *
         * Incluye identidad del envío, página de origen, nonces, honeypot, marca temporal y datos visibles.
         *
         * @param {string} action Acción AJAX de WordPress que recibirá la petición.
         * @return {URLSearchParams} Carga codificada lista para enviar.
         */
        function commonRequestBody(action) {
            var body = new URLSearchParams();
            body.set('action', action);
            body.set('nonce', formulariosPWContact.nonce);
            body.set('submission_id', submissionId.value);
            ['name', 'phone', 'email', 'message', 'website', 'form_started', 'origin_url', 'codepty_contact_nonce', formulariosPWContact.antispamField].forEach(function (name) {
                // Solo controles: <altcha-widget> lleva el mismo name que su campo oculto.
                var field = form.querySelector('input[name="' + name + '"], textarea[name="' + name + '"]');
                body.set(name, field && typeof field.value === 'string' ? field.value : '');
            });
            return body;
        }

        /**
         * request - Ejecuta una operación AJAX y normaliza las respuestas de WordPress.
         *
         * @param {string} action Acción AJAX solicitada.
         * @param {Object<string, string>} [extra] Campos específicos de la operación.
         * @return {Promise<Object>} Datos de una respuesta satisfactoria.
         */
        function request(action, extra) {
            var body = commonRequestBody(action);
            Object.keys(extra || {}).forEach(function (key) {
                body.set(key, extra[key]);
            });

            return fetch(formulariosPWContact.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                body: body.toString()
            }).then(function (response) {
                return response.json().catch(function () {
                    throw new Error('El servidor no devolvió una respuesta válida.');
                });
            }).then(function (response) {
                if (!response.success) {
                    var error = new Error(response.data && response.data.message ? response.data.message : 'No se pudo completar la operación.');
                    error.reason = response.data && response.data.reason ? response.data.reason : '';
                    throw error;
                }
                return response.data || {};
            });
        }

        /**
         * clearCode - Vacía y rehabilita las cuatro casillas de verificación.
         *
         * @return {void}
         */
        function clearCode() {
            codeInputs.forEach(function (input) {
                input.value = '';
                input.disabled = false;
                input.classList.remove('is-error');
            });
        }

        /**
         * showVerification - Sustituye el formulario inicial por la pantalla de la clave.
         *
         * Mantiene los datos escritos en el DOM mientras el visitante confirma su email.
         *
         * @return {void}
         */
        function showVerification() {
            initialView.hidden = true;
            successView.hidden = true;
            verificationView.hidden = false;
            verificationEmail.textContent = email.value.trim();
            codeRow.hidden = false;
            resendHelp.hidden = false;
            clearCode();
            setVerificationStatus('', '');
            codeInputs[0].focus();
        }

        /**
         * showSuccess - Presenta la confirmación tras el procesamiento real del servidor.
         *
         * @param {Object} data Datos devueltos por el endpoint final.
         * @return {void}
         */
        function showSuccess(data) {
            initialView.hidden = true;
            verificationView.hidden = true;
            successView.hidden = false;
            successView.focus({preventScroll: true});
        }

        /**
         * waitForAntispam - Espera brevemente a que el widget antispam deje su respuesta.
         *
         * Es independiente del proveedor: solo observa el campo de respuesta. Si el widget
         * no termina a tiempo se continúa sin respuesta y el servidor pedirá la clave.
         *
         * @param {number} timeout Milisegundos máximos de espera.
         * @return {Promise<void>} Promesa que se resuelve siempre.
         */
        function waitForAntispam(timeout) {
            var container = form.querySelector('[data-antispam]');
            if (!container) {
                return Promise.resolve();
            }

            var widget = container.firstElementChild;
            if (widget && typeof widget.verify === 'function' && typeof widget.getState === 'function'
                && ['unverified', 'expired', 'error'].indexOf(widget.getState()) !== -1) {
                try {
                    widget.verify();
                } catch (error) {
                    // Sin respuesta antispam el servidor pedirá la clave por email.
                }
            }

            var started = Date.now();
            return new Promise(function (resolve) {
                (function check() {
                    var field = form.querySelector('input[name="' + formulariosPWContact.antispamField + '"]');
                    if ((field && field.value) || Date.now() - started >= timeout) {
                        resolve();
                        return;
                    }
                    window.setTimeout(check, 200);
                }());
            });
        }

        /**
         * startContact - Envía la consulta; el servidor la entrega o pide la clave por email.
         *
         * @return {Promise<void>} Operación que termina al mostrar éxito, verificación o error.
         */
        function startContact() {
            setBusy(startButton, true, 'Enviando…', startText);
            setInitialError('');
            return waitForAntispam(4000).then(function () {
                return request(formulariosPWContact.startAction);
            }).then(function (data) {
                if (data.mode === 'code') {
                    showVerification();
                    return;
                }
                showSuccess(data);
            }).catch(function (error) {
                setInitialError(error.message);
                // La respuesta de ALTCHA es de un solo uso: se pide otra para el reintento.
                reverifyAntispam();
            }).finally(function () {
                setBusy(startButton, false, 'Enviando…', startText);
            });
        }

        /**
         * reportFieldsValidity - Valida los campos de la consulta, sin la casilla de ALTCHA.
         *
         * ALTCHA marca su casilla como obligatoria; si no ha verificado, el navegador
         * bloquearía el envío con su propio aviso. El botón no depende de ALTCHA: decide el servidor.
         *
         * @return {boolean} Indica si los campos son válidos (si no, muestra el aviso del primero).
         */
        function reportFieldsValidity() {
            var fields = Array.prototype.slice.call(form.querySelectorAll('.codepty-contact__initial input[name], .codepty-contact__initial textarea[name]'));
            var invalid = fields.find(function (field) {
                return field.name && !field.closest('altcha-widget') && !field.checkValidity();
            });
            if (invalid) {
                invalid.reportValidity();
                return false;
            }
            return true;
        }

        startButton.addEventListener('click', function () {
            if (startButton.disabled || !reportFieldsValidity()) {
                return;
            }
            startContact();
        });

        codeInputs.forEach(function (input, index) {
            input.addEventListener('input', function () {
                var entered = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                if (entered.length > 1) {
                    codeInputs.forEach(function (codeInput, codeIndex) {
                        codeInput.value = entered.charAt(codeIndex) || '';
                    });
                    codeInputs[Math.min(entered.length, 4) - 1].focus();
                    setVerificationStatus('', '');
                    return;
                }
                input.value = entered.slice(0, 1);
                setVerificationStatus('', '');
                if (input.value && codeInputs[index + 1]) {
                    codeInputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Backspace' && !input.value && codeInputs[index - 1]) {
                    codeInputs[index - 1].focus();
                }
                if (event.key === 'ArrowLeft' && codeInputs[index - 1]) {
                    event.preventDefault();
                    codeInputs[index - 1].focus();
                }
                if (event.key === 'ArrowRight' && codeInputs[index + 1]) {
                    event.preventDefault();
                    codeInputs[index + 1].focus();
                }
                if (event.key === 'Enter') {
                    event.preventDefault();
                    confirmButton.click();
                }
            });

            input.addEventListener('paste', function (event) {
                var pasted = (event.clipboardData || window.clipboardData).getData('text').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 4);
                if (!pasted) {
                    return;
                }
                event.preventDefault();
                codeInputs.forEach(function (codeInput, codeIndex) {
                    codeInput.value = pasted.charAt(codeIndex) || '';
                });
                codeInputs[Math.min(pasted.length, 4) - 1].focus();
                setVerificationStatus('', '');
            });
        });

        /**
         * submitAuthorized - Envía la consulta después de que el servidor autorizó el email.
         *
         * @return {Promise<void>} Operación que muestra éxito o permite reintentar el envío.
         */
        function submitAuthorized() {
            setBusy(confirmButton, true, 'Enviando tu consulta…', 'Reintentar envío');
            setVerificationStatus('', '');
            return request(authorizedAction).then(function (data) {
                showSuccess(data);
            }).catch(function (error) {
                setVerificationStatus(error.message, 'error');
                confirmButton.textContent = 'Reintentar envío';
            }).finally(function () {
                setBusy(confirmButton, false, 'Enviando tu consulta…', 'Reintentar envío');
            });
        }

        confirmButton.addEventListener('click', function () {
            if (authorizedAction) {
                submitAuthorized();
                return;
            }

            var code = codeInputs.map(function (input) { return input.value; }).join('');
            if (code.length !== 4) {
                setVerificationStatus('Completa los cuatro caracteres de la clave.', 'error');
                codeInputs.find(function (input) { return !input.value; }).focus();
                return;
            }

            setBusy(confirmButton, true, 'Validando clave…', 'Confirmar y enviar mensaje');
            setVerificationStatus('', '');
            request(formulariosPWContact.verifyCodeAction, {code: code}).then(function (data) {
                var actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'action';
                actionField.value = data.submitAction;
                form.appendChild(actionField);
                authorizedAction = data.submitAction;
                codeInputs.forEach(function (input) { input.disabled = true; });
                return submitAuthorized();
            }).catch(function (error) {
                if (error.reason === 'expired' || error.reason === 'attempts') {
                    setVerificationStatus(error.message, 'error');
                    codeRow.hidden = true;
                    resendHelp.hidden = true;
                    confirmButton.textContent = 'Enviar otra clave';
                    confirmButton.dataset.mode = 'resend';
                } else {
                    clearCode();
                    setVerificationStatus(error.message, 'error');
                    codeInputs[0].focus();
                }
            }).finally(function () {
                if (!authorizedAction) {
                    setBusy(confirmButton, false, 'Validando clave…', confirmButton.dataset.mode === 'resend' ? 'Enviar otra clave' : 'Confirmar y enviar mensaje');
                }
            });
        });

        confirmButton.addEventListener('click', function (event) {
            if (confirmButton.dataset.mode !== 'resend') {
                return;
            }
            event.stopImmediatePropagation();
            resendButton.click();
        }, true);

        resendButton.addEventListener('click', function () {
            resendButton.disabled = true;
            setVerificationStatus('Enviando una clave nueva…', '');
            request(formulariosPWContact.sendCodeAction).then(function (data) {
                authorizedAction = '';
                form.querySelectorAll('input[name="action"]').forEach(function (field) { field.remove(); });
                codeRow.hidden = false;
                resendHelp.hidden = false;
                clearCode();
                confirmButton.dataset.mode = '';
                confirmButton.textContent = 'Confirmar y enviar mensaje';
                setVerificationStatus(data.message, 'success');
                codeInputs[0].focus();
            }).catch(function (error) {
                setVerificationStatus(error.message, 'error');
            }).finally(function () {
                resendButton.disabled = false;
            });
        });

        changeEmailButton.addEventListener('click', function () {
            request(formulariosPWContact.invalidateCodeAction).catch(function () {});
            authorizedAction = '';
            form.querySelectorAll('input[name="action"]').forEach(function (field) { field.remove(); });
            verificationView.hidden = true;
            initialView.hidden = false;
            codeRow.hidden = false;
            resendHelp.hidden = false;
            clearCode();
            setVerificationStatus('', '');
            email.focus();
        });

        restartButton.addEventListener('click', function () {
            window.location.reload();
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
        });

    });
    }

    /**
     * trackContact - Envía a Google Analytics el evento `contact_click`, si GA está presente.
     *
     * Usa `gtag` si existe y, si no, `dataLayer` (Tag Manager). Sin ninguno no hace nada y
     * nunca lanza errores.
     *
     * @param {string} method Método de contacto: phone, whatsapp o combined.
     * @param {string} action Acción: call, open o copy.
     * @return {void}
     */
    function trackContact(method, action) {
        try {
            var params = {contact_method: method, contact_action: action};
            if (typeof window.gtag === 'function') {
                params.transport_type = 'beacon';
                window.gtag('event', 'contact_click', params);
            } else if (window.dataLayer && typeof window.dataLayer.push === 'function') {
                params.event = 'contact_click';
                window.dataLayer.push(params);
            }
        } catch (error) {
            // La medición nunca debe romper el contacto.
        }
    }

    /**
     * closestElement - Devuelve el elemento más cercano que cumple el selector, partiendo de un nodo.
     *
     * @param {Node|null} node Nodo de partida (puede ser de texto).
     * @param {string} selector Selector CSS.
     * @return {Element|null} Elemento encontrado o null.
     */
    function closestElement(node, selector) {
        var element = node && node.nodeType === 1 ? node : (node ? node.parentElement : null);
        return element && element.closest ? element.closest(selector) : null;
    }

    document.addEventListener('click', function (event) {
        var link = closestElement(event.target, '.codepty-contact__alternatives a[data-contact-method]');
        if (!link) return;
        var method = link.getAttribute('data-contact-method');
        trackContact(method, method === 'phone' ? 'call' : 'open');
    });

    document.addEventListener('copy', function () {
        var selection = window.getSelection ? window.getSelection() : null;
        var number = selection ? closestElement(selection.anchorNode, '.codepty-contact__number[data-contact-method]') : null;
        if (!number) return;
        trackContact(number.getAttribute('data-contact-method'), 'copy');
    });

    document.addEventListener('panelspty:loaded', function () { initializeForms(document); });
    initializeForms(document);
}());
