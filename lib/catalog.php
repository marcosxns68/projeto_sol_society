<?php
declare(strict_types=1);
function e(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function seed_catalog():array {
 $rows=[
 ['diagnostico','oneoff','Diagnóstico de Instagram',9900,false,'Análise do perfil e recomendações práticas de melhoria.',[]],
 ['instagram','oneoff','Instagram Profissional',19900,false,'Criação ou otimização do perfil comercial e informações essenciais.',[]],
 ['edicao','oneoff','Edição de Reels',8900,true,'Edição do vídeo enviado pelo cliente, com cortes e legendas.',[]],
 ['captacao','oneoff','Captação Express',24900,true,'Até uma hora de gravação no estabelecimento. Sem edição.',[]],
 ['reels','oneoff','Reels Completo',34900,true,'Captação e edição de um vídeo curto pronto para publicar.',[]],
 ['identidade','oneoff','Identidade para Instagram',29900,true,'Paleta, tipografia e modelos básicos de publicações.',[]],
 ['essencial','monthly','Essencial',119000,false,'Para começar com consistência.',['6 vídeos por mês','2 carrosséis','Produção, captação e edição','Publicação e gestão do Instagram','Sem gestão de tráfego pago']],
 ['pro','monthly','Pro',199000,false,'Equilíbrio entre volume e investimento.',['12 vídeos por mês','4 carrosséis','Produção, captação e edição','Publicação e gestão do Instagram','Tráfego pago mediante negociação']],
 ['premium','monthly','Premium',449000,false,'Para marcas com alta demanda de conteúdo.',['24 vídeos por mês','2 eventos/mês, até 3h cada','Vídeos dos eventos incluídos nos 24','Produção, edição, publicação e gestão','Tráfego pago mediante negociação']]
 ];
 $offers=[];foreach($rows as $i=>$r){$offers[]=['id'=>$r[0],'kind'=>$r[1],'name'=>$r[2],'price_cents'=>$r[3],'from'=>$r[4],'description'=>$r[5],'features'=>$r[6],'visible'=>true,'featured'=>$r[0]==='pro','order'=>$i];}
 return ['version'=>1,'offers'=>$offers,'profiles'=>[]];
}
function normalize_handle(string $s):string{
 $s=strtolower(trim($s));if(str_starts_with($s,'@'))$s=substr($s,1);
 if(!preg_match('/\A[a-z0-9_](?:[a-z0-9_.]{0,28}[a-z0-9_])?\z/D',$s)||str_contains($s,'..'))throw new InvalidArgumentException('Informe somente o @ de um perfil do Instagram.');
 return $s;
}
function amount_to_cents(string $s):int {
 $s=trim($s);
 if(!preg_match('/\A(?:\d{1,7}|\d{1,3}(?:\.\d{3}){1,2})(?:,\d{1,2})?\z/D',$s))throw new InvalidArgumentException('Informe um valor em reais, como 1.190,00.');
 $a=explode(',',str_replace('.','',$s));$c=(int)$a[0]*100+(int)str_pad($a[1]??'',2,'0');if($c<0||$c>999999999)throw new InvalidArgumentException('Valor inválido.');return $c;
}
function text_field(array $p,string $key,int $max,bool $required=true):string{
 $v=$p[$key]??'';if(!is_string($v))throw new InvalidArgumentException('Campo inválido.');$v=trim($v);
 if(($required&&$v==='')||strlen($v)>$max)throw new InvalidArgumentException('Confira os campos e os limites de caracteres.');return $v;
}
function bool_field(array $p,string $key,bool $default=false):bool{return isset($p[$key])?in_array($p[$key],[true,1,'1','on'],true):$default;}
function order_field(array $p,int $default):int{$v=$p['order']??$default;if(!is_scalar($v)||!preg_match('/\A\d{1,4}\z/',(string)$v))throw new InvalidArgumentException('Ordem inválida.');return (int)$v;}
function new_id():string{return bin2hex(random_bytes(12));}
function mutate_catalog(array $d,array $p):array{
 $op=text_field($p,'op',30);$id=text_field($p,'id',40,false);
 if($op==='profile_save'){
  $h=normalize_handle(text_field($p,'handle',32));$existing=null;foreach($d['profiles'] as $i=>$row){if($row['id']===$id)$existing=$i;elseif($row['handle']===$h)throw new InvalidArgumentException('Este perfil já está cadastrado.');}
  if($id!==''&&$existing===null)throw new InvalidArgumentException('Perfil não encontrado.');
  if($existing===null&&count($d['profiles'])>=250)throw new InvalidArgumentException('Limite de perfis atingido.');
  $row=['id'=>$id?:new_id(),'handle'=>$h,'visible'=>bool_field($p,'visible',true),'order'=>order_field($p,$existing===null?count($d['profiles']):$d['profiles'][$existing]['order'])];
  if($existing===null)$d['profiles'][]=$row;else $d['profiles'][$existing]=$row;
 }elseif($op==='offer_save'){
  $index=null;foreach($d['offers'] as $i=>$row){if($row['id']===$id)$index=$i;}
  if($id!==''&&$index===null)throw new InvalidArgumentException('Oferta não encontrada.');
  if($index===null&&count($d['offers'])>=100)throw new InvalidArgumentException('Limite de ofertas atingido.');
  $kind=text_field($p,'kind',7);if(!in_array($kind,['monthly','oneoff'],true))throw new InvalidArgumentException('Tipo inválido.');
  $features=preg_split('/\R/',text_field($p,'features',2500,false));$features=array_values(array_filter(array_map('trim',$features),fn($x)=>$x!==''));
  if(count($features)>15)throw new InvalidArgumentException('Use até 15 itens por oferta.');
  $row=['id'=>$id?:new_id(),'kind'=>$kind,'name'=>text_field($p,'name',100),'price_cents'=>amount_to_cents(text_field($p,'price',20)),'from'=>bool_field($p,'from'),'description'=>text_field($p,'description',450),'features'=>$features,'visible'=>bool_field($p,'visible',true),'featured'=>bool_field($p,'featured'),'order'=>order_field($p,$index===null?count($d['offers']):$d['offers'][$index]['order'])];
  if($row['featured'])foreach($d['offers'] as &$other){if($other['kind']===$kind)$other['featured']=false;}unset($other);
  if($index===null)$d['offers'][]=$row;else $d['offers'][$index]=$row;
 }elseif(in_array($op,['offer_hide','profile_hide'],true)){
  $key=$op==='offer_hide'?'offers':'profiles';$found=false;foreach($d[$key] as &$r){if($r['id']===$id){$r['visible']=false;$found=true;}}unset($r);if(!$found)throw new InvalidArgumentException('Registro não encontrado.');
 }else throw new InvalidArgumentException('Ação inválida.');
 $d['version']++;return $d;
}
function order_rows(array $rows):array{usort($rows,fn($a,$b)=>($a['order']<=>$b['order'])?:strcmp($a['id'],$b['id']));return $rows;}
function public_catalog(array $d):array{return ['offers'=>order_rows(array_values(array_filter($d['offers'],fn($r)=>$r['visible']))),'profiles'=>array_map(fn($r)=>['handle'=>$r['handle']],order_rows(array_values(array_filter($d['profiles'],fn($r)=>$r['visible']))))];}
