<?php
namespace local_bulksmtp\service;

defined('MOODLE_INTERNAL') || die();

/**
 * Sends email using Moodle's configured Outgoing mail configuration.
 *
 * If TurboSMTP is configured as SMTP relay in Moodle, this will automatically use it.
 */
final class moodle_mail_sender implements mail_sender {

    public function send_one(
        string $toemail,
        string $toname,
        string $subject,
        ?string $text,
        ?string $html,
        string $fromemail,
        string $fromname,
        ?string $replyto = null
    ): array {
        global $CFG;
        require_once($CFG->libdir . '/moodlelib.php');
        require_once($CFG->dirroot . '/local/bulksmtp/classes/service/unsubscribe_helper.php');

        $mailer = get_mailer();

        try {
            // Recipients.
            $mailer->clearAllRecipients();
            $mailer->clearReplyTos();
            $mailer->clearAttachments();
            $mailer->clearCustomHeaders();

            $mailer->addAddress($toemail, $toname);

            // From / Reply-To.
            // NOTE: Moodle may adjust/override the final From header depending on site settings.
            $mailer->setFrom($fromemail, $fromname, false);
            if (!empty($replyto)) {
                $mailer->addReplyTo($replyto);
            }

            $mailer->Subject = $subject;

            // Deliverability headers (RFC 2369 / RFC 8058 one-click unsubscribe).
            if ((bool) get_config('local_bulksmtp', 'enableunsubscribe')) {
                $unsuburl = \local_bulksmtp\service\unsubscribe_helper::build_url($toemail);
                // Angle brackets are required by the standard.
                $mailer->addCustomHeader('List-Unsubscribe', '<' . $unsuburl . '>');
                $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                $mailer->addCustomHeader('Precedence', 'bulk');
                $mailer->addCustomHeader('Auto-Submitted', 'auto-generated');
            }

            $hashtml = !empty($html);
            if ($hashtml) {
                $mailer->isHTML(true);
                $mailer->Body = (string)$html;
                $mailer->AltBody = !empty($text) ? (string)$text : html_to_text((string)$html);
            } else {
                $mailer->isHTML(false);
                $mailer->Body = (string)($text ?? '');
                $mailer->AltBody = '';
            }

            // Send.
            $ok = (bool)$mailer->send();
            if (!$ok) {
                return ['ok' => false, 'providermessageid' => null, 'error' => $mailer->ErrorInfo ?: 'Mailer send() returned false'];
            }

            // PHPMailer has MessageID, but it is not TurboSMTP's MID.
            $msgid = !empty($mailer->MessageID) ? (string)$mailer->MessageID : null;
            return ['ok' => true, 'providermessageid' => $msgid, 'error' => null];

        } catch (\Throwable $e) {
            return ['ok' => false, 'providermessageid' => null, 'error' => $e->getMessage()];
        }
    }
}
