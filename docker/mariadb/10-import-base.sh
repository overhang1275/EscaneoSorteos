#!/bin/sh
set -eu

if [ ! -r /seed/base2.0.sql ]; then
  echo "No se encontro /seed/base2.0.sql" >&2
  exit 1
fi

# MariaDB no usa DEFAULT ENCRYPTION del dump y el dump referencia una tabla
# de temporada que no viene incluida. Quitamos solo esa clave foranea ausente.
sed \
  -e "s@ /\*!80016 DEFAULT ENCRYPTION='N' \*/;@;@" \
  -e '/CONSTRAINT `FK_tb_repos_tb_tickets` FOREIGN KEY/d' \
  /seed/base2.0.sql \
  | mariadb --protocol=socket -uroot -p"${MARIADB_ROOT_PASSWORD}"
