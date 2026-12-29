#!/usr/bin/env bash
# Unpack a release zip from the SSH home deploy directory into SSH_REMOTE_PATH.
# Runtime files under storage/ stay in place. The document root path is not renamed.
# The archive and the staging directory stay outside the document root.
set -euo pipefail

reject() {
  echo "$1" >&2
  exit 1
}

remote=${SSH_REMOTE_PATH-}
archive=${ARCHIVE-}
home=${HOME-}

if [ -z "$remote" ]; then
  reject "SSH_REMOTE_PATH is empty."
fi
if [ "$remote" = "/" ]; then
  reject "SSH_REMOTE_PATH must not be /."
fi
case $remote in
  /[A-Za-z0-9._/-]*) ;;
  *) reject "SSH_REMOTE_PATH is not an absolute path with safe characters." ;;
esac
case $remote in
  */) reject "SSH_REMOTE_PATH must not have a trailing slash." ;;
  *..*) reject "SSH_REMOTE_PATH must not contain .." ;;
esac

if [ -z "$home" ] || [ "$home" = "/" ]; then
  reject "HOME is empty or /."
fi
case $home in
  /[A-Za-z0-9._/-]*) ;;
  *) reject "HOME is not an absolute path with safe characters." ;;
esac
case $home in
  */) reject "HOME must not have a trailing slash." ;;
  *..*) reject "HOME must not contain .." ;;
esac

case $archive in
  meet-*.zip) ;;
  *) reject "Unexpected archive name." ;;
esac
case $archive in
  */*|*..*) reject "Unexpected archive name." ;;
esac

if [ -L "$remote" ]; then
  reject "SSH_REMOTE_PATH is a symlink."
fi
if [ ! -d "$remote" ]; then
  reject "SSH_REMOTE_PATH is not a real directory."
fi

parent=$(dirname "$remote")
if [ "$parent" = "/" ] || [ "$parent" = "$remote" ]; then
  reject "Refusing to deploy into a path next to the filesystem root."
fi

# Always use the home deploy directory. Never stage inside the document root,
# even when the document-root parent is not writable.
work=$home/.meet-deploy
case $work in
  "$remote"|"$remote"/*) reject "Deploy directory must not be inside the document root." ;;
esac
if [ -L "$work" ]; then
  reject "Deploy directory is a symlink."
fi

command -v unzip >/dev/null 2>&1 || reject "unzip is not available."
command -v rsync >/dev/null 2>&1 || reject "rsync is not available."

php_bin=${PHP_BIN-}
if [ -z "$php_bin" ]; then
  php_bin=/opt/alt/php83/usr/bin/php
fi
case $php_bin in
  /[A-Za-z0-9._/-]*) ;;
  *) reject "PHP_BIN is not an absolute path with safe characters." ;;
esac
case $php_bin in
  *..*) reject "PHP_BIN must not contain .." ;;
esac
if [ ! -x "$php_bin" ]; then
  reject "PHP binary is not executable."
fi

# Drop any zip that an older deploy left in the document root.
if [ -d "$remote" ]; then
  find "$remote" -maxdepth 1 -type f -name 'meet-*.zip' -delete
fi

if [ ! -f "$work/$archive" ]; then
  reject "Archive was not uploaded into the home deploy directory."
fi

stage=$work/stage
case $stage in
  "$remote"|"$remote"/*) reject "Staging directory must not be inside the document root." ;;
esac

cleanup() {
  status=$?
  rm -rf -- "$stage"
  rm -f -- "$work/$archive"
  if [ -d "$remote" ] && [ ! -L "$remote" ]; then
    # A failed sync must not leave the document root at the stage mode.
    chmod 755 "$remote" || true
    find "$remote" -maxdepth 1 -type f -name 'meet-*.zip' -delete
  fi
  if [ -d "$work" ]; then
    chmod 700 "$work" || true
    find "$work" -maxdepth 1 -type f -name 'meet-*.zip' -delete
  fi
  exit "$status"
}
trap cleanup EXIT

mkdir -p "$work"
chmod 700 "$work"

rm -rf -- "$stage"
mkdir -m 700 "$stage"
unzip -q "$work/$archive" -d "$stage"

for required in index.php config.php .htaccess; do
  if [ ! -f "$stage/$required" ]; then
    reject "Archive is missing $required."
  fi
done

# rsync --delete removes files the new release dropped.
# Excluded destination files are not deleted, so sessions, logs, cache, backups, and uploads survive.
# The document root directory itself is left in place. Renaming public_html on Hostinger
# would take the vhost offline and can fail if the panel expects that directory to stay put.
# --ignore-times: a same-size file must still be replaced when timestamps collide.
# --chmod publishes 755 directories and 644 files. The stage directory stays 700,
# and rsync -a would otherwise copy that mode onto public_html and make the site unreadable.
rsync -a --delete --ignore-times \
  --chmod=Du=rwx,Dgo=rx,Fu=rw,Fgo=r \
  --exclude '/storage/sessions/***' \
  --exclude '/storage/logs/***' \
  --exclude '/storage/cache/***' \
  --exclude '/storage/backups/***' \
  --exclude '/storage/uploads/***' \
  --exclude '/.user.ini' \
  --exclude '/php.ini' \
  --exclude '/.php-version' \
  --exclude '/cgi-bin/***' \
  --exclude '/.well-known/***' \
  --exclude '/error_log' \
  --exclude '/meet-*.zip' \
  "$stage"/ "$remote"/

# rsync -a copies the stage directory mode onto the destination root even with a trailing slash.
chmod 755 "$remote"

mkdir -p \
  "$remote/storage/backups" \
  "$remote/storage/cache" \
  "$remote/storage/logs" \
  "$remote/storage/sessions" \
  "$remote/storage/uploads"
chmod 755 \
  "$remote/storage" \
  "$remote/storage/backups" \
  "$remote/storage/cache" \
  "$remote/storage/logs" \
  "$remote/storage/sessions" \
  "$remote/storage/uploads"

restore_if_missing() {
  rel=$1
  if [ ! -e "$remote/$rel" ] && [ -e "$stage/$rel" ]; then
    cp -a "$stage/$rel" "$remote/$rel"
  fi
}

restore_if_missing storage/.htaccess
restore_if_missing storage/index.html
for dir in backups cache logs sessions uploads; do
  restore_if_missing "storage/$dir/.htaccess"
  restore_if_missing "storage/$dir/index.html"
done

if [ ! -f "$remote/config.php" ]; then
  reject "config.php is missing after the swap."
fi
chmod 640 "$remote/config.php"

echo "Running database migrations."
cd "$remote"
set +e
migrate_output=$("$php_bin" index.php console migrate 2>&1)
migrate_status=$?
set -e
if [ -n "$migrate_output" ]; then
  printf '%s\n' "$migrate_output"
fi
if [ "$migrate_status" -ne 0 ]; then
  reject "Database migration failed."
fi

echo "Deployed archive."
