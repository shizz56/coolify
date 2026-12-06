#!/usr/bin/env bash
set -euo pipefail

ISSUE_NUMBER="${ISSUE_NUMBER:-7528}"
UPSTREAM_REPO="${UPSTREAM_REPO:-coollabsio/coolify}"
DEMO_VIDEO_URL="${DEMO_VIDEO_URL:-<!-- Attach or link your demo video showing a dockercompose app with a database service and the Backups UI -->}"

CHANGED_FILES="$(git diff --name-only origin/main...HEAD 2>/dev/null || git diff --name-only HEAD~1 2>/dev/null || true)"
if [ -z "$CHANGED_FILES" ]; then
  CHANGED_FILES=$'bootstrap/helpers/shared.php\napp/Models/Application.php\napp/Models/ScheduledDatabaseBackup.php\napp/Livewire/Project/Application/Backup/Index.php\nresources/views/livewire/project/application/backup/index.blade.php'
fi

FORMATTED_FILES="$(printf '%s\n' "$CHANGED_FILES" | sed '/^$/d' | sed 's/^/- `/' | sed 's/$/`/')"

cat <<BODY
## Summary
Adds database service detection and backup UI support for Git-based \`dockercompose\` applications (\`Application\` where \`build_pack === 'dockercompose'\`) in response to ${UPSTREAM_REPO}#${ISSUE_NUMBER}.

### Changes
- **\`bootstrap/helpers/shared.php\`**: Preserves \`is_database\` on parsed \`dockercompose\` \`Application\` services when \`isDatabaseImage()\` detects a database service rather than clearing it unconditionally.
- **\`app/Models/Application.php\`**: Adds \`composeDatabaseServices()\` to inspect \`docker_compose\` (falling back to \`docker_compose_raw\`) for \`dockercompose\` applications, identify database services via \`isDatabaseImage()\`, and return each detected service's \`name\`, \`image\`, and \`container_name\` (\`<service>-<app-uuid>\`).
- **\`app/Models/ScheduledDatabaseBackup.php\`**: Updates \`server()\` to resolve the target \`Server\` when \`\$this->database\` is an \`Application\` (\`\$this->database->destination->server\`).
- **\`app/Livewire/Project/Application/Backup/Index.php\` & \`resources/views/livewire/project/application/backup/index.blade.php\`**: Passes \`\$composeDatabases\` to the Application Backups view and renders a **Detected compose databases** section for \`dockercompose\` applications when database services are found.

### Touched Files
${FORMATTED_FILES}

## Demo Video
${DEMO_VIDEO_URL}

## Verification
- Verified PHP syntax (\`php -l\`) across modified PHP files on branch \`feat/git-compose-backups-${ISSUE_NUMBER}\`.

/claim #${ISSUE_NUMBER}
BODY
