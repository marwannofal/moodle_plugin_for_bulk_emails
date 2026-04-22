<?php
namespace local_bulksmtp\service\recipient_source;

defined('MOODLE_INTERNAL') || die();

/**
 * SOLID: single responsibility = "provide recipients", no sending/logging.
 */
interface recipient_source {
    /**
     * @return \Traversable<array{userid:?int,email:string,fullname:?string}>
     */
    public function get_recipients(): \Traversable;
}
