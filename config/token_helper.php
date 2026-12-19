<?php

/**
 * Create and persist a single-use SHA-256 hashed security token for a user.
 * Returns the raw token (for outbound delivery when SMTP is configured); only the hash is stored.
 */
function createUserSecurityToken(PDO $conn, int $userId, string $tokenType, int $ttlMinutes): string
{
    $allowedTypes = ["password_reset", "email_verification"];
    if ($userId <= 0 || !in_array($tokenType, $allowedTypes, true) || $ttlMinutes <= 0) {
        throw new InvalidArgumentException("Invalid token parameters.");
    }

    // Invalidate any prior unused tokens of the same type for this user.
    $invalidateStmt = $conn->prepare("
        UPDATE user_tokens
        SET used_at = NOW()
        WHERE user_id = ? AND token_type = ? AND used_at IS NULL
    ");
    $invalidateStmt->execute([$userId, $tokenType]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash("sha256", $rawToken);

    $insertStmt = $conn->prepare("
        INSERT INTO user_tokens (user_id, token_type, token_hash, expires_at)
        VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))
    ");
    $insertStmt->execute([$userId, $tokenType, $tokenHash, $ttlMinutes]);

    return $rawToken;
}

/**
 * Atomically validate and consume a single-use security token inside a transaction.
 *
 * @param callable(int): void $onValid
 * @return array{ok: bool, error: ?string}
 */
function consumeUserSecurityToken(PDO $conn, string $rawToken, string $tokenType, callable $onValid): array
{
    $trimmedToken = trim($rawToken);
    if (!preg_match('/^[a-f0-9]{64}$/', $trimmedToken)) {
        return ["ok" => false, "error" => "Invalid or malformed security token."];
    }

    $tokenHash = hash("sha256", $trimmedToken);

    try {
        $conn->beginTransaction();

        $selectStmt = $conn->prepare("
            SELECT id, user_id
            FROM user_tokens
            WHERE token_hash = ?
              AND token_type = ?
              AND used_at IS NULL
              AND expires_at > NOW()
            LIMIT 1
            FOR UPDATE
        ");
        $selectStmt->execute([$tokenHash, $tokenType]);
        $tokenRow = $selectStmt->fetch();

        if (!$tokenRow) {
            $conn->rollBack();
            return ["ok" => false, "error" => "This token is invalid, expired, or has already been used."];
        }

        $markUsedStmt = $conn->prepare("
            UPDATE user_tokens
            SET used_at = NOW()
            WHERE id = ? AND used_at IS NULL
        ");
        $markUsedStmt->execute([(int) $tokenRow["id"]]);

        if ($markUsedStmt->rowCount() !== 1) {
            $conn->rollBack();
            return ["ok" => false, "error" => "This token has already been used."];
        }

        $onValid((int) $tokenRow["user_id"]);

        $conn->commit();
        return ["ok" => true, "error" => null];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return ["ok" => false, "error" => "Unable to process your request right now. Please try again."];
    }
}
