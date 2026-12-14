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
 * Scheduled task for data export.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\task;

use local_dataexport\local\export_manager;
use local_dataexport\local\sftp_transfer;

/**
 * Scheduled task: run enabled queries and transfer files.
 */
class export_task extends \core\task\scheduled_task {
    /**
     * Return task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_export', 'local_dataexport');
    }

    /**
     * Execute export and notify site administrators on any failure.
     *
     * @return void
     */
    public function execute(): void {
        global $USER;

        mtrace('local_dataexport: Starting export task...');

        $context = \context_system::instance();

        $eventdata = [
            'context' => $context,
            'userid' => $USER->id,
        ];

        \local_dataexport\event\export_started::create($eventdata)->trigger();

        $manager = null;
        $sftp = null;
        $errors = [];
        $filepaths = [];

        try {
            // Generate export files.
            $manager = new export_manager();
            $filepaths = $manager->run();

            $errors = $manager->get_errors();

            foreach ($manager->get_log() as $entry) {
                mtrace($entry);
            }

            if (empty($filepaths)) {
                if (empty($errors)) {
                    mtrace('local_dataexport: No enabled queries produced files.');
                    $manager->cleanup_files([]);
                    \local_dataexport\event\export_completed::create($eventdata)->trigger();
                    return;
                }

                throw new \moodle_exception(
                    'generalexceptionmessage',
                    'error',
                    '',
                    implode("\n", $errors)
                );
            }

            // Transfer files.
            $sftp = new sftp_transfer();
            $transferok = $sftp->transfer($filepaths);

            foreach ($sftp->get_log() as $entry) {
                mtrace($entry);
            }

            // Clean up successfully uploaded files only.
            $successfulfiles = $sftp->get_successful_files();

            if (!empty($successfulfiles)) {
                $manager->cleanup_files($successfulfiles);
            }

            if (!$transferok) {
                $errors[] = get_string('sftp_transfer_incomplete', 'local_dataexport');
            }

            if (!empty($errors)) {
                throw new \moodle_exception(
                    'generalexceptionmessage',
                    'error',
                    '',
                    implode("\n", $errors)
                );
            }

            \local_dataexport\event\export_completed::create($eventdata)->trigger();

            mtrace('local_dataexport: Export task completed successfully.');
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();

            // Preserve cleanup of files already uploaded if transfer failed.
            if ($manager !== null && $sftp !== null) {
                $successfulfiles = $sftp->get_successful_files();

                if (!empty($successfulfiles)) {
                    $manager->cleanup_files($successfulfiles);
                }

                foreach ($sftp->get_log() as $entry) {
                    mtrace($entry);
                }
            }

            mtrace('local_dataexport: ERROR: ' . $e->getMessage());

            \local_dataexport\event\export_failed::create($eventdata)->trigger();

            $this->notify_site_administrators($errors);

            mtrace('local_dataexport: Failure notification processed.');

            // Rethrow so Moodle records the scheduled task as failed.
            throw $e;
        }
    }


    /**
     * Send an in-Moodle notification to all active site administrators.
     *
     * @param array $errors Error messages.
     * @return void
     */
    protected function notify_site_administrators(array $errors): void {
        $admins = get_admins();
        if (empty($admins)) {
            mtrace('local_dataexport: WARNING: No site administrators were found for notification.');
            return;
        }

        $body = get_string('notification_intro', 'local_dataexport') . "\n\n"
            . implode("\n", $errors) . "\n\n"
            . get_string('notification_footer', 'local_dataexport');

        // Keep notification payloads reasonably sized.
        $body = \core_text::substr($body, 0, 12000);

        foreach ($admins as $admin) {
            if (!empty($admin->deleted) || !empty($admin->suspended)) {
                continue;
            }

            $message = new \core\message\message();
            $message->component = 'local_dataexport';
            $message->name = 'exportfailure';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string('notification_subject', 'local_dataexport');
            $message->fullmessage = $body;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = get_string('notification_smallmessage', 'local_dataexport');
            $message->notification = 1;
            $message->contexturl = (new \moodle_url('/local/dataexport/index.php'))->out(false);
            $message->contexturlname = get_string('admin_page_title', 'local_dataexport');

            try {
                message_send($message);
            } catch (\Throwable $e) {
                mtrace('local_dataexport: Could not notify administrator ID ' . $admin->id . ': ' . $e->getMessage());
            }
        }
    }
}
