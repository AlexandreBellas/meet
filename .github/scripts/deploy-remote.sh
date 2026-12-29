#!/usr/bin/env bash
# Unpack a release zip into SSH_REMOTE_PATH and replace the live tree.
# Runtime files under storage/ stay in place. The document root path is not renamed.
set -euo pipefail

reject() {
  echo "$1" >&2
  exit 1
}

remote=${SSH_REMOTE_PATH-}
archive=${ARCHIVE-}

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

command -v unzip >/dev/null 2>&1 || reject "unzip is not available."
command -v rsync >/dev/null 2>&1 || reject "rsync is not available."

if [ ! -f "$remote/$archive" ]; then
  reject "Archive was not uploaded into the remote directory."
fi

# Keep the zip and the unpacked tree outside the document root when the parent is writable.
if [ -w "$parent" ] && [ -x "$parent" ]; then
  work=$parent/.meet-deploy
else
  work=$remote/.meet-deploy
fi
stage=$work/stage

cleanup() {
  status=$?
  rm -rf -- "$stage"
  rm -f -- "$work/$archive"
  if [ -d "$remote" ]; then
    find "$remote" -maxdepth 1 -type f -name 'meet-*.zip' -delete
  fi
  if [ -d "$work" ]; then
    find "$work" -maxdepth 1 -type f -name 'meet-*.zip' -delete
  fi
  exit "$status"
}
trap cleanup EXIT

mkdir -p "$work"
chmod 700 "$work"
mv -f -- "$remote/$archive" "$work/$archive"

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
rsync -a --delete --ignore-times \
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
  --exclude '/.meet-deploy/***' \
  --exclude '/meet-*.zip' \
  "$stage"/ "$remote"/

mkdir -p \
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

echo "Deployed archive."
