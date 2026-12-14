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
 * Scheduled task for cleaning expired export files.
 *
 * @package   local_dataexport
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\task;

/**
 * Remove expired temporary export files.
 */
class cleanup_task extends \core\task\scheduled_task {
    /**
     * Return task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_cleanup', 'local_dataexport');
    }

    /**
     * Delete expired files from the plugin's temporary directory.
     *
     * @return void
     */
    public function execute(): void {
        global $CFG;

        mtrace(get_string('cleanup_started', 'local_dataexport'));

        $retentiondays = (int) get_config('local_dataexport', 'retention_days');

        if (!in_array($retentiondays, [1, 3, 7, 14, 30], true)) {
            $retentiondays = 7;
        }

        $root = $CFG->tempdir . '/local_dataexport';

        if (!is_dir($root) || is_link($root)) {
            mtrace(get_string('cleanup_skipped', 'local_dataexport'));
            return;
        }

        $rootreal = realpath($root);
        $tempreal = realpath($CFG->tempdir);

        if (
            $rootreal === false
            || $tempreal === false
            || dirname($rootreal) !== $tempreal
        ) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                'Invalid local_dataexport temporary directory.'
            );
        }

        $cutoff = time() - ($retentiondays * DAYSECS);
        $deleted = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $rootreal,
                \FilesystemIterator::SKIP_DOTS
            ),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();

            // Do not follow or remove symbolic links.
            if (is_link($path)) {
                continue;
            }

            if ($item->isFile()) {
                if ($item->getMTime() < $cutoff) {
                    if (unlink($path)) {
                        $deleted++;
                    } else {
                        debugging(
                            'Could not delete expired export file: ' . $path,
                            DEBUG_NORMAL
                        );
                    }
                }
            } else if ($item->isDir()) {
                // Remove empty directories only.
                if (count(scandir($path)) === 2) {
                    if (!rmdir($path)) {
                        debugging(
                            'Could not remove empty export directory: ' . $path,
                            DEBUG_NORMAL
                        );
                    }
                }
            }
        }

        // Remove the root directory if it is empty.
        if (is_dir($rootreal) && count(scandir($rootreal)) === 2) {
            rmdir($rootreal);
        }

        mtrace(get_string('cleanup_completed', 'local_dataexport', $deleted));
    }
}
