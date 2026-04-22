<?php
namespace local_bulksmtp\task;

use local_bulksmtp\repository\campaign_repository;
use local_bulksmtp\repository\recipient_repository;
use local_bulksmtp\service\moodle_mail_sender;

defined('MOODLE_INTERNAL') || die();

final class send_campaign_task extends \core\task\adhoc_task {

    public function get_name(): string {
        return get_string('send', 'local_bulksmtp');
    }

    public function execute(): void {
        $data = $this->get_custom_data();
        $campaignid = (int)($data->campaignid ?? 0);
        if (!$campaignid) {
            return;
        }

        $campaignrepo  = new campaign_repository();
        $recipientrepo = new recipient_repository();

        $campaign = $campaignrepo->get($campaignid);
        if (!$campaign) {
            return;
        }

        // ✅ Respect cancellation.
        if (!empty($campaign->status) && $campaign->status === 'cancelled') {
            return;
        }

        $batchsize = (int) get_config('local_bulksmtp', 'batchsize');
        $batchsize = $batchsize > 0 ? $batchsize : 100;

        $maxattempts = (int) get_config('local_bulksmtp', 'maxattempts');
        $maxattempts = $maxattempts > 0 ? $maxattempts : 3;

        // Mark campaign as sending.
        $campaignrepo->set_status($campaignid, 'sending');

        $sender = new moodle_mail_sender();

        // ✅ Only pick PENDING rows (inline sender may set PROCESSING).
        $batch = $recipientrepo->claim_pending_batch($campaignid, $batchsize, $maxattempts);

        if (!$batch) {
            // if there are still recipients not done (pending OR processing), keep re-queueing
            if ($recipientrepo->has_pending($campaignid) || $recipientrepo->has_processing($campaignid)) {
                $campaignrepo->set_status($campaignid, 'sending');

                $next = new self();
                $next->set_custom_data(['campaignid' => $campaignid]);
                \core\task\manager::queue_adhoc_task($next);
                return;
            }

            $campaignrepo->set_status($campaignid, 'completed');
            return;
        }


        foreach ($batch as $r) {
            $attempts = ((int)$r->attempts) + 1;

            // Mark attempt now (so crash mid-loop still counts).
            $this->update_attempt((int)$r->id, $attempts);

            $throttlems = (int)get_config('local_bulksmtp', 'throttlems');
            if ($throttlems > 0) {
                usleep($throttlems * 1000);
            }


            $res = $sender->send_one(
                (string)$r->email,
                (string)($r->fullname ?? $r->email),
                (string)$campaign->subject,
                !empty($campaign->content) ? (string)$campaign->content : null,
                !empty($campaign->htmlcontent) ? (string)$campaign->htmlcontent : null,
                (string)$campaign->fromemail,
                (string)$campaign->fromname,
                !empty($campaign->replyto) ? (string)$campaign->replyto : null
            );

            if (!empty($res['ok'])) {
                $recipientrepo->mark_sent((int)$r->id, $res['providermessageid'] ?? null);
            } else {
                $err = (string)($res['error'] ?? 'Unknown error');

                if ($attempts < $maxattempts) {
                    $this->mark_retry((int)$r->id, $attempts, $err);
                } else {
                    // ✅ match your repository signature
                    $recipientrepo->mark_failed((int)$r->id, $err);
                }
            }

            // ✅ Stop early if campaign cancelled mid-run.
            $campaignfresh = $campaignrepo->get($campaignid);
            if ($campaignfresh && $campaignfresh->status === 'cancelled') {
                return;
            }
        }

        $svc = new \local_bulksmtp\service\campaign_service();
        $svc->recompute_status($campaignid);

        // ✅ Re-queue only if there are still pending recipients.
        if ($recipientrepo->has_pending($campaignid)) {
            $next = new self();
            $next->set_custom_data(['campaignid' => $campaignid]);
            \core\task\manager::queue_adhoc_task($next);
        } else {
            $campaignrepo->set_status($campaignid, 'completed');
        }
    }

    private function update_attempt(int $recipientid, int $attempts): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'attempts' => $attempts,
            'timemodified' => time(),
        ]);
    }

    private function mark_retry(int $recipientid, int $attempts, string $err): void {
        global $DB;

        $DB->update_record('local_bulksmtp_recipient', (object)[
            'id' => $recipientid,
            'attempts' => $attempts,
            'lasterror' => $err,
            'status' => 'pending',
            'timemodified' => time(),
        ]);
    }
}
