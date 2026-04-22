<?php
namespace local_bulksmtp\repository;

defined('MOODLE_INTERNAL') || die();

final class campaign_repository {

    public function create(array $data): int {
        global $DB, $USER;

        $rec = (object)[
            'source' => $data['source'],
            'sourceconfig' => $data['sourceconfig'] ?? null,
            'subject' => $data['subject'],
            'fromemail' => $data['fromemail'],
            'fromname' => $data['fromname'] ?? null,
            'replyto' => $data['replyto'] ?? null,
            'content' => $data['content'] ?? null,
            'htmlcontent' => $data['htmlcontent'] ?? null,
            'status' => 'queued',
            'total' => 0,
            'createdby' => (int)$USER->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        return (int)$DB->insert_record('local_bulksmtp_campaign', $rec);
    }

    public function update_total(int $campaignid, int $total): void {
        global $DB;
        $DB->set_field('local_bulksmtp_campaign', 'total', $total, ['id' => $campaignid]);
        $DB->set_field('local_bulksmtp_campaign', 'timemodified', time(), ['id' => $campaignid]);
    }

    public function set_status(int $campaignid, string $status): void {
        global $DB;
        $DB->set_field('local_bulksmtp_campaign', 'status', $status, ['id' => $campaignid]);
        $DB->set_field('local_bulksmtp_campaign', 'timemodified', time(), ['id' => $campaignid]);
    }

    public function get(int $id): ?\stdClass {
        global $DB;
        $rec = $DB->get_record('local_bulksmtp_campaign', ['id' => $id]);
        return $rec === false ? null : $rec;
    }

}
