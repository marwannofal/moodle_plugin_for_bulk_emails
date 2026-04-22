<?php
// TurboSMTP webhook receiver.
//
// Configure the TurboSMTP dashboard to POST delivery/engagement events to:
//   https://YOUR_MOODLE/local/bulksmtp/webhook.php?token=YOURTOKEN
//
// Payload examples are documented by TurboSMTP.

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../config.php');

$token = optional_param('token', '', PARAM_ALPHANUMEXT);
$configtoken = (string) get_config('local_bulksmtp', 'webhooktoken');

if (empty($configtoken) || !hash_equals($configtoken, $token)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo 'Empty body';
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo 'Invalid JSON';
    exit;
}

$mid = isset($data['mid']) ? (string)$data['mid'] : null;
$email = (string)($data['email'] ?? '');
$status = (string)($data['status'] ?? '');
$subject = isset($data['subject']) ? (string)$data['subject'] : null;
$timestamp = isset($data['timestamp']) ? (int)$data['timestamp'] : null;

if (!$email || !$status) {
    http_response_code(400);
    echo 'Missing fields';
    exit;
}

$normalized = \local_bulksmtp\domain\recipient_status::normalize_turbosmtp($status);

$recipientrepo = new \local_bulksmtp\repository\recipient_repository();
$recipientid = $recipientrepo->update_status_from_webhook($mid, $email, $subject, $timestamp, $normalized);

global $DB;

$campaignid = 0;
if ($recipientid) {
    $rec = $DB->get_record('local_bulksmtp_recipient', ['id' => $recipientid], 'campaignid', MUST_EXIST);
    $campaignid = (int)$rec->campaignid;
}

$event = (object)[
    'campaignid' => $campaignid,
    'recipientid' => $recipientid,
    'eventid' => isset($data['id']) ? (string)$data['id'] : null,
    'mid' => $mid ?? '',
    'status' => $normalized,
    'email' => \core_text::strtolower(trim($email)),
    'payload' => $raw,
    'timecreated' => time(),
];
$DB->insert_record('local_bulksmtp_event', $event);

http_response_code(200);
echo 'OK';
