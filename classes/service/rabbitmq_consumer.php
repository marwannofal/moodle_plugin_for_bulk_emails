<?php
namespace local_bulksmtp\service;

use local_bulksmtp\repository\campaign_repository;
use local_bulksmtp\repository\recipient_repository;

defined('MOODLE_INTERNAL') || die();

final class rabbitmq_consumer {

    private campaign_repository $campaignrepo;
    private recipient_repository $recipientrepo;
    private moodle_mail_sender $sender;
    private rabbitmq_publisher $publisher;

    public function __construct(
        ?campaign_repository $campaignrepo = null,
        ?recipient_repository $recipientrepo = null,
        ?moodle_mail_sender $sender = null,
        ?rabbitmq_publisher $publisher = null
    ) {
        $this->campaignrepo = $campaignrepo ?? new campaign_repository();
        $this->recipientrepo = $recipientrepo ?? new recipient_repository();
        $this->sender = $sender ?? new moodle_mail_sender();
        $this->publisher = $publisher ?? new rabbitmq_publisher($this->recipientrepo);
    }

    public function run(int $limit = 0, int $idlesleep = 2): void {
        $connection = rabbitmq_connection_factory::create_connection();
        $channel = rabbitmq_connection_factory::prepare_channel($connection);
        $channel->basic_qos(null, rabbitmq_connection_factory::get_prefetch_count(), null);

        $processed = 0;

        try {
            while ($limit <= 0 || $processed < $limit) {
                $message = $channel->basic_get(rabbitmq_connection_factory::get_queue_name(), false);
                if (!$message) {
                    if ($limit > 0) {
                        break;
                    }
                    sleep(max(1, $idlesleep));
                    continue;
                }

                $this->process_message($message);
                $processed++;
            }
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    private function process_message(\PhpAmqpLib\Message\AMQPMessage $message): void {
        $payload = json_decode($message->getBody(), false);
        $recipientid = (int)($payload->recipientid ?? 0);
        $campaignid = (int)($payload->campaignid ?? 0);

        if (!$recipientid || !$campaignid) {
            $message->ack();
            return;
        }

        $campaign = $this->campaignrepo->get($campaignid);
        if (!$campaign) {
            $message->ack();
            return;
        }

        if (!empty($campaign->status) && $campaign->status === 'cancelled') {
            $message->ack();
            return;
        }

        $maxattempts = (int)get_config('local_bulksmtp', 'maxattempts');
        $maxattempts = $maxattempts > 0 ? $maxattempts : 3;

        $recipient = $this->recipientrepo->claim_by_id($recipientid, $campaignid, $maxattempts);
        if (!$recipient) {
            $message->ack();
            return;
        }

        $this->campaignrepo->set_status($campaignid, 'sending');

        $attempts = $this->recipientrepo->increment_attempt($recipientid);

        $throttlems = (int)get_config('local_bulksmtp', 'throttlems');
        if ($throttlems > 0) {
            usleep($throttlems * 1000);
        }

        $result = $this->sender->send_one(
            (string)$recipient->email,
            (string)($recipient->fullname ?? $recipient->email),
            (string)$campaign->subject,
            !empty($campaign->content) ? (string)$campaign->content : null,
            !empty($campaign->htmlcontent) ? (string)$campaign->htmlcontent : null,
            (string)$campaign->fromemail,
            (string)$campaign->fromname,
            !empty($campaign->replyto) ? (string)$campaign->replyto : null
        );

        if (!empty($result['ok'])) {
            $this->recipientrepo->mark_sent($recipientid, $result['providermessageid'] ?? null);
        } else {
            $error = (string)($result['error'] ?? 'Unknown error');
            if ($attempts < $maxattempts && !($campaign->status === 'cancelled')) {
                $this->recipientrepo->mark_retry($recipientid, $attempts, $error);
                $this->publisher->republish_recipient($campaignid, $recipientid);
            } else {
                $this->recipientrepo->mark_failed($recipientid, $error);
            }
        }

        $service = new campaign_service();
        $service->recompute_status($campaignid);

        $message->ack();
    }
}
