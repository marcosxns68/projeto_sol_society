<?php
declare(strict_types=1);
require __DIR__.'/../lib/identity.php';
function ok(bool $c):void {if(!$c)throw new RuntimeException('Identity check failed');}
$id=['id'=>'3','email'=>'ADMIN@sutoorii.com','name'=>'Admin','society_admin'=>true,'token'=>str_repeat('a',64),'expires_at'=>time()+3600];
ok(valid_exchange($id,[]));
ok(valid_exchange(array_replace($id,['email'=>'new-member@sutoorii.com']),[]));
ok(!valid_exchange(array_replace($id,['society_admin'=>false]),['admin@sutoorii.com']));
ok(!valid_exchange(array_replace($id,['society_admin'=>'true']),['admin@sutoorii.com']));
ok(!valid_exchange(array_replace($id,['email'=>'outside@example.test']),[]));
ok(!valid_exchange(array_replace($id,['token'=>'invalid']),[]));
ok(!valid_exchange(array_replace($id,['expires_at'=>time()-1]),[]));
ok(!valid_exchange(array_replace($id,['expires_at'=>time()+72000]),[]));
ok(!valid_hex(['x']));ok(!valid_hex(str_repeat('A',64)));
echo "Identity tests passed\n";
