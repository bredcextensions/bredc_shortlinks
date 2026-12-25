# Shared by disposable HTTPS and external discovery tests.
discover_external() {
  local attempt code
  for attempt in 1 2 3; do
    echo "Joomla discovery $1 attempt $attempt"
    if run_discovery "$1"; then return 0; else code=$?; fi
    if [[ "$code" != 75 || "$attempt" == 3 ]]; then return "$code"; fi
    sleep "$((attempt * 2))"
    verify_source || return 1
  done
}
