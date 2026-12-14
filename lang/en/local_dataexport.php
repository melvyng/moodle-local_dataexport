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
 * Language strings for local_dataexport.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['admin_page_description'] = 'Manually trigger export and transfer of data files.';
$string['admin_page_title']       = 'Data Export';
$string['cleanup_completed'] = 'Temporary file cleanup completed. Files deleted: {$a}.';
$string['cleanup_file_deleted'] = 'Deleted local temporary file: {$a}';
$string['cleanup_file_failed'] = 'WARNING: Could not delete local temporary file: {$a}';
$string['cleanup_skipped'] = 'Temporary file cleanup skipped because the export directory does not exist.';
$string['cleanup_started'] = 'Starting expired temporary file cleanup.';
$string['dataexport:runexport'] = 'Manually trigger data export';
$string['error_cannot_open_file'] = 'Could not open output file for writing: {$a}';
$string['error_duplicate_filename'] = 'The filename "{$a}" is already assigned to another enabled query. Each enabled query must have a unique filename.';
$string['error_encryption_decrypt_failed'] = 'The stored encrypted value could not be decrypted. Check the Moodle encryption key and plugin configuration.';
$string['error_encryption_failed'] = 'The value could not be encrypted. The setting was not saved.';
$string['error_encryption_migration_failed'] = 'Failed to migrate encrypted setting: {$a}.';
$string['error_encryption_value_not_encrypted'] = 'A sensitive configuration value is not encrypted. Please complete the plugin upgrade before running exports.';
$string['error_file_write'] = 'An error occurred while writing the export file.';
$string['error_forbidden_sql']   = 'SQL query contains forbidden keywords. Only SELECT queries are allowed.';
$string['error_invalid_filename'] = 'The configured export filename is invalid. Use only letters, numbers, dots, underscores and hyphens.';
$string['error_prefix']             = '[ERROR] {$a}';
$string['error_select_only']     = 'SQL query must start with SELECT.';
$string['event_export_completed'] = 'Data export completed';
$string['event_export_failed'] = 'Data export failed';
$string['event_export_started'] = 'Data export started';
$string['export_failed']          = 'Export failed. See error details below.';
$string['export_log']             = 'Export Log';
$string['export_partial']         = 'Export completed with warnings. Check the log below.';
$string['export_success']         = 'Export completed successfully. Files transferred to remote server.';
$string['messageprovider:exportfailure'] = 'Scheduled data export failures';
$string['no_queries_enabled']     = 'No queries are enabled. Please enable at least one query in the plugin settings.';
$string['notification_footer'] = 'Please review the Data Export plugin configuration and the Moodle scheduled task logs.';
$string['notification_intro'] = 'The scheduled Data Export task encountered one or more errors:';
$string['notification_smallmessage'] = 'The scheduled Data Export task failed. Review the task log.';
$string['notification_subject'] = 'Data Export: scheduled export failed';
$string['pluginname'] = 'Data Export';
$string['privacy:metadata:sftp'] = 'This plugin transfers data selected by administrator-configured SQL queries to an external SFTP server. The destination is configured by the site administrator.';
$string['privacy:metadata:sftp:email'] = 'The Moodle email address may be transferred when included in an export query.';
$string['privacy:metadata:sftp:queryresults'] = 'Query results may contain Moodle user identifiers, usernames, email addresses, academic records, course participation, grades, completion data, and other information selected by the administrator-configured SQL queries. The actual information transferred depends on the configured queries.';
$string['privacy:metadata:sftp:userid'] = 'The Moodle user identifier may be transferred when included in an export query.';
$string['privacy:metadata:sftp:username'] = 'The Moodle username may be transferred when included in an export query.';
$string['query1_enabled']      = 'Enable Query 1';
$string['query1_enabled_desc'] = 'If enabled, Query 1 will be executed and its output file transferred.';
$string['query1_filename']     = 'Query 1 - Output Filename';
$string['query1_filename_desc'] = 'Name of the output TXT file for Query 1 (e.g. completions.txt).';
$string['query1_sql']          = 'Query 1 - SQL';
$string['query1_sql_desc']     = 'The SQL SELECT query for export 1. Column order determines pipe-delimited field order.';
$string['query2_enabled']      = 'Enable Query 2';
$string['query2_enabled_desc'] = 'If enabled, Query 2 will be executed and its output file transferred.';
$string['query2_filename']     = 'Query 2 - Output Filename';
$string['query2_filename_desc'] = 'Name of the output TXT file for Query 2 (e.g. enrollments.txt).';
$string['query2_sql']          = 'Query 2 - SQL';
$string['query2_sql_desc']     = 'The SQL SELECT query for export 2. Column order determines pipe-delimited field order.';
$string['query3_enabled']      = 'Enable Query 3';
$string['query3_enabled_desc'] = 'If enabled, Query 3 will be executed and its output file transferred.';
$string['query3_filename']     = 'Query 3 - Output Filename';
$string['query3_filename_desc'] = 'Name of the output TXT file for Query 3 (e.g. grades.txt).';
$string['query3_sql']          = 'Query 3 - SQL';
$string['query3_sql_desc']     = 'The SQL SELECT query for export 3. Column order determines pipe-delimited field order.';
$string['query4_enabled']      = 'Enable Query 4';
$string['query4_enabled_desc'] = 'If enabled, Query 4 will be executed and its output file transferred.';
$string['query4_filename']     = 'Query 4 - Output Filename';
$string['query4_filename_desc'] = 'Name of the output TXT file for Query 4 (e.g. attendance.txt).';
$string['query4_sql']          = 'Query 4 - SQL';
$string['query4_sql_desc']     = 'The SQL SELECT query for export 4. Column order determines pipe-delimited field order.';
$string['query5_enabled']      = 'Enable Query 5';
$string['query5_enabled_desc'] = 'If enabled, Query 5 will be executed and its output file transferred.';
$string['query5_filename']     = 'Query 5 - Output Filename';
$string['query5_filename_desc'] = 'Name of the output TXT file for Query 5 (e.g. feedback.txt).';
$string['query5_sql']          = 'Query 5 - SQL';
$string['query5_sql_desc']     = 'The SQL SELECT query for export 5. Column order determines pipe-delimited field order.';
$string['query_disabled']        = 'Query [{$a}] is disabled — skipping.';
$string['query_error']           = 'ERROR in query [{$a->key}]: {$a->message}';
$string['query_no_rows']         = 'Warning: query returned 0 rows. Empty file written.';
$string['query_nosql']           = 'Query [{$a}] has no SQL configured — skipping.';
$string['query_rows_exported']   = 'Rows exported: {$a}';
$string['query_written']         = 'Query [{$a->key}] written to: {$a->path}';
$string['retention_days'] = 'Temporary file retention period';
$string['retention_days_desc'] = 'Number of days failed or untransferred export files are retained before automatic deletion.';
$string['run_export']             = 'Run Export Now';
$string['settings_link']            = '⚙ {$a} Settings';
$string['settings_query_heading']     = 'Query Settings';
$string['settings_query_heading_desc'] = 'Configure the SQL queries used to generate export files.';
$string['settings_sftp_heading']     = 'SFTP / Remote Transfer Settings';
$string['settings_sftp_heading_desc'] = 'Configure the remote server where generated files will be transferred.';
$string['sftp_auth_failed']           = 'SSH authentication failed for user \'{$a->username}\' on {$a->host}.';
$string['sftp_auth_method']      = 'Authentication Method';
$string['sftp_auth_method_desc'] = 'Choose how to authenticate with the remote server.';
$string['sftp_auth_method_invalid'] = 'The configured SFTP authentication method is invalid.';
$string['sftp_auth_password']    = 'Password';
$string['sftp_auth_password_start']   = 'Authenticating with password...';
$string['sftp_auth_publickey']   = 'Public Key (SSH)';
$string['sftp_auth_publickey_start']  = 'Authenticating with public key...';
$string['sftp_auth_success']          = 'Authenticated successfully.';
$string['sftp_connect_failed']        = 'Could not connect to {$a->host}:{$a->port}. Check host and port.';
$string['sftp_connecting']            = 'Connecting to {$a->host}:{$a->port}...';
$string['sftp_connection_exception'] = 'SFTP operation failed: {$a}';
$string['sftp_dependency_missing'] = 'phpseclib is not installed in this plugin. Run Composer install in the plugin directory and deploy the generated vendor directory.';
$string['sftp_host']             = 'Remote Host / IP';
$string['sftp_host_desc']        = 'Hostname or IP address of the remote server (e.g. 192.168.1.10 or files.example.com).';
$string['sftp_host_fingerprint'] = 'SSH Server SHA-256 Fingerprint';
$string['sftp_host_fingerprint_desc'] = 'Required host-key fingerprint in OpenSSH format, for example SHA256:base64fingerprint. Obtain it independently from the remote server administrator. The connection is aborted if it does not match.';
$string['sftp_host_fingerprint_invalid'] = 'The SSH server fingerprint format is invalid. Expected SHA256: followed by the 43-character Base64 SHA-256 fingerprint.';
$string['sftp_host_fingerprint_mismatch'] = 'SSH server fingerprint mismatch. Expected: {$a->expected}; received: {$a->actual}. Transfer aborted.';
$string['sftp_host_fingerprint_notset'] = 'The remote SSH server fingerprint is not configured. The connection was refused.';
$string['sftp_host_fingerprint_verified'] = 'Remote SSH server fingerprint verified successfully.';
$string['sftp_host_invalid'] = 'The configured SFTP hostname is invalid.';
$string['sftp_host_notset']           = 'SFTP host is not configured.';
$string['sftp_hostkey_unavailable'] = 'The SSH server did not provide a verifiable public host key. The connection was refused.';
$string['sftp_key_passphrase'] = 'Private Key Passphrase';
$string['sftp_key_passphrase_desc'] = 'Optional passphrase for an encrypted private SSH key. Stored encrypted using Moodle encryption.';
$string['sftp_local_notfound']        = 'ERROR: Local file not found: {$a}';
$string['sftp_local_unreadable']      = 'ERROR: Could not read local file: {$a}';
$string['sftp_not_configured']    = 'SFTP is not fully configured. Please check the plugin settings.';
$string['sftp_password']         = 'Password';
$string['sftp_password_desc']    = 'Password for SFTP authentication. Only used if Authentication Method is set to Password.';
$string['sftp_password_notset']       = 'SFTP password is not configured.';
$string['sftp_port']             = 'Port';
$string['sftp_port_desc']        = 'SSH/SFTP port. Default is 22.';
$string['sftp_port_invalid'] = 'The configured SFTP port must be between 1 and 65535.';
$string['sftp_privatekey']       = 'Private Key';
$string['sftp_privatekey_desc']  = 'Paste the full contents of your private key file (e.g. id_rsa or id_ed25519). Only used if Authentication Method is set to Public Key.';
$string['sftp_privatekey_notset']     = 'Private key is not configured.';
$string['sftp_remote_directory_failed'] = 'Could not create or access remote directory: {$a}';
$string['sftp_remote_path']      = 'Remote Destination Path';
$string['sftp_remote_path_desc'] = 'Absolute path on the remote server where files will be uploaded (e.g. /home/user/exports/).';
$string['sftp_remote_path_invalid'] = 'The configured remote SFTP destination path is invalid.';
$string['sftp_remotepath_creating']   = 'Remote path not found, attempting to create: {$a}';
$string['sftp_subsystem_failed']      = 'Could not initialise SFTP subsystem on {$a}.';
$string['sftp_task_error'] = 'SFTP transfer error: {$a}';
$string['sftp_tcp_established']       = 'TCP connection established.';
$string['sftp_transfer_incomplete'] = 'One or more files could not be transferred.';
$string['sftp_upload_failed']         = 'ERROR: Failed to upload {$a}.';
$string['sftp_upload_ok']             = 'OK: {$a->file} uploaded ({$a->bytes} bytes).';
$string['sftp_upload_size_mismatch'] = 'Upload verification failed for {$a->file}. Local size: {$a->local} bytes; remote size: {$a->remote} bytes.';
$string['sftp_uploading']             = 'Uploading {$a}...';
$string['sftp_username']         = 'Username';
$string['sftp_username_desc']    = 'Username used to connect to the remote server.';
$string['sftp_username_notset']       = 'SFTP username is not configured.';
$string['task_cleanup'] = 'Data Export - Clean expired temporary files';
$string['task_export'] = 'Data Export - Run Queries and Transfer Files';
