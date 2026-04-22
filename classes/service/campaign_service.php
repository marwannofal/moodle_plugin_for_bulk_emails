<?php
namespace local_bulksmtp\service;

use local_bulksmtp\repository\campaign_repository;
use local_bulksmtp\repository\recipient_repository;
use local_bulksmtp\service\recipient_source\recipient_source;

defined('MOODLE_INTERNAL') || die();

final class campaign_service {

    private campaign_repository $campaignrepo;
    private recipient_repository $recipientrepo;
    private string $lastdispatchmode = 'moodle';

    public function __construct() {
        $this->campaignrepo = new campaign_repository();
        $this->recipientrepo = new recipient_repository();
    }

    public function create_campaign_and_queue(array $campaign, recipient_source $source): int {
        $campaignid = $this->campaignrepo->create($campaign);

        $total = $this->recipientrepo->add_many($campaignid, $source->get_recipients());
        $this->campaignrepo->update_total($campaignid, $total);
        $this->campaignrepo->set_status($campaignid, 'queued');

        if (rabbitmq_connection_factory::is_enabled()) {
            try {
                $publisher = new rabbitmq_publisher($this->recipientrepo);
                $publisher->publish_campaign($campaignid);
                $this->lastdispatchmode = 'rabbitmq';
                return $campaignid;
            } catch (\Throwable $e) {
                debugging('local_bulksmtp RabbitMQ publish failed, falling back to Moodle ad hoc task: ' . $e->getMessage(), DEBUG_NORMAL);
            }
        }

        $this->lastdispatchmode = 'moodle';

        $task = new \local_bulksmtp\task\send_campaign_task();
        $task->set_custom_data(['campaignid' => $campaignid]);
        \core\task\manager::queue_adhoc_task($task);

        return $campaignid;
    }

    public function get_last_dispatch_mode(): string {
        return $this->lastdispatchmode;
    }

    public function recompute_status(int $campaignid): void {
        $counts = $this->recipientrepo->count_by_status($campaignid);

        $pending = (int)($counts['pending'] ?? 0) + (int)($counts['processing'] ?? 0);
        $sent = (int)($counts['sent'] ?? 0) + (int)($counts['delivered'] ?? 0);
        $failed = (int)($counts['failed'] ?? 0);
        $total = array_sum($counts);

        if ($pending > 0) {
            $this->campaignrepo->set_status($campaignid, 'sending');
            return;
        }

        if ($total > 0 && ($sent + $failed) >= $total) {
            $this->campaignrepo->set_status($campaignid, 'completed');
            return;
        }

        $this->campaignrepo->set_status($campaignid, 'queued');
    }
}
