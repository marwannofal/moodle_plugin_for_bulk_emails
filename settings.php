<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $category = new admin_category('local_bulksmtp_cat', get_string('pluginname', 'local_bulksmtp'));
    $ADMIN->add('localplugins', $category);

    $ADMIN->add('local_bulksmtp_cat', new admin_externalpage(
        'local_bulksmtp_send',
        get_string('send', 'local_bulksmtp'),
        new moodle_url('/local/bulksmtp/send.php'),
        'local/bulksmtp:send'
    ));

    $ADMIN->add('local_bulksmtp_cat', new admin_externalpage(
        'local_bulksmtp_log',
        get_string('emaillog', 'local_bulksmtp'),
        new moodle_url('/local/bulksmtp/index.php'),
        'local/bulksmtp:viewlog'
    ));

    $settings = new admin_settingpage('local_bulksmtp', get_string('settings', 'local_bulksmtp'));

    $settings->add(new admin_setting_configselect(
        'local_bulksmtp/transportmode',
        get_string('transportmode', 'local_bulksmtp'),
        get_string('transportmode_desc', 'local_bulksmtp'),
        'moodle',
        [
            'moodle' => get_string('transportmode_moodle', 'local_bulksmtp'),
            'rabbitmq' => get_string('transportmode_rabbitmq', 'local_bulksmtp'),
        ]
    ));

    $settings->add(new admin_setting_heading(
        'local_bulksmtp/rabbitmqheading',
        get_string('rabbitmqsettings', 'local_bulksmtp'),
        get_string('rabbitmqsettings_desc', 'local_bulksmtp')
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqhost',
        get_string('rabbitmqhost', 'local_bulksmtp'),
        get_string('rabbitmqhost_desc', 'local_bulksmtp'),
        '127.0.0.1',
        PARAM_HOST
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqport',
        get_string('rabbitmqport', 'local_bulksmtp'),
        get_string('rabbitmqport_desc', 'local_bulksmtp'),
        5672,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmquser',
        get_string('rabbitmquser', 'local_bulksmtp'),
        get_string('rabbitmquser_desc', 'local_bulksmtp'),
        'guest',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_bulksmtp/rabbitmqpassword',
        get_string('rabbitmqpassword', 'local_bulksmtp'),
        get_string('rabbitmqpassword_desc', 'local_bulksmtp'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqvhost',
        get_string('rabbitmqvhost', 'local_bulksmtp'),
        get_string('rabbitmqvhost_desc', 'local_bulksmtp'),
        '/',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqqueue',
        get_string('rabbitmqqueue', 'local_bulksmtp'),
        get_string('rabbitmqqueue_desc', 'local_bulksmtp'),
        'moodle.local_bulksmtp',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqprefetch',
        get_string('rabbitmqprefetch', 'local_bulksmtp'),
        get_string('rabbitmqprefetch_desc', 'local_bulksmtp'),
        50,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqpublishbatch',
        get_string('rabbitmqpublishbatch', 'local_bulksmtp'),
        get_string('rabbitmqpublishbatch_desc', 'local_bulksmtp'),
        500,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqtimeout',
        get_string('rabbitmqtimeout', 'local_bulksmtp'),
        get_string('rabbitmqtimeout_desc', 'local_bulksmtp'),
        3,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/rabbitmqheartbeat',
        get_string('rabbitmqheartbeat', 'local_bulksmtp'),
        get_string('rabbitmqheartbeat_desc', 'local_bulksmtp'),
        30,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/webhooktoken',
        get_string('webhooktoken', 'local_bulksmtp'),
        get_string('webhooktoken_desc', 'local_bulksmtp'),
        '',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_bulksmtp/respectemailstop',
        get_string('respectemailstop', 'local_bulksmtp'),
        get_string('respectemailstop_desc', 'local_bulksmtp'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/batchsize',
        get_string('batchsize', 'local_bulksmtp'),
        get_string('batchsize_desc', 'local_bulksmtp'),
        100,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/maxattempts',
        get_string('maxattempts', 'local_bulksmtp'),
        get_string('maxattempts_desc', 'local_bulksmtp'),
        3,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/logretentiondays',
        get_string('logretentiondays', 'local_bulksmtp'),
        get_string('logretentiondays_desc', 'local_bulksmtp'),
        90,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/throttlems',
        get_string('throttlems', 'local_bulksmtp'),
        get_string('throttlems_desc', 'local_bulksmtp'),
        100,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/inlinebatch',
        get_string('inlinebatch', 'local_bulksmtp'),
        get_string('inlinebatch_desc', 'local_bulksmtp'),
        50,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/inlineseconds',
        get_string('inlineseconds', 'local_bulksmtp'),
        get_string('inlineseconds_desc', 'local_bulksmtp'),
        8,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_bulksmtp/enableunsubscribe',
        get_string('enableunsubscribe', 'local_bulksmtp'),
        get_string('enableunsubscribe_desc', 'local_bulksmtp'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_bulksmtp/unsubscribesecret',
        get_string('unsubscribesecret', 'local_bulksmtp'),
        get_string('unsubscribesecret_desc', 'local_bulksmtp'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $ADMIN->add('local_bulksmtp_cat', $settings);
}
