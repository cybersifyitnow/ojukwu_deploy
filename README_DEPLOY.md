# Achara: install on cPanel

Needs: PHP 8.1 or newer (cPanel > MultiPHP Manager), a MySQL database (cPanel > MySQL Databases), HTTPS (AutoSSL / Let's Encrypt in cPanel).

## 1. Upload
1. Upload `achara-site.zip` to `public_html` (or a sub-folder such as `public_html/achara`) with File Manager and click Extract.
2. Check these are inside that folder: `index.php`, `install.php`, `.htaccess`, `api/`, `src/`. (In File Manager turn on Settings > Show Hidden Files so you can see `.htaccess`.)

## 2. Create the database
cPanel > MySQL Databases: create a database (for example `cpuser_achara`), create a user with a strong password, add the user to the database with ALL PRIVILEGES. Note the three names.

## 3. Prove it is you, then install
1. In File Manager create a file named `setup-code.txt` in the same folder as `install.php`. Type any secret phrase in it and save.
2. Visit `https://yourdomain/install.php` (or `/achara/install.php`).
3. Enter the setup phrase, the database details (host is usually `localhost`), your household name, and your own name, email and password (10+ characters).
4. Click Install. The installer deletes `install.php` and `setup-code.txt` itself. If either is still listed afterwards, delete it.
5. Sign in at your site address.

## 4. Add your household
Admin > Users and access > Add a person. Choose per-module access (No access, View only, View and edit). A temporary password is shown once. Give it to the person privately. They must choose their own at first sign-in. Turn on two-step sign-in for yourself under Admin > Security.

## What the server protects
- Passwords stored with PHP `password_hash` (bcrypt/argon). Never in plain text.
- Sign-in throttling (5 wrong tries per email or 25 per address in 15 minutes), same message for wrong email and wrong password.
- PHP sessions: HttpOnly, SameSite=Strict, Secure on HTTPS, new id at sign-in, 45 minutes idle limit, 12 hours absolute limit. Changing someone's password, role, access or disabling them signs them out immediately.
- CSRF token plus same-origin check on every change. JSON-only API. Prepared SQL statements only.
- Access is checked on the server for every read and write, so hiding a module in the screen is not the only barrier.
- Security headers (CSP, HSTS, no-sniff, no-framing, no caching of pages). `.htaccess` blocks `src/`, hidden files, SQL, logs and database files.
- Optional authenticator-app two-step sign-in (TOTP) with replay protection.
- Activity log of sign-ins and account changes.
- The Documents Vault is also encrypted in the browser with its own PIN before it is sent, so even the server holder cannot read the scans.

## Things to know
- There is no email sending. A forgotten password is reset by an administrator (Users and access > Reset password).
- If two people edit the same module at the same moment, the second save is refused and their screen is refreshed with the first person's version, with a message. Finance and Food and Nutrition keep one shared record each, so avoid editing them from two devices at once.
- Mma Ndụ keeps its own simple sign-in inside Food and Nutrition. It is a second, separate lock on top of your Achara sign-in.
- Inside Finance and Food and Nutrition "View only" stops changes from being saved, but those two apps still let a view-only person click around. Use "No access" if that is not acceptable.
- Back up: Admin > Data and backup > Export backup, and also use cPanel > Backup or phpMyAdmin export for the database.
- To move or reinstall: delete `src/config.php`, upload `install.php` and `setup-code.txt` again.

## Files
`index.php` page and sign-in · `api/index.php` JSON API · `src/` server code and the app page (blocked from the web) · `install.php` one-time installer.

## Family website and the locked Achara portal
- **Public family website (front page):** `https://yourdomain/` (`index.php`; pages `index.php?p=story`, `tree`, `origins`, `branches`, `museum`, `achievements`, `events`, `diaspora`, `join`, `privacy`, `contact`). Anyone can read it. It shows only items that are published, carry consent, and were approved by a reviewer other than the author. People, relationships and property never appear on it.
- **Achara (locked):** `https://yourdomain/portal.php`. Sign-in is required for everything in the household system, including Family Legacy and Family Property.
- **Design:** dark obsidian, forest and antique gold. The hero has a rotating 3D gold crest (Three.js, bundled in `assets/three.min.js`) with drifting gold particles. It falls back to a static crest on phones, low-power devices, data-saver mode, no WebGL or reduced-motion settings. Other pieces are a timeline built only from dated, approved entries, a Cultural Heritage section, governance and a closing statement.
- **Old links:** `legacy.php` redirects to `index.php`.
- **Make it your family's:** at install you enter the family name. Afterwards, sign in as an administrator, open Admin > Family website and change the name, motto, headline, welcome text, contact email and five colours. Changes show on the public site straight away. Nothing is hardcoded to any one family.
- **Join requests:** the Join form on the public site stores a pending request (honeypot, 5 per hour per visitor). An administrator approves or declines it under Family Legacy > Join requests; approving does not create a login.
- **Not built yet:** interactive tree graphic, map, file uploads with malware scanning, event RSVP, welfare ledger, mentorship, AI assistant, branch-scoped administrators, outgoing email.

## Email from the site (password reset, join alerts)
1. In cPanel open **Email Accounts** and create a mailbox such as `no-reply@ojukwu.com.ng`. Note its password.
2. In File Manager open the `src` folder, copy `mail.config.sample.php` to **`mail.config.php`** and fill in your domain, the mailbox, its password and the outgoing server (cPanel shows it under Email Accounts > Connect Devices; usually `mail.ojukwu.com.ng`, port 465 with `ssl`).
3. Sign in to the portal, open **Admin > Security > Email from the site** and press **Send me a test email**.
4. What it does: the sign-in page has a "Forgot your password?" link that emails a link valid for 60 minutes (one use only, rate limited, and it never reveals whether an email has an account). When someone submits the Join form, you (or the people in `notify`) get an alert. A mail problem never blocks the form.
5. If you leave `smtp_host` out, it uses the server's built-in mail, which often lands in spam. Using the mailbox is better. Add the SPF and DKIM records that cPanel offers under **Email Deliverability**.
`mail.config.php` is never overwritten by updates and is excluded from Git.

## Updating the live site automatically (Git deploy)
One-time setup:
1. Create a **private** repository on GitHub and upload the contents of this folder (the `.gitignore` keeps secrets and data out).
2. In cPanel open **Git™ Version Control > Create**, tick *Clone a Repository*, paste the repository URL (for a private repo, add the cPanel-provided deploy key to GitHub under Settings > Deploy keys) and choose a folder such as `/home/CPUSER/repositories/ojukwu`.
3. Open `.cpanel.yml` in the repo and replace `YOURCPANELUSER` with your cPanel username. Commit it.
Each update after that:
1. Commit the new files to GitHub.
2. In cPanel > Git Version Control > **Manage > Pull or Deploy**, press **Update from Remote**, then **Deploy HEAD Commit**. The files are copied into `public_html`.
(To make it fully hands-off, add a GitHub webhook that calls cPanel's pull URL, or ask your host to enable it. cPanel must still run the deploy step.)
What is protected on every deploy: `src/config.php` (database login), `src/mail.config.php`, `src/data`, sessions and `install.php` are never copied or overwritten, and your database is not touched. New tables are created automatically the first time they are needed.
Before a big update, take a cPanel backup or use Admin > Data > Export backup.
