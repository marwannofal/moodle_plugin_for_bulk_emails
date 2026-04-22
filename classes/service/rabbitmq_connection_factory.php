<?php
namespace local_bulksmtp\service;

defined('MOODLE_INTERNAL') || die();

final class rabbitmq_connection_factory {

    public static function is_enabled(): bool {
        return (string)get_config('local_bulksmtp', 'transportmode') === 'rabbitmq';
    }

    public static function get_queue_name(): string {
        $queue = trim((string)get_config('local_bulksmtp', 'rabbitmqqueue'));
        return $queue !== '' ? $queue : 'moodle.local_bulksmtp';
    }

    public static function get_prefetch_count(): int {
        $prefetch = (int)get_config('local_bulksmtp', 'rabbitmqprefetch');
        return $prefetch > 0 ? $prefetch : 50;
    }

    public static function bootstrap_library(): void {
        global $CFG;

        $autoloads = [
            $CFG->dirroot . '/local/bulksmtp/vendor/autoload.php',
            $CFG->libdir . '/php-amqplib/vendor/autoload.php',
        ];

        foreach ($autoloads as $autoload) {
            if (is_readable($autoload)) {
                require_once($autoload);
                break;
            }
        }

        if (!class_exists('PhpAmqpLib\\Connection\\AMQPStreamConnection')) {
            throw new \moodle_exception(
                'RabbitMQ library not found. Install php-amqplib under local/bulksmtp/vendor or provide a site-level autoloader.'
            );
        }
    }

    public static function create_connection(): \PhpAmqpLib\Connection\AMQPStreamConnection {
        self::bootstrap_library();

        $host = trim((string)get_config('local_bulksmtp', 'rabbitmqhost'));
        $port = (int)get_config('local_bulksmtp', 'rabbitmqport');
        $user = (string)get_config('local_bulksmtp', 'rabbitmquser');
        $pass = (string)get_config('local_bulksmtp', 'rabbitmqpassword');
        $vhost = (string)get_config('local_bulksmtp', 'rabbitmqvhost');
        $timeout = (int)get_config('local_bulksmtp', 'rabbitmqtimeout');
        $heartbeat = (int)get_config('local_bulksmtp', 'rabbitmqheartbeat');

        if ($host === '') {
            throw new \moodle_exception('RabbitMQ host is empty.');
        }

        if ($port <= 0) {
            $port = 5672;
        }

        if ($vhost === '') {
            $vhost = '/';
        }

        if ($timeout <= 0) {
            $timeout = 3;
        }

        if ($heartbeat < 0) {
            $heartbeat = 0;
        }

        return new \PhpAmqpLib\Connection\AMQPStreamConnection(
            $host,
            $port,
            $user,
            $pass,
            $vhost,
            false,
            'AMQPLAIN',
            null,
            'en_US',
            (float)$timeout,
            (float)$timeout,
            null,
            false,
            $heartbeat
        );
    }

    public static function prepare_channel(\PhpAmqpLib\Connection\AMQPStreamConnection $connection): \PhpAmqpLib\Channel\AMQPChannel {
        $channel = $connection->channel();
        $channel->queue_declare(self::get_queue_name(), false, true, false, false);
        return $channel;
    }
}
