<?php
declare(strict_types=1);
require_once __DIR__.'/catalog.php';
function settings():array {
 $file=dirname(__DIR__).'/_society_private/config.php';
 if(!is_file($file))throw new RuntimeException('Configuração não instalada.');
 $c=require $file;if(!is_array($c))throw new RuntimeException('Configuração inválida.');return $c;
}
function database():PDO {
 static $pdo;if($pdo)return $pdo;$c=settings();
 foreach(['host','database','username','password','port'] as $k)if(!isset($c[$k])||!is_string($c[$k])||$c[$k]==='')throw new RuntimeException('Banco não configurado.');
 if(!preg_match('/^[A-Za-z0-9_.-]+$/',$c['host'])||!preg_match('/^[A-Za-z0-9_]+$/',$c['database'])||!ctype_digit($c['port']))throw new RuntimeException('Configuração inválida.');
 $pdo=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
 return $pdo;
}
function init_catalog(PDO $db):void{
 $db->exec('CREATE TABLE IF NOT EXISTS society_catalog (id TINYINT UNSIGNED NOT NULL PRIMARY KEY, revision BIGINT UNSIGNED NOT NULL, payload JSON NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 $db->exec('CREATE TABLE IF NOT EXISTS society_catalog_audit (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, actor VARCHAR(150) NOT NULL, operation VARCHAR(40) NOT NULL, revision BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 $stmt=$db->prepare('INSERT IGNORE INTO society_catalog (id,revision,payload) VALUES (1,1,?)');$stmt->execute([json_encode(seed_catalog(),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function load_catalog(PDO $db):array{
 // Initialize idempotently only if the catalogue table has not yet been provisioned.
 try{$row=$db->query('SELECT payload FROM society_catalog WHERE id=1')->fetch(PDO::FETCH_ASSOC);}catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;init_catalog($db);$row=$db->query('SELECT payload FROM society_catalog WHERE id=1')->fetch(PDO::FETCH_ASSOC);}
 if(!$row){init_catalog($db);$row=$db->query('SELECT payload FROM society_catalog WHERE id=1')->fetch(PDO::FETCH_ASSOC);}
 if(!$row)throw new RuntimeException('Catálogo indisponível.');
 return json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
}
function save_catalog(PDO $db,array $input,int $expected,string $actor):array {
 init_catalog($db);$db->beginTransaction();try{$row=$db->query('SELECT revision,payload FROM society_catalog WHERE id=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);if((int)$row['revision']!==$expected)throw new InvalidArgumentException('O catálogo foi atualizado em outra sessão. Recarregue a página.');
 $next=mutate_catalog(json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR),$input);
 $s=$db->prepare('UPDATE society_catalog SET revision=?,payload=? WHERE id=1');$s->execute([$next['version'],json_encode($next,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
 $s=$db->prepare('INSERT INTO society_catalog_audit(actor,operation,revision) VALUES(?,?,?)');$s->execute([$actor,$input['op'],$next['version']]);$db->commit();return $next;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
