<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/group/lib.php');


require_login();
require_capability('local/bulksmtp:send', context_system::instance());

admin_externalpage_setup('local_bulksmtp_send');

$PAGE->set_url(new moodle_url('/local/bulksmtp/send.php'));
$PAGE->set_title(get_string('send', 'local_bulksmtp'));

$form = new \local_bulksmtp\form\send_form();

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/bulksmtp/index.php'));
}

if ($data = $form->get_data()) {
    // Enforce sender email from Moodle configuration (Outgoing mail configuration).
    $fromemail = !empty($CFG->noreplyaddress) ? (string)$CFG->noreplyaddress : (string)($CFG->supportemail ?? '');
    if (empty($fromemail)) {
        throw new moodle_exception('Missing noreply/support email in Moodle configuration.');
    }

    $respect = (bool) get_config('local_bulksmtp', 'respectemailstop');

    // Build recipient source.
    $source = null;
    $sourceconfig = [];

    if ($data->source === 'excel') {
        $draftitemid = $data->excelfile;
        $fs = get_file_storage();
        $usercontext = context_user::instance($USER->id);

        // Get the uploaded file from draft area.
        $files = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id DESC', false);
        $file = reset($files);
        if (!$file) {
            throw new moodle_exception('No file uploaded');
        }

        $temp = make_request_directory();
        $filepath = $temp . '/' . $file->get_filename();
        $file->copy_content_to($filepath);

        $source = new \local_bulksmtp\service\recipient_source\excel_recipient_source($filepath);
        $sourceconfig = ['filename' => $file->get_filename()];
    } else if ($data->source === 'course') {
        $source = new \local_bulksmtp\service\recipient_source\course_recipient_source((int)$data->courseid, $respect);
        $sourceconfig = ['courseid' => (int)$data->courseid];
    } else if ($data->source === 'group') {
        // Validate group belongs to course (basic).
        $group = groups_get_group((int)$data->groupid, '*', MUST_EXIST);
        $source = new \local_bulksmtp\service\recipient_source\group_recipient_source((int)$data->groupid, $respect);
        $sourceconfig = ['courseid' => (int)$data->courseid, 'groupid' => (int)$data->groupid, 'groupname' => $group->name];
    } else {
        $source = new \local_bulksmtp\service\recipient_source\site_recipient_source($respect);
        $sourceconfig = [];
    }

    $html = null;
    if (!empty($data->htmlcontent) && is_array($data->htmlcontent)) {
        // editor element returns ['text' => ..., 'format' => ...]
        $html = (string)($data->htmlcontent['text'] ?? '');
    }

    $campaign = [
        'source' => $data->source,
        'sourceconfig' => json_encode($sourceconfig, JSON_UNESCAPED_UNICODE),
        'subject' => $data->subject,
        'fromemail' => $fromemail,
        'fromname' => $data->fromname ?? '',
        'replyto' => $data->replyto ?? '',
        'content' => $data->content ?? '',
        'htmlcontent' => $html,
    ];

    $svc = new \local_bulksmtp\service\campaign_service();
    $campaignid = $svc->create_campaign_and_queue($campaign, $source);

    $dispatchmode = $svc->get_last_dispatch_mode();

    if ($dispatchmode === 'rabbitmq') {
        \core\notification::success(get_string('queuedrabbitmq', 'local_bulksmtp'));
    } else {
        // Send a small batch immediately for fast feedback, then continue via Moodle cron.
        $inlinebatch = (int)get_config('local_bulksmtp', 'inlinebatch');
        $inlinebatch = $inlinebatch > 0 ? $inlinebatch : 50;

        $inlineseconds = (int)get_config('local_bulksmtp', 'inlineseconds');
        $inlineseconds = $inlineseconds > 0 ? $inlineseconds : 8;

        require_once($CFG->dirroot . '/local/bulksmtp/classes/service/inline_sender.php');

        try {
            $inline = new \local_bulksmtp\service\inline_sender(
                new \local_bulksmtp\repository\campaign_repository(),
                new \local_bulksmtp\repository\recipient_repository(),
                new \local_bulksmtp\service\moodle_mail_sender()
            );

            $sentnow = $inline->send_now($campaignid, $inlinebatch, $inlineseconds);
            $svc->recompute_status($campaignid);
            \core\notification::success("Queued. Sent immediately: {$sentnow}. The rest will continue via cron.");
        } catch (\Throwable $e) {
            \core\notification::warning('Queued, but immediate send failed: ' . $e->getMessage());
        }
    }

    redirect(new moodle_url('/local/bulksmtp/view.php', ['id' => $campaignid]));

}


echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('send', 'local_bulksmtp'));
$form->display();
echo $OUTPUT->footer();
