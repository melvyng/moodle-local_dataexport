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
 * Plugin settings.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Create the settings page.
    $settings = new admin_settingpage(
        'local_dataexport_settings',
        get_string('pluginname', 'local_dataexport')
    );

    $ADMIN->add('localplugins', $settings);

    // Run Export Now button at the top of the settings page.
    $runurl = new moodle_url('/local/dataexport/index.php');
    $settings->add(new admin_setting_heading(
        'local_dataexport/run_heading',
        get_string('admin_page_title', 'local_dataexport'),
        html_writer::link(
            $runurl,
            get_string('run_export', 'local_dataexport'),
            ['class' => 'btn btn-primary']
        )
    ));

    // SFTP / Remote Transfer Settings.
    $settings->add(new admin_setting_heading(
        'local_dataexport/sftp_heading',
        get_string('settings_sftp_heading', 'local_dataexport'),
        get_string('settings_sftp_heading_desc', 'local_dataexport')
    ));

    // Host.
    $settings->add(new admin_setting_configtext(
        'local_dataexport/sftp_host',
        get_string('sftp_host', 'local_dataexport'),
        get_string('sftp_host_desc', 'local_dataexport'),
        '',
        PARAM_HOST
    ));

    // Port.
    $settings->add(new admin_setting_configtext(
        'local_dataexport/sftp_port',
        get_string('sftp_port', 'local_dataexport'),
        get_string('sftp_port_desc', 'local_dataexport'),
        '22',
        PARAM_INT
    ));

    // Username.
    $settings->add(new admin_setting_configtext(
        'local_dataexport/sftp_username',
        get_string('sftp_username', 'local_dataexport'),
        get_string('sftp_username_desc', 'local_dataexport'),
        '',
        PARAM_TEXT
    ));

    // Authentication method.
    $authoptions = [
        'password'  => get_string('sftp_auth_password', 'local_dataexport'),
        'publickey' => get_string('sftp_auth_publickey', 'local_dataexport'),
    ];
    $settings->add(new admin_setting_configselect(
        'local_dataexport/sftp_auth_method',
        get_string('sftp_auth_method', 'local_dataexport'),
        get_string('sftp_auth_method_desc', 'local_dataexport'),
        'password',
        $authoptions
    ));

    // Password.
    $settings->add(new \local_dataexport\local\admin_setting_encryptedpassword(
        'local_dataexport/sftp_password',
        get_string('sftp_password', 'local_dataexport'),
        get_string('sftp_password_desc', 'local_dataexport'),
        ''
    ));

    // Private Key (textarea).
    $settings->add(new \local_dataexport\local\admin_setting_encryptedtextarea(
        'local_dataexport/sftp_privatekey',
        get_string('sftp_privatekey', 'local_dataexport'),
        get_string('sftp_privatekey_desc', 'local_dataexport'),
        ''
    ));

    // Optional private-key passphrase (encrypted at rest).
    $settings->add(new \local_dataexport\local\admin_setting_encryptedpassword(
        'local_dataexport/sftp_key_passphrase',
        get_string('sftp_key_passphrase', 'local_dataexport'),
        get_string('sftp_key_passphrase_desc', 'local_dataexport'),
        ''
    ));

    // SHA-256 fingerprint of the remote SSH server host key. This is mandatory.
    $settings->add(new admin_setting_configtext(
        'local_dataexport/sftp_host_fingerprint',
        get_string('sftp_host_fingerprint', 'local_dataexport'),
        get_string('sftp_host_fingerprint_desc', 'local_dataexport'),
        '',
        PARAM_TEXT
    ));

    // Remote destination path.
    $settings->add(new admin_setting_configtext(
        'local_dataexport/sftp_remote_path',
        get_string('sftp_remote_path', 'local_dataexport'),
        get_string('sftp_remote_path_desc', 'local_dataexport'),
        '/exports/',
        PARAM_RAW_TRIMMED
    ));

    // Query Settings.
    $settings->add(new admin_setting_heading(
        'local_dataexport/query_heading',
        get_string('settings_query_heading', 'local_dataexport'),
        get_string('settings_query_heading_desc', 'local_dataexport')
    ));

    // Query 1.
    $settings->add(new admin_setting_configcheckbox(
        'local_dataexport/query1_enabled',
        get_string('query1_enabled', 'local_dataexport'),
        get_string('query1_enabled_desc', 'local_dataexport'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_dataexport/query1_filename',
        get_string('query1_filename', 'local_dataexport'),
        get_string('query1_filename_desc', 'local_dataexport'),
        'export_query1.txt',
        PARAM_FILE
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_dataexport/query1_sql',
        get_string('query1_sql', 'local_dataexport'),
        get_string('query1_sql_desc', 'local_dataexport'),
        "",
        PARAM_RAW,
        60,
        10
    ));

    // Query 2.
    $settings->add(new admin_setting_configcheckbox(
        'local_dataexport/query2_enabled',
        get_string('query2_enabled', 'local_dataexport'),
        get_string('query2_enabled_desc', 'local_dataexport'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_dataexport/query2_filename',
        get_string('query2_filename', 'local_dataexport'),
        get_string('query2_filename_desc', 'local_dataexport'),
        'export_query2.txt',
        PARAM_FILE
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_dataexport/query2_sql',
        get_string('query2_sql', 'local_dataexport'),
        get_string('query2_sql_desc', 'local_dataexport'),
        "",
        PARAM_RAW,
        60,
        10
    ));

    // Query 3.
    $settings->add(new admin_setting_configcheckbox(
        'local_dataexport/query3_enabled',
        get_string('query3_enabled', 'local_dataexport'),
        get_string('query3_enabled_desc', 'local_dataexport'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_dataexport/query3_filename',
        get_string('query3_filename', 'local_dataexport'),
        get_string('query3_filename_desc', 'local_dataexport'),
        'export_query3.txt',
        PARAM_FILE
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_dataexport/query3_sql',
        get_string('query3_sql', 'local_dataexport'),
        get_string('query3_sql_desc', 'local_dataexport'),
        "",
        PARAM_RAW,
        60,
        10
    ));

    // Query 4.
    $settings->add(new admin_setting_configcheckbox(
        'local_dataexport/query4_enabled',
        get_string('query4_enabled', 'local_dataexport'),
        get_string('query4_enabled_desc', 'local_dataexport'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_dataexport/query4_filename',
        get_string('query4_filename', 'local_dataexport'),
        get_string('query4_filename_desc', 'local_dataexport'),
        'export_query4.txt',
        PARAM_FILE
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_dataexport/query4_sql',
        get_string('query4_sql', 'local_dataexport'),
        get_string('query4_sql_desc', 'local_dataexport'),
        "",
        PARAM_RAW,
        60,
        10
    ));

    // Query 5.
    $settings->add(new admin_setting_configcheckbox(
        'local_dataexport/query5_enabled',
        get_string('query5_enabled', 'local_dataexport'),
        get_string('query5_enabled_desc', 'local_dataexport'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_dataexport/query5_filename',
        get_string('query5_filename', 'local_dataexport'),
        get_string('query5_filename_desc', 'local_dataexport'),
        'export_query5.txt',
        PARAM_FILE
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_dataexport/query5_sql',
        get_string('query5_sql', 'local_dataexport'),
        get_string('query5_sql_desc', 'local_dataexport'),
        "",
        PARAM_RAW,
        60,
        10
    ));

    // Temporary export file retention.
    $settings->add(new admin_setting_configselect(
        'local_dataexport/retention_days',
        get_string('retention_days', 'local_dataexport'),
        get_string('retention_days_desc', 'local_dataexport'),
        7,
        [
            1 => '1 day',
            3 => '3 days',
            7 => '7 days',
            14 => '14 days',
            30 => '30 days',
        ]
    ));
}
