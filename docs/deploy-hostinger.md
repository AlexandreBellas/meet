# Deploy to Hostinger

The GitHub Actions workflow in `.github/workflows/deploy.yaml` builds the app, runs PHPUnit, uploads one zip over SCP, and unpacks it over SSH. FTP is not used.

The workflow runs on every push to `main`, and it can also be started by hand with **workflow_dispatch**. Do not start a deploy until the secrets below exist.

The zip includes the CI-generated `config.php` and does not include runtime files under `storage/`. The zip is uploaded to `~/.meet-deploy` in the SSH home directory, with mode `700`, and never to `public_html`. The SSH step unpacks it into a staging directory under `~/.meet-deploy`, then runs `rsync --delete` into the document root. Published directories are `755` and files are `644`. `config.php` stays `640`. `~/.meet-deploy` stays `700`. Sessions, logs, cache, backups, and uploads stay on the server. Files removed from a release are deleted. The document root directory is not renamed, because Hostinger serves the site from that path. After the files are in place, the same SSH step runs `console migrate`. A failed migration fails the deploy job. An install that is already up to date leaves the schema unchanged.

A failed unpack can leave the previous release in place, or a mix of files if `rsync` stops halfway. Re-run the workflow. The workflow concurrency setting cancels an older in-progress deploy of the same ref.

## Repository secrets

Add these in **Settings → Secrets and variables → Actions**:

| Secret | Purpose |
| --- | --- |
| `DB_HOST` | MySQL host |
| `DB_NAME` | Database name |
| `DB_USERNAME` | Database user |
| `DB_PASSWORD` | Database password |
| `GOOGLE_CLIENT_ID` | Google OAuth client ID |
| `GOOGLE_CLIENT_SECRET` | Google OAuth client secret |
| `SSH_REMOTE_HOST` | SSH host from hPanel, for example `srvNNNN.hstgr.io` or the server IP |
| `SSH_REMOTE_USER` | SSH username from hPanel, for example `u787668067` |
| `SSH_REMOTE_PASSWORD` | SSH password set on the SSH Access page |
| `SSH_REMOTE_PORT` | SSH port from hPanel. Hostinger shared hosting uses `65002`. |
| `SSH_REMOTE_PATH` | Absolute path of the site document root, for example `/home/u787668067/domains/meet.alebatistella.com/public_html` |
| `PHP_BIN` | Optional. Absolute path of the PHP CLI used for migrations. If this secret is empty, the deploy uses `/opt/alt/php83/usr/bin/php`. |

`config.php` is generated during the workflow and is gitignored. It is never committed, and the deploy does not print it.

FTP secrets are not required.

## One-time Hostinger setup

1. Create the website and point `meet.alebatistella.com` at it.
2. Create the MySQL database and user, and grant the user access to that database.
3. In hPanel, open **Websites → Manage → Advanced → SSH Access** and enable SSH. Copy the host, username, and port from that page into `SSH_REMOTE_HOST`, `SSH_REMOTE_USER`, and `SSH_REMOTE_PORT`. Set the SSH password and store it as `SSH_REMOTE_PASSWORD`.
4. Set `SSH_REMOTE_PATH` to the absolute `public_html` path for `meet.alebatistella.com`. On Hostinger this is usually `/home/<ssh-user>/domains/meet.alebatistella.com/public_html`.
5. Leave Apache `mod_rewrite` enabled so the root `.htaccess` can serve `/30min`.
6. In hPanel, open **PHP Configuration** for `meet.alebatistella.com` and select **PHP 8.3** or newer. The production packages can run on PHP 8.2, but the locked PHPUnit suite and this deploy workflow require PHP 8.3.
7. Make sure `storage/` and its subdirectories are writable by the PHP user. SSH creates them as the hosting account, which is the same user on Hostinger shared hosting.

## One-time Google Cloud setup

1. Create or select a Google Cloud project.
2. Enable the **Google Calendar API**.
3. Configure the OAuth consent screen.
4. Create an OAuth client of type **Web application**.
5. Add this authorized redirect URI, which matches `site_url('google/oauth_callback')` while `index_page` is `index.php`:

```
https://meet.alebatistella.com/index.php/google/oauth_callback
```

6. Save the client ID and client secret as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.

The deploy writes those values into `config.php` and sets `GOOGLE_SYNC_FEATURE` to `true`.

## First-run order

1. Add the repository secrets.
2. Merge to `main`, or run the deploy workflow, so the files land in `public_html`.
3. Open `https://meet.alebatistella.com` and complete the web installer. The installer creates the tables and the first admin. No separate migrate step is needed on a fresh install.
4. Later deploys run `console migrate` over SSH after the files are published. The update page remains available if a migration has to be run by hand.
5. In **Calendar**, select the provider and click **Enable Sync**.
