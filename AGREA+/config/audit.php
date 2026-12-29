<?php

function agrea_record_admin_activity(
    PDO $pdo,
    string $action,
    string $entityType,
    ?int $entityId,
    array $details = []
): void {
    if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
        throw new LogicException("Only a signed-in administrator can create an admin audit entry.");
    }

    $detailsJson = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($detailsJson === false) {
        throw new RuntimeException("Could not encode administrator audit details.");
    }

    $remoteIp = $_SERVER["REMOTE_ADDR"] ?? "";
    $ipAddress = filter_var($remoteIp, FILTER_VALIDATE_IP) ? $remoteIp : null;
    $actorName = substr((string)($_SESSION["name"] ?? "Administrator"), 0, 120);
    $stmt = $pdo->prepare("
        INSERT INTO admin_audit_logs
            (actor_user_id, actor_name, action, entity_type, entity_id, details_json, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$_SESSION["user_id"],
        $actorName,
        $action,
        $entityType,
        $entityId,
        $detailsJson,
        $ipAddress,
    ]);
}
