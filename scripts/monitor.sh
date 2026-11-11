#!/bin/bash

echo "================================"
echo "       CYBER MONITORING"
echo "================================"

echo ""
echo "System information:"
uname -a

echo ""
echo "Current date:"
date

echo ""
echo "Memory usage:"
free -h

echo ""
echo "Disk usage:"
df -h

echo ""
echo "Running processes:"
ps aux | head -n 10

echo ""
echo "Monitoring completed!"

