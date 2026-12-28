<?php
declare(strict_types=1);
const TICKETS_IDENTITY='https://tickets.sutoorii.com/api/v1/society/identity/';
function identity_request(string $action,array $data):?array {
 if(!in_array($action,['exchange','check','revoke'],true))throw new LogicException('Ação inválida.');
 $h=curl_init(TICKETS_IDENTITY.$action);curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);$body=curl_exec($h);$code=curl_getinfo($h,CURLINFO_RESPONSE_CODE);curl_close($h);
 if(!is_string($body)||$code!==200)return null;
 $response=json_decode($body,true);return is_array($response)?$response:null;
}
function admin_allowed(?array $id,array $admins):bool{
 if(!$id||!isset($id['id'],$id['email'],$id['name'])||!is_scalar($id['id'])||!is_string($id['email'])||!is_string($id['name']))return false;
 return in_array(strtolower($id['email']),array_map('strtolower',$admins),true);
}
function valid_hex(mixed $v):bool{return is_string($v)&&preg_match('/\A[a-f0-9]{64}\z/D',$v)===1;}
function valid_exchange(?array $r,array $admins):bool{return admin_allowed($r,$admins)&&valid_hex($r['token']??null)&&isset($r['expires_at'])&&is_int($r['expires_at'])&&$r['expires_at']>time()&&$r['expires_at']<=time()+8*3600+60;}
