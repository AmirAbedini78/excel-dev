# Resilient ErpSmart local bring-up — cached Docker images only (no Hub fpm rebuild).
# Ports: app 8080, mysql 3308, redis 6381
$ErrorActionPreference = "Stop"
$Root = Split-Path $PSScriptRoot -Parent
Set-Location $Root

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

# Point .env at published host ports for artisan from app container using service DNS names
@"
APP_NAME=ErpSmart
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8080
IDENTIFICATION_KEY=local-dev-id-key
DB_CONNECTION=mysql
DB_HOST=erpsmart_e_mysql
DB_PORT=3306
DB_DATABASE=erpsmart
DB_USERNAME=erpsmart
DB_PASSWORD=erpsmart
MAIL_MAILER=array
REDIS_HOST=erpsmart_e_redis
REDIS_PORT=6379
CACHE_STORE=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
FORCE_RTL=false
"@ | Set-Content "$Root\.env" -Encoding UTF8

docker rm -f erpsmart_e_app 2>$null | Out-Null
docker run -d --name erpsmart_e_app --network erpsmart_e_net -p 8080:8000 `
  -v "${Root}:/var/www/html" -w /var/www/html php:8.2-cli `
  bash -lc @'
set -e
apt-get update -qq
DEBIAN_FRONTEND=noninteractive apt-get install -y -qq git unzip libzip-dev libpng-dev libonig-dev default-mysql-client curl >/tmp/apt.log 2>&1
docker-php-ext-install pdo_mysql mbstring zip bcmath >/tmp/ext.log 2>&1
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
composer install --no-interaction --prefer-dist --ignore-platform-reqs --no-scripts
php artisan key:generate --force || true
php artisan migrate --force || true
php -S 0.0.0.0:8000 -t public
'@

Write-Host "App container started. Tail: docker logs -f erpsmart_e_app"
Write-Host "URL: http://localhost:8080"
