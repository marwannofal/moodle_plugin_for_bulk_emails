<?php
// One-click unsubscribe endpoint for bulk campaigns.
// Used by List-Unsubscribe / List-Unsubscribe-Post headers.

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../config.php');

$email = required_param('e', PARAM_RAW_TRIMMED);
$token = required_param('t', PARAM_ALPHANUM);

$email = \core_text::strtolower(trim($email));

if (!validate_email($email)) {
    http_response_code(400);
    echo 'Invalid email';
    exit;
}

// Feature flag.
if (!(bool) get_config('local_bulksmtp', 'enableunsubscribe')) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

require_once($CFG->dirroot . '/local/bulksmtp/classes/service/unsubscribe_helper.php');

if (!\local_bulksmtp\service\unsubscribe_helper::verify($email, $token)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// Mark all matching active accounts as emailstop.
global $DB;

$users = $DB->get_records_select('user', 'email = :email AND deleted = 0', ['email' => $email], '', 'id,emailstop');
foreach ($users as $u) {
    if ((int)($u->emailstop ?? 0) === 1) {
        continue;
    }
    $DB->update_record('user', (object)[
        'id' => (int)$u->id,
        'emailstop' => 1,
    ]);
}

// Return a simple message (human friendly), and also works for one-click POST.
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
echo 'Unsubscribed';
