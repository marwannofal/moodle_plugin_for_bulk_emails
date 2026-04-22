<?php
namespace local_bulksmtp\service;

defined('MOODLE_INTERNAL') || die();

/**
 * Abstraction for sending a single email.
 *
 * Keep this interface stable so you can swap providers later (SMTP via Moodle, TurboSMTP API, etc.)
 * without touching campaign/task/repository logic.
 */
interface mail_sender {

    /**
     * @return array{ok:bool,providermessageid:?string,error:?string}
     */
    public function send_one(string $toemail, string $toname, string $subject, ?string $text, ?string $html, string $fromemail, string $fromname, ?string $replyto = null): array;
}
