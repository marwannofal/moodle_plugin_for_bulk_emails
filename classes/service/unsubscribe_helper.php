<?php
namespace local_bulksmtp\service;

defined('MOODLE_INTERNAL') || die();

/**
 * Helper for signed unsubscribe links + List-Unsubscribe headers.
 */
final class unsubscribe_helper {

    /**
     * Build a signed one-click unsubscribe URL.
     */
    public static function build_url(string $email): string {
        global $CFG;

        $email = \core_text::strtolower(trim($email));
        $secret = (string) get_config('local_bulksmtp', 'unsubscribesecret');

        // If admin didn't set a secret, fall back to a site-specific value.
        if (empty($secret)) {
            $secret = sha1((string)($CFG->dbhost ?? 'moodle') . '|' . (string)($CFG->wwwroot ?? ''));
        }

        $sig = hash_hmac('sha256', $email, $secret);
        $url = new \moodle_url('/local/bulksmtp/unsubscribe.php', [
            'e' => $email,
            't' => $sig,
        ]);

        return $url->out(false);
    }

    /**
     * Verify a signed unsubscribe request.
     */
    public static function verify(string $email, string $token): bool {
        global $CFG;

        $email = \core_text::strtolower(trim($email));
        $secret = (string) get_config('local_bulksmtp', 'unsubscribesecret');
        if (empty($secret)) {
            $secret = sha1((string)($CFG->dbhost ?? 'moodle') . '|' . (string)($CFG->wwwroot ?? ''));
        }
        $expected = hash_hmac('sha256', $email, $secret);
        return hash_equals($expected, (string)$token);
    }
}
