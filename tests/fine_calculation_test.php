<?php
require_once __DIR__ . '/../includes/init.php';

$cases = [
    ['due date on return date', '2026-12-17', '2026-12-17', 3.0, 0.0],
    ['two days late', '2026-12-15', '2026-12-17', 3.0, 6.0],
    ['early return', '2026-12-20', '2026-12-17', 3.0, 0.0],
    ['custom daily rate', '2026-12-15', '2026-12-17', 2.5, 5.0],
    ['negative rate is clamped', '2026-12-15', '2026-12-17', -4.0, 0.0],
    ['invalid due date', 'not-a-date', '2026-12-17', 3.0, 0.0],
];

$failures = 0;
foreach ($cases as [$label, $due, $returned, $rate, $expected]) {
    $actual = calculate_fine_amount($due, $returned, $rate);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$label}; expected {$expected}, got {$actual}\n");
        $failures++;
    } else {
        echo "PASS: {$label}\n";
    }
}
if ($failures) exit(1);
echo count($cases) . " fine calculation checks passed.\n";
