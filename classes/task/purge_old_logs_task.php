<?php
namespace local_bulksmtp\task;

defined('MOODLE_INTERNAL') || die();

final class purge_old_logs_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return 'local_bulksmtp purge old logs';
    }

    public function execute(): void {
        global $DB;

        $days = (int) get_config('local_bulksmtp', 'logretentiondays');
        if ($days <= 0) {
            return;
        }

        $cutoff = time() - ($days * DAYSECS);

        $DB->delete_records_select('local_bulksmtp_event', 'timecreated < :t', ['t' => $cutoff]);
        $DB->delete_records_select('local_bulksmtp_recipient', 'timemodified < :t', ['t' => $cutoff]);
        $DB->delete_records_select('local_bulksmtp_campaign', 'timemodified < :t', ['t' => $cutoff]);
    }
}
