<?php
namespace local_bulksmtp\domain;

defined('MOODLE_INTERNAL') || die();

final class recipient_status {
    public const PENDING = 'pending';
    public const SENT = 'sent'; // Accepted by API (not necessarily delivered).
    public const FAILED = 'failed';

    // From webhook statuses (normalized):
    public const PROCESSED = 'processed';
    public const DELIVERED = 'delivered';
    public const DROPPED = 'dropped';
    public const DEFERRED = 'deferred';
    public const BOUNCED = 'bounced';
    public const OPENED = 'opened';
    public const CLICKED = 'clicked';
    public const UNSUBSCRIBED = 'unsubscribed';
    public const REPORT = 'report';

    public static function normalize_turbosmtp(string $status): string {
        $s = strtoupper(trim($status));
        return match ($s) {
            'PROCESSED' => self::PROCESSED,
            'DELIVERED' => self::DELIVERED,
            'DROPPED' => self::DROPPED,
            'DEFERRED' => self::DEFERRED,
            'BOUNCED' => self::BOUNCED,
            'OPENED' => self::OPENED,
            'CLICKED' => self::CLICKED,
            'UNSUBSCRIBED' => self::UNSUBSCRIBED,
            'REPORT' => self::REPORT,
            default => self::SENT,
        };
    }

    public static function is_terminal(string $status): bool {
        return in_array($status, [self::DELIVERED, self::DROPPED, self::BOUNCED, self::REPORT], true);
    }
}
