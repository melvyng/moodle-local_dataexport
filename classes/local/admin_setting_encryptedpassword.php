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
 * Function to handle encrypted password settings in Moodle admin.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\local;

/**
 * Admin setting that encrypts the value before saving to mdl_config_plugins
 * and decrypts it when reading back, using Moodle's built-in encryption.
 */
class admin_setting_encryptedpassword extends \admin_setting_configpasswordunmask {
    /**
     * Override write_setting to encrypt the password before saving it to the database.
     *
     * @param  string|null $data The plaintext password to be encrypted and saved.
     * @return string|void       The encrypted password to be stored, or void on failure.
     */
    public function write_setting($data) {
        if (!empty($data)) {
            try {
                $data = \core\encryption::encrypt($data);
            } catch (\Throwable $e) {
                debugging(
                    'Failed to encrypt plugin setting.',
                    DEBUG_DEVELOPER
                );

                return get_string(
                    'error_encryption_failed',
                    'local_dataexport'
                );
            }
        }
        return parent::write_setting($data);
    }

    /**
     * Retrieve and decrypt the password setting.
     *
     * Never return plaintext fallback data when decryption fails.
     *
     * @return string Decrypted password.
     * @throws \moodle_exception If the stored value cannot be decrypted.
     */
    public function get_setting() {
        $value = parent::get_setting();

        if ($value === null || $value === '') {
            return '';
        }

        try {
            return \core\encryption::decrypt($value);
        } catch (\Throwable $e) {
            debugging(
                'Unable to decrypt plugin password setting.',
                DEBUG_DEVELOPER
            );

            throw new \moodle_exception(
                'error_encryption_decrypt_failed',
                'local_dataexport'
            );
        }
    }
}
