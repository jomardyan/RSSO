<?php
declare(strict_types=1);

// Render a scenario for each calculator and check the same step base the
// browser uses before it submits the form.
$_GET = [
    'kwota' => '12000', 'lata' => '1', 'oprocentowanie' => '0',
    'start' => '1000', 'wplata' => '200', 'okres' => '1', 'stopa' => '0',
];
ob_start();
require __DIR__ . '/../site/narzedzia.php';
$html = (string) ob_get_clean();

preg_match_all('/<input [^>]+type="number"[^>]*>/', $html, $inputs);
if (count($inputs[0]) !== 10) {
    throw new RuntimeException('Expected ten numeric controls across three forms');
}
foreach ($inputs[0] as $input) {
    preg_match_all('/(\w+)="([^"]*)"/', $input, $attrs);
    $fields = array_combine($attrs[1], $attrs[2]);
    $value = (float)$fields['value'];
    $min = (float)$fields['min'];
    $steps = ($value - $min) / (float)$fields['step'];
    if ($value < $min || $value > (float)$fields['max'] || abs(round($steps) - $steps) > 1e-8) {
        throw new RuntimeException('Browser would reject the value for ' . $fields['id']);
    }
}

foreach (['1 000,00', '30 000', '3 400'] as $amount) {
    if (!str_contains($html, "<strong>$amount zł</strong>")) {
        throw new RuntimeException("Unexpected calculator result, expected $amount");
    }
}
echo "All three calculator forms passed.\n";
