<?php
declare(strict_types=1);
namespace AirFly\Services;
use AirFly\Security\Security;
use PDO;
final class AuditLogger {
    public function __construct(private PDO $db) {}
    public function log(int $adminId,string $action,string $entity,?int $entityId,array $metadata=[]): void {
        $stmt=$this->db->prepare('INSERT INTO admin_audit_logs (admin_id,action_type,entity_type,entity_id,metadata_json,ip_address,user_agent,created_at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP())');
        $stmt->execute([$adminId,$action,$entity,$entityId,json_encode($metadata,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),Security::ip(),Security::userAgent()]);
    }
}
