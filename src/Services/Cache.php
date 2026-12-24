<?php
declare(strict_types=1);
namespace AirFly\Services;
final class Cache {
    public function __construct(private string $directory) { if (!is_dir($directory)) mkdir($directory,0700,true); }
    public function remember(string $key,int $ttl,callable $callback): mixed {
        $file=$this->directory.'/'.hash('sha256',$key).'.cache';
        if (is_file($file) && filemtime($file)+$ttl>time()) { $v=@unserialize((string)file_get_contents($file),['allowed_classes'=>false]); if ($v!==false) return $v; }
        $value=$callback();
        if ($value!==null) { $tmp=$file.'.'.bin2hex(random_bytes(4)).'.tmp'; file_put_contents($tmp,serialize($value),LOCK_EX); @chmod($tmp,0600); rename($tmp,$file); }
        return $value;
    }
    public function forget(string $key): void { @unlink($this->directory.'/'.hash('sha256',$key).'.cache'); }
}
