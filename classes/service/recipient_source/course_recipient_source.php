<?php
namespace local_bulksmtp\service\recipient_source;



defined('MOODLE_INTERNAL') || die();

final class course_recipient_source implements recipient_source {

    private int $courseid;
    private bool $respectemailstop;

    public function __construct(int $courseid, bool $respectemailstop = true) {
        $this->courseid = $courseid;
        $this->respectemailstop = $respectemailstop;
    }

    public function get_recipients(): \Traversable {
        global $DB, $CFG;

        require_once($CFG->libdir . '/enrollib.php');

        $context = \context_course::instance($this->courseid, MUST_EXIST);

        // enrol_get_enrolled_users returns a full array; OK for typical bulk sizes.
        $users = \get_enrolled_users(
            $context,
            '',
            0,
            'u.id, u.email, u.firstname, u.lastname, u.deleted, u.confirmed, u.emailstop'
        );

        foreach ($users as $u) {
            if (empty($u->email) || $u->deleted || !$u->confirmed ) {
                continue;
            }
            if ($this->respectemailstop && !empty($u->emailstop)) {
                continue;
            }
            yield [
                'userid' => (int)$u->id,
                'email' => \core_text::strtolower($u->email),
                'fullname' => trim($u->firstname . ' ' . $u->lastname),
            ];
        }
    }
}
