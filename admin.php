<?php
declare(strict_types=1);
require __DIR__.'/lib/storage.php';require __DIR__.'/lib/identity.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self' https://tickets.sutoorii.com; base-uri 'none'; frame-ancestors 'none'");
session_name('__Host-Society');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);ini_set('session.use_strict_mode','1');ini_set('display_errors','0');if(!session_start()){http_response_code(503);exit('Acesso temporariamente indisponível.');}
function redirect_to(string $u):never{header('Location: '.$u,true,303);exit;}
function fail_message(string $m):never{$_SESSION['message']=$m;redirect_to('/admin.php');}
function csrf():string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function csrf_ok():bool{return isset($_POST['csrf'],$_SESSION['csrf'])&&is_string($_POST['csrf'])&&hash_equals($_SESSION['csrf'],$_POST['csrf']);}
function login_admins():array{
 try{$values=settings()['admins']??[];return is_array($values)?array_filter($values,'is_string'):[];}catch(Throwable $e){return [];}
}
$admins=login_admins();$action=is_string($_GET['action']??null)?$_GET['action']:'';
if($action==='login'&&$_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_ok()){http_response_code(403);exit('Sessão inválida.');}
 if(!$admins)fail_message('O acesso administrativo está temporariamente indisponível.');
 $state=bin2hex(random_bytes(32));$verifier=bin2hex(random_bytes(32));
 $_SESSION['pending']=['state'=>$state,'verifier'=>$verifier,'expiry'=>time()+300];
 redirect_to('https://tickets.sutoorii.com/integracoes/society/autorizar?'.http_build_query(['state'=>$state,'challenge'=>hash('sha256',$verifier)]));
}
if($action==='callback'&&$_SERVER['REQUEST_METHOD']==='GET'){
 $pending=$_SESSION['pending']??null;unset($_SESSION['pending']);
 $state=$_GET['state']??null;$code=$_GET['code']??null;
 if(!$pending||$pending['expiry']<time()||!valid_hex($state)||!valid_hex($code)||!hash_equals($pending['state'],$state))fail_message('Não foi possível confirmar a sessão. Entre novamente.');
 try{$r=identity_request('exchange',['code'=>$code,'verifier'=>$pending['verifier']]);}catch(Throwable $e){$r=null;}
 if(!valid_exchange($r,$admins))fail_message('A conta não está autorizada a administrar o Society ou a validação está indisponível.');
 session_regenerate_id(true);$_SESSION=['token'=>$r['token'],'expires_at'=>$r['expires_at'],'identity_id'=>(string)$r['id'],'csrf'=>bin2hex(random_bytes(32))];redirect_to('/admin.php');
}
if($action==='logout'&&$_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_ok()){http_response_code(403);exit('Sessão inválida.');}
 if(valid_hex($_SESSION['token']??null))try{identity_request('revoke',['token'=>$_SESSION['token']]);}catch(Throwable $e){}
 $_SESSION=[];session_regenerate_id(true);redirect_to('/admin.php');
}
$identity=null;
if(valid_hex($_SESSION['token']??null)&&($_SESSION['expires_at']??0)>time()){
 try{$r=identity_request('check',['token'=>$_SESSION['token']]);if(admin_allowed($r,$admins)&&hash_equals((string)$_SESSION['identity_id'],(string)$r['id']))$identity=$r;}catch(Throwable $e){}
 if(!$identity){unset($_SESSION['token'],$_SESSION['expires_at'],$_SESSION['identity_id']);$_SESSION['message']='A sessão expirou ou não está mais autorizada. Entre novamente.';}
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!$identity||!csrf_ok()){http_response_code(403);exit('Acesso negado.');}
 try{
  $version=$_POST['version']??'';if(!is_string($version)||!ctype_digit($version))throw new InvalidArgumentException('Versão inválida.');
  save_catalog(database(),$_POST,(int)$version,(string)$identity['email']);$_SESSION['message']='Alteração salva.';
 }catch(InvalidArgumentException $e){$_SESSION['message']=$e->getMessage();}catch(Throwable $e){error_log('Society save failed: '.get_class($e));$_SESSION['message']='Não foi possível salvar agora.';}
 redirect_to('/admin.php');
}
$msg=$_SESSION['message']??'';unset($_SESSION['message']);
$d=null;if($identity)try{$d=load_catalog(database());}catch(Throwable $e){$msg='O banco do Society não está disponível no momento.';}
function field_check(string $name,bool $checked,string $label):void{echo '<label class="check"><input type="hidden" name="'.e($name).'" value="0"><input type="checkbox" name="'.e($name).'" value="1"'.($checked?' checked':'').'> '.e($label).'</label>';}
function hidden_fields(array $d,string $op,string $id=''):void{echo '<input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="version" value="'.(int)$d['version'].'"><input type="hidden" name="op" value="'.e($op).'"><input type="hidden" name="id" value="'.e($id).'">';}
function offer_form(array $d,array $r=[]):void {
 $r+=['id'=>'','name'=>'','kind'=>'monthly','price_cents'=>0,'from'=>false,'description'=>'','features'=>[],'visible'=>true,'featured'=>false,'order'=>count($d['offers'])];
 ?>
 <form class="edit-form" method="post"><?php hidden_fields($d,'offer_save',$r['id']); ?>
 <div class="form-grid"><label>Nome<input name="name" maxlength="100" required value="<?=e($r['name'])?>"></label><label>Tipo<select name="kind"><option value="monthly" <?=$r['kind']==='monthly'?'selected':''?>>Plano mensal</option><option value="oneoff" <?=$r['kind']==='oneoff'?'selected':''?>>Serviço avulso</option></select></label>
 <label>Valor em R$<input name="price" inputmode="decimal" required value="<?=e(number_format($r['price_cents']/100,2,',','.'))?>"></label><label>Ordem<input type="number" name="order" min="0" max="9999" value="<?=(int)$r['order']?>"></label></div>
 <label>Descrição<textarea name="description" required maxlength="450" rows="2"><?=e($r['description'])?></textarea></label><label>Itens inclusos (um por linha)<textarea name="features" maxlength="2500" rows="4"><?=e(implode("\n",$r['features']))?></textarea></label>
 <div class="checks"><?php field_check('visible',$r['visible'],'Exibir no site');field_check('featured',$r['featured'],'Destacar');field_check('from',$r['from'],'A partir de'); ?></div><button class="admin-button">Salvar oferta</button></form>
 <?php
}
function profile_form(array $d,array $r=[]):void {
 $r+=['id'=>'','handle'=>'','visible'=>true,'order'=>count($d['profiles'])];
 ?><form method="post" class="edit-form"><?php hidden_fields($d,'profile_save',$r['id']); ?><div class="form-grid"><label>Perfil do Instagram<input name="handle" required maxlength="31" value="<?=e($r['handle']===''?'':'@'.$r['handle'])?>" placeholder="@nomedocliente" autocomplete="off"></label><label>Ordem<input name="order" type="number" min="0" max="9999" value="<?=(int)$r['order']?>"></label></div><?php field_check('visible',$r['visible'],'Exibir no site'); ?><button class="admin-button">Salvar perfil</button></form><?php
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Área administrativa | Society</title><link rel="icon" href="/assets/brand.svg?v=2" type="image/svg+xml"><link rel="stylesheet" href="/assets/admin.css?v=2"></head><body>
<header class="admin-header"><a href="/" class="brand"><img src="/assets/brand.svg?v=2" alt="" width="34" height="34"> Society</a><a href="/">Ver site →</a><?php if($identity):?><form method="post" action="/admin.php?action=logout"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="text-button">Sair</button></form><?php endif;?></header>
<main class="admin-wrap"><?php if($msg):?><p class="message" role="status"><?=e($msg)?></p><?php endif;?>
<?php if(!$identity):?><section class="login"><p class="eyebrow">Área administrativa</p><h1>Entre no Society.</h1><p>Use seu acesso do Sutoorii Tickets. A senha é validada somente pelo Tickets.</p><form method="post" action="/admin.php?action=login"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="admin-button" <?=$admins?'':'disabled'?>>Entrar com Sutoorii Tickets →</button></form><p><a href="/">Voltar ao site</a></p></section>
<?php else:?><section><p class="eyebrow">Painel / <?=e($identity['name'])?></p><h1>Gerenciar Society</h1><p>Edite as informações publicadas no site. As alterações salvas entram no ar automaticamente.</p><nav class="admin-tabs"><a href="#ofertas">Planos e serviços</a><a href="#clientes">Clientes Instagram</a></nav></section>
<?php if($d):?><section id="ofertas"><h2>Planos e serviços</h2><details><summary>Adicionar nova oferta</summary><?php offer_form($d);?></details>
<?php foreach(order_rows($d['offers']) as $r):?><details><summary><?=e($r['name'])?> <span><?=e('R$ '.number_format($r['price_cents']/100,2,',','.'))?> · <?=$r['visible']?'Publicado':'Oculto'?></span></summary><?php offer_form($d,$r);?></details><?php endforeach;?></section>
<section id="clientes"><h2>Clientes Instagram</h2><p>Cadastre somente o @ de um perfil. O link será aberto diretamente no Instagram.</p><details open><summary>Adicionar cliente</summary><?php profile_form($d);?></details><?php foreach(order_rows($d['profiles']) as $r):?><details><summary>@<?=e($r['handle'])?> <span><?=$r['visible']?'Publicado':'Oculto'?></span></summary><?php profile_form($d,$r);?></details><?php endforeach;?></section><?php endif;?>
<?php endif;?></main><footer>Desenvolvido por Sutoorii Labs</footer></body></html>
