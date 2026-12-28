<?php
declare(strict_types=1);
require __DIR__.'/../lib/identity.php';
function ok(bool $c):void {if(!$c)throw new RuntimeException('Identity check failed');}
$id=['id'=>'3','email'=>'ADMIN@sutoorii.com','name'=>'Admin','token'=>str_repeat('a',64),'expires_at'=>time()+3600];
ok(valid_exchange($id,['admin@sutoorii.com']));
ok(!valid_exchange($id,['other@sutoorii.com']));
ok(!valid_exchange(array_replace($id,['token'=>'invalid']),['admin@sutoorii.com']));
ok(!valid_exchange(array_replace($id,['expires_at'=>time()-1]),['admin@sutoorii.com']));
ok(!valid_exchange(array_replace($id,['expires_at'=>time()+72000]),['admin@sutoorii.com']));
ok(!valid_hex(['x']));ok(!valid_hex(str_repeat('A',64)));
echo "Identity tests passed\n";
