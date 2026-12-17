<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../includes/Catalog.php';
$count = 0;
function check(bool $ok, string $name): void {
    global $count;
    if (!$ok) throw new RuntimeException("FAIL $name");
    echo ++$count." PASS $name\n";
}
$book = ['title'=>' Clean Code ', 'author'=>'Robert Martin', 'category'=>'Programming',
    'isbn'=>'9780132350884','total_copies'=>'2','available_copies'=>'1'];
check(Catalog::validate($book)['title'] === 'Clean Code', 'trim title');
foreach (['0306406152','080442957x'] as $isbn) {
    check(Catalog::validate(['isbn'=>$isbn]+$book)['isbn'] === strtoupper($isbn), "ISBN $isbn");
}
foreach (['title'=>[' ',[],str_repeat('a',201)],'author'=>['',str_repeat('x',151)],
          'category'=>['',str_repeat('x',101)], 'isbn'=>['123','9780132350885','0306406153','0000000000000'],
          'total_copies'=>[0,'1.2','4294967296'], 'available_copies'=>[-1,3,'2x']] as $key=>$values) {
    foreach ($values as $value) {
        try {
            Catalog::validate([$key=>$value]+$book);
            check(false, "reject $key");
        } catch (DomainException $e) {
            check(true, "reject $key ".json_encode($value));
        }
    }
}
$rows = [$book,['title'=>'Data','author'=>'Ali','isbn'=>'0306406152','category'=>'Math','available_copies'=>0]];
foreach ([['','all',false,[0,1]],['','all',true,[0]],[' code ','title',false,[0]],
          ['Ali','author',false,[1]],['Ali','title',false,[]],['0306','isbn',false,[1]],
          ['math','category',false,[1]],['math','all',true,[]],['%','all',false,[]],
          ['MARTIN','all',false,[0]]] as [$q,$field,$only,$expected]) {
    check(array_keys(Catalog::search($rows,$q,$field,$only)) === $expected, "search $field $q available=".(int)$only);
}
