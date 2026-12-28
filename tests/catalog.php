<?php
declare(strict_types=1);
require __DIR__.'/../lib/catalog.php';
function expect(bool $v,string $m):void {if(!$v)throw new RuntimeException($m);}
function rejects(callable $f):void {try{$f();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('invalid input accepted');}
$d=seed_catalog(); expect(count($d['offers'])===9,'nine offers preserved');
expect(normalize_handle('@Example_One.2')==='example_one.2','instagram normalization');
foreach(['https://instagram.com/x','@abc/reel/123','a..b','.x','<script>',''] as $bad) rejects(fn()=>normalize_handle($bad));
$d=mutate_catalog($d,['op'=>'profile_save','handle'=>'@example_one']);
rejects(fn()=>mutate_catalog($d,['op'=>'profile_save','handle'=>'EXAMPLE_ONE']));
$d=mutate_catalog($d,['op'=>'profile_save','handle'=>'second','visible'=>'0']);
expect(count(public_catalog($d)['profiles'])===1,'hidden profile never public');
$d=mutate_catalog($d,['op'=>'offer_save','id'=>$d['offers'][0]['id'],'name'=>'New <b> title','kind'=>'monthly','price'=>'1.234,56','description'=>'A','features'=>'One','visible'=>'1']);
expect($d['offers'][0]['price_cents']===123456,'currency exact');
expect(e('<script>')==='&lt;script&gt;','escape');
rejects(fn()=>mutate_catalog($d,['op'=>'offer_save','name'=>'x','price'=>'-2.00','kind'=>'oneoff','description'=>'x']));
echo "Catalog tests passed\n";
