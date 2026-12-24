#!/bin/bash
set -euo pipefail
source /etc/roombooking/deploy.env
key="${1:?release key required}"
[[ "$key" =~ ^releases/[a-zA-Z0-9._-]+\.tar\.gz$ ]] || exit 2
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
aws s3 cp "s3://$ARTIFACT_BUCKET/$key" "$tmp/release.tar.gz" --region "$AWS_REGION"
tar -xzf "$tmp/release.tar.gz" -C "$tmp"
find "$tmp/app" -name '*.php' -print0 | xargs -0 -n1 php -l
# Preserve the database and configuration. Database migrations must be explicitly tested.
rm -rf /opt/roombooking/app.previous
mv /opt/roombooking/app /opt/roombooking/app.previous
mv "$tmp/app" /opt/roombooking/app
chmod -R a+rX /opt/roombooking/app
if ! systemctl reload php-fpm || ! curl -kfsS https://localhost/ >/dev/null; then
  rm -rf /opt/roombooking/app
  mv /opt/roombooking/app.previous /opt/roombooking/app
  systemctl reload php-fpm
  exit 1
fi
