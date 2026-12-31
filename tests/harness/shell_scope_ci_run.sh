#!/usr/bin/env bash
# Fail-closed runner for shell mapping, scope, posting, and form tests.
# A skipped test or a non-zero exit fails the job. This script does not deploy.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

run_test() {
  local file="$1"
  local expect="$2"
  local log
  log="$(mktemp)"
  set +e
  php "$file" >"$log" 2>&1
  local status=$?
  set -e
  cat "$log"
  if grep -Eqi '(^|[[:space:]])SKIP:' "$log"; then
    echo "FAIL: $file was skipped" >&2
    rm -f "$log"
    exit 1
  fi
  if [[ "$status" -ne 0 ]]; then
    echo "FAIL: $file exited $status" >&2
    rm -f "$log"
    exit 1
  fi
  if ! grep -Fq "$expect" "$log"; then
    echo "FAIL: $file did not print $expect" >&2
    rm -f "$log"
    exit 1
  fi
  rm -f "$log"
}

run_test tests/php_shell_mapping_admin_test.php "SHELL MAPPING ADMIN TEST: PASS"
run_test tests/php_shell_scope_proposal_test.php "SHELL SCOPE PROPOSAL TEST: PASS"
run_test tests/php_shell_posting_proposal_test.php "SHELL POSTING PROPOSAL TEST: PASS"
run_test tests/php_sor_form_writes_test.php "SOR FORM WRITES TEST: PASS"

echo "SHELL SCOPE CI: PASS"
