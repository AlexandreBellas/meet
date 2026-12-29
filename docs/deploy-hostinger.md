# Deploy to Hostinger

The GitHub Actions workflow in `.github/workflows/deploy.yaml` builds the app, runs PHPUnit, and uploads the built files over FTP. SSH is not used.

The workflow runs on every push to `main`, and it can also be started by hand with **workflow_dispatch**. Do not start a deploy until the secrets below exist.

FTP uploads changed files and deletes removed files in the code directories. It does not delete server-side runtime data under `storage/`: uploads, logs, sessions, backups, and cache. `config.php` is generated in CI from the repository secrets and uploaded on every deploy, so a rotated secret takes effect on the next deploy.

A failed FTP upload can leave a mix of old and new files. Re-run the workflow. The workflow concurrency setting cancels an older in-progress deploy of the same ref.

Set `FTP_SERVER` to the Hostinger server hostname shown in hPanel (for example `ftp://srvNNNN.hstgr.io`), not `ftp.<domain>`. Hostinger's FTPS certificate is issued for `*.hstgr.io`, so a custom hostname fails the hostname check. The workflow keeps the action defaults for certificate and hostname verification, and it forces TLS so the login cannot fall back to cleartext.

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
| `FTP_SERVER` | Hostinger server hostname from hPanel, for example `ftp://srvNNNN.hstgr.io`. Do not use `ftp.<domain>`. |
| `FTP_USERNAME` | FTP user |
| `FTP_PASSWORD` | FTP password |
| `FTP_REMOTE_DIR` | Optional. Remote directory for the site. Leave unset if the FTP account already opens in `public_html`. Otherwise set the path, for example `domains/meet.alebatistella.com/public_html`. |

`config.php` is generated during the workflow and is gitignored. It is never committed.

SSH secrets are not required.

## One-time Hostinger setup

1. Create the website and point `meet.alebatistella.com` at it.
2. Create the MySQL database and user, and grant the user access to that database.
3. Enable FTP for the hosting account. Point the FTP account at the site `public_html`, or set `FTP_REMOTE_DIR`. Copy the FTP hostname from hPanel (`srvNNNN.hstgr.io`) into `FTP_SERVER`.
4. Leave Apache `mod_rewrite` enabled so the root `.htaccess` can serve `/30min`.
5. In hPanel, open **PHP Configuration** for `meet.alebatistella.com` and select **PHP 8.3** or newer. The production packages can run on PHP 8.2, but the locked PHPUnit suite and this deploy workflow require PHP 8.3.
6. Make sure `storage/` and its subdirectories are writable by the PHP user. FTP creates them as the hosting account, which is the same user on Hostinger shared hosting.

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
4. After later deploys that change the schema, log in and open `https://meet.alebatistella.com/index.php/update`, then confirm the update. That page requires an admin session and a CSRF-protected POST. There is no public migrate endpoint.
5. In **Calendar**, select the provider and click **Enable Sync**.
