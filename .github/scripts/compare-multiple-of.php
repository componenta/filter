<?php

declare(strict_types=1);

// Branch-only differential characterization. The old implementation is not
// a mathematical oracle. Investigate disagreements against the public contract.
use Componenta\Filter\MultipleOfFilter;
use Random\Engine\Mt19937;
use Random\Randomizer;

require $argv[1];

function adjacentFloat(float $value, int $direction): float
{
    if ($value == 0.0) {
        return $direction > 0 ? 5.0e-324 : -5.0e-324;
    }

    $bits = pack('E', $value);
    $delta = ($value > 0) === ($direction > 0) ? 1 : -1;
    for ($i = 7; $i >= 0; --$i) {
        $byte = ord($bits[$i]) + $delta;
        $bits[$i] = chr($byte & 255);
        if ($byte >= 0 && $byte <= 255) {
            break;
        }
    }

    return unpack('E', $bits)[1];
}

function label(mixed $value): string
{
    if (is_float($value)) {
        return 'float:' . bin2hex(pack('E', $value));
    }
    if (is_string($value)) {
        return 'string:' . (strlen($value) > 160 ? strlen($value) . ':' . hash('sha256', $value) : bin2hex($value));
    }
    if (is_array($value) || is_object($value)) {
        return get_debug_type($value);
    }

    return get_debug_type($value) . ':' . var_export($value, true);
}

function observe(MultipleOfFilter $filter, mixed $value, string $case): void
{
    $outcome = $filter->accept($value);
    echo $case, "\t", label($filter->getDivisor()), "\t", label($value), "\t", $outcome ? 'true' : 'false', PHP_EOL;
}

$divisors = [
    1, -3, PHP_INT_MIN, PHP_INT_MAX, 0.1, -0.2, 1.0, 3.0, 7.0,
    5.0e-324, PHP_FLOAT_MIN, PHP_FLOAT_MAX, 1.7833960000000006e238,
    '0.125', '9007199254740993', '1e10000', '3e-10000', '1e-10000',
    '0.10000000000000000000000001', '1' . str_repeat('0', 6000) . 'e-6000',
    '1.2e100000000000000000000',
];
$values = [
    PHP_INT_MIN, PHP_INT_MAX, -3, -1, 0, 1, 3, 0.0, -0.0, 0.3,
    0.3000000000000001, -0.3000000000000001, 1.0e-16,
    5.0e-324, PHP_FLOAT_MIN, PHP_FLOAT_MAX, 1.0e308, 1.0e-308,
    9007199254740992.0, 13510798882111490.0, 31525197391593476.0,
    63050394783186944.0, 126100789566373888.0, 8.995725689874364e246,
    '0.30000000000000004', '0.3', ' -0.125 ', '1e100000000000000000000',
    '1e-100000000000000000000', '3' . str_repeat('0', 6000),
    '9007199254740993', "1\0", '1e', 'NaN', '', null, true, [], new stdClass(), INF, -INF, NAN,
];

foreach ($divisors as $index => $divisor) {
    $filter = new MultipleOfFilter($divisor);
    foreach ($values as $position => $value) {
        observe($filter, $value, "fixed/$index/$position");
    }
}

$random = new Randomizer(new Mt19937(20261209));
$quotients = [1.0, 3.0, 1048576.0, 1099511627776.0, 4503599627370496.0, 9007199254740992.0];

for ($i = 0; $i < 1500; ++$i) {
    $divisor = unpack('E', $random->getBytes(8))[1];
    if (!is_finite($divisor) || $divisor == 0.0) {
        continue;
    }

    $filter = new MultipleOfFilter($divisor);
    $value = unpack('E', $random->getBytes(8))[1];
    observe($filter, $value, "random/$i");

    $quotient = $i % 2 === 0
        ? (float) $random->getInt(1, 1000000)
        : $quotients[$i % count($quotients)];
    $product = $divisor * $quotient;
    if (!is_finite($product)) {
        continue;
    }

    observe($filter, $product, "product/$i");
    observe($filter, adjacentFloat($product, -1), "previous/$i");
    observe($filter, adjacentFloat($product, 1), "next/$i");
    observe($filter, -$product, "opposite/$i");
}
