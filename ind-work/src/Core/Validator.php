<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Серверная валидация данных формы. Для каждого поля сохраняется первая найденная ошибка.
 */
final class Validator
{
    /** @var array<string, string> Ошибки вида «поле => сообщение». */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data Проверяемые данные (обычно $_POST).
     */
    public function __construct(private array $data)
    {
    }

    /**
     * Возвращает значение поля без пробелов по краям.
     *
     * @param string $field Имя поля.
     * @return string Значение или пустая строка.
     */
    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Добавляет ошибку для поля (если у поля уже есть ошибка, она не заменяется).
     *
     * @param string $field   Имя поля.
     * @param string $message Текст ошибки.
     * @return void
     */
    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    /**
     * Проверяет, что поле не пустое.
     *
     * @param string $field Имя поля.
     * @param string $label Название поля для сообщения.
     * @return bool true, если значение есть.
     */
    public function required(string $field, string $label): bool
    {
        if ($this->value($field) === '') {
            $this->addError($field, "Поле «{$label}» обязательно для заполнения.");
            return false;
        }
        return true;
    }

    /**
     * Проверяет длину строки (в символах). Пустое значение пропускается.
     *
     * @param string $field Имя поля.
     * @param string $label Название поля.
     * @param int    $min   Минимальная длина.
     * @param int    $max   Максимальная длина.
     * @return void
     */
    public function length(string $field, string $label, int $min, int $max): void
    {
        $value = $this->value($field);
        if ($value === '') {
            return;
        }
        $len = mb_strlen($value);
        if ($len < $min || $len > $max) {
            $this->addError($field, "Поле «{$label}»: от {$min} до {$max} символов.");
        }
    }

    /**
     * Проверяет, что значение — целое число из диапазона.
     *
     * @param string $field    Имя поля.
     * @param string $label    Название поля.
     * @param int    $min      Минимум.
     * @param int    $max      Максимум.
     * @param bool   $required Обязательно ли поле.
     * @return void
     */
    public function integer(string $field, string $label, int $min, int $max, bool $required = true): void
    {
        $value = $this->value($field);
        if ($value === '') {
            if ($required) {
                $this->addError($field, "Поле «{$label}» обязательно для заполнения.");
            }
            return;
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, "Поле «{$label}» должно быть целым числом.");
            return;
        }
        if ((int) $value < $min || (int) $value > $max) {
            $this->addError($field, "Поле «{$label}»: число от {$min} до {$max}.");
        }
    }

    /**
     * Проверяет, что значение входит в список допустимых.
     *
     * @param string            $field   Имя поля.
     * @param string            $label   Название поля.
     * @param array<int|string> $allowed Допустимые значения.
     * @return void
     */
    public function inArray(string $field, string $label, array $allowed): void
    {
        if (!in_array($this->value($field), array_map('strval', $allowed), true)) {
            $this->addError($field, "Выберите корректное значение в поле «{$label}».");
        }
    }

    /**
     * Проверяет значение регулярным выражением. Пустое значение пропускается.
     *
     * @param string $field   Имя поля.
     * @param string $regex   Регулярное выражение.
     * @param string $message Текст ошибки.
     * @return void
     */
    public function pattern(string $field, string $regex, string $message): void
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match($regex, $value)) {
            $this->addError($field, $message);
        }
    }

    /**
     * Проверяет формат e-mail.
     *
     * @param string $field Имя поля.
     * @return void
     */
    public function email(string $field): void
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Введите корректный адрес электронной почты.');
        }
    }

    /**
     * Проверяет надёжность пароля: минимум 8 символов, есть буква и цифра.
     *
     * @param string $field Имя поля с паролем.
     * @return void
     */
    public function password(string $field): void
    {
        $value = $this->data[$field] ?? '';
        if (!is_string($value) || $value === '') {
            $this->addError($field, 'Введите пароль.');
        } elseif (mb_strlen($value) < 8 || mb_strlen($value) > 72
            || !preg_match('/\p{L}/u', $value) || !preg_match('/\d/', $value)) {
            $this->addError($field, 'Пароль: 8–72 символа, минимум одна буква и одна цифра.');
        }
    }

    /**
     * Проверяет дату в формате ГГГГ-ММ-ДД. Пустое значение пропускается.
     *
     * @param string $field     Имя поля.
     * @param string $label     Название поля.
     * @param bool   $notFuture Запретить даты в будущем.
     * @return void
     */
    public function date(string $field, string $label, bool $notFuture = true): void
    {
        $value = $this->value($field);
        if ($value === '') {
            return;
        }
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->addError($field, "Поле «{$label}»: введите корректную дату.");
        } elseif ($notFuture && $date > new \DateTimeImmutable('today')) {
            $this->addError($field, "Поле «{$label}»: дата не может быть в будущем.");
        }
    }

    /**
     * Проверяет, что два поля совпадают (например, пароль и подтверждение).
     *
     * @param string $field   Проверяемое поле.
     * @param string $other   Поле для сравнения.
     * @param string $message Текст ошибки.
     * @return void
     */
    public function matches(string $field, string $other, string $message): void
    {
        if (($this->data[$field] ?? '') !== ($this->data[$other] ?? '')) {
            $this->addError($field, $message);
        }
    }

    /**
     * Есть ли ошибки валидации.
     *
     * @return bool true, если найдена хотя бы одна ошибка.
     */
    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * Возвращает все ошибки.
     *
     * @return array<string, string> Ошибки вида «поле => сообщение».
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
