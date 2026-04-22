<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$campaignid = required_param('id', PARAM_INT);

require_login();
require_capability('local/bulksmtp:viewlog', context_system::instance());

admin_externalpage_setup('local_bulksmtp_log');

$PAGE->set_url(new moodle_url('/local/bulksmtp/view.php', ['id' => $campaignid]));
$PAGE->set_title(get_string('emaillog', 'local_bulksmtp'));
$PAGE->set_heading(get_string('emaillog', 'local_bulksmtp'));

global $DB;

$campaign = $DB->get_record('local_bulksmtp_campaign', ['id' => $campaignid], '*', MUST_EXIST);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('campaign', 'local_bulksmtp') . ': ' . s($campaign->subject));

$counts = (new \local_bulksmtp\repository\recipient_repository())->count_by_status($campaignid);

$summary = [];
foreach ($counts as $status => $c) {
    $summary[] = s($status) . ': ' . (int)$c;
}
echo html_writer::tag('p', implode(' | ', $summary));

$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;
$offset = $page * $perpage;

$recipients = $DB->get_records('local_bulksmtp_recipient', ['campaignid' => $campaignid], 'id ASC', '*', $offset, $perpage);
$total = $DB->count_records('local_bulksmtp_recipient', ['campaignid' => $campaignid]);

$table = new html_table();
$table->head = ['ID', 'Email', 'Full name', get_string('status', 'local_bulksmtp'), 'Message ID', get_string('error', 'local_bulksmtp'), 'Sent at'];

foreach ($recipients as $r) {
    $table->data[] = [
        (int)$r->id,
        s($r->email),
        s($r->fullname ?? ''),
        s($r->status),
        s($r->providermessageid ?? ''),
        s($r->lasterror ?? ''),
        $r->timesent ? userdate($r->timesent) : '-',
    ];
}

echo html_writer::table($table);

$baseurl = new moodle_url('/local/bulksmtp/view.php', ['id' => $campaignid]);
echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);

echo $OUTPUT->footer();
