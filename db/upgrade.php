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
 * Upgrade steps for local_dataexport.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_dataexport.
 *
 * @param int $oldversion Previous plugin version.
 * @return bool
 */
function xmldb_local_dataexport_upgrade($oldversion) {
    if ($oldversion < 2026120901) {
        // Migrate sensitive settings to Moodle encryption.
        $secrets = [
            'sftp_privatekey',
            'sftp_password',
            'sftp_key_passphrase',
        ];

        foreach ($secrets as $name) {
            $value = get_config('local_dataexport', $name);

            // Nothing to migrate.
            if ($value === false || $value === null || $value === '') {
                continue;
            }

            // Moodle 4.5 encryption values start with sodium:.
            if (str_starts_with($value, 'sodium:')) {
                // Validate that the existing encrypted value can be decrypted.
                // Do not silently accept corrupted encrypted values.
                \core\encryption::decrypt($value);

                continue;
            }

            // Legacy plaintext value: encrypt it.
            $encrypted = \core\encryption::encrypt($value);

            // Verify the encrypted result before replacing the original value.
            $decrypted = \core\encryption::decrypt($encrypted);

            if (!hash_equals($value, $decrypted)) {
                throw new \moodle_exception(
                    'error_encryption_migration_failed',
                    'local_dataexport',
                    '',
                    $name
                );
            }

            // Save the encrypted value.
            set_config($name, $encrypted, 'local_dataexport');

            // Verify the value stored in Moodle configuration.
            $stored = get_config('local_dataexport', $name);

            if ($stored !== $encrypted) {
                throw new \moodle_exception(
                    'error_encryption_migration_failed',
                    'local_dataexport',
                    '',
                    $name
                );
            }
        }

        upgrade_plugin_savepoint(
            true,
            2026120901,
            'local',
            'dataexport'
        );
    }

    return true;
}
