<?php
namespace local_bulksmtp\repository;

use local_bulksmtp\domain\recipient_status;

defined('MOODLE_INTERNAL') || die();

final class recipient_repository {

    public function add_many(int $campaignid, \Traversable $recipients): int {
        global $DB;

        $batch = [];
        $count = 0;
        $now = time();

        foreach ($recipients as $r) {
            $batch[] = (object)[
                'campaignid' => $campaignid,
                'userid' => $r['userid'],
                'email' => $r['email'],
                'fullname' => $r['fullname'],
                'status' => recipient_status::PENDING,
                'attempts' => 0,
                'timemodified' => $now,
            ];
            $count++;

            if (count($batch) >= 500) {
                $DB->insert_records('local_bulksmtp_recipient', $batch);
                $batch = [];
            }
        }

        if ($batch) {
            $DB->insert_records('local_bulksmtp_recipient', $batch);
        }

        return $count;
    }

    /**
     * @return int[]
     */
    public function get_dispatchable_ids(int $campaignid, int $limit = 1000, int $afterid = 0): array {
        global $DB;

        $sql = "SELECT id
                  FROM {local_bulksmtp_recipient}
                 WHERE campaignid = :cid
                   AND status = :status
                   AND id > :afterid
              ORDER BY id ASC";

        return array_map('intval', $DB->get_fieldset_sql($sql, [
            'cid' => $campaignid,
            'status' => recipient_status::PENDING,
            'afterid' => $afterid,
        ], 0, $limit));
    }

    /**
     * @return \stdClass[]
     */
    public function get_pending_batch(int $campaignid, int $limit, int $maxattempts): array {
        global $DB;
        $sql = "SELECT *
                  FROM {local_bulksmtp_recipient}
                 WHERE campaignid = :cid
                   AND status = :status
                   AND attempts < :maxa
              ORDER BY id ASC";
        return $DB->get_records_sql($sql, [
            'cid' => $campaignid,
            'status' => recipient_status::PENDING,
            'maxa' => $maxattempts,
        ], 0, $limit);
    }

    public function update_status_by_mid_email(string $mid, string $email, string $status): ?int {
        global $DB;

        $email = \core_text::strtolower(trim($email));
        $rs = $DB->get_recordset_select('local_bulksmtp_recipient', 'providermessageid = :mid AND email = :email', ['mid' => $mid, 'email' => $email], '', 'id,status,campaignid');
        foreach ($rs as $r) {
            $DB->update_record('local_bulksmtp_recipient', (object)[
                'id' => (int)$r->id,
                'status' => $status,
                'timemodified' => time(),
            ]);
            $rs->close();
            return (int)$r->id;
        }
        $rs->close();
        return null;
    }

    public function update_status_from_webhook(?string $mid, string $email, ?string $subject, ?int $timestamp, string $status): ?int {
        global $DB;

        $email = \core_text::strtolower(trim($email));

        if (!empty($mid)) {
            $found = $this->update_status_by_mid_email((string)$mid, $email, $status);
            if ($found) {
                return $found;
            }
        }

        if (empty($subject)) {
            return null;
        }

        $window = 86400 * 14;
        $tmin = !empty($timestamp) ? ((int)$timestamp - $window) : 0;
        $tmax = !empty($timestamp) ? ((int)$timestamp + $window) : time();

        $sql = "SELECT r.id
                  FROM {local_bulksmtp_recipient} r
                  JOIN {local_bulksmtp_campaign} c ON c.id = r.campaignid
                 WHERE r.email = :email
                   AND c.subject = :subject
                   AND r.timemodified BETWEEN :tmin AND :tmax
              ORDER BY r.timemodified DESC, r.id DESC";
        $rec = $DB->get_record_sql($sql, [
            'email' => $email,
            'subject' => $subject,
            'tmin' => $tmin,
            'tmax' => $tmax,
        ]);
        if (!$rec) {
            return null;
        }

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => (int)$rec->id,
            'status' => $status,
            'timemodified' => time(),
        ]);

        return (int)$rec->id;
    }

    public function count_by_status(int $campaignid): array {
        global $DB;
        $sql = "SELECT status, COUNT(1) AS c
                  FROM {local_bulksmtp_recipient}
                 WHERE campaignid = :cid
              GROUP BY status";
        $rows = $DB->get_records_sql($sql, ['cid' => $campaignid]);
        $out = [];
        foreach ($rows as $row) {
            $out[$row->status] = (int)$row->c;
        }
        return $out;
    }

    public function get_next_pending(int $campaignid): ?\stdClass {
        global $DB;

        $rec = $DB->get_record_select(
            'local_bulksmtp_recipient',
            'campaignid = :cid AND status = :st',
            ['cid' => $campaignid, 'st' => recipient_status::PENDING],
            'id',
            IGNORE_MULTIPLE
        );
        if (!$rec) {
            return null;
        }

        $DB->execute(
            "UPDATE {local_bulksmtp_recipient}
                SET status = :processing, timemodified = :tm
              WHERE id = :id AND status = :pending",
            [
                'processing' => 'processing',
                'tm' => time(),
                'id' => (int)$rec->id,
                'pending' => recipient_status::PENDING,
            ]
        );

        return $DB->get_record('local_bulksmtp_recipient', ['id' => (int)$rec->id]);
    }

    public function mark_processing(int $recipientid): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'status' => 'processing',
            'timemodified' => time(),
        ]);
    }

    public function claim_next_pending(int $campaignid, int $maxattempts): ?\stdClass {
        global $DB;

        $rec = $DB->get_record_sql(
            "SELECT *
               FROM {local_bulksmtp_recipient}
              WHERE campaignid = :cid
                AND status = :st
                AND attempts < :maxa
           ORDER BY id ASC",
            ['cid' => $campaignid, 'st' => recipient_status::PENDING, 'maxa' => $maxattempts],
            IGNORE_MULTIPLE
        );

        if (!$rec) {
            return null;
        }

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => (int)$rec->id,
            'status' => 'processing',
            'timemodified' => time(),
        ]);

        return $DB->get_record('local_bulksmtp_recipient', ['id' => (int)$rec->id], '*', MUST_EXIST);
    }

    /**
     * Claim a BATCH of pending recipients by switching them to processing.
     *
     * @return \stdClass[]
     */
    public function claim_pending_batch(int $campaignid, int $limit, int $maxattempts): array {
        global $DB;

        $tx = $DB->start_delegated_transaction();

        $sql = "SELECT id
                  FROM {local_bulksmtp_recipient}
                 WHERE campaignid = :cid
                   AND status = :st
                   AND attempts < :maxa
              ORDER BY id ASC";
        $ids = $DB->get_fieldset_sql($sql, [
            'cid' => $campaignid,
            'st' => recipient_status::PENDING,
            'maxa' => $maxattempts,
        ], 0, $limit);

        if (empty($ids)) {
            $tx->allow_commit();
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $params['tm'] = time();

        $DB->execute(
            "UPDATE {local_bulksmtp_recipient}
                SET status = 'processing', timemodified = :tm
              WHERE status = 'pending' AND id $insql",
            $params
        );

        $claimed = $DB->get_records_select(
            'local_bulksmtp_recipient',
            "status = 'processing' AND id $insql",
            $params,
            'id ASC'
        );

        $tx->allow_commit();
        return array_values($claimed);
    }

    public function claim_by_id(int $recipientid, int $campaignid, int $maxattempts): ?\stdClass {
        global $DB;

        $tx = $DB->start_delegated_transaction();

        $sql = "SELECT id
                  FROM {local_bulksmtp_recipient}
                 WHERE id = :id
                   AND campaignid = :cid
                   AND status = :status
                   AND attempts < :maxa";
        $existing = $DB->get_field_sql($sql, [
            'id' => $recipientid,
            'cid' => $campaignid,
            'status' => recipient_status::PENDING,
            'maxa' => $maxattempts,
        ]);

        if (!$existing) {
            $tx->allow_commit();
            return null;
        }

        $DB->execute(
            "UPDATE {local_bulksmtp_recipient}
                SET status = :processing, timemodified = :tm
              WHERE id = :id
                AND campaignid = :cid
                AND status = :pending
                AND attempts < :maxa",
            [
                'processing' => 'processing',
                'tm' => time(),
                'id' => $recipientid,
                'cid' => $campaignid,
                'pending' => recipient_status::PENDING,
                'maxa' => $maxattempts,
            ]
        );

        $row = $DB->get_record('local_bulksmtp_recipient', ['id' => $recipientid, 'campaignid' => $campaignid]);
        $tx->allow_commit();

        if (!$row || $row->status !== 'processing') {
            return null;
        }

        return $row;
    }

    public function increment_attempt(int $recipientid): int {
        global $DB;

        $rec = $DB->get_record('local_bulksmtp_recipient', ['id' => $recipientid], 'id,attempts', MUST_EXIST);
        $attempts = ((int)$rec->attempts) + 1;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'attempts' => $attempts,
            'timemodified' => time(),
        ]);

        return $attempts;
    }

    public function mark_retry(int $recipientid, int $attempts, string $error): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'attempts' => $attempts,
            'status' => recipient_status::PENDING,
            'lasterror' => $error,
            'timemodified' => time(),
        ]);
    }

    public function mark_sent(int $recipientid, ?string $providerid = null): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'status' => recipient_status::SENT,
            'providermessageid' => $providerid,
            'timesent' => time(),
            'timemodified' => time(),
            'lasterror' => null,
        ]);
    }

    public function mark_failed(int $recipientid, string $error): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'status' => recipient_status::FAILED,
            'lasterror' => $error,
            'timemodified' => time(),
        ]);
    }

    public function has_pending(int $campaignid): bool {
        global $DB;

        return $DB->record_exists_select(
            'local_bulksmtp_recipient',
            "campaignid = :cid AND status IN ('pending','retry','queued','processing')",
            ['cid' => $campaignid]
        );
    }

    public function has_processing(int $campaignid): bool {
        global $DB;

        return $DB->record_exists('local_bulksmtp_recipient', [
            'campaignid' => $campaignid,
            'status' => 'processing',
        ]);
    }
}
