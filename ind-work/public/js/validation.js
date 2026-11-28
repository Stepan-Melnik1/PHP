/**
 * Проверка форм на стороне клиента.
 * Работает для форм с атрибутом data-validate: использует правила HTML5
 * (required, minlength, min, max, pattern) и показывает понятные сообщения под полями.
 * Серверная проверка выполняется независимо — клиентская нужна только для удобства.
 */
(function () {
    'use strict';

    /**
     * Возвращает текст ошибки для поля или пустую строку, если поле корректно.
     * @param {HTMLInputElement} field Проверяемое поле.
     * @param {HTMLFormElement} form Форма, в которой находится поле.
     * @returns {string} Сообщение об ошибке.
     */
    function messageFor(field, form) {
        var v = field.validity;
        if (v.valueMissing) return 'Заполните это поле.';
        if (v.typeMismatch) return 'Введите корректное значение.';
        if (v.tooShort) return 'Минимум символов: ' + field.minLength + '.';
        if (v.tooLong) return 'Максимум символов: ' + field.maxLength + '.';
        if (v.rangeUnderflow) return 'Значение не меньше ' + field.min + '.';
        if (v.rangeOverflow) return 'Значение не больше ' + field.max + '.';
        if (v.stepMismatch || v.badInput) return 'Введите целое число.';
        if (v.patternMismatch) return field.dataset.patternMessage || 'Неверный формат.';
        if (field.dataset.match && form.elements[field.dataset.match] &&
            field.value !== form.elements[field.dataset.match].value) {
            return 'Значения не совпадают.';
        }
        return '';
    }

    /**
     * Показывает или очищает сообщение об ошибке под полем.
     * @param {HTMLFormElement} form Форма.
     * @param {HTMLInputElement} field Поле.
     * @param {string} message Текст ошибки (пустая строка — ошибки нет).
     */
    function showError(form, field, message) {
        var box = form.querySelector('[data-error-for="' + field.name + '"]');
        if (box) box.textContent = message;
        field.classList.toggle('invalid', message !== '');
    }

    /**
     * Проверяет одно поле.
     * @param {HTMLFormElement} form Форма.
     * @param {HTMLInputElement} field Поле.
     * @returns {boolean} true, если поле корректно.
     */
    function validateField(form, field) {
        var message = messageFor(field, form);
        showError(form, field, message);
        return message === '';
    }

    /**
     * Нужно ли проверять элемент формы.
     * @param {Element} el Элемент формы.
     * @returns {boolean} true для обычных полей ввода.
     */
    function isCheckable(el) {
        return el.name && !el.disabled && el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button';
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.setAttribute('novalidate', '');

        form.addEventListener('submit', function (event) {
            var ok = true;
            Array.prototype.forEach.call(form.elements, function (field) {
                if (isCheckable(field) && !validateField(form, field)) ok = false;
            });
            if (!ok) {
                event.preventDefault();
                var first = form.querySelector('.invalid');
                if (first) first.focus();
            }
        });

        // Проверка поля сразу после того, как пользователь из него вышел.
        form.addEventListener('focusout', function (event) {
            if (isCheckable(event.target) && event.target.value !== '') {
                validateField(form, event.target);
            }
        });
    });

    // Подтверждение опасных действий (удаление): <form data-confirm="Вопрос?">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
})();
