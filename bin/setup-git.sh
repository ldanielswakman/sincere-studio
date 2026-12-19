#!/bin/bash
set -e

cd /data/www

# Set up SSH key from environment variable (base64 encoded)
mkdir -p ~/.ssh
echo "$GITHUB_DEPLOY_KEY" | base64 -d > ~/.ssh/github_deploy
chmod 600 ~/.ssh/github_deploy

cat > ~/.ssh/config << EOF
Host github.com
  IdentityFile ~/.ssh/github_deploy
  StrictHostKeyChecking no
EOF

# Configure git identity
git config --global user.email "panel@sincere.studio"
git config --global user.name "Sincere Studio Panel"

# Init repo if not already
if [ ! -d .git ]; then
  git init
  git remote add origin git@github.com:ldanielswakman/sincere-studio.git
  git fetch
  git checkout -f main
  git branch --set-upstream-to=origin/main main
fi

# Write Kirby license from environment variable (base64 encoded), but only if
# there is no valid one yet: Kirby updates this file itself when activating or
# reissuing. A bad value only prints a warning, so it can't fail the deploy.
LICENSE_FILE=/data/www/site/config/.license
if [ -n "$KIRBY_LICENSE" ] && ! grep -qs '"signature"' "$LICENSE_FILE"; then
  LICENSE_TMP=$(mktemp)
  if printf '%s' "$KIRBY_LICENSE" | base64 -d > "$LICENSE_TMP" 2>/dev/null && grep -q '"signature"' "$LICENSE_TMP"; then
    cp "$LICENSE_TMP" "$LICENSE_FILE"
    chmod 600 "$LICENSE_FILE"
    echo "Kirby license written"
  else
    echo "WARNING: KIRBY_LICENSE is not a valid base64 encoded license, skipping"
  fi
  rm -f "$LICENSE_TMP"
fi
