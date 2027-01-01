<?php
declare(strict_types=1);

require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_reply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    api_reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

$secret = trim((string) app_config('integration.api_secret', ''));
$domain = strtolower(trim((string) app_config('app.mail_domain', 'yaniel.mail')));
$systemEmail = 'noreply@' . $domain;
if (strlen($secret) < 32 || !filter_var($systemEmail, FILTER_VALIDATE_EMAIL)) {
    api_reply(503, ['ok' => false, 'error' => 'integration_not_configured']);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || $raw === '' || strlen($raw) > 120000) {
    api_reply(400, ['ok' => false, 'error' => 'invalid_request']);
}
$timestamp = trim((string) ($_SERVER['HTTP_X_YANIEL_TIMESTAMP'] ?? ''));
$signature = trim((string) ($_SERVER['HTTP_X_YANIEL_SIGNATURE'] ?? ''));
if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
    api_reply(401, ['ok' => false, 'error' => 'expired_request']);
}
$expected = hash_hmac('sha256', $timestamp . "\n" . $raw, $secret);
if ($signature === '' || !hash_equals($expected, $signature)) {
    api_reply(401, ['ok' => false, 'error' => 'invalid_signature']);
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    api_reply(400, ['ok' => false, 'error' => 'invalid_json']);
}
$action = (string) ($data['action'] ?? '');
$email = strtolower(trim((string) ($data['email'] ?? $data['to'] ?? '')));
$domainSuffix = '@' . $domain;
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, $domainSuffix) || $email === $systemEmail) {
    api_reply(422, ['ok' => false, 'error' => 'invalid_mailbox']);
}

if ($action === 'verify') {
    $stmt = db()->prepare("SELECT id FROM yaniel_mail_users WHERE email_address = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$email]);
    api_reply(200, ['ok' => true, 'exists' => (bool) $stmt->fetchColumn()]);
}

if ($action !== 'send') {
    api_reply(400, ['ok' => false, 'error' => 'unknown_action']);
}

$subject = trim((string) ($data['subject'] ?? ''));
$body = trim((string) ($data['body'] ?? ''));
$htmlBody = trim((string) ($data['html_body'] ?? ''));
if ($subject === '' || mb_strlen($subject) > 200 || $body === '' || mb_strlen($body) > 50000
    || ($htmlBody !== '' && mb_strlen($htmlBody) > 80000)) {
    api_reply(422, ['ok' => false, 'error' => 'invalid_message']);
}
$cleanHtml = $htmlBody !== '' ? sanitize_message_html($htmlBody) : null;
if ($htmlBody !== '' && trim((string)$cleanHtml) === '') {
    api_reply(422, ['ok' => false, 'error' => 'invalid_html_message']);
}

try {
    $senderQuery = db()->prepare("SELECT id FROM yaniel_mail_users WHERE email_address = ? AND status = 'active' LIMIT 1");
    $senderQuery->execute([$systemEmail]);
    $senderId = (int) $senderQuery->fetchColumn();
    if ($senderId <= 0) api_reply(503, ['ok' => false, 'error' => 'system_mailbox_missing']);

    $recipientQuery = db()->prepare("SELECT id FROM yaniel_mail_users WHERE email_address = ? AND status = 'active' LIMIT 1");
    $recipientQuery->execute([$email]);
    $recipientId = (int) $recipientQuery->fetchColumn();
    if ($recipientId <= 0) api_reply(404, ['ok' => false, 'error' => 'mailbox_not_found']);

    $insert = db()->prepare('INSERT INTO yaniel_mail_messages(sender_id, recipient_id, subject, body, html_body) VALUES(?,?,?,?,?)');
    $insert->execute([$senderId, $recipientId, $subject, $body, $cleanHtml]);
    api_reply(201, ['ok' => true, 'message_id' => (int) db()->lastInsertId()]);
} catch (Throwable $error) {
    error_log('[yaniel-mail:api] ' . $error->getMessage());
    api_reply(500, ['ok' => false, 'error' => 'delivery_failed']);
}
