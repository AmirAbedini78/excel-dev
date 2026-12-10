# Resilient ErpSmart local bring-up — nginx + php-fpm (cached images; no Hub rebuild).
# Network/volumes: erpsmart_e_net, erpsmart_e_mysql_data
# Ports: app/nginx 8088, mysql 3308, redis 6381
# Images: erpsmart-app:latest (php-fpm), safadarou-nginx:latest (or nginx:1.27-alpine), mysql:8.0, redis:7-alpine
$ErrorActionPreference = "Stop"
$Root = Split-Path $PSScriptRoot -Parent
Set-Location $Root

$AppPort = 8088
$PhpImage = "erpsmart-app:latest"
$NginxImage = "safadarou-nginx:latest"
$NginxFallback = "nginx:1.27-alpine"

function Test-DockerImage([string]$name) {
  $id = docker images -q $name 2>$null
  return [bool]$id
}

if (-not (Test-DockerImage $PhpImage)) {
  throw "Missing image $PhpImage. Build once via Dockerfile (php-fpm) when Hub is reachable, or retag an existing fpm image as erpsmart-app:latest."
}
if (-not (Test-DockerImage $NginxImage)) {
  if (Test-DockerImage $NginxFallback) {
    $NginxImage = $NginxFallback
  } else {
    throw "Missing nginx image ($NginxImage / $NginxFallback). Pull when Hub is reachable."
  }
}

docker network create erpsmart_e_net 2>$null | Out-Null
docker volume create erpsmart_e_mysql_data 2>$null | Out-Null

function Ensure-Container($name, $args) {
  $exists = docker ps -a --filter "name=^/$name$" --format "{{.Names}}"
  if ($exists) {
    docker start $name | Out-Null
  } else {
    docker run -d --name $name @args
  }
}

Ensure-Container erpsmart_e_redis @("--network","erpsmart_e_net","-p","6381:6379","redis:7-alpine")
Ensure-Container erpsmart_e_mysql @(
  "--network","erpsmart_e_net","-p","3308:3306",
  "-e","MYSQL_DATABASE=erpsmart","-e","MYSQL_ROOT_PASSWORD=root",
  "-e","MYSQL_USER=erpsmart","-e","MYSQL_PASSWORD=erpsmart",
  "-v","erpsmart_e_mysql_data:/var/lib/mysql","mysql:8.0"
)

Write-Host "Waiting for MySQL..."
for ($i=0; $i -lt 40; $i++) {
  docker exec erpsmart_e_mysql mysqladmin ping -h127.0.0.1 -uroot -proot --silent 2>$null
  if ($LASTEXITCODE -eq 0) { break }
  Start-Sleep 3
}

$envPath = Join-Path $Root ".env"
$existingKey = ""
if (Test-Path $envPath) {
  $m = Select-String -Path $envPath -Pattern '^APP_KEY=(.+)$' | Select-Object -First 1
  if ($m) { $existingKey = $m.Matches[0].Groups[1].Value.Trim() }
}

@"
APP_NAME=ErpSmart
APP_ENV=local
APP_KEY=$existingKey
APP_DEBUG=false
APP_URL=http://localhost:$AppPort
APP_LOCALE=fa_IR
IDENTIFICATION_KEY=local-dev-id-key
LOG_CHANNEL=stack
DB_CONNECTION=mysql
DB_HOST=erpsmart_e_mysql
DB_PORT=3306
DB_DATABASE=erpsmart
DB_USERNAME=erpsmart
DB_PASSWORD=erpsmart
MAIL_MAILER=array
REDIS_HOST=erpsmart_e_redis
REDIS_PORT=6379
REDIS_CLIENT=predis
CACHE_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=sync
SESSION_DRIVER=redis
FORCE_RTL=true
HTML_PURIFY=true
DEBUGBAR_ENABLED=false
TELESCOPE_ENABLED=false
"@ | Set-Content $envPath -Encoding UTF8

$nginxConf = Join-Path $Root "docker\nginx\local-e.conf"
if (-not (Test-Path $nginxConf)) {
  throw "Missing $nginxConf (fastcgi_pass erpsmart_e_php:9000)."
}

# Replace legacy php -S / previous app containers
docker rm -f erpsmart_e_app erpsmart_e_app_fast erpsmart_e_php erpsmart_e_nginx 2>$null | Out-Null

docker run -d --name erpsmart_e_php --network erpsmart_e_net `
  -v "${Root}:/var/www/html" -w /var/www/html `
  $PhpImage | Out-Null

docker run -d --name erpsmart_e_nginx --network erpsmart_e_net -p "${AppPort}:80" `
  -v "${Root}:/var/www/html" `
  -v "${nginxConf}:/etc/nginx/conf.d/default.conf:ro" `
  $NginxImage | Out-Null

Write-Host "Waiting for nginx+php-fpm..."
$ready = $false
for ($i=0; $i -lt 30; $i++) {
  try {
    $code = (Invoke-WebRequest -Uri "http://127.0.0.1:$AppPort/login" -UseBasicParsing -TimeoutSec 10).StatusCode
    if ($code -eq 200) { $ready = $true; break }
  } catch {
    Start-Sleep 2
  }
}
if (-not $ready) {
  Write-Host "WARN: /login not ready yet. Check: docker logs erpsmart_e_php ; docker logs erpsmart_e_nginx"
}

# Ensure app key + caches + Vue i18n bundle (storage/i18n-locales.js is gitignored)
docker exec erpsmart_e_php php artisan key:generate --force 2>$null | Out-Null
docker exec erpsmart_e_php php artisan config:cache 2>$null | Out-Null
docker exec erpsmart_e_php php artisan route:cache 2>$null | Out-Null
docker exec erpsmart_e_php php artisan view:cache 2>$null | Out-Null
docker exec erpsmart_e_php php artisan translator:json 2>$null
if ($LASTEXITCODE -ne 0) {
  Write-Host "WARN: translator:json failed — UI may show raw i18n keys until it succeeds."
}

Write-Host "Stack up: nginx ($NginxImage) + php-fpm ($PhpImage) + mysql + redis"
Write-Host "URL: http://127.0.0.1:$AppPort/login"
Write-Host "Logs: docker logs -f erpsmart_e_nginx ; docker logs -f erpsmart_e_php"
