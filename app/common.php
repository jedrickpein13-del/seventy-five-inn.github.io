<?php
require_once __DIR__ . '/../config/database.php';
class InputError extends RuntimeException {}

function ensure($valid, string $message = 'Please check your entries.'): void
{
    if (!$valid) {
        throw new InputError($message);
    }
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n): string
{
    $amount = (float) $n;
    return '₱' . number_format($amount, fmod($amount, 1) == 0 ? 0 : 2);
}

function nice($date, $format = 'M j, Y'): string
{
    return date($format, strtotime($date));
}

function today(): string
{
    return date('Y-m-d');
}

function quantity(int $n, string $unit): string
{
    return "$n $unit" . ($n === 1 ? '' : 's');
}

function shiftDate($date, $change): string
{
    return date('Y-m-d', strtotime($change, strtotime($date)));
}

function dateInput($date): string
{
    ensure(
        is_string($date) &&
            preg_match('/^20\d\d-\d\d-\d\d$/D', $date) &&
            nice($date, 'Y-m-d') === $date,
        'Choose a valid date.',
    );
    return $date;
}

function numberInput($value, $min = 1, $max = 2147483647): int
{
    ensure(
        filter_var($value, FILTER_VALIDATE_INT) !== false && $value >= $min && $value <= $max,
        "Enter a whole number between $min and $max.",
    );
    return (int) $value;
}

function field($value, $max = 100, $required = true): string
{
    ensure(is_string($value) && mb_check_encoding($value, 'UTF-8'));
    $s = trim($value);
    ensure(
        (!$required || $s !== '') && mb_strlen($s) <= $max,
        "Complete all required fields and keep entries within $max characters.",
    );
    return $s;
}

function url($page, $params = []): string
{
    return '?' . http_build_query(['p' => $page] + $params);
}

function go($page, $params = []): never
{
    header('Location: ' . url($page, $params), true, 303);
    exit();
}

function flash($message, $error = false): void
{
    $_SESSION['flash'] = [$message, $error];
}

function csrf(): string
{
    return hiddenFields(['csrf' => $_SESSION['csrf']]);
}

function icon($name): string
{
    // Use the final SVG sizing rules even before the deferred icon script runs.
    return '<svg data-lucide="' . e($name) . '" aria-hidden="true"></svg>';
}

function versionedAsset(string $file): string
{
    $path = 'assets/' . $file;
    return $path . '?v=' . filemtime(__DIR__ . '/../public/' . $path);
}

function opts($values, $selected): string
{
    $out = '';
    foreach ($values as $v => $label) {
        $attr = (string) $selected === (string) $v ? ' selected' : '';
        $out .= '<option value="' . e($v) . '"' . $attr . '>' . e($label) . '</option>';
    }
    return $out;
}

function badge($value): string
{
    return '<span class="badge ' . e($value) . '">' . e(ucfirst($value)) . '</span>';
}

function hotel(): array
{
    return one('SELECT * FROM hotel_settings WHERE id=1');
}

function brand(string $name): string
{
    return '<a class="brand" href="?p=home"><img src="assets/seventy-five-mark.svg" alt=""><span>' .
        e($name) .
        '</span></a>';
}

function hiddenFields($params): string
{
    $html = '';
    foreach ($params as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $html;
}

function emptyState($message): string
{
    return '<div class="empty">' . icon('calendar-days') . e($message) . '</div>';
}
