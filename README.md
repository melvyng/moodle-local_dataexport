# local_dataexport — Moodle 4.5.x Local Plugin

Runs configurable SQL queries, generates pipe-delimited TXT files, and transfers them to a remote server over SFTP. It supports password or SSH private-key authentication and verifies the remote SSH host-key SHA-256 fingerprint before sending credentials.
Can be triggered manually via the admin UI or automatically via Moodle's scheduled task system.

## Release 0.0.10

### Requirements

- Moodle 4.5.x.
- PHP 8.1 or later (as required by Moodle 4.5).
- PHP OpenSSL extension (normally enabled with Moodle).
- Composer on the build/deployment workstation to install the bundled PHP library.
- No PHP `ssh2` extension is required.

## Build the phpseclib dependency

The source archive includes `composer.json`, but the `vendor/` directory is generated during the build and must be included in the deployed plugin.

From the plugin directory, run:

```bash
composer install --no-dev --prefer-dist --classmap-authoritative
```

This installs phpseclib 3.x and its dependencies and generates `vendor/autoload.php`.
You can also run `./build-release.sh` from the plugin directory to install dependencies
and create `../local_dataexport-0.0.10.zip`.

**Important:** Deploy the complete plugin directory including `vendor/`. Do not run Composer from the Moodle web request. Build the ZIP after Composer has completed:

```bash
cd /path/to/moodle/local
zip -r local_dataexport-0.0.10.zip dataexport
```

If the production server has no outbound internet access, run Composer on a build workstation with PHP 8.1+ and transfer the resulting complete plugin directory, including `vendor/`, to Moodle.

## Installation / upgrade

1. Back up the current `local/dataexport` directory.
2. Replace it with the new plugin directory, including `vendor/`.
3. Visit **Site administration → Notifications** to run the Moodle plugin upgrade.
4. Configure the SFTP settings before running an export.

The plugin version is upgraded from 0.0.7 to 0.0.10. Existing query definitions, filenames, SQL, SFTP host, port, username, password, private key, and remote path settings retain their existing configuration keys. Sensitive SFTP settings are migrated to Moodle encryption during the upgrade.

## SFTP configuration

Go to **Site administration → Plugins → Local plugins → Data Export**.

| Setting | Description |
|---|---|
| Remote Host / IP | Hostname or IP of the destination SSH server |
| Port | SSH port, normally 22 |
| Username | Remote SFTP username |
| Authentication Method | Password or Public Key |
| Password | Used for password authentication; stored using Moodle encryption |
| Private Key | Full private-key text for public-key authentication |
| Private Key Passphrase | Optional passphrase for an encrypted private key; stored using Moodle encryption |
| SSH Server SHA-256 Fingerprint | Mandatory pinned host-key fingerprint in `SHA256:...` format |
| Remote Destination Path | Absolute destination directory on the remote server |

### Obtain the expected server fingerprint

Ask the remote server administrator to provide the SSH host-key fingerprint through a trusted, independent channel. On the remote SSH server, an administrator can obtain the SHA-256 fingerprint for a host public key with:

```bash
ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub -E sha256
```

The second field is the value to enter, for example:

```text
SHA256:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

The example is a placeholder, not a real fingerprint. The host-key file may be RSA or ECDSA instead; use the actual public host key configured on the remote server.

Do not copy a fingerprint from an unverified first connection. The plugin compares the configured value with the SSH server's actual host-key fingerprint **before authentication**. A missing or mismatched fingerprint causes the connection to be rejected and no files are uploaded.

If the remote server legitimately rotates its SSH host key, obtain and verify the new fingerprint with its administrator, then update the setting before the next transfer.

## Notifications

When the scheduled task encounters SQL-generation or SFTP-transfer errors, it sends a Moodle notification to active site administrators using the `local_dataexport` message provider.

The notification uses Moodle's configured notification processors and user preferences. Popup notifications are enabled by default; email is permitted but follows the administrator's notification preferences.

Manual runs show errors on the plugin page and do not send scheduled-task failure notifications.

## Temporary file cleanup

Each execution writes into its own unique Moodle temporary directory.

After a successful upload, the corresponding local TXT file is deleted.
Files that fail to upload are retained temporarily for troubleshooting.

The plugin includes a scheduled cleanup task that runs daily at 03:15.
The default retention period is 7 days and can be configured under
Site administration → Plugins → Local plugins → Data Export.

Files older than the configured retention period are automatically deleted
from the plugin's temporary directory.

Temporary files downloaded for SFTP SHA-256 verification are removed
immediately after verification.

## Query settings

The plugin retains five query slots. Each slot has an enable checkbox, output filename, and SQL SELECT query. Add further slots by extending `get_query_definitions()` in `classes/local/export_manager.php`, adding corresponding settings in `settings.php`, and adding language strings.

SQL column aliases determine header order. Header names are written in uppercase. Values are pipe-delimited and each record ends with `|!##!`.

## SQL query security

SQL queries are configured exclusively by authorized Moodle site
administrators.

The plugin applies defensive validation to configured queries:

- Only SELECT statements are accepted.
- Multiple SQL statements are rejected.
- Semicolons inside the query are rejected.
- A set of potentially destructive SQL keywords is blocked.

These checks are defensive safeguards and are not a complete SQL parser.
They do not guarantee that every accepted SELECT statement is free from
side effects or database-specific risks.

Administrators must review every query before enabling it and must ensure
that the query retrieves only information required by the integration.

Access to query configuration must remain restricted to trusted
administrators.

The queries execute through Moodle's configured database connection.
The plugin does not provide an independent read-only database account
or a SQL execution sandbox. The database privileges available to the
queries are therefore determined by the Moodle database connection.

Only trusted administrators should be allowed to configure or modify
the queries. Every query must be reviewed before activation.

## Manual execution

Go to **Site administration → Plugins → Local plugins → Data Export** and select **Run Export Now**.

## Scheduled execution

The existing scheduled task remains configured for daily execution at 02:00. Its schedule can be changed under **Site administration → Server → Scheduled tasks**.

## Troubleshooting

| Problem | Action |
|---|---|
| phpseclib dependency missing | Run `composer install --no-dev --classmap-authoritative` in the plugin directory and deploy `vendor/` |
| Host fingerprint not configured | Obtain the SHA-256 host-key fingerprint from the remote server administrator and enter it in plugin settings |
| Host fingerprint mismatch | Stop the transfer. Verify the server identity and update the configured fingerprint only after confirming a legitimate host-key change |
| Authentication failed | Check username, selected authentication method, password/private key, and optional key passphrase |
| Upload failed | Check remote directory permissions and available disk space |
| Local files remain | These are files whose upload did not complete; inspect the task log before retrying |
| Scheduled task failure | Review the administrator notification and Moodle scheduled task logs |

## License

GNU GPL v3 or later — https://www.gnu.org/licenses/gpl-3.0.html
