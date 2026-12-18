#!/usr/bin/env bash
set -euo pipefail
LOG_FILE="/var/log/cyber-monitoring.log"
while true; do
  TS=$(date -u +"%Y-%m-%d %H:%M:%S")
  LOAD=$(awk '{print $1}' /proc/loadavg)
  MEM_USED=$(free -m | awk '/Mem:/ {print $3}')
  echo "$TS load=$LOAD mem_used_mb=$MEM_USED" >> "$LOG_FILE"
  sleep 10
done
