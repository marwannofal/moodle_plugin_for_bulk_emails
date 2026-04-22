<?php
namespace local_bulksmtp\service;

use local_bulksmtp\repository\recipient_repository;

defined('MOODLE_INTERNAL') || die();

final class rabbitmq_publisher {

    private recipient_repository $recipientrepo;

    public function __construct(?recipient_repository $recipientrepo = null) {
        $this->recipientrepo = $recipientrepo ?? new recipient_repository();
    }

    public function publish_campaign(int $campaignid): int {
        $connection = rabbitmq_connection_factory::create_connection();
        $channel = rabbitmq_connection_factory::prepare_channel($connection);

        $published = 0;
        $afterid = 0;
        $chunk = (int)get_config('local_bulksmtp', 'rabbitmqpublishbatch');
        $chunk = $chunk > 0 ? $chunk : 500;

        try {
            while (true) {
                $ids = $this->recipientrepo->get_dispatchable_ids($campaignid, $chunk, $afterid);
                if (!$ids) {
                    break;
                }

                foreach ($ids as $recipientid) {
                    $this->publish_recipient($channel, $campaignid, (int)$recipientid);
                    $published++;
                    $afterid = (int)$recipientid;
                }
            }
        } finally {
            $channel->close();
            $connection->close();
        }

        return $published;
    }

    public function republish_recipient(int $campaignid, int $recipientid): void {
        $connection = rabbitmq_connection_factory::create_connection();
        $channel = rabbitmq_connection_factory::prepare_channel($connection);

        try {
            $this->publish_recipient($channel, $campaignid, $recipientid);
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    private function publish_recipient(\PhpAmqpLib\Channel\AMQPChannel $channel, int $campaignid, int $recipientid): void {
        $payload = json_encode([
            'campaignid' => $campaignid,
            'recipientid' => $recipientid,
            'queuedat' => time(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $message = new \PhpAmqpLib\Message\AMQPMessage($payload, [
            'content_type' => 'application/json',
            'delivery_mode' => 2,
        ]);

        $channel->basic_publish($message, '', rabbitmq_connection_factory::get_queue_name());
    }
}
