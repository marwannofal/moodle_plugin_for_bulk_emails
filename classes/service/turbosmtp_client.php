<?php
namespace local_bulksmtp\service;

defined('MOODLE_INTERNAL') || die();

final class turbosmtp_client {

    private string $consumerkey;
    private string $consumersecret;
    private string $baseurl;

    public function __construct() {
        $this->consumerkey = (string) get_config('local_bulksmtp', 'consumerkey');
        $this->consumersecret = (string) get_config('local_bulksmtp', 'consumersecret');
        $this->baseurl = rtrim((string) get_config('local_bulksmtp', 'baseurl'), '/');
    }

    /**
     * Send one email (per recipient) to keep tracking clean.
     *
     * @return array{ok:bool,httpcode:int,messageid:?string,response:?string,error:?string}
     */
    public function send_email(string $from, string $to, string $subject, ?string $text, ?string $html, ?string $cc = null, ?string $bcc = null): array {
        if (empty($this->consumerkey) || empty($this->consumersecret)) {
            return ['ok' => false, 'httpcode' => 0, 'messageid' => null, 'response' => null, 'error' => 'Missing TurboSMTP consumer key/secret in plugin settings.'];
        }

        $url = $this->baseurl . '/mail/send';

        $payload = [
            'from' => $from,
            'to' => $to,
            'subject' => $subject,
        ];

        if (!empty($cc)) {
            $payload['cc'] = $cc;
        }
        if (!empty($bcc)) {
            $payload['bcc'] = $bcc;
        }
        if (!empty($text)) {
            $payload['content'] = $text;
        }
        if (!empty($html)) {
            $payload['html_content'] = $html;
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Consumerkey: ' . $this->consumerkey,
                'Consumersecret: ' . $this->consumersecret,
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $httpcode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlerr = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($curlerr) {
            return ['ok' => false, 'httpcode' => 0, 'messageid' => null, 'response' => $response ?: null, 'error' => $curlerr];
        }
        if ($httpcode !== 200) {
            return ['ok' => false, 'httpcode' => $httpcode, 'messageid' => null, 'response' => $response ?: null, 'error' => 'HTTP ' . $httpcode];
        }

        $messageid = null;
        $decoded = json_decode((string)$response, true);
        if (is_array($decoded)) {
            // Different SDKs/documentation call it MessageID / messageID / mid.
            foreach (['MessageID', 'messageID', 'messageId', 'mid', 'id'] as $k) {
                if (!empty($decoded[$k])) {
                    $messageid = (string) $decoded[$k];
                    break;
                }
            }
        }

        return ['ok' => true, 'httpcode' => $httpcode, 'messageid' => $messageid, 'response' => $response ?: null, 'error' => null];
    }
}
