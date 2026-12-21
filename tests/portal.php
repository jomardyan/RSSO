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
// The RRSO calculator has its own HTML shell. Check both document types.
$rrso = (string)file_get_contents(__DIR__ . '/../site/kalkulator-rrso.php');
foreach ([$html, $rrso] as $document) {
    if (substr_count($document, 'src="/ga4/analytics.js"') !== 1
        || str_contains($document, 'googletagmanager.com')
        || !str_contains($document, '/o-serwisie.php#prywatnosc')) {
        throw new RuntimeException('Each page must load one local consent script and link to privacy information');
    }
}
foreach (['analytics.js', 'consent.css', 'frame.js', 'frame.html', '.htaccess'] as $file) {
    if (!is_file(__DIR__ . '/../site/ga4/' . $file)) {
        throw new RuntimeException('Missing analytics asset ' . $file);
    }
}
echo "All three calculator forms and both consent entry points passed.\n";
