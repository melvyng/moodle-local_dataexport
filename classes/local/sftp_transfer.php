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
 * SFTP transfer class using phpseclib 3.
 *
 * @package   local_dataexport
 * @author    Melvyn Gomez - OpenRanger (melvyng@openranger.com)
 * @copyright 2026 Melvyn Gomez (https://openranger.com/)
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dataexport\local;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SFTP;

/**
 * Transfers files using pure-PHP phpseclib and pins the SSH server host-key fingerprint.
 */
class sftp_transfer {
    /** @var array Log entries. */
    protected array $log = [];

    /** @var array Successfully uploaded local file paths. */
    protected array $successfulfiles = [];

    /**
     * Transfer local files to the configured remote server.
     *
     * The SSH host-key fingerprint is verified before user authentication.
     *
     * @param array $filepaths Absolute local file paths.
     * @return bool True when every file was uploaded.
     * @throws \moodle_exception If configuration, dependency, connection or host verification fails.
     */
    public function transfer(array $filepaths): bool {
        global $CFG;

        $autoload = $CFG->dirroot . '/local/dataexport/vendor/autoload.php';
        if (!is_readable($autoload)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_dependency_missing', 'local_dataexport')
            );
        }
        require_once($autoload);

        if (!class_exists(SFTP::class)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_dependency_missing', 'local_dataexport')
            );
        }

        $config = $this->get_config();
        $this->validate_config($config);

        $this->log(get_string('sftp_connecting', 'local_dataexport', [
            'host' => $config['host'],
            'port' => $config['port'],
        ]));

        try {
            // The phpseclib constructor performs the SSH handshake.
            $sftp = new SFTP($config['host'], $config['port'], 15);

            // IMPORTANT: verify the remote host key before sending credentials.
            $this->verify_host_fingerprint($sftp, $config['host_fingerprint']);

            $this->log(get_string('sftp_host_fingerprint_verified', 'local_dataexport'));

            if ($config['auth_method'] === 'publickey') {
                $this->log(get_string('sftp_auth_publickey_start', 'local_dataexport'));
                $privatekey = PublicKeyLoader::load(
                    $config['privatekey'],
                    $config['key_passphrase'] !== '' ? $config['key_passphrase'] : false
                );
                $authenticated = $sftp->login($config['username'], $privatekey);
            } else {
                $this->log(get_string('sftp_auth_password_start', 'local_dataexport'));
                $authenticated = $sftp->login($config['username'], $config['password']);
            }

            if (!$authenticated) {
                throw new \moodle_exception(
                    'generalexceptionmessage',
                    'error',
                    '',
                    get_string('sftp_auth_failed', 'local_dataexport', [
                        'username' => $config['username'],
                        'host' => $config['host'],
                    ])
                );
            }

            $this->log(get_string('sftp_auth_success', 'local_dataexport'));

            $remotepath = rtrim($config['remote_path'], '/');
            if ($remotepath === '') {
                $remotepath = '/';
            }

            if (!$sftp->is_dir($remotepath)) {
                $this->log(get_string('sftp_remotepath_creating', 'local_dataexport', $remotepath));
                if (!$sftp->mkdir($remotepath, 0755, true) && !$sftp->is_dir($remotepath)) {
                    throw new \moodle_exception(
                        'generalexceptionmessage',
                        'error',
                        '',
                        get_string('sftp_remote_directory_failed', 'local_dataexport', $remotepath)
                    );
                }
            }

            $allok = true;
            foreach ($filepaths as $localfile) {
                $basename = basename($localfile);
                $remotefile = ($remotepath === '/' ? '' : $remotepath) . '/' . $basename;

                $this->log(get_string('sftp_uploading', 'local_dataexport', $basename));

                if (!is_file($localfile) || !is_readable($localfile)) {
                    $this->log(get_string('sftp_local_unreadable', 'local_dataexport', $localfile));
                    $allok = false;
                    continue;
                }

                // SOURCE_LOCAL_FILE streams from disk instead of loading the whole file into memory.
                $localbytes = filesize($localfile);

                if ($localbytes === false) {
                    $this->log(get_string('sftp_upload_failed', 'local_dataexport', $basename));
                    $allok = false;
                    continue;
                }

                // Upload to a temporary remote filename first.
                $tempremotefile = $remotefile . '.uploading-' . bin2hex(random_bytes(8));

                $uploaded = $sftp->put(
                    $tempremotefile,
                    $localfile,
                    SFTP::SOURCE_LOCAL_FILE
                );

                if (!$uploaded) {
                    $sftp->delete($tempremotefile);
                    $this->log(get_string('sftp_upload_failed', 'local_dataexport', $basename));
                    $allok = false;
                    continue;
                }

                // Verify the temporary remote file size.
                $remotestat = $sftp->stat($tempremotefile);

                $remotebytes = (
                    is_array($remotestat)
                    && isset($remotestat['size'])
                    && is_numeric($remotestat['size'])
                ) ? (int) $remotestat['size'] : false;

                if ($remotebytes === false || $remotebytes !== $localbytes) {
                    $this->log(get_string('sftp_upload_size_mismatch', 'local_dataexport', [
                        'file' => $basename,
                        'local' => $localbytes,
                        'remote' => $remotebytes === false ? 'unknown' : $remotebytes,
                    ]));

                    $sftp->delete($tempremotefile);
                    $allok = false;
                    continue;
                }

                // Create the verification directory inside Moodle's plugin temporary directory.
                $verificationdir = make_temp_directory('local_dataexport/verification');

                // Create the temporary file inside the controlled directory.
                $verificationfile = tempnam($verificationdir, 'verify_');

                if ($verificationfile === false) {
                    $sftp->delete($tempremotefile);

                    throw new \moodle_exception(
                        'generalexceptionmessage',
                        'error',
                        '',
                        'Could not create temporary file for SFTP integrity verification.'
                    );
                }

                try {
                    $localhash = hash_file('sha256', $localfile);

                    // Download the remote temporary file for integrity verification.
                    $downloadok = $sftp->get($tempremotefile, $verificationfile);

                    if (!$downloadok) {
                        throw new \moodle_exception(
                            'generalexceptionmessage',
                            'error',
                            '',
                            'Could not download the uploaded file for integrity verification.'
                        );
                    }

                    $remotehash = hash_file('sha256', $verificationfile);

                    if (
                        $localhash === false
                        || $remotehash === false
                        || !hash_equals($localhash, $remotehash)
                    ) {
                        throw new \moodle_exception(
                            'generalexceptionmessage',
                            'error',
                            '',
                            'SHA-256 integrity verification failed for ' . $basename
                        );
                    }
                } catch (\Throwable $e) {
                    // Remove the incomplete or unverified remote temporary file.
                    $sftp->delete($tempremotefile);

                    throw $e;
                } finally {
                    // Always remove the local verification file.
                    if (is_file($verificationfile)) {
                        unlink($verificationfile);
                    }
                }

                // Publish the verified file without relying on overwrite support.
                $backupremotefile = $remotefile . '.backup-' . bin2hex(random_bytes(8));
                $backupcreated = false;

                // Preserve the previous destination, if one exists.
                if ($sftp->file_exists($remotefile)) {
                    if (!$sftp->rename($remotefile, $backupremotefile)) {
                        $this->log(get_string('sftp_upload_failed', 'local_dataexport', $basename));
                        $sftp->delete($tempremotefile);
                        $allok = false;
                        continue;
                    }

                    $backupcreated = true;
                }

                // Publish the newly verified file.
                if (!$sftp->rename($tempremotefile, $remotefile)) {
                    $this->log(get_string('sftp_upload_failed', 'local_dataexport', $basename));

                    // Attempt to restore the previous destination.
                    if ($backupcreated) {
                        if (!$sftp->rename($backupremotefile, $remotefile)) {
                            $this->log(
                                'CRITICAL: Could not restore previous remote file: ' . $basename
                            );
                        }
                    }

                    $sftp->delete($tempremotefile);
                    $allok = false;
                    continue;
                }

                // The new file is published. Remove the old backup.
                if ($backupcreated && !$sftp->delete($backupremotefile)) {
                    $this->log(
                        'WARNING: New file published, but previous backup could not be deleted: ' . $basename
                    );
                }

                // Only mark the file as successful after size and SHA-256 verification.
                $this->successfulfiles[] = $localfile;

                $this->log(get_string('sftp_upload_ok', 'local_dataexport', [
                    'file' => $basename,
                    'bytes' => $localbytes,
                ]));
            }

            return $allok;
        } catch (\moodle_exception $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_connection_exception', 'local_dataexport', $e->getMessage())
            );
        } finally {
            if (isset($sftp) && $sftp instanceof SFTP) {
                $sftp->disconnect();
            }
        }
    }

    /**
     * Verify the SHA-256 fingerprint of the server's raw SSH host-key blob.
     *
     * OpenSSH SHA256 fingerprints are base64(SHA256(raw SSH public host-key blob)),
     * without trailing base64 padding.
     *
     * @param SFTP $sftp Connected SFTP object.
     * @param string $expected Expected fingerprint in SHA256:... format.
     * @return void
     * @throws \moodle_exception If the server key is unavailable or does not match.
     */
    protected function verify_host_fingerprint(SFTP $sftp, string $expected): void {
        $hostkey = $sftp->getServerPublicHostKey();
        if (!is_string($hostkey) || $hostkey === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_hostkey_unavailable', 'local_dataexport')
            );
        }

        // Phpseclib returns an OpenSSH-style line: algorithm + Base64 key blob.
        // OpenSSH SHA256 fingerprints hash the decoded binary key blob, not the text line.
        $parts = preg_split('/\s+/', trim($hostkey));
        if (count($parts) < 2) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_hostkey_unavailable', 'local_dataexport')
            );
        }

        $keyblob = base64_decode($parts[1], true);
        if ($keyblob === false || $keyblob === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_hostkey_unavailable', 'local_dataexport')
            );
        }

        $actual = 'SHA256:' . rtrim(base64_encode(hash('sha256', $keyblob, true)), '=');
        $expected = trim($expected);

        if (!hash_equals($expected, $actual)) {
            $this->log(get_string('sftp_host_fingerprint_mismatch', 'local_dataexport', [
                'expected' => $expected,
                'actual' => $actual,
            ]));
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_host_fingerprint_mismatch', 'local_dataexport', [
                    'expected' => $expected,
                    'actual' => $actual,
                ])
            );
        }
    }

    /**
     * Return successfully uploaded local paths for safe cleanup.
     *
     * @return array
     */
    public function get_successful_files(): array {
        return $this->successfulfiles;
    }

    /**
     * Get the SFTP configuration.
     *
     * @return array The validated SFTP configuration.
     */
    protected function get_config(): array {
        $authmethod = (string) get_config('local_dataexport', 'sftp_auth_method');

        $config = [
            'host' => trim((string) get_config('local_dataexport', 'sftp_host')),
            'port' => (int) get_config('local_dataexport', 'sftp_port'),
            'username' => trim((string) get_config('local_dataexport', 'sftp_username')),
            'auth_method' => $authmethod,
            'password' => '',
            'privatekey' => '',
            'key_passphrase' => '',
            'host_fingerprint' => trim(
                (string) get_config('local_dataexport', 'sftp_host_fingerprint')
            ),
            'remote_path' => trim(
                (string) get_config('local_dataexport', 'sftp_remote_path')
            ),
        ];

        // Read only the credentials required by the selected authentication method.
        if ($authmethod === 'publickey') {
            $config['privatekey'] = self::read_encrypted_setting('sftp_privatekey');
            $config['key_passphrase'] = self::read_encrypted_setting('sftp_key_passphrase');
        } else if ($authmethod === 'password') {
            $config['password'] = self::read_encrypted_setting('sftp_password');
        }

        return $config;
    }


    /**
     * Validate the SFTP configuration.
     *
     * @param array $config The SFTP configuration.
     * @return void
     * @throws \moodle_exception If the configuration is invalid.
     */
    protected function validate_config(array $config): void {
        // Validate hostname.
        if ($config['host'] === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_host_notset', 'local_dataexport')
            );
        }

        if (
            preg_match('/[\s\/\\\\]/', $config['host'])
            || strpos($config['host'], '://') !== false
        ) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_host_invalid', 'local_dataexport')
            );
        }

        // Validate port.
        if ($config['port'] < 1 || $config['port'] > 65535) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_port_invalid', 'local_dataexport')
            );
        }

        // Validate username.
        if ($config['username'] === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_username_notset', 'local_dataexport')
            );
        }

        // Validate authentication method.
        if (!in_array($config['auth_method'], ['password', 'publickey'], true)) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_auth_method_invalid', 'local_dataexport')
            );
        }

        // Validate mandatory SHA-256 host fingerprint.
        if ($config['host_fingerprint'] === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_host_fingerprint_notset', 'local_dataexport')
            );
        }

        if (!preg_match('/^SHA256:[A-Za-z0-9+\/]{43}$/', $config['host_fingerprint'])) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_host_fingerprint_invalid', 'local_dataexport')
            );
        }

        // Validate selected authentication credentials.
        if ($config['auth_method'] === 'publickey' && $config['privatekey'] === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_privatekey_notset', 'local_dataexport')
            );
        }

        if ($config['auth_method'] === 'password' && $config['password'] === '') {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_password_notset', 'local_dataexport')
            );
        }

        // Validate remote destination path.
        if (
            $config['remote_path'] === ''
            || strpos($config['remote_path'], "\0") !== false
            || preg_match('/[\r\n]/', $config['remote_path'])
            || preg_match('#(^|/)\.\.(/|$)#', $config['remote_path'])
        ) {
            throw new \moodle_exception(
                'generalexceptionmessage',
                'error',
                '',
                get_string('sftp_remote_path_invalid', 'local_dataexport')
            );
        }
    }


    /**
     * Append a message to the internal log.
     *
     * @param string $message Log message.
     * @return void
     */
    public function log(string $message): void {
        $this->log[] = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    }

    /**
     * Return accumulated log entries.
     *
     * @return array
     */
    public function get_log(): array {
        return $this->log;
    }

    /**
     * Read and decrypt an encrypted plugin setting.
     *
     * Plaintext fallback is deliberately prohibited.
     *
     * @param string $name Configuration setting name.
     * @return string Decrypted value.
     * @throws \moodle_exception If the value is not encrypted or cannot be decrypted.
     */
    protected static function read_encrypted_setting(string $name): string {
        $raw = (string) get_config('local_dataexport', $name);

        if ($raw === '') {
            return '';
        }

        // All sensitive settings must have been migrated to Moodle encryption.
        if (!str_starts_with($raw, 'sodium:')) {
            throw new \moodle_exception(
                'error_encryption_value_not_encrypted',
                'local_dataexport'
            );
        }

        try {
            return \core\encryption::decrypt($raw);
        } catch (\Throwable $e) {
            debugging(
                'Unable to decrypt plugin configuration setting.',
                DEBUG_DEVELOPER
            );

            throw new \moodle_exception(
                'error_encryption_decrypt_failed',
                'local_dataexport'
            );
        }
    }
}
