# Privacy and Data Processing Documentation

## 1. Plugin identification

- **Plugin name:** Data Export
- **Component:** `local_dataexport`
- **Plugin type:** Local plugin
- **Platform:** Moodle 4.5.x
- **Purpose:** Execute administrator-configured SQL SELECT queries, generate pipe-delimited TXT files and transfer those files to an external SFTP server.

## 2. Purpose of data processing

The plugin allows authorized Moodle site administrators to export information from the Moodle database for integration with an external system.

The exported information is determined by the SQL queries configured by the site administrator.

The plugin does not define a fixed set of exported user fields. Depending on the configured queries, exported information may include:

- Moodle user identifiers.
- Usernames and email addresses.
- Names and identification numbers.
- Course enrolment and participation information.
- Grades and assessment information.
- Course completion and progress information.
- Other information available through the configured SQL queries.

The site administrator is responsible for reviewing and approving each configured query and ensuring that the exported information is necessary for the stated integration purpose.

The specific purpose of each export must be documented by the Moodle site administrator. Each configured query should have an identifiable business or operational purpose, and the exported fields should be limited to those required by the receiving system.

### Export query inventory

The Moodle site administrator must maintain an inventory of configured export queries containing:

- Query name or identifier.
- Business or operational purpose.
- Data categories and personal information exported.
- Receiving system.
- Whether the query is used for testing or production.
- Responsible administrator.

This inventory must be reviewed whenever an export query is created, modified or removed.

## 3. Categories of data subjects

Depending on the configured SQL queries, exported information may relate to:

- Moodle users.
- Students.
- Teachers and other course participants.
- Other individuals whose information is stored in the Moodle database and selected by the configured queries.

The plugin does not independently determine which individuals are included in an export. This depends on the SQL query configuration.

## 4. Data storage and processing

The plugin processes data as follows:

1. An authorized administrator configures the SQL queries and SFTP connection.
2. Moodle executes the configured queries against its database.
3. The plugin generates pipe-delimited TXT files.
4. The generated files are temporarily stored in Moodle's configured temporary directory.
5. The plugin transfers the files to the configured external SFTP destination.
6. After a successful transfer, the corresponding local TXT file is deleted.
7. Files from unsuccessful transfers may remain temporarily for troubleshooting and are subject to the configured local retention period.

The plugin does not create its own database tables to store exported query results.

The plugin uses Moodle's configuration and encryption facilities to protect configured SFTP credentials and private-key material.

## 5. External data transfer

The plugin transfers generated TXT files to an external SFTP server.

### Current deployment — Test environment

**Data used during testing:** The current test integration uses synthetic test records only. No real Moodle user information or personal data is transferred to the test SFTP environment.

The test environment is restricted to technical validation of file generation, SFTP connectivity, file integrity and remote publication.

The deployment administrator must complete and maintain the following information:

- **Receiving organization:** Not yet confirmed. The current integration uses a test SFTP environment.
- **Receiving system or service:** Test SFTP server used to validate the Moodle data export integration.
- **SFTP server owner:** Pending confirmation from the test environment administrator.
- **Purpose of transfer:** Technical testing and validation of the Moodle data export process, including file generation, transfer, integrity verification and remote publication.
- **Destination country:** Pending confirmation.
- **Responsible contact:** Pending confirmation from the test environment administrator.
- **Applicable data processing agreement or authorization:** Pending confirmation. The organization must establish the applicable authorization before transferring real personal data.

The SFTP connection uses SSH host-key fingerprint verification before user authentication. The plugin also verifies the uploaded file size and SHA-256 content before publishing the remote file.

The site administrator is responsible for ensuring that the receiving organization is authorized to receive the exported information and that the transfer is covered by the applicable organizational agreements and policies.

### Future deployment — SAP integration

The future production integration is expected to use an SAP-managed or SAP-connected receiving environment. At the time of this document revision, the receiving server, hosting organization, destination country, retention policy and responsible contacts have not yet been provided.

This future integration is not considered an active destination in the current deployment. The deployment documentation must be updated and reviewed before enabling transfers to the SAP environment.

## 6. External retention and deletion

The plugin controls the retention of its local temporary export files.

The default local retention period is seven days and can be configured by the Moodle site administrator.

Successfully transferred local files are deleted after successful upload. Files associated with unsuccessful transfers may remain temporarily and are removed by the scheduled cleanup task according to the configured retention period.

The plugin does not control the retention or deletion of files after they have been transferred to the external SFTP destination.

The receiving organization must define and maintain its own retention and deletion procedures.

Deployment-specific information:

### Current test environment

- **External retention period:** Not yet confirmed by the test SFTP environment administrator.
- **External deletion procedure:** Pending confirmation from the test environment administrator.
- **Responsible organization:** Pending confirmation.
- **Deletion verification or evidence:** Not yet available.

Until these arrangements are confirmed, the test environment must not be used to process real personal data.

### Future SAP integration

External retention, deletion procedures, responsible organization and deletion verification must be documented before the SAP integration is enabled for production.

## 7. Access control and security

Access to the plugin's export functionality is restricted through Moodle authentication and the `local/dataexport:runexport` capability.

Manual export execution requires a valid Moodle session key.

SFTP credentials and private-key material are stored using Moodle's encryption facilities.

The plugin verifies the SSH server host-key fingerprint before authenticating and checks uploaded file integrity using SHA-256.

Access to plugin configuration should be restricted to trusted site administrators.

The administrator is responsible for protecting the Moodle server, its temporary directory, database access, SFTP credentials and the receiving system.

## 8. Privacy API

The plugin implements Moodle's Privacy API metadata provider.

The provider declares the external SFTP location and the categories of information that may be transferred through the configured queries.

The Privacy API metadata describes the plugin's potential external data processing. It does not automatically retrieve, delete or modify information already transferred to the receiving system. Such requests must be coordinated with the receiving organization under the applicable data handling procedures.

The plugin does not maintain its own database tables containing exported user information.

## 9. Administrator responsibilities

The Moodle site administrator is responsible for:

- Reviewing and approving every configured SQL query.
- Ensuring that exported information is limited to what is necessary.
- Restricting plugin configuration and execution to authorized personnel.
- Maintaining the SFTP host fingerprint and credentials.
- Confirming the identity and authorization of the receiving organization.
- Documenting the purpose and legal or organizational authorization for each transfer.
- Configuring an appropriate local retention period.
- Confirming that the receiving organization has appropriate retention and deletion procedures.
- Reviewing logs and investigating failed transfers.
- Reviewing the configured queries and destination whenever the integration changes.

## 10. Scope and limitations

This document describes the technical data processing performed by the `local_dataexport` Moodle plugin.

It does not constitute legal advice or certify compliance with applicable privacy or data protection legislation.

The actual categories of exported information, recipients, purposes and retention periods depend on the deployment configuration and the agreements established by the responsible organizations.

The deployment administrator must keep this document updated whenever the configured queries, receiving organization, transfer purpose or retention arrangements change.