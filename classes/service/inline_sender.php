<?php
namespace local_bulksmtp\service;

use local_bulksmtp\repository\campaign_repository;
use local_bulksmtp\repository\recipient_repository;
use local_bulksmtp\service\moodle_mail_sender;

defined('MOODLE_INTERNAL') || die();

final class inline_sender {

    private campaign_repository $campaignrepo;
    private recipient_repository $recipientrepo;
    private moodle_mail_sender $sender;

    public function __construct(
        campaign_repository $campaignrepo,
        recipient_repository $recipientrepo,
        moodle_mail_sender $sender
    ) {
        $this->campaignrepo  = $campaignrepo;
        $this->recipientrepo = $recipientrepo;
        $this->sender        = $sender;
    }

    /**
     * Send limited batch immediately within the same HTTP request.
     * Keeps the rest pending for cron/adhoc task.
     */
    public function send_now(int $campaignid, int $maxemails = 50, int $maxseconds = 8): int {
        $t0 = time();

        $campaign = $this->campaignrepo->get($campaignid);
        if (!$campaign || $campaign->status === 'cancelled') {
            return 0;
        }

        $sent = 0;

        $maxattempts = (int)get_config('local_bulksmtp', 'maxattempts');
        $maxattempts = $maxattempts > 0 ? $maxattempts : 3;

        while ($sent < $maxemails && (time() - $t0) < $maxseconds) {
            $r = $this->recipientrepo->claim_next_pending($campaignid, $maxattempts);
            if (!$r) break;

            $res = $this->sender->send_one(
                (string)$r->email,
                (string)($r->fullname ?? $r->email),
                (string)$campaign->subject,
                (string)($campaign->content ?? ''),
                !empty($campaign->htmlcontent) ? (string)$campaign->htmlcontent : null,
                (string)$campaign->fromemail,
                (string)($campaign->fromname ?? ''),
                !empty($campaign->replyto) ? (string)$campaign->replyto : null
            );

            if (!empty($res['ok'])) {
                $this->recipientrepo->mark_sent((int)$r->id, $res['providermessageid'] ?? null);
                $sent++;
            } else {
                $this->recipientrepo->mark_failed((int)$r->id, (string)($res['error'] ?? 'Unknown error'));
            }
        }

        return $sent;
    }
}
