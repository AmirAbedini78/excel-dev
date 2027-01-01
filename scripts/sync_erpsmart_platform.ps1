# Sync ErpSmart platform tree into excel-dev/erpsmart (no secrets, no vendor/node_modules).
# Source default: E:\Projects\ErpSmart
param(
    [string]$Source = "E:\Projects\ErpSmart",
    [string]$Dest = "",
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"
if (-not $Dest) {
    $Dest = Join-Path (Split-Path $PSScriptRoot -Parent) "erpsmart"
}

if (-not (Test-Path $Source)) {
    throw "ErpSmart source missing: $Source"
}

New-Item -ItemType Directory -Force -Path $Dest | Out-Null

$excludeDirs = @(
    ".git", "node_modules", "vendor", "storage\logs", "storage\framework\cache",
    "storage\framework\sessions", "storage\framework\views", ".idea", ".vscode"
)
$excludeFiles = @(".env", ".env.local", "*.pem", "*.key", "docker-build.log")

$xd = ($excludeDirs | ForEach-Object { "/XD"; $_ })
$xf = ($excludeFiles | ForEach-Object { "/XF"; $_ })

$flags = @("/E", "/NFL", "/NDL", "/NJH", "/NJS", "/nc", "/ns", "/np")
if ($DryRun) { $flags += "/L" }

Write-Host "Sync $Source -> $Dest (DryRun=$DryRun)"
& robocopy $Source $Dest @flags @xd @xf
$code = $LASTEXITCODE
# robocopy 0-7 = success-ish
if ($code -ge 8) { throw "robocopy failed with code $code" }

$gitignore = @"
/vendor/
/node_modules/
/public/hot
/public/storage
/storage/*.key
.env
.env.*
!.env.example
docker-build.log
.phpunit.result.cache
Homestead.json
Homestead.yaml
auth.json
npm-debug.log
yarn-error.log
"@
Set-Content -Path (Join-Path $Dest ".gitignore") -Value $gitignore -Encoding UTF8

$identity = @"
{
  "name": "erpsmart-platform",
  "synced_from": "$Source",
  "synced_at_utc": "$(Get-Date).ToUniversalTime().ToString('o')",
  "source_git_sha": "$(Push-Location $Source; git rev-parse HEAD 2>$null; Pop-Location)",
  "note": "Laravel/Vue shell; financial SoR remains excel-dev root until domain re-home."
}
"@
# Fix identity JSON properly
$sha = ""
Push-Location $Source
try { $sha = (git rev-parse HEAD 2>$null) } catch { $sha = "unknown" }
Pop-Location
$meta = [ordered]@{
    name = "erpsmart-platform"
    synced_from = $Source
    synced_at_utc = (Get-Date).ToUniversalTime().ToString("o")
    source_git_sha = "$sha"
    note = "Laravel/Vue shell; financial SoR remains excel-dev root until domain re-home."
}
$meta | ConvertTo-Json | Set-Content (Join-Path $Dest "ERPSMART_PLATFORM_IDENTITY.json") -Encoding UTF8

Write-Host "Sync complete. robocopy_code=$code sha=$sha"
exit 0
