#!/bin/bash

# Logging Cleanup Helper Script
# This script helps identify excessive logging in your Laravel project

echo "==================================="
echo "Logging Cleanup Analysis"
echo "==================================="
echo ""

echo "📊 Controllers with most logs:"
echo "-----------------------------------"
grep -r "Log::" app/Http/Controllers --include="*.php" -l | \
    xargs -I {} sh -c 'echo "$(grep -c "Log::" {}) {}"' | \
    sort -rn | head -15
echo ""

echo "🔍 Common log patterns to review:"
echo "-----------------------------------"

echo "1. Success logs (likely unnecessary):"
grep -r "Log::info.*success" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "2. Request received logs (likely unnecessary):"
grep -r "Log::info.*request" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "3. Debug logs (should be removed):"
grep -r "Log::debug" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "4. Info logs (review for necessity):"
grep -r "Log::info" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "✅ Good logs to keep:"
echo "-----------------------------------"
echo "Error logs:"
grep -r "Log::error" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "Warning logs:"
grep -r "Log::warning" app/Http/Controllers --include="*.php" -c | grep -v ":0$" | head -10
echo ""

echo "==================================="
echo "💡 Recommendations:"
echo "==================================="
echo "1. Review controllers with >5 logs"
echo "2. Remove 'success' and 'request received' logs"
echo "3. Keep error and warning logs"
echo "4. Use LogsPerformance trait for consistency"
echo "5. See LOGGING_STRATEGY.md for guidelines"
echo "==================================="
