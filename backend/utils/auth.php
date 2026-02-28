<?php
require_once __DIR__ . '/../config/database.php';

// ============================================================
// SIMPLE JWT IMPLEMENTATION (No external library needed)
// ============================================================

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
}

function generateJWT($payload) {
    $header = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload['iat'] = time();
    $payload['exp'] = time() + JWT_EXPIRY;
    $payloadEncoded = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$payloadEncoded", JWT_SECRET, true));
    return "$header.$payloadEncoded.$signature";
}

function verifyJWT($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return false;
    
    [$header, $payload, $signature] = $parts;
    $expectedSig = base64url_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    
    if (!hash_equals($expectedSig, $signature)) return false;
    
    $data = json_decode(base64url_decode($payload), true);
    if ($data['exp'] < time()) return false;
    
    return $data;
}

function getAuthUser() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        sendError('No authorization token provided', 401);
    }
    
    $payload = verifyJWT($matches[1]);
    if (!$payload) {
        sendError('Invalid or expired token', 401);
    }
    
    return $payload;
}

function requireRole($roles) {
    $user = getAuthUser();
    if (!in_array($user['role'], (array)$roles)) {
        sendError('Access denied', 403);
    }
    return $user;
}

// ============================================================
// PASSWORD HELPERS
// ============================================================

function generateDefaultPassword($name, $dob) {
    // First 4 letters of name (lowercase, no spaces) + DDMM from DOB
    $namePart = strtolower(preg_replace('/\s+/', '', $name));
    $namePart = substr($namePart, 0, 4);
    
    $dobDate = new DateTime($dob);
    $dobPart = $dobDate->format('dm');
    
    return $namePart . $dobPart;
}
