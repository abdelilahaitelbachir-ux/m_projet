<?php
declare(strict_types=1);
namespace AirFly\Helpers;
final class Validator {
    public static function email(mixed $v): bool { return is_string($v) && strlen($v)<=190 && filter_var($v,FILTER_VALIDATE_EMAIL)!==false; }
    public static function id(mixed $v): bool { return filter_var($v,FILTER_VALIDATE_INT)!==false && (int)$v>0; }
    public static function seatIds(mixed $v, int $min=1, int $max=6): array {
        if (!is_array($v) || count($v)<$min || count($v)>$max) throw new \InvalidArgumentException('Nombre de sièges invalide.');
        $ids=array_values(array_unique(array_map('intval',$v)));
        if (count($ids)!==count($v) || min($ids)<1) throw new \InvalidArgumentException('Identifiants de sièges invalides.');
        return $ids;
    }
    public static function flightErrors(array $in): array {
        $e=[]; $o=trim((string)($in['origin']??'')); $d=trim((string)($in['destination']??''));
        if($o===''||mb_strlen($o)>100)$e['origin']='Ville de départ invalide.';
        if($d===''||mb_strlen($d)>100||$d===$o)$e['destination']='Destination invalide.';
        $dep=strtotime((string)($in['departure_at']??'')); $arr=strtotime((string)($in['arrival_at']??''));
        if(!$dep||$dep<=time())$e['departure_at']='Le départ doit être dans le futur.';
        if(!$arr||!$dep||$arr<=$dep)$e['arrival_at']='L’arrivée doit être après le départ.';
        if(!isset($in['base_price'])||!is_numeric($in['base_price'])||(float)$in['base_price']<=0||(float)$in['base_price']>99999999.99)$e['base_price']='Prix invalide.';
        return $e;
    }
    public static function bookingCanTransition(string $from,string $to): bool {
        $map=['pending_payment'=>['confirmed','cancelled','expired','payment_failed'],'confirmed'=>['cancelled'],'cancelled'=>[],'expired'=>[],'payment_failed'=>[]];
        return in_array($to,$map[$from]??[],true);
    }
    public static function page(mixed $v): int { return max(1,min(100000,(int)$v)); }
    public static function pageSize(mixed $v): int { return max(5,min(50,(int)$v)); }
}
