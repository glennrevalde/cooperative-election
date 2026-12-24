# Cooperative Election System

Online and kiosk voting for cooperative elections. Members vote once, either from their own phone or computer, or at a supervised kiosk at the venue. Ballots are encrypted when cast, kept apart from the list of who voted, and counted only when at least two Election Committee key holders enter their passphrases at the canvass.

Built with plain PHP 8.1 and MySQL 5.5. No framework, no CDN.

## 1. Requirements

- PHP 8.1 or later with these extensions: pdo_mysql, sodium, gd, zip, mbstring, fileinfo, curl
- MySQL 5.5.3 or later (or MariaDB)
- Apache 2.4 (XAMPP is fine for testing)

On XAMPP for Windows open `C:\xampp\php\php.ini` and make sure these lines are not commented out (no `;` in front), then restart Apache:

```
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=pdo_mysql
extension=sodium
extension=zip
```

## 2. Installation (XAMPP)

1. Copy the `cooperative-election` folder to `C:\xampp\htdocs\`.
2. In phpMyAdmin create three databases with collation `utf8mb4_unicode_ci`:
   - `ces_master`
   - `ces_demo`
   - `ces_clean`
3. Import the SQL files:
   - `sql/master.sql` into `ces_master`
   - `sql/schema_demo.sql` into `ces_demo`
   - `sql/schema_clean.sql` into `ces_clean`

   The master database already lists the other two under these names. If you use other names, change them later in Super Admin > Databases.
4. Copy `config/config.sample.php` to `config/config.php` and set:
   - `base_url`, for example `http://localhost/cooperative-election`
   - `master_db`: host, user and password of your MySQL account
5. Create the two secret keys. In a command prompt:

   ```
   cd C:\xampp\htdocs\cooperative-election
   C:\xampp\php\php.exe cli\make_keys.php --write
   ```

   Keep a copy of `backup_key` somewhere safe. Backups cannot be opened without it.
6. Open `http://localhost/cooperative-election/admin/login.php`.

Members use `http://localhost/cooperative-election/vote/index.php?db=demo` (the `db` code picks the election database; without it the default database opens).

## 3. Demo accounts

All staff accounts use two-factor sign-in. For the demo accounts only, one shared authenticator key is pre-set so you can test quickly. In Google Authenticator or Microsoft Authenticator choose "Enter a setup key", name it "Demo staff", and type:

```
JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP
```

| Username | Password | Role in the demo database |
|---|---|---|
| superadmin | SuperAdmin@2026 | Super Admin (sets a new password and its own two-factor at first sign-in) |
| admin | Demo@2026 | System Administrator |
| chair | Demo@2026 | ElecCom Chair |
| elecom1 | Demo@2026 | ElecCom Member |
| elecom2 | Demo@2026 | ElecCom Member |
| officer | Demo@2026 | Kiosk Officer |
| auditor | Demo@2026 | Watcher or Auditor |

The same 6-digit code cannot be used twice. If you sign in and approve within the same 30 seconds, wait for the next code.

Election key passphrases (needed at the canvass, any two of the three):

| Key holder | Passphrase |
|---|---|
| chair | chair demo passphrase |
| elecom1 | elecom1 demo passphrase |
| elecom2 | elecom2 demo passphrase |

The demo database has:

- Sample Multi-Purpose Cooperative, 60 members in 3 districts (member numbers 2010-0001 to 2010-0060)
- 2027 Annual General Assembly Election with voting open until Dec 31, 2027
- Board of Directors (3 seats, the third seat serves 1 year), Election Committee (1 seat), Audit Committee (1 seat)
- 10 qualified candidates and 1 disqualified, with photos and qualifications
- 15 members who already voted (10 online, 5 at kiosks); 52 eligible voters in total
- 2 kiosks with registration codes `DEMOKSK1` and `DEMOKSK2`

To try online voting, sign in at the voting page with any eligible member number that has not voted, for example 2010-0030. In development mode the one-time code is shown on screen instead of being sent by SMS.

To try a kiosk, open `kiosk/register.php` on a second browser or device, enter database code `demo` and registration code `DEMOKSK1`, then issue a pass from the Kiosk Desk (sign in as `officer`).

Before going live, delete the demo users in Super Admin > Users (or disable them) and switch off or remove the demo database.

## 4. Super Admin

The Super Admin manages the system as a whole and does not run elections.

- **Databases**: each cooperative election runs in its own MySQL database. Super Admin > Databases can create a new database (clean or with sample data), register one that already exists, switch a database on or off, set the default database for members and kiosks, and test the connection.
- **Switching**: the database menu at the top switches between databases. Staff who have access to more than one database see the same menu.
- **Users**: create staff accounts with a temporary password; the user sets a new password and two-factor sign-in at first sign-in. Reset passwords, reset two-factor, unlock and disable accounts.
- **Access**: give each user one or more roles per database, either on the user's page or under Access by database.

Roles:

| Role | Can do | Can never do |
|---|---|---|
| System Administrator | Cooperative profile, kiosks, messaging settings, translations, backups | Open, close or count an election; see ballots |
| ElecCom Chair | Everything an ElecCom member can do; must make or approve every critical action | Change a ballot; see how a member voted |
| ElecCom Member | Elections, positions, candidates, screening, voter list, notices, incidents; holds a key share | Complete a critical action alone |
| Kiosk Officer | Verify members at the venue, issue kiosk passes, answer help requests | See the ballot screen or choices |
| Watcher or Auditor | Read-only: turnout, reports, audit log, integrity check | Change anything |

Keep duties apart: a System Administrator should not also be on the Election Committee, and a Kiosk Officer should not be a key holder.

## 5. Running an election

Every status change needs two Election Committee members: one requests it on the election page, a second approves it under Approvals with password and two-factor code. The Chair must be one of the two.

1. **Draft**: create the election, add positions and vacancies, qualification rules, staggered terms and voter eligibility rules.
2. **Candidate Filing**: add candidates (or members file online from the member portal). Upload photos, qualifications and screening documents.
3. **Screening**: check each candidate against the checklist and mark Qualified or Disqualified with a reason. Publish the candidate gallery when ready.
4. **Voter List Frozen**: the list is saved as a snapshot. Print it for posting. During this period ElecCom can include or exclude a member with a written reason (claims and objections).
5. **Ballot Locked**: positions, candidates and the voter list are frozen. The election key is created and split among the key holders. The software freeze is recorded. Each ElecCom member must have set a key passphrase under My account before this step.
6. **Voting Open**: print and sign the Zero Report. Issue voting PINs or send voting links if you use them.
7. **Voting Closed**.
8. **Start the canvass** (approval), then the decryption session on the Canvass page: at least two key holders type their passphrases in front of the watchers. Resolve any ties.
9. **Proclaimed**: print the Certificate of Canvass and Proclamation. Members can see the results and check their tracking codes.
10. **Destroy the key shares** after the protest period, then **Archive** (removes voting PINs, one-time codes and kiosk pass times).

### Election-day checklist for the Election Committee

- Day before: all key holders confirm they remember their passphrase. Test every kiosk (register, issue a test pass in a practice election, print a slip).
- Before opening: check the date and time on the server. Run Verify Integrity.
- Opening: approve Open voting, print the Zero Report, sign it with the watchers.
- During voting: watch the dashboard (turnout, kiosk status, flagged events). Record incidents.
- Closing: approve Close voting. Do not switch off the server.
- Canvass: approve Start the canvass, hold the decryption session in front of the watchers, resolve ties, record the reconciliation.
- Proclamation: approve, print and sign the Certificate of Canvass and Proclamation.
- After the protest period: destroy the key shares, archive the election, keep the printed reports.

## 6. Kiosks

1. System Administrator: Setup > Kiosks > Add kiosk, then Registration code (valid 30 minutes).
2. On the kiosk device open `kiosk/register.php`, enter the database code and the registration code.
3. Run Chrome in kiosk mode: `chrome --kiosk http://SERVER/cooperative-election/kiosk/index.php`
4. Place kiosks on the ground floor near the entrance, with a priority lane for seniors, PWDs and pregnant members, and privacy screens. Provide headphones for the read-aloud option.
5. Optional: set a 58 mm or 80 mm thermal printer as the default printer of the kiosk for tracking-code slips.
6. Optional: pre-recorded voice prompts. Put MP3 files named after the text key in `assets/audio/LANG/`, for example `assets/audio/fil/thank_you.mp3` or `assets/audio/en/confirm_text.mp3`. Without them the kiosk uses the browser's speech engine. The text keys are listed under Setup > Translations.

At the venue the Kiosk Officer finds the member (member number, name, or a USB barcode or QR scanner on the cooperative ID), compares the person with the photo on file and a valid ID, and issues a one-time pass valid for 10 minutes. Kiosks never store ballots offline: if the connection drops, the screen waits and retries.

## 7. Scheduled tasks

Backups every 15 minutes while voting is open, and the message queue every 5 minutes.

Windows Task Scheduler (XAMPP): create two tasks that run

```
C:\xampp\php\php.exe C:\xampp\htdocs\cooperative-election\cli\backup.php
C:\xampp\php\php.exe C:\xampp\htdocs\cooperative-election\cli\send_queue.php
```

Linux cron:

```
*/15 * * * * php /var/www/cooperative-election/cli/backup.php
*/5 * * * * php /var/www/cooperative-election/cli/send_queue.php
```

Restore a backup: `php cli/restore_backup.php storage/backups/FILE.sql.gz.enc > restore.sql`, then import `restore.sql` into an empty database.

## 8. Going live (production checklist)

- [ ] Linux server with HTTPS. In config.php set `env` to `production` and `force_https` to `true`.
- [ ] Move config.php outside the web root: one folder above the project as `ces-config.php`, or anywhere with its full path in the `CES_CONFIG` environment variable.
- [ ] New keys with `php cli/make_keys.php` (never reuse the demo installation's keys). Store `backup_key` separately from the server.
- [ ] Least-privilege MySQL user: `php cli/grants.php ces_app 'StrongPassword' localhost > grants.sql`, run grants.sql as root, put ces_app in config.php `master_db`, and put an administrative account in `provision_db` only if the Super Admin will create databases from the web. The application user may only add to ballots and audit logs, never change them. Run grants.php again after adding a database.
- [ ] MySQL with binary logging on: creating triggers needs SUPER privilege or `log_bin_trust_function_creators = 1`.
- [ ] File permissions: only `storage/` writable by the web server. Everything else read-only.
- [ ] Apache: `AllowOverride All` for the project folder so the `.htaccess` files apply. phpMyAdmin not reachable from outside.
- [ ] Server clock synced by NTP, time zone Asia/Manila.
- [ ] SMS gateway and email under Setup, then send a test.
- [ ] Demo users and the demo database removed or switched off.
- [ ] Cooperative profile, logo, colors, ElecCom contact and privacy notice filled in.
- [ ] Scheduled backups running and a restore tested.
- [ ] `php tests/run_all.php` passes on the server (uses separate test databases).

## 9. Security design

- One member, one vote: casting locks the member's voter record and the election in one database transaction, checks eligibility, the voting window and the credential, stores the encrypted ballot, then marks the member as voted. Two tabs, double clicks or an online and a kiosk attempt at the same moment produce one ballot.
- Secrecy: the ballot box stores no member, IP address, device or time. Choices are sealed with the election public key and padded so their length reveals nothing. The private key exists only as shares sealed to each key holder's personal key; it is rebuilt in memory at the canvass and discarded.
- Tamper evidence: ballots and audit records are hash-chained and the database refuses updates and deletions on them. Verify Integrity recomputes the chains and checks the program files against the freeze made when the ballot was locked. The final chain hash is printed on the Certificate of Canvass.
- Staff: passwords hashed with Argon2id (bcrypt when unavailable), two-factor sign-in for everyone, lockout after 5 wrong passwords, password and 2FA re-entered for every approval.
- Web: CSRF tokens on every form, strict Content-Security-Policy, escaped output, prepared statements only, uploads re-encoded and stored outside the web folders.

**Residual risk.** One-time codes and kiosk passes show roughly when a member voted, and the ballot chain shows the order of ballots. Someone with full access to the raw database could try to compare the two. Keep raw database access with the System Administrator only, never with ElecCom members or candidates. The system stores only the date on the voter record and on the successful-vote audit entry, and archiving removes one-time code and kiosk pass times. Once the key shares are destroyed, ballot order can no longer reveal any vote.

## 10. Rules to check before each election

The electronic voting features follow CDA Memorandum Circular No. 2023-03 (identity verification, secrecy and integrity of votes, notice of how and when to vote, canvass procedures, secure records). That circular was issued for the FY2023 and FY2024 assemblies. Before each election, check the CDA's current issuance on electronic voting and the cooperative's own by-laws and election guidelines, and set the eligibility and qualification rules to match.

The system handles personal data, so the cooperative remains responsible under the Data Privacy Act of 2012 (RA 10173): edit the privacy notice in Setup > Cooperative profile.

## 11. Development mode

With `env` set to `development`:

- one-time codes are shown on screen;
- SMS and email are written to `storage/logs/sms.log` and `storage/logs/mail.log` instead of being sent;
- errors are shown on the page.

Never use development mode for a real election.

## 12. Tests

```
php tests/run_all.php
```

Creates the test databases named in `test_db` (config.php), loads the SQL files, and runs UTC-01 to UTC-25, each in its own process. Run one test with `php tests/UTC-09.php` after the databases exist.

## 13. Folder structure

```
config/      config.sample.php (copy to config.php)
includes/    shared code: database, security, election logic, layouts
admin/       staff pages (ElecCom, System Administrator, auditors)
admin/reports/  printable reports
superadmin/  databases, users and access
officer/     kiosk desk
vote/        online voting
kiosk/       kiosk mode
member/      public member pages: candidates, results, ballot tracker
candidate/   candidate portal
assets/      css, js, images, local vendor files
storage/     uploads, backups, exports, logs (no web access)
sql/         master.sql, schema_clean.sql, schema_demo.sql
cli/         command-line tools
tests/       UTC-01 to UTC-25
```
#   c o o p e r a t i v e - e l e c t i o n  
 