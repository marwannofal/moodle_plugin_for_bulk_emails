<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Bulk Email (TurboSMTP)';

$string['send'] = 'Send email';
$string['emaillog'] = 'Email log';
$string['campaigns'] = 'Campaigns';
$string['campaign'] = 'Campaign';
$string['newcampaign'] = 'New campaign';

$string['source'] = 'Recipient source';
$string['source_excel'] = 'Upload Excel/CSV';
$string['source_course'] = 'All users in a course';
$string['source_group'] = 'A group in a course';
$string['source_site'] = 'All users in site';

$string['excelfile'] = 'Excel/CSV file';
$string['courseid'] = 'Course ID';
$string['groupid'] = 'Group ID';

$string['subject'] = 'Subject';
$string['fromemail'] = 'From email';
$string['fromname'] = 'From name';
$string['replyto'] = 'Reply-to';
$string['textcontent'] = 'Plain-text content';
$string['htmlcontent'] = 'HTML content';

$string['createsend'] = 'Queue sending';
$string['queued'] = 'Queued';
$string['sending'] = 'Sending';
$string['completed'] = 'Completed';
$string['failed'] = 'Failed';

$string['status'] = 'Status';
$string['total'] = 'Total';
$string['sent'] = 'Sent';
$string['delivered'] = 'Delivered';
$string['bounced'] = 'Bounced';
$string['dropped'] = 'Dropped';
$string['deferred'] = 'Deferred';
$string['opened'] = 'Opened';
$string['clicked'] = 'Clicked';
$string['unsubscribed'] = 'Unsubscribed';
$string['reported'] = 'Spam report';
$string['error'] = 'Error';

$string['settings'] = 'Settings';
$string['consumerkey'] = 'TurboSMTP consumer key';
$string['consumersecret'] = 'TurboSMTP consumer secret';
$string['baseurl'] = 'TurboSMTP base URL';
$string['baseurl_desc'] = 'Use https://api.turbo-smtp.com/api/v2 (or EU: https://api.eu.turbo-smtp.com/api/v2).';
$string['webhooktoken'] = 'Webhook token';
$string['webhooktoken_desc'] = 'Shared secret token checked by webhook.php?token=...';
$string['respectemailstop'] = 'Respect user email stop setting';
$string['respectemailstop_desc'] = 'If enabled, users with emailstop=1 will be skipped.';
$string['batchsize'] = 'Batch size';
$string['batchsize_desc'] = 'How many recipients to send per adhoc task run.';
$string['maxattempts'] = 'Max attempts per recipient';
$string['maxattempts_desc'] = 'How many times a failed recipient can be retried.';
$string['logretentiondays'] = 'Log retention (days)';
$string['logretentiondays_desc'] = 'How long to keep recipient/event logs.';


$string['throttlems'] = 'Throttle (ms)';
$string['throttlems_desc'] = 'Delay between emails (milliseconds). Example: 100 = 10 emails/sec.';

$string['inlinebatch'] = 'Inline batch';
$string['inlinebatch_desc'] = 'How many emails to send immediately after clicking Send.';

$string['inlineseconds'] = 'Inline max seconds';
$string['inlineseconds_desc'] = 'Max seconds to spend sending immediately in the web request.';

$string['enableunsubscribe'] = 'Enable one-click unsubscribe headers';
$string['enableunsubscribe_desc'] = 'Adds List-Unsubscribe + one-click header and provides /local/bulksmtp/unsubscribe.php endpoint. Recommended for deliverability.';

$string['unsubscribesecret'] = 'Unsubscribe secret';
$string['unsubscribesecret_desc'] = 'Secret used to sign unsubscribe URLs. Set a long random string.';



$string['transportmode'] = 'Transport mode';
$string['transportmode_desc'] = 'Use Moodle ad hoc tasks or RabbitMQ workers for bulk delivery.';
$string['transportmode_moodle'] = 'Moodle background tasks';
$string['transportmode_rabbitmq'] = 'RabbitMQ workers';
$string['rabbitmqsettings'] = 'RabbitMQ settings';
$string['rabbitmqsettings_desc'] = 'Used only when transport mode is set to RabbitMQ.';
$string['rabbitmqhost'] = 'RabbitMQ host';
$string['rabbitmqhost_desc'] = 'Hostname or IP of the RabbitMQ server.';
$string['rabbitmqport'] = 'RabbitMQ port';
$string['rabbitmqport_desc'] = 'Default AMQP port is 5672.';
$string['rabbitmquser'] = 'RabbitMQ username';
$string['rabbitmquser_desc'] = 'AMQP username used by the publisher and workers.';
$string['rabbitmqpassword'] = 'RabbitMQ password';
$string['rabbitmqpassword_desc'] = 'AMQP password used by the publisher and workers.';
$string['rabbitmqvhost'] = 'RabbitMQ virtual host';
$string['rabbitmqvhost_desc'] = 'Usually / unless you created a dedicated vhost.';
$string['rabbitmqqueue'] = 'RabbitMQ queue';
$string['rabbitmqqueue_desc'] = 'Durable queue name that holds recipient jobs.';
$string['rabbitmqprefetch'] = 'RabbitMQ prefetch';
$string['rabbitmqprefetch_desc'] = 'How many messages each worker can reserve at once.';
$string['rabbitmqpublishbatch'] = 'RabbitMQ publish batch';
$string['rabbitmqpublishbatch_desc'] = 'How many recipient IDs to fetch from the database per publish chunk.';
$string['rabbitmqtimeout'] = 'RabbitMQ timeout';
$string['rabbitmqtimeout_desc'] = 'Connection and read/write timeout in seconds.';
$string['rabbitmqheartbeat'] = 'RabbitMQ heartbeat';
$string['rabbitmqheartbeat_desc'] = 'AMQP heartbeat in seconds. Use 0 to disable.';
$string['queuedrabbitmq'] = 'Campaign queued to RabbitMQ. Start multiple worker processes to send in parallel.';
