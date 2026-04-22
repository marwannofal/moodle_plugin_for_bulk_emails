<?php
namespace local_bulksmtp\service\recipient_source;

defined('MOODLE_INTERNAL') || die();

final class excel_recipient_source implements recipient_source {

    private string $filepath;

    public function __construct(string $filepath) {
        $this->filepath = $filepath;
    }

    public function get_recipients(): \Traversable {
        global $DB;

        $ext = strtolower(pathinfo($this->filepath, PATHINFO_EXTENSION));

        // Read rows from file.
        if ($ext === 'csv') {
            $rows = $this->read_csv_rows($this->filepath);
        } else if (in_array($ext, ['xlsx', 'xls'], true)) {
            $rows = $this->read_xlsx_rows_safe($this->filepath);
        } else {
            throw new \moodle_exception('Unsupported file type. Please upload CSV or XLSX.');
        }

        if (!$rows) {
            return; // Nothing to yield.
        }

        // Normalize and dedupe by email.
        $map = $this->normalize_rows_by_email($rows); // email => ['fullname' => ...]
        if (!$map) {
            return;
        }

        // Bulk lookup users by email in chunks (fast).
        $emailkeys = array_keys($map);
        $userbyemail = $this->load_users_by_email($emailkeys);

        foreach ($map as $email => $meta) {
            $u = $userbyemail[$email] ?? null;

            $fullname = null;
            if (!empty($meta['fullname'])) {
                $fullname = $meta['fullname'];
            } else if ($u) {
                $fullname = trim($u->firstname . ' ' . $u->lastname);
            }

            yield [
                'userid' => $u ? (int)$u->id : null,
                'email' => $email,
                'fullname' => $fullname,
            ];
        }
    }

    /**
     * CSV reader that returns array rows like:
     * ['email' => 'x@y.com', 'fullname' => 'Name'].
     * Supports header: email, fullname (case-insensitive).
     * If no header, it will attempt to find the email in each row.
     */
    private function read_csv_rows(string $path): array {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new \moodle_exception('Cannot open uploaded CSV file.');
        }

        $rows = [];
        $header = null;

        while (($row = fgetcsv($fh)) !== false) {
            // Skip empty lines.
            if (!$row || (count($row) === 1 && trim((string)$row[0]) === '')) {
                continue;
            }

            if ($header === null) {
                // Detect header: if it contains "email" (case-insensitive), treat as header.
                $maybeheader = array_map(fn($c) => strtolower(trim((string)$c)), $row);
                if (in_array('email', $maybeheader, true)) {
                    $header = $maybeheader;
                    continue;
                }
                // No header: process this row as data.
                $header = []; // empty means no header mode.
            }

            $parsed = $this->parse_row_to_email_fullname($header, $row);
            if ($parsed) {
                $rows[] = $parsed;
            }
        }

        fclose($fh);
        return $rows;
    }

    /**
     * XLSX reader, safe: works only if PhpSpreadsheet is available.
     */
    private function read_xlsx_rows_safe(string $path): array {
        // Moodle installations vary. If PhpSpreadsheet isn't available, force CSV.
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new \moodle_exception('XLSX reader is not available on this server. Please upload CSV instead.');
        }

        $io = '\\PhpOffice\\PhpSpreadsheet\\IOFactory';
        $spreadsheet = $io::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $raw = $sheet->toArray(null, true, true, false); // numeric indexes

        if (!$raw) {
            return [];
        }

        $rows = [];
        $header = null;

        foreach ($raw as $row) {
            // Skip empty.
            $allblank = true;
            foreach ($row as $cell) {
                if (trim((string)$cell) !== '') { $allblank = false; break; }
            }
            if ($allblank) {
                continue;
            }

            if ($header === null) {
                $maybeheader = array_map(fn($c) => strtolower(trim((string)$c)), $row);
                if (in_array('email', $maybeheader, true)) {
                    $header = $maybeheader;
                    continue;
                }
                $header = []; // no header mode
            }

            $parsed = $this->parse_row_to_email_fullname($header, $row);
            if ($parsed) {
                $rows[] = $parsed;
            }
        }

        return $rows;
    }

    /**
     * @param array $header If contains 'email'/'fullname' columns, uses them; otherwise scans row.
     * @return array|null ['email' => string, 'fullname' => ?string]
     */
    private function parse_row_to_email_fullname(array $header, array $row): ?array {
        $email = null;
        $fullname = null;

        // Header mode.
        if (!empty($header)) {
            $emailidx = array_search('email', $header, true);
            if ($emailidx !== false && isset($row[$emailidx])) {
                $email = trim((string)$row[$emailidx]);
            }

            $nameidx = array_search('fullname', $header, true);
            if ($nameidx !== false && isset($row[$nameidx])) {
                $fullname = trim((string)$row[$nameidx]);
            }
        }

        // Fallback: scan for email if not found.
        if (empty($email)) {
            foreach ($row as $cell) {
                $cell = trim((string)$cell);
                if ($cell && validate_email($cell)) {
                    $email = $cell;
                    break;
                }
            }
        }

        $email = trim((string)$email);
        if (!$email || !validate_email($email)) {
            return null;
        }

        return [
            'email' => \core_text::strtolower($email),
            'fullname' => $fullname ?: null,
        ];
    }

    /**
     * Convert to map: email => meta.
     */
    private function normalize_rows_by_email(array $rows): array {
        $out = [];
        foreach ($rows as $r) {
            $email = $r['email'] ?? '';
            if (!$email || !validate_email($email)) {
                continue;
            }
            $email = \core_text::strtolower(trim((string)$email));
            $fullname = isset($r['fullname']) ? trim((string)$r['fullname']) : null;

            // Keep first fullname if provided.
            if (!isset($out[$email])) {
                $out[$email] = ['fullname' => $fullname ?: null];
            } else if (empty($out[$email]['fullname']) && !empty($fullname)) {
                $out[$email]['fullname'] = $fullname;
            }
        }
        return $out;
    }

    /**
     * Bulk load users by email (fast, chunked).
     * @return array email => user record (id, firstname, lastname)
     */
    private function load_users_by_email(array $emails): array {
        global $DB;

        $emails = array_values(array_unique(array_map(
            fn($e) => \core_text::strtolower(trim((string)$e)),
            $emails
        )));

        $out = [];
        $chunksize = 500;

        for ($i = 0; $i < count($emails); $i += $chunksize) {
            $chunk = array_slice($emails, $i, $chunksize);
            if (!$chunk) {
                continue;
            }

            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $sql = "SELECT id, email, firstname, lastname
                      FROM {user}
                     WHERE deleted = 0
                       AND email $insql";
            $records = $DB->get_records_sql($sql, $params);

            foreach ($records as $u) {
                $email = \core_text::strtolower(trim((string)$u->email));
                $out[$email] = $u;
            }
        }

        return $out;
    }
}
