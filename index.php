<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('local/bulksmtp:viewlog', context_system::instance());

admin_externalpage_setup('local_bulksmtp_log');

$PAGE->set_url(new moodle_url('/local/bulksmtp/index.php'));
$PAGE->set_title(get_string('emaillog', 'local_bulksmtp'));
$PAGE->set_heading(get_string('emaillog', 'local_bulksmtp'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('campaigns', 'local_bulksmtp'));

global $DB;

$sql = "SELECT c.*,
               (SELECT COUNT(1) FROM {local_bulksmtp_recipient} r WHERE r.campaignid = c.id AND r.status = 'sent') AS sentcount,
               (SELECT COUNT(1) FROM {local_bulksmtp_recipient} r WHERE r.campaignid = c.id AND r.status = 'delivered') AS deliveredcount,
               (SELECT COUNT(1) FROM {local_bulksmtp_recipient} r WHERE r.campaignid = c.id AND r.status IN ('bounced','dropped','report','failed')) AS failcount
          FROM {local_bulksmtp_campaign} c
      ORDER BY c.timecreated DESC";

$campaigns = $DB->get_records_sql($sql, null, 0, 50);

$table = new html_table();
$table->head = [
    get_string('campaign', 'local_bulksmtp'),
    get_string('subject', 'local_bulksmtp'),
    get_string('status', 'local_bulksmtp'),
    get_string('total', 'local_bulksmtp'),
    get_string('sent', 'local_bulksmtp'),
    get_string('delivered', 'local_bulksmtp'),
    get_string('failed', 'local_bulksmtp'),
    '',
];

foreach ($campaigns as $c) {
    $url = new moodle_url('/local/bulksmtp/view.php', ['id' => $c->id]);
    $table->data[] = [
        userdate($c->timecreated),
        html_writer::link($url, s($c->subject)),
        s($c->status),
        (int)$c->total,
        (int)$c->sentcount,
        (int)$c->deliveredcount,
        (int)$c->failcount,
        html_writer::link($url, get_string('emaillog', 'local_bulksmtp')),
    ];
}

echo html_writer::table($table);

echo $OUTPUT->footer();
