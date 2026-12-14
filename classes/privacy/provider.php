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
 * Plugin privacy provider.
 *
 * @package    local_dataexport
 * @copyright  2026 Melvyn Gomez (https://openranger.com/)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\privacy;

use core_privacy\local\metadata\collection;

/**
 * Privacy provider for local_dataexport.
 */
class provider implements \core_privacy\local\metadata\provider {
    /**
     * Describe the external location to which export data is sent.
     *
     * @param collection $collection The privacy metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link(
            'sftp',
            [
                'queryresults' => 'privacy:metadata:sftp:queryresults',
            ],
            'privacy:metadata:sftp'
        );

        return $collection;
    }
}
