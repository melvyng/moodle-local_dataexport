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
 * Admin setting that encrypts textarea values before saving them.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\local;

/**
 * Encrypted textarea admin setting.
 *
 * Encrypts the value before storing it in config_plugins and decrypts it
 * when retrieving it. Uses Moodle's built-in encryption API.
 */
class admin_setting_encryptedtextarea extends \admin_setting_configtextarea {
    /**
     * Encrypt the textarea value before saving it.
     *
     * @param string|null $data Plaintext value.
     * @return string Empty string on success, or an error message.
     */
    public function write_setting($data) {
        if ($data === null || $data === '') {
            return parent::write_setting('');
        }

        try {
            $encrypted = \core\encryption::encrypt($data);
        } catch (\Throwable $e) {
            debugging(
                'Failed to encrypt plugin textarea setting.',
                DEBUG_DEVELOPER
            );

            return get_string(
                'error_encryption_failed',
                'local_dataexport'
            );
        }

        return parent::write_setting($encrypted);
    }

    /**
     * Retrieve and decrypt the textarea value.
     *
     * Never return encrypted or plaintext fallback data when decryption fails.
     *
     * @return string Decrypted value.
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
                'Unable to decrypt plugin textarea setting.',
                DEBUG_DEVELOPER
            );

            throw new \moodle_exception(
                'error_encryption_decrypt_failed',
                'local_dataexport'
            );
        }
    }
}
