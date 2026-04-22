<?php
define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params([
    'limit' => 0,
    'sleep' => 2,
    'help' => false,
], [
    'h' => 'help',
]);

if (!empty($options['help'])) {
    $help = "RabbitMQ worker for local_bulksmtp.

Options:
--limit=NUMBER   Stop after processing NUMBER messages. 0 = run forever.
--sleep=SECONDS  Idle sleep when queue is empty. Default 2.
-h, --help       Show this help.
";
    echo $help;
    exit(0);
}

if ((string)get_config('local_bulksmtp', 'transportmode') !== 'rabbitmq') {
    cli_error('local_bulksmtp transport mode is not set to RabbitMQ.');
}

require_once($CFG->dirroot . '/local/bulksmtp/classes/service/rabbitmq_consumer.php');

$consumer = new \local_bulksmtp\service\rabbitmq_consumer();
$consumer->run((int)$options['limit'], max(1, (int)$options['sleep']));
