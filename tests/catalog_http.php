<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/catalog_unit.php';
$root = dirname(__DIR__);
$name = 'catalog_test_'.bin2hex(random_bytes(6));
$db = new PDO('mysql:host=127.0.0.1;charset=utf8mb4',getenv('LIBRARY_USER') ?: 'root',getenv('LIBRARY_PASSWORD') ?: '');
$db->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
try {
    $db->exec("USE $name");
    $schema = file_get_contents($root.'/database/library_db.sql');
    $db->exec(substr($schema, strpos($schema,'CREATE TABLE users')));
    putenv("LIBRARY_DSN=mysql:host=127.0.0.1;dbname=$name;charset=utf8mb4");
    $port = random_int(20000,45000);
    $server = proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",'-t',$root],[], $pipes);
    $client = curl_init();
    curl_setopt_array($client,[CURLOPT_COOKIEFILE=>'',CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_TIMEOUT=>5,CURLOPT_NOPROXY=>'*']);
    function page(string $path, int $status, ?array $data=null, string $expected=''): string {
        global $client,$port;
        curl_setopt($client,CURLOPT_URL,"http://127.0.0.1:$port/$path");
        if ($data !== null) curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($data));
        else curl_setopt($client,CURLOPT_HTTPGET,true);
        $html = curl_exec($client);
        $actual = curl_getinfo($client,CURLINFO_RESPONSE_CODE);
        check($actual === $status && str_contains($html,$expected) && !str_contains($html,'Warning:'),
            "$path $actual $expected");
        return $html;
    }
    for ($i=0;$i<50;$i++) {
        if ($socket = @fsockopen('127.0.0.1',$port)) { fclose($socket); break; }
        usleep(50000);
    }
    check(proc_get_status($server)['running'],'local test server');
    page('books.php',302);
    $login = function ($role) {
        $loginForm = page('login.php', 200, null, 'Log in');
        preg_match('/name="csrf" value="([^"]+)"/', $loginForm, $loginMatch);
        return page('login.php', 302, ['csrf' => $loginMatch[1] ?? '', 'email' => $role . '@library.test', 'password' => '1234']);
    };
    $login('admin');
    page('login.php', 302);
    page('register.php', 302);
    $form = page('book_form.php',200,null,'Category');
    preg_match('/name="csrf" value="([^"]+)"/',$form,$match);
    $token = ['csrf'=>$match[1]];
    $new = ['isbn'=>'0306406152','title'=>'Test & Learn']+$book;
    page('book_form.php',403,$new);
    page('book_form.php',200,['isbn'=>'123']+$new+$token,'Invalid ISBN');
    page('book_form.php',303,$new+$token);
    $id = (int)$db->query("SELECT id FROM books WHERE isbn='0306406152'")->fetchColumn();
    check($id>0,'persisted in isolated database');
    page('books.php?q=Learn',200,null,'Test &amp; Learn');
    page('book_form.php',200,$new+$token,'ISBN already exists');
    page('book_form.php?id=bad',404);
    page("book_form.php?id=$id",303,['title'=>'Updated title']+$new+$token);
    page("book_form.php?id=$id",200,null,'Updated title');
    $delete = ['action'=>'delete']+$token;
    page('books.php',200,['book_id'=>1]+$delete,'loan or reservation');
    page('logout.php',302);
    $login('member');
    page('book_form.php',403);
    page('books.php',403,['book_id'=>$id]+$delete);
    page('search.php?field=title&q=updated&available=on',200,null,'Updated title');
    page('logout.php',302);
    $login('librarian');
    page('search.php?field=isbn&q=0306406152',200,null,'Updated title');
    page('logout.php',302);
    $login('admin');
    page('login.php', 302);
    page('register.php', 302);
    preg_match('/name="csrf" value="([^"]+)"/',page('books.php',200),$match);
    page('books.php',303,['csrf'=>$match[1],'book_id'=>$id]+$delete);
    page("book_form.php?id=$id",404);
    check((int)$db->query('SELECT COUNT(*) FROM books')->fetchColumn()===6,'seed count restored');
} finally {
    if (isset($server) && is_resource($server)) { proc_terminate($server); proc_close($server); }
    $db->exec("DROP DATABASE $name");
}
