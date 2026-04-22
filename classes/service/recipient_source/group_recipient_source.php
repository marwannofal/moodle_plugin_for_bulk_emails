<?php
namespace local_bulksmtp\service\recipient_source;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/group/lib.php'); // عشان دوال الجروبات

final class group_recipient_source implements recipient_source {

    private int $groupid;
    private bool $respectemailstop;

    public function __construct(int $groupid, bool $respectemailstop = true) {
        $this->groupid = $groupid;
        $this->respectemailstop = $respectemailstop;
    }

    public function get_recipients(): \Traversable {
        $members = groups_get_members($this->groupid, 'u.id,u.email,u.firstname,u.lastname,u.deleted,u.confirmed,u.emailstop');
        foreach ($members as $u) {
            if (empty($u->email) || $u->deleted || !$u->confirmed) {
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
