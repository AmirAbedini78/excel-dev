#!/usr/bin/env bash
set -euo pipefail
DB="${P23_DB_NAME:-exceldev_p23_rc1}"
SRC="${P23_CLONE_SCHEMA_FROM:-exceldev_sor}"
mysql -uroot -proot -e "DROP DATABASE IF EXISTS \`${DB}\`; CREATE DATABASE \`${DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysqldump -uroot -proot --no-data "${SRC}" | mysql -uroot -proot "${DB}"
mysql -uroot -proot -e "GRANT ALL ON \`${DB}\`.* TO 'exceldev'@'%'; FLUSH PRIVILEGES;"
echo "P23 MYSQL: READY database=${DB} cloned_from=${SRC}"