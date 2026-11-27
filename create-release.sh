#!/usr/bin/env bash
set -euo pipefail

project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
version="$(tr -d '[:space:]' < "${project_root}/VERSION")"
output_dir="${project_root}/dist"
archive="${output_dir}/family-manager-${version}.zip"

command -v zip >/dev/null 2>&1 || {
  echo "The zip command is required." >&2
  exit 1
}

mkdir -p "${output_dir}"
rm -f "${archive}"
cd "${project_root}"
zip -rq "${archive}" . \
  -x '.git/*' '.github/*' 'dist/*' 'backups/*' \
     'storage/config.php' 'storage/*.log' '*.zip' '.DS_Store'

echo "Created ${archive}"
