<?php
namespace local_bulksmtp\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

final class send_form extends \moodleform {

    public function definition(): void {
        global $CFG, $SITE;
        $mform = $this->_form;

        $mform->addElement('header', 'hdr', get_string('newcampaign', 'local_bulksmtp'));

        $mform->addElement('select', 'source', get_string('source', 'local_bulksmtp'), [
            'excel' => get_string('source_excel', 'local_bulksmtp'),
            'course' => get_string('source_course', 'local_bulksmtp'),
            'group' => get_string('source_group', 'local_bulksmtp'),
            'site' => get_string('source_site', 'local_bulksmtp'),
        ]);
        $mform->setDefault('source', 'site');
        $mform->setType('source', PARAM_ALPHA);

        $mform->addElement('filepicker', 'excelfile', get_string('excelfile', 'local_bulksmtp'), null, [
            'accepted_types' => ['.xlsx', '.xls', '.csv'],
            'maxbytes' => 0,
        ]);
        $mform->hideIf('excelfile', 'source', 'neq', 'excel');

        // For "course" and "group" sources you need courseid. We keep it visible (simple + reliable).
        $mform->addElement('text', 'courseid', get_string('courseid', 'local_bulksmtp'));
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('text', 'groupid', get_string('groupid', 'local_bulksmtp'));
        $mform->setType('groupid', PARAM_INT);
        $mform->hideIf('groupid', 'source', 'neq', 'group');

        $mform->addElement('text', 'subject', get_string('subject', 'local_bulksmtp'));
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required', null, 'client');

        // Sender address comes from Moodle Outgoing mail configuration.
        // This avoids deliverability problems caused by arbitrary "From" values.
        $fromemail = !empty($CFG->noreplyaddress) ? (string)$CFG->noreplyaddress : (string)($CFG->supportemail ?? '');
        $fromname = !empty($CFG->supportname) ? (string)$CFG->supportname : (string)($SITE->fullname ?? '');

        $mform->addElement('static', 'frominfo', get_string('fromemail', 'local_bulksmtp'), s($fromemail));
        $mform->addElement('hidden', 'fromemail', $fromemail);
        $mform->setType('fromemail', PARAM_EMAIL);

        $mform->addElement('text', 'fromname', get_string('fromname', 'local_bulksmtp'));
        $mform->setType('fromname', PARAM_TEXT);
        $mform->setDefault('fromname', $fromname);

        $mform->addElement('text', 'replyto', get_string('replyto', 'local_bulksmtp'));
        $mform->setType('replyto', PARAM_EMAIL);

        $mform->addElement('textarea', 'content', get_string('textcontent', 'local_bulksmtp'), ['rows' => 6, 'cols' => 80]);
        $mform->setType('content', PARAM_TEXT);

        $mform->addElement('editor', 'htmlcontent', get_string('htmlcontent', 'local_bulksmtp'), null, [
            'maxfiles' => 0,
            'maxbytes' => 0,
            'trusttext' => true,
        ]);

        $this->add_action_buttons(true, get_string('createsend', 'local_bulksmtp'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $source = $data['source'] ?? '';

        if ($source === 'excel') {
            if (empty($data['excelfile'])) {
                $errors['excelfile'] = get_string('required');
            }
        }

        if (in_array($source, ['course', 'group'], true) && empty($data['courseid'])) {
            $errors['courseid'] = get_string('required');
        }

        if ($source === 'group' && empty($data['groupid'])) {
            $errors['groupid'] = get_string('required');
        }

        return $errors;
    }
}
