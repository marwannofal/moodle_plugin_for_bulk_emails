# local_bulksmtp

Bulk email plugin for Moodle with two delivery modes:

1. **Moodle background tasks**
2. **RabbitMQ workers** for parallel delivery

This plugin sends mail through **Moodle's configured outgoing mail transport**. RabbitMQ does **not** send email by itself; it only distributes recipient jobs to multiple workers.

If Moodle is configured to use TurboSMTP, SMTP relay, Microsoft 365, Google Workspace SMTP, Postfix, or any other valid outgoing mail server, this plugin will use that transport.

---

## What this plugin does

`local_bulksmtp` lets administrators or managers create email campaigns from Moodle and send them to a large number of recipients.

Supported recipient sources:

- **Upload Excel/CSV**
- **All users in a course**
- **A group in a course**
- **All users in the site**

Main features:

- Campaign creation and queueing
- Recipient-level logs
- Retry support for failed recipients
- Optional unsubscribe headers and endpoint
- Optional webhook endpoint for delivery/engagement updates
- RabbitMQ fan-out mode for higher throughput
- Fallback to Moodle background tasks if RabbitMQ is not used

---

## How delivery works

### Mode 1: Moodle background tasks

In this mode the plugin:

- creates a campaign row
- inserts recipient rows into Moodle DB
- queues a Moodle ad hoc task
- optionally sends a small inline batch immediately after clicking **Send**
- continues delivery through Moodle cron/ad hoc processing

### Mode 2: RabbitMQ workers

In this mode the plugin:

- creates a campaign row
- inserts recipient rows into Moodle DB
- publishes **one RabbitMQ message per recipient**
- lets many CLI workers consume jobs in parallel
- each worker claims a recipient, sends the email, then updates the recipient record/status

Important:

- RabbitMQ improves **parallelism and throughput**
- the actual email speed still depends heavily on the SMTP provider and the server

---

## Requirements

### Moodle / PHP

- A working Moodle installation
- PHP CLI must be available
- Use the **same PHP version for the worker that your Moodle instance uses**
- If your Moodle runs on PHP 8.1, use `php8.1` explicitly in worker and Composer commands

### Moodle outgoing mail

This plugin uses Moodle's outgoing mail settings:

**Site administration → Server → Email → Outgoing mail configuration**

Make sure these are already working before enabling this plugin.

### RabbitMQ mode only

If you use RabbitMQ mode, you need:

- RabbitMQ server
- Erlang/OTP (installed with RabbitMQ packages)
- PHP AMQP client library: `php-amqplib/php-amqplib`
- `mbstring` PHP extension for the PHP version used by Composer/worker
- A process manager such as **Supervisor**

---

## Capabilities

This plugin defines these capabilities:

- `local/bulksmtp:send`
- `local/bulksmtp:viewlog`

By default, the **manager** role is allowed.

---

## Plugin pages

After installation you will see:

- **Send email**
- **Email log**
- **Settings**

Under:

**Site administration → Plugins → Local plugins → Bulk Email (TurboSMTP)**

---

## Installation

### 1) Put the plugin in Moodle

Copy the plugin folder to:

```text
moodle/local/bulksmtp
```

Example:

```bash
cd /var/www/html/local
unzip bulksmtp_rabbitmq_ready.zip
mv bulksmtp_rabbitmq_ready bulksmtp
```

Or copy the folder manually.

### 2) Run Moodle upgrade

From Moodle root:

```bash
php8.1 admin/cli/upgrade.php --non-interactive
php8.1 admin/cli/purge_caches.php
```

Adjust `php8.1` if your Moodle uses another PHP version.

---

## Basic Moodle configuration

Before testing bulk sending, make sure Moodle mail itself works.

Check:

- `noreplyaddress`
- `supportemail`
- `supportname`
- outgoing SMTP host/port/user/password
- TLS/SSL settings

The plugin intentionally uses Moodle's configured sender email instead of allowing arbitrary sender emails, to reduce deliverability problems.

---

## Plugin settings

Go to:

**Site administration → Plugins → Local plugins → Bulk Email (TurboSMTP) → Settings**

### Main settings

#### Transport mode

- `Moodle background tasks`
- `RabbitMQ workers`

#### Webhook token

Shared secret checked by:

```text
/local/bulksmtp/webhook.php?token=...
```

#### Respect user email stop setting

If enabled, users with `emailstop = 1` are skipped.

#### Batch size

Used by Moodle ad hoc task mode.

#### Max attempts per recipient

How many times a failed recipient can be retried.

#### Log retention (days)

How long to keep recipient/event logs.

#### Throttle (ms)

Delay between emails in milliseconds.

Example:

- `100` = about 10 emails/second per worker
- `0` = no intentional delay

#### Inline batch

How many emails to send immediately in the web request after clicking **Send**.

#### Inline max seconds

Maximum time spent sending immediately in the web request.

#### Enable one-click unsubscribe headers

Adds List-Unsubscribe headers and uses the unsubscribe endpoint.

#### Unsubscribe secret

Long random secret used to sign unsubscribe URLs.

---

## RabbitMQ settings

Used only when **Transport mode = RabbitMQ workers**.

### Settings fields

- **RabbitMQ host**
- **RabbitMQ port**
- **RabbitMQ username**
- **RabbitMQ password**
- **RabbitMQ virtual host**
- **RabbitMQ queue**
- **RabbitMQ prefetch**
- **RabbitMQ publish batch**
- **RabbitMQ timeout**
- **RabbitMQ heartbeat**

### Recommended starting values

```text
Host: 127.0.0.1
Port: 5672
User: bulksmtp
Password: your-strong-password
Vhost: bulksmtp
Queue: moodle.local_bulksmtp
Prefetch: 50
Publish batch: 500
Timeout: 3
Heartbeat: 30
```

Important:

- If you create a dedicated vhost such as `bulksmtp`, set the plugin vhost to **exactly** `bulksmtp`
- Do **not** leave it as `/` unless the RabbitMQ user has permission on `/`

---

## RabbitMQ installation (Ubuntu example)

Install RabbitMQ using the official RabbitMQ packages/repository approach you prefer.

Then verify it is running:

```bash
sudo systemctl enable --now rabbitmq-server
sudo systemctl status rabbitmq-server
```

### Create a dedicated RabbitMQ vhost and user

```bash
sudo rabbitmqctl add_vhost bulksmtp
sudo rabbitmqctl add_user bulksmtp 'StrongPasswordHere!'
sudo rabbitmqctl set_permissions -p bulksmtp bulksmtp ".*" ".*" ".*"
sudo rabbitmqctl list_users
sudo rabbitmqctl list_vhosts
```

Use those same credentials in the plugin settings.

---

## Install the RabbitMQ PHP library inside the plugin

This plugin expects the RabbitMQ client library to be autoloadable.

Recommended location:

```text
local/bulksmtp/vendor/autoload.php
```

### Install `mbstring` first if needed

For PHP 8.1 example:

```bash
sudo apt install php8.1-mbstring
```

### Install Composer package inside the plugin directory

From the plugin directory:

```bash
cd /var/www/html/local/bulksmtp
php8.1 /usr/bin/composer require php-amqplib/php-amqplib
```

Or:

```bash
cd /var/www/html/local/bulksmtp
php8.1 /usr/bin/composer install --no-dev
```

Verify:

```bash
php8.1 -m | grep mbstring
ls -l /var/www/html/local/bulksmtp/vendor/autoload.php
```

Expected:

- `mbstring` appears in the module list
- `vendor/autoload.php` exists

Important:

- Use the same PHP version as Moodle when running Composer for this plugin
- Avoid plain `php` if the system default points to another PHP version

---

## Manual worker test

Before using Supervisor, always test the worker manually.

From Moodle root:

```bash
php8.1 admin/cli/purge_caches.php
php8.1 /var/www/html/local/bulksmtp/cli/rabbitmq_worker.php --limit=1
```

Expected result:

- no exception output
- worker exits cleanly if queue is empty

If you see RabbitMQ errors, check:

- vhost value
- username/password
- queue settings
- vendor/autoload exists
- PHP version and `mbstring`

---

## Supervisor configuration

Use Supervisor to keep multiple workers running continuously.

### Install Supervisor

```bash
sudo apt install supervisor
```

### Example Supervisor config

Create:

```text
/etc/supervisor/conf.d/bulksmtp-rabbitmq.conf
```

Use this:

```ini
[program:bulksmtp_rabbitmq]
directory=/var/www/html/local/bulksmtp
command=/usr/bin/php8.1 /var/www/html/local/bulksmtp/cli/rabbitmq_worker.php --sleep=1
process_name=%(program_name)s_%(process_num)02d
numprocs=8
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/supervisor/bulksmtp_rabbitmq_%(process_num)02d.log
stdout_logfile_maxbytes=20MB
stdout_logfile_backups=10
```

Important:

- use **`/usr/bin/php8.1`** or your actual Moodle PHP version
- do not use plain `php` unless you are absolutely sure it points to the correct version

### Load Supervisor config

```bash
sudo mkdir -p /var/log/supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart bulksmtp_rabbitmq:*
sudo supervisorctl status
```

---

## Worker scaling guidance

Start small, then increase.

Recommended order:

- `numprocs=8`
- then `16`
- then `32` if the server and SMTP provider handle it well

Do not jump blindly to huge values like `500`.

Why:

- more workers increase DB load
- more workers increase SMTP concurrency
- more workers increase PHP process count
- provider throttling often becomes the real bottleneck

### How to know scaling is healthy

Good signs:

- all workers stay `RUNNING`
- `messages_ready` keeps falling
- `messages_unacknowledged` stays around the number of active workers and eventually clears
- queue ends at `0 / 0`
- campaign `sent` count keeps increasing
- CPU/RAM stay healthy

Bad signs:

- workers go `BACKOFF`
- queue stalls
- `messages_unacknowledged` stays stuck for a long time
- provider starts temp-failing or deferring mail
- DB load becomes too high

---

## Monitoring commands

### Check workers

```bash
sudo supervisorctl status
```

### Check RabbitMQ queue on the correct vhost

```bash
sudo rabbitmqctl list_queues -p bulksmtp name messages_ready messages_unacknowledged
```

Example interpretation:

- `messages_ready` = messages waiting in queue
- `messages_unacknowledged` = messages reserved by workers but not yet acknowledged

### Watch worker logs

```bash
tail -f /var/log/supervisor/bulksmtp_rabbitmq_00.log
```

### Watch server load

```bash
top
```

---

## Testing strategy

### A) Functional test

Send to a few real users first.

This proves:

- plugin works
- SMTP works
- worker flow works
- status/log updates work

### B) Load test without real delivery

Use a local SMTP catch server like Mailpit.

This proves:

- queue throughput
- worker performance
- DB update behavior
- plugin scalability

### C) Real throughput test

Use plus-addressing or a catch-all domain if you need many unique email addresses.

Examples:

```text
user+load0001@gmail.com
user+load0002@gmail.com
user+load0003@gmail.com
```

or a catch-all domain:

```text
load0001@yourdomain.com
load0002@yourdomain.com
```

---

## Sending workflow

1. Open **Send email** page
2. Choose recipient source
3. Fill subject/content
4. Click **Queue sending**
5. In RabbitMQ mode, recipient jobs are published to the queue
6. Workers consume them and update logs/statuses
7. View campaign progress in the **Email log** page

---

## Recipient sources

### Upload Excel/CSV

Accepted types:

- `.xlsx`
- `.xls`
- `.csv`

### All users in a course

Requires `courseid`

### A group in a course

Requires:

- `courseid`
- `groupid`

### All users in the site

Targets all site users subject to plugin logic/settings

---

## Webhooks

Webhook endpoint:

```text
https://YOUR_MOODLE/local/bulksmtp/webhook.php?token=YOURTOKEN
```

Use the configured token in plugin settings.

This can be used for provider-side delivery and engagement updates depending on your SMTP/service integration.

---

## Unsubscribe support

If enabled, the plugin adds one-click unsubscribe headers and uses:

```text
/local/bulksmtp/unsubscribe.php
```

Set a strong random value in **Unsubscribe secret**.

This is recommended for deliverability and user experience.

---

## Scheduled maintenance task

The plugin includes a scheduled task for purging old logs:

- task class: `local_bulksmtp\task\purge_old_logs_task`
- schedule: random minute at hour `3` daily

Log retention duration is controlled by the plugin setting.

---

## Recommended production settings

### For RabbitMQ mode

Suggested baseline:

```text
Transport mode: RabbitMQ workers
RabbitMQ prefetch: 50
RabbitMQ publish batch: 500
Throttle (ms): 0 to 10 for testing, or higher if provider needs slower pacing
Inline batch: 0
Inline max seconds: 0 or 1
Max attempts per recipient: 3
Log retention (days): 90
```

Notes:

- `Inline batch` and `Inline max seconds` matter mainly for Moodle-task mode, not RabbitMQ mode
- `Throttle (ms)` still affects per-worker pacing
- If provider starts throttling, increase throttle and/or reduce workers

---

## Troubleshooting

### 1) `transport mode is not set to RabbitMQ`

Cause:

- plugin setting still uses Moodle mode

Fix:

- switch **Transport mode** to **RabbitMQ workers**
- purge caches

### 2) `RabbitMQ library not found`

Cause:

- `local/bulksmtp/vendor/autoload.php` missing
- `php-amqplib` not installed in the plugin folder

Fix:

```bash
cd /var/www/html/local/bulksmtp
php8.1 /usr/bin/composer require php-amqplib/php-amqplib
```

### 3) Composer says `ext-mbstring` is missing

Cause:

- `mbstring` not enabled for the PHP version used by Composer

Fix:

```bash
sudo apt install php8.1-mbstring
```

Use your actual PHP version.

### 4) `NOT_ALLOWED - access to vhost '/' refused for user 'bulksmtp'`

Cause:

- plugin vhost is set to `/`
- RabbitMQ user only has access to another vhost such as `bulksmtp`

Fix:

- set plugin vhost to `bulksmtp`
- or grant permissions on `/`

Preferred fix: use a dedicated vhost and set the plugin to that exact value.

### 5) Supervisor workers go `BACKOFF`

Cause may be:

- worker command uses wrong PHP version
- RabbitMQ auth/vhost issue
- library missing
- class loading failure

Fix:

- run worker manually first
- confirm it works before using Supervisor
- use explicit PHP version in the Supervisor command

### 6) Old log messages are confusing

If your log file contains old errors, clear it or use per-worker logs.

Example:

```bash
truncate -s 0 /var/log/supervisor/bulksmtp_rabbitmq_00.log
```

### 7) Queue command shows no queue

Make sure you query the correct vhost:

```bash
sudo rabbitmqctl list_queues -p bulksmtp name messages_ready messages_unacknowledged
```

---

## Architecture summary

### Key classes

- `classes/service/campaign_service.php`
- `classes/service/moodle_mail_sender.php`
- `classes/service/rabbitmq_connection_factory.php`
- `classes/service/rabbitmq_publisher.php`
- `classes/service/rabbitmq_consumer.php`
- `classes/task/send_campaign_task.php`
- `cli/rabbitmq_worker.php`

### Data flow in RabbitMQ mode

1. campaign is created
2. recipient rows are inserted into Moodle DB
3. publisher pushes one durable AMQP message per recipient
4. worker pulls one message
5. worker claims recipient from DB
6. worker sends email using Moodle mail flow
7. worker updates recipient/campaign status
8. worker acknowledges the AMQP message

---

## Example operational checklist

### First-time setup

1. Install plugin
2. Run Moodle upgrade
3. Confirm Moodle outgoing mail works
4. Install RabbitMQ
5. Create RabbitMQ vhost/user
6. Install `php-amqplib` inside `local/bulksmtp`
7. Set plugin to RabbitMQ mode
8. Set correct RabbitMQ credentials and vhost
9. Test worker manually
10. Configure Supervisor
11. Start with 8 workers
12. Monitor queue and logs

### Before sending a large campaign

1. Check Supervisor status
2. Check RabbitMQ queue command works on the right vhost
3. Confirm SMTP provider is healthy
4. Send a small functional test
5. Then send the larger campaign

### After sending

1. Confirm queue reached `0 / 0`
2. Confirm workers remain `RUNNING`
3. Review campaign log
4. Check for provider failures, bounces, or deferred mail

---

## Useful commands

### Manual worker

```bash
php8.1 /var/www/html/local/bulksmtp/cli/rabbitmq_worker.php --limit=1
php8.1 /var/www/html/local/bulksmtp/cli/rabbitmq_worker.php --sleep=1
```

### Supervisor

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart bulksmtp_rabbitmq:*
sudo supervisorctl status
```

### Queue status

```bash
sudo rabbitmqctl list_queues -p bulksmtp name messages_ready messages_unacknowledged
```

### Purge Moodle caches

```bash
php8.1 /var/www/html/admin/cli/purge_caches.php
```

### Moodle upgrade

```bash
php8.1 /var/www/html/admin/cli/upgrade.php --non-interactive
```

---

## Final notes

- RabbitMQ is the **distribution layer**, not the email sender
- Moodle's outgoing mail configuration remains the actual delivery transport
- Always keep the worker PHP version aligned with Moodle
- Always test the worker manually before scaling under Supervisor
- Prefer a dedicated RabbitMQ vhost/user
- Scale worker count gradually and monitor queue, DB, and SMTP behavior

---

## License / project note

This README describes the operational setup and usage of the `local_bulksmtp` Moodle plugin as configured for RabbitMQ-capable bulk delivery.
