# Build ErpSmart Vue assets for cPanel static deploy.
param(
    [string]$Root = "",
    [switch]$Ci
)

$ErrorActionPreference = "Stop"
if (-not $Root) {
    $Root = Join-Path (Split-Path $PSScriptRoot -Parent) "erpsmart"
}
if (-not (Test-Path (Join-Path $Root "package.json"))) {
    throw "package.json missing under $Root"
}

Push-Location $Root
try {
    if ($Ci -or -not (Test-Path "node_modules")) {
        npm ci
    }
    npm run build
    $manifest = Join-Path $Root "public\build\manifest.json"
    if (-not (Test-Path $manifest)) {
        throw "Vite manifest missing after build: $manifest"
    }
    Write-Host "VUE_BUILD_OK manifest=$manifest"
} finally {
    Pop-Location
}
