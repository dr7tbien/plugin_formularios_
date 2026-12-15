/**
 * Ajustes de Formularios CodePTY: selector de colores y orden de los bloques.
 */
(function ($) {
    'use strict';

    /**
     * syncOrder - Copia el orden visible de los bloques al campo oculto que se guarda.
     *
     * @param {jQuery} list Lista de bloques.
     * @return {void}
     */
    function syncOrder(list) {
        var order = list.children('.formularios-pw-block').map(function () {
            return $(this).data('block');
        }).get();
        $('.formularios-pw-block-order').val(order.join(','));
        list.children('.formularios-pw-block').each(function (index, item) {
            $(item).find('.formularios-pw-block-up').prop('disabled', index === 0);
            $(item).find('.formularios-pw-block-down').prop('disabled', index === order.length - 1);
        });
    }

    /**
     * move - Sube o baja un bloque una posición y conserva el foco en la flecha pulsada.
     *
     * @param {jQuery} button Flecha pulsada.
     * @param {number} step -1 para subir, 1 para bajar.
     * @return {void}
     */
    function move(button, step) {
        var item = button.closest('.formularios-pw-block');
        var list = item.parent();
        if (step < 0) {
            item.prev('.formularios-pw-block').before(item);
        } else {
            item.next('.formularios-pw-block').after(item);
        }
        syncOrder(list);
        if (button.prop('disabled')) {
            item.find(step < 0 ? '.formularios-pw-block-down' : '.formularios-pw-block-up').trigger('focus');
        } else {
            button.trigger('focus');
        }
    }

    $(function () {
        $('.formularios-pw-color').wpColorPicker();

        var list = $('.formularios-pw-blocks');
        list.sortable({
            items: '> .formularios-pw-block',
            axis: 'y',
            cancel: 'button',
            update: function () {
                syncOrder(list);
            }
        });
        list.on('click', '.formularios-pw-block-up', function () {
            move($(this), -1);
        });
        list.on('click', '.formularios-pw-block-down', function () {
            move($(this), 1);
        });
        syncOrder(list);

        // Restaurar: el servidor pone los valores predeterminados de iconos y números y conserva el resto.
        $('.formularios-pw-reset-contact-style-button').on('click', function () {
            var form = $(this).closest('form');
            form.find('.formularios-pw-reset-contact-style').val('1');
            form.trigger('submit');
        });
    });
}(jQuery));
