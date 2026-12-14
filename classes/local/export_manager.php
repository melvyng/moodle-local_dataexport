<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Encrypted admin setting for SFTP password and the main export manager class that runs queries and generates files.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\local;

/**
 * Manages the query execution and file generation for each configured query.
 */
class export_manager {
    /** @var array Log entries collected during this run. */
    protected array $log = [];

    /** @var string Temp directory where files are written before transfer. */
    protected string $tempdir;

    /** @var array Query errors collected during this run. */
    protected array $errors = [];

    /**
     * Constructor - sets up a temporary working directory.
     */
    public function __construct() {
        // Use a unique directory per run to avoid filename collisions between executions.
        $this->tempdir = make_temp_directory('local_dataexport/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)));
    }

    /**
     * Run all enabled queries and generate output files.
     *
     * @return array List of fully-qualified local file paths that were generated.
     */
    public function run(): array {
        $generated = [];
        $usedfilenames = [];

        $queries = $this->get_query_definitions();

        foreach ($queries as $key => $def) {
            $enabled  = get_config('local_dataexport', $key . '_enabled');
            $filename = trim((string) get_config('local_dataexport', $key . '_filename'));
            $sql      = trim((string) get_config('local_dataexport', $key . '_sql'));

            if (!$enabled) {
                $this->log(get_string('query_disabled', 'local_dataexport', $key));
                continue;
            }

            if (empty($sql)) {
                $this->log(get_string('query_nosql', 'local_dataexport', $key));
                continue;
            }

            if (empty($filename)) {
                $filename = $key . '_' . date('Ymd_His') . '.txt';
            }

            // Prevent two enabled queries from using the same filename.
            $filenamekey = strtolower($filename);

            if (isset($usedfilenames[$filenamekey])) {
                $message = get_string(
                    'error_duplicate_filename',
                    'local_dataexport',
                    $filename
                );

                $this->errors[] = $message;
                $this->log($message);
                continue;
            }

            $usedfilenames[$filenamekey] = true;

            $this->log("Running query [{$key}]...");

            try {
                $filepath = $this->execute_query_to_file($sql, $filename);
                $generated[] = $filepath;
                $this->log(get_string('query_written', 'local_dataexport', ['key' => $key, 'path' => $filepath]));
            } catch (\Throwable $e) {
                $message = get_string('query_error', 'local_dataexport', ['key' => $key, 'message' => $e->getMessage()]);
                $this->errors[] = $message;
                $this->log($message);
            }
        }

        return $generated;
    }

    /**
     * Execute a single SQL query and write results to a pipe-delimited TXT file.
     *
     * Output format per row:
     *   FIELD1|FIELD2|FIELD3|!##!
     * With a header row using column names.
     *
     * @param  string $sql      The SQL SELECT query to execute.
     * @param  string $filename Output filename (basename only).
     * @return string           Full path to the generated file.
     * @throws \moodle_exception on DB or file errors.
     */
    protected function execute_query_to_file(string $sql, string $filename): string {
        global $DB;

        // Validate SQL — only a single SELECT statement is allowed.
        $sql = trim($sql);

        // Remove one optional trailing semicolon.
        if (str_ends_with($sql, ';')) {
            $sql = rtrim(substr($sql, 0, -1));
        }

        // Reject empty queries.
        if ($sql === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_select_only', 'local_dataexport')
            );
        }

        // Reject multiple statements or embedded semicolons.
        // This intentionally also rejects semicolons inside string literals.
        if (strpos($sql, ';') !== false) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_forbidden_sql', 'local_dataexport')
            );
        }

        // Only SELECT statements are permitted.
        if (!preg_match('/^SELECT\b/i', $sql)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_select_only', 'local_dataexport')
            );
        }

        // Reject SQL operations that must not be used in exports.
        $forbidden = '/\b(ALTER|CREATE|DELETE|DROP|EXEC|EXECUTE|GRANT|'
            . 'INSERT|INTO|LOCK|REINDEX|REVOKE|SET|TRUNCATE|UPDATE|'
            . 'VACUUM|CALL|DO|LOAD|OUTFILE|DUMPFILE)\b/i';

        if (preg_match($forbidden, $sql)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_forbidden_sql', 'local_dataexport')
            );
        }

        // Reject SELECT statements that request shared row locks.
        if (preg_match('/\bFOR\s+SHARE\b/i', $sql)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_forbidden_sql', 'local_dataexport')
            );
        }

        // Ensure the output filename cannot contain directory traversal.
        $filename = trim($filename);

        if (
            $filename === ''
            || $filename !== basename($filename)
            || preg_match('/[^a-zA-Z0-9._-]/', $filename)
            || $filename === '.'
            || $filename === '..'
        ) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('error_invalid_filename', 'local_dataexport')
            );
        }

        $filepath = $this->tempdir . '/' . $filename;

        // Execute the query and write the output file.
        $rs = null;
        $handle = false;
        $headerwritten = false;
        $rowcount = 0;
        $completed = false;

        try {
            $rs = $DB->get_recordset_sql($sql);

            $handle = fopen($filepath, 'wb');

            if ($handle === false) {
                throw new \moodle_exception(
                    'generalexceptionmessage',
                    'error',
                    '',
                    get_string('error_cannot_open_file', 'local_dataexport', $filepath)
                );
            }

            foreach ($rs as $row) {
                $fields = (array) $row;

                // Write header row on first record.
                if (!$headerwritten) {
                    $headers = array_map(
                        fn($header): string => strtoupper($this->sanitize_export_field($header)),
                        array_keys($fields)
                    );

                    $header = implode('|', $headers) . '|!##!';
                    $this->write_file_line($handle, $header);
                    $headerwritten = true;
                }

                // Write data row.
                $values = array_map(
                    fn($value): string => $this->sanitize_export_field($value),
                    array_values($fields)
                );

                $line = implode('|', $values) . '|!##!';

                $this->write_file_line($handle, $line);
                $rowcount++;
            }
            $completed = true;
        } finally {
            // Always close the database recordset.
            if ($rs !== null) {
                $rs->close();
            }

            // Always close the file handle.
            if (is_resource($handle)) {
                fclose($handle);
            }

            // Remove incomplete files when query execution or writing fails.
            if (!$completed && is_file($filepath)) {
                @unlink($filepath);
            }
        }

        if (!$headerwritten) {
            // Query returned no rows — write an empty file (no header).
            $this->log(get_string('query_no_rows', 'local_dataexport'));
        } else {
            $this->log(get_string('query_rows_exported', 'local_dataexport', $rowcount));
        }

        return $filepath;
    }

    /**
     * Normalize an exported field to preserve the pipe-delimited record structure.
     *
     * Embedded delimiters and line breaks are replaced with spaces so that
     * every SQL result field produces exactly one output field.
     *
     * @param mixed $value Original database value.
     * @return string Normalized field value.
     */
    protected function sanitize_export_field($value): string {
        $value = (string) ($value ?? '');

        // Remove null bytes.
        $value = str_replace("\0", '', $value);

        // Replace line breaks and tabs with spaces.
        $value = str_replace(
            ["\r\n", "\r", "\n", "\t"],
            ' ',
            $value
        );

        // Replace embedded delimiters to preserve the expected field count.
        $value = str_replace('|', ' ', $value);

        return $value;
    }

    /**
     * Write a complete line to an output file.
     *
     * Handles partial writes and throws an exception if writing fails.
     *
     * @param resource $handle File handle.
     * @param string $line Line content without the newline character.
     * @return void
     * @throws \moodle_exception If the complete line cannot be written.
     */
    protected function write_file_line($handle, string $line): void {
        $line .= "\n";
        $length = strlen($line);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($handle, substr($line, $written));

            if ($result === false || $result === 0) {
                throw new \moodle_exception(
                    'generalexceptionmessage',
                    'error',
                    '',
                    get_string('error_file_write', 'local_dataexport')
                );
            }

            $written += $result;
        }
    }

    /**
     * Return query execution errors.
     *
     * @return array
     */
    public function get_errors(): array {
        return $this->errors;
    }

    /**
     * Delete files that were transferred successfully.
     *
     * Failed or untransferred files are deliberately retained for troubleshooting.
     *
     * @param array $filepaths Local file paths to remove.
     * @return void
     */
    public function cleanup_files(array $filepaths): void {
        foreach ($filepaths as $filepath) {
            if (!is_file($filepath)) {
                continue;
            }
            if (!@unlink($filepath)) {
                $this->log(get_string('cleanup_file_failed', 'local_dataexport', $filepath));
                continue;
            }
            $this->log(get_string('cleanup_file_deleted', 'local_dataexport', basename($filepath)));
        }

        // Remove this run's directory only if it is now empty.
        if (is_dir($this->tempdir)) {
            @rmdir($this->tempdir);
        }
    }

    /**
     * Returns the ordered list of query slot definitions.
     * Add new query slots here to extend the plugin with more queries.
     *
     * @return array  Keyed array of ['label' => string] indexed by config key prefix.
     */
    public function get_query_definitions(): array {
        return [
            'query1' => ['label' => 'Query 1'],
            'query2' => ['label' => 'Query 2'],
            'query3' => ['label' => 'Query 3'],
            'query4' => ['label' => 'Query 4'],
            'query5' => ['label' => 'Query 5'],
            // To add a 6th query, simply add: 'query6' => ['label' => 'Query 6'],
            // and add the matching settings in settings.php.
        ];
    }

    /**
     * Append a message to the internal log.
     *
     * @param string $message
     */
    public function log(string $message): void {
        $ts = date('Y-m-d H:i:s');
        $this->log[] = "[{$ts}] {$message}";
    }

    /**
     * Return all accumulated log entries.
     *
     * @return array
     */
    public function get_log(): array {
        return $this->log;
    }

    /**
     * Return the temp directory used for this run.
     *
     * @return string
     */
    public function get_tempdir(): string {
        return $this->tempdir;
    }
}
