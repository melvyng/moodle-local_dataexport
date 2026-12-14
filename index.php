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
 * Manual trigger page for data export.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_dataexport\local\export_manager;
use local_dataexport\local\sftp_transfer;

// Must be a site admin or have the capability.
require_login();
$context = context_system::instance();
require_capability('local/dataexport:runexport', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/dataexport/index.php'));
$PAGE->set_title(get_string('admin_page_title', 'local_dataexport'));
$PAGE->set_heading(get_string('admin_page_title', 'local_dataexport'));
$PAGE->set_pagelayout('admin');

$action = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = optional_param('action', '', PARAM_ALPHA);
}

$log     = [];
$result  = null;

if ($action === 'run') {
    global $USER;

    require_sesskey();

    $eventdata = [
        'context' => $context,
        'userid' => $USER->id,
    ];

    \local_dataexport\event\export_started::create($eventdata)->trigger();

    $manager = null;
    $sftp = null;

    try {
        // Generate the export files.
        $manager = new export_manager();
        $filepaths = $manager->run();

        $log = array_merge($log, $manager->get_log());

        if (empty($filepaths)) {
            $manager->cleanup_files([]);

            $result = 'error';

            if (empty($manager->get_errors())) {
                $log[] = get_string('no_queries_enabled', 'local_dataexport');
            }

            \local_dataexport\event\export_failed::create($eventdata)->trigger();
        } else {
            // Transfer files using phpseclib.
            $sftp = new sftp_transfer();
            $ok = $sftp->transfer($filepaths);

            // Delete only files confirmed as successfully uploaded.
            $successfulfiles = $sftp->get_successful_files();

            if (!empty($successfulfiles)) {
                $manager->cleanup_files($successfulfiles);
            }

            $log = array_merge($log, $sftp->get_log());

            $hasqueryerrors = !empty($manager->get_errors());

            if ($ok && !$hasqueryerrors) {
                $result = 'success';

                \local_dataexport\event\export_completed::create($eventdata)->trigger();
            } else {
                $result = 'partial';

                \local_dataexport\event\export_failed::create($eventdata)->trigger();
            }
        }
    } catch (\Throwable $e) {
        // Preserve cleanup behavior if some files were already uploaded.
        if ($manager !== null && $sftp !== null) {
            $successfulfiles = $sftp->get_successful_files();

            if (!empty($successfulfiles)) {
                $manager->cleanup_files($successfulfiles);
            }

            $log = array_merge($log, $sftp->get_log());
        }

        $log[] = get_string(
            'error_prefix',
            'local_dataexport',
            $e->getMessage()
        );

        $result = 'error';

        \local_dataexport\event\export_failed::create($eventdata)->trigger();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('admin_page_title', 'local_dataexport'));
echo html_writer::tag('p', get_string('admin_page_description', 'local_dataexport'));

// Show result banner.
if ($result === 'success') {
    echo $OUTPUT->notification(get_string('export_success', 'local_dataexport'), 'success');
} else if ($result === 'partial') {
    echo $OUTPUT->notification(get_string('export_partial', 'local_dataexport'), 'warning');
} else if ($result === 'error') {
    echo $OUTPUT->notification(get_string('export_failed', 'local_dataexport'), 'error');
}

// Run export button using POST and sesskey.
$runurl = new moodle_url('/local/dataexport/index.php');

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => $runurl->out(false),
]);

echo html_writer::empty_tag('input', [
    'type' => 'hidden',
    'name' => 'action',
    'value' => 'run',
]);

echo html_writer::empty_tag('input', [
    'type' => 'hidden',
    'name' => 'sesskey',
    'value' => sesskey(),
]);

echo html_writer::tag(
    'button',
    get_string('run_export', 'local_dataexport'),
    [
        'type' => 'submit',
        'class' => 'btn btn-primary',
    ]
);

echo html_writer::end_tag('form');

// Show log if there's anything.
if (!empty($log)) {
    echo $OUTPUT->heading(get_string('export_log', 'local_dataexport'), 4);

    $loghtml = implode("\n", $log);

    echo html_writer::tag('pre', s($loghtml), [
        'class' => 'well local-dataexport-log',
    ]);
}

// Link to settings.
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_dataexport_settings']);
echo html_writer::tag(
    'p',
    html_writer::link($settingsurl, get_string('settings_link', 'local_dataexport', get_string('pluginname', 'local_dataexport')))
);

echo $OUTPUT->footer();
