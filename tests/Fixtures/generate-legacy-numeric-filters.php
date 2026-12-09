<?php

declare(strict_types=1);

use Componenta\Filter\BetweenFilter;
use Componenta\Filter\GreaterThanFilter;
use Componenta\Filter\MultipleOfFilter;
use Componenta\Filter\RangeFilter;

// Run against the original v3.0.0 autoloader in a separate process.
// No current implementation is involved in creating these object payloads.
require $argv[1];

ini_set('serialize_precision', '-1');
$decimalValues = ['lo' => '9.4', 'eq' => '9.5', 'hi' => '9.5001'];
$floatValues = ['lo' => '1.232', 'eq' => '1.234', 'hi' => '1.235', 'end' => '1.236'];
$filters = [
    'threshold' => new GreaterThanFilter('9.5', $decimalValues),
    'range' => new RangeFilter('9.4', '9.5', $decimalValues),
    'open' => new BetweenFilter('9.5', '9.50', false, $decimalValues),
    'threshold-float' => new GreaterThanFilter(1.234, $floatValues),
    'range-float' => new RangeFilter(1.234, 1.235, $floatValues),
    'open-float' => new BetweenFilter(1.232, 1.236, false, $floatValues),
    'multiple-float' => new MultipleOfFilter(1.234, ['exact' => '2.468', 'fraction' => '2.46', 'zero' => '0']),
];
ini_set('serialize_precision', '3');
$fixtures = [];
foreach ($filters as $key => $filter) {
    $fixtures[$key] = str_replace("\0", '#', serialize($filter));
}

echo json_encode($fixtures, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
