<?php
require_once __DIR__.'/_bootstrap.php';require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../src/Services/Cache.php';api_require_method('GET');
$origin=trim((string)($_GET['origin']??''));$destination=trim((string)($_GET['destination']??''));$date=trim((string)($_GET['date']??''));$passengers=max(1,min(6,(int)($_GET['passengers']??1)));
if(strlen($origin)>100||strlen($destination)>100)json_out(['error'=>'Ville trop longue.'],422);
if($date!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))))json_out(['error'=>'Date invalide.'],422);
$key='flight-search:'.json_encode([mb_strtolower($origin),mb_strtolower($destination),$date,$passengers]);
$cache=new \AirFly\Services\Cache(__DIR__.'/../storage/cache');
try{$result=$cache->remember($key,30,function()use($pdo,$origin,$destination,$date,$passengers){
 $sql="SELECT f.id,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,f.base_price,COUNT(s.id) AS available_seats FROM flights f LEFT JOIN seats s ON s.flight_id=f.id AND s.status='available' WHERE f.status='active' AND f.departure_at>UTC_TIMESTAMP()";$params=[];
 if($origin!==''){$sql.=' AND f.origin LIKE ?';$params[]='%'.$origin.'%';}if($destination!==''){$sql.=' AND f.destination LIKE ?';$params[]='%'.$destination.'%';}if($date!==''){$sql.=' AND f.departure_at>=? AND f.departure_at<?';$tz=new DateTimeZone((string)(getenv('APP_TIMEZONE')?:'Africa/Casablanca'));$start=(new DateTimeImmutable($date.' 00:00:00',$tz))->setTimezone(new DateTimeZone('UTC'));$end=$start->modify('+1 day');$params[]=$start->format('Y-m-d H:i:s');$params[]=$end->format('Y-m-d H:i:s');}
 $sql.=' GROUP BY f.id,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,f.base_price HAVING COUNT(s.id)>=? ORDER BY f.departure_at LIMIT 100';$params[]=$passengers;$q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll();
 });foreach($result as &$f){$f['id']=(int)$f['id'];$f['available_seats']=(int)$f['available_seats'];$f['base_price']=(float)$f['base_price'];}unset($f);json_out(['count'=>count($result),'flights'=>$result,'cached_for_seconds'=>30]);}
catch(Throwable $e){error_log('Flight search failed: '.$e->getMessage());json_out(['error'=>'Impossible de rechercher les vols.'],500);}
