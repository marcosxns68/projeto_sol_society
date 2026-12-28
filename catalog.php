<?php
declare(strict_types=1);
ini_set('display_errors','0');
require __DIR__.'/lib/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);echo '{"error":"Método inválido."}';exit;}
try{echo json_encode(public_catalog(load_catalog(database())),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);}catch(Throwable $e){http_response_code(503);error_log('Society catalogue unavailable: '.get_class($e));echo '{"error":"Catálogo temporariamente indisponível."}';}
