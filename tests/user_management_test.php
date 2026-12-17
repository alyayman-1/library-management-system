<?php
require_once __DIR__ . '/../includes/init.php';

$cases = [
    ['admin can manage member', ['id'=>1,'role'=>'admin'], ['id'=>3,'role'=>'member'], true],
    ['admin cannot manage another admin', ['id'=>1,'role'=>'admin'], ['id'=>8,'role'=>'admin'], false],
    ['director can manage admin', ['id'=>6,'role'=>'lib_director'], ['id'=>1,'role'=>'admin'], true],
    ['director can manage member', ['id'=>6,'role'=>'lib_director'], ['id'=>3,'role'=>'member'], true],
    ['member cannot manage users', ['id'=>3,'role'=>'member'], ['id'=>4,'role'=>'member'], false],
    ['admin cannot manage director', ['id'=>1,'role'=>'admin'], ['id'=>6,'role'=>'lib_director'], false],
    ['director cannot manage director', ['id'=>6,'role'=>'lib_director'], ['id'=>7,'role'=>'lib_director'], false],
    ['director cannot manage self', ['id'=>6,'role'=>'lib_director'], ['id'=>6,'role'=>'lib_director'], false],
];

$failures = 0;
foreach ($cases as [$label, $actor, $target, $expected]) {
    $actual = can_manage_user($actor, $target);
    if ($actual !== $expected) { fwrite(STDERR, "FAIL: {$label}\n"); $failures++; }
    else echo "PASS: {$label}\n";
}
if (public_registration_role() !== 'member') { fwrite(STDERR, "FAIL: public registration must assign member role\n"); $failures++; }
else { echo "PASS: public registration cannot assign admin role\n"; }
if ($failures) exit(1);
echo count($cases) . " user management checks passed.\n";
