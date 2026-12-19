<?php
declare(strict_types=1);

/**
 * Native PHP JSON API untuk menyimpan pesan dari form "Hubungi Kami"
 * ke tabel MySQL `contact_messages`.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode((string) $raw, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$name = trim((string) ($payload['name'] ?? ''));
$contact = trim((string) ($payload['contact'] ?? ''));
$message = trim((string) ($payload['message'] ?? ''));

if (mb_strlen($name) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Nama minimal 2 karakter.']);
    exit;
}

$isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
$isPhone = (bool) preg_match('/^[0-9+\-\s]{8,20}$/', $contact);
if (!$isEmail && !$isPhone) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Nomor WhatsApp atau email tidak valid.']);
    exit;
}

if (mb_strlen($message) < 10) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Pesan minimal 10 karakter.']);
    exit;
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('
        INSERT INTO contact_messages (name, contact_info, message, is_read)
        VALUES (:name, :contact_info, :message, 0)
    ');
    $stmt->execute([
        ':name' => mb_substr($name, 0, 120),
        ':contact_info' => mb_substr($contact, 0, 150),
        ':message' => $message,
    ]);

    echo json_encode([
        'ok' => true,
        'id' => (int) $pdo->lastInsertId(),
        'message' => 'Pesan Anda berhasil dikirim dan diterima oleh tim kami.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Terjadi kesalahan saat menyimpan pesan.']);
}
