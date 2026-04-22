<?php
namespace local_bulksmtp\service\recipient_source;

defined('MOODLE_INTERNAL') || die();

final class site_recipient_source implements recipient_source {

    private bool $respectemailstop;

    public function __construct(bool $respectemailstop = true) {
        $this->respectemailstop = $respectemailstop;
    }

    public function get_recipients(): \Traversable {
        global $DB;

        // Exclude guest (id=1) and ensure we only send to real email addresses.
        $where = "id <> 1 AND deleted = 0  AND confirmed = 1 AND email <> ''";
        if ($this->respectemailstop) {
            $where .= " AND emailstop = 0";
        }

        $rs = $DB->get_recordset_select('user', $where, null, '', 'id,email,firstname,lastname');
        $seen = [];

        foreach ($rs as $u) {
            $email = \core_text::strtolower(trim((string)$u->email));
            if (!$email || !validate_email($email)) {
                continue;
            }
            if (isset($seen[$email])) {
                continue; // Dedupe by email (common in multi-account setups).
            }
            $seen[$email] = true;

            yield [
                'userid' => (int)$u->id,
                'email' => $email,
                'fullname' => trim($u->firstname . ' ' . $u->lastname),
            ];
        }

        $rs->close();
    }
}
