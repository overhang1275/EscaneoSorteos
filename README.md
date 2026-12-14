# EscaneoSorteos

Aplicación web para controlar el escaneo y avance de boletos por cartera. Está construida sobre CodeIgniter 3, PHP y MariaDB, y puede ejecutarse con Docker Compose o instalarse en un contenedor LXC de Proxmox VE.

## Funciones

- Escaneo de boletos en orden de control, con registro de operador, fecha y hora.
- Validación transaccional del siguiente boleto pendiente e índices para búsquedas por cartera.
- Reportes con filtros por periodo y operador, avance, proyección de ritmo e incidencias.
- Exportación CSV, impresión y descarga TXT de carteras pendientes.
- Carga de boletos desde CSV exportado por DuckDB, con vista previa y asignación de columnas.
- Respaldo antes del reemplazo y limpieza de boletos e historial relacionado; las cuentas de usuario se conservan.
- Administración de cuentas y permisos por rol.

## Roles

| Rol | Acceso |
| --- | --- |
| `Escaneo` | Estación de escaneo |
| `supervisor` | Reportes |
| `Admin` | Escaneo, reportes, base de boletos y usuarios |

El identificador `0000` está reservado para boletos sin operador asignado (`no_scan`) y no permite iniciar sesión.

## Ejecutar con Docker Compose

Requisitos: Docker Engine y el plugin Docker Compose.

```sh
git clone https://github.com/overhang1275/EscaneoSorteos.git
cd EscaneoSorteos
cp .env.docker.example .env
```

Antes del primer arranque, edita `.env`: sustituye las contraseñas de ejemplo de MariaDB por valores únicos y configura `INITIAL_ADMIN_USER` y `INITIAL_ADMIN_PASSWORD`. El usuario debe tener entre 3 y 50 caracteres; la contraseña, al menos 12. No compartas ni publiques `.env`.

```sh
sudo docker compose up --build -d
sudo docker compose ps
```

Abre <http://localhost:8080> e inicia sesión con las credenciales iniciales. El primer acceso crea la cuenta `Admin` con identificador `0001`. Después, elimina `INITIAL_ADMIN_USER` e `INITIAL_ADMIN_PASSWORD` de `.env` y recrea el servicio web:

```sh
sudo docker compose up -d --force-recreate web
```

La base se inicializa desde `base2.0.sql` solo cuando MariaDB crea el volumen por primera vez. Ese archivo contiene el esquema y los índices, no una base de boletos de producción. Los datos persisten al detener los contenedores. `sudo docker compose down -v` elimina el volumen y sus datos.

### Base Docker ya existente

Aplica una sola vez los índices de lectura si la base se inicializó antes de que estuvieran en el esquema:

```sh
sudo docker compose exec -T db sh -lc 'mariadb --protocol=socket -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < database/migrations/2026-12-14-scan-indexes.sql
```

La estación carga la cartera al abrirla; cada lectura actualiza el boleto correspondiente sin volver a descargar todas sus filas.

## Carga de una base CSV

En **Base de boletos**, descarga primero el respaldo, carga el CSV exportado desde DuckDB, asigna los campos requeridos y revisa la vista previa antes de reemplazar los boletos. El sistema completa automáticamente los campos operativos: operador `0000`, fecha `0000-00-00`, hora `00:00:00` y estado `NO`. La limpieza elimina boletos y registros relacionados, pero conserva `tb_usuarios`.

## Tokens de incidencias

Opcionalmente, configura `SCANNER_OVERRIDE_TOKENS` en `.env` como pares `alias:token` separados por coma. El alias que autoriza una incidencia queda registrado para los reportes. Las cuentas `supervisor` solo tienen acceso a Reportes; el token de incidencia es un control separado.

## Instalación en Proxmox VE

En la consola de un nodo Proxmox VE como `root`:

```sh
bash -c "$(curl -fsSL https://raw.githubusercontent.com/overhang1275/EscaneoSorteos/main/install-proxmox-lxc.sh)"
```

El asistente crea un LXC no privilegiado con Ubuntu 24.04 LTS, instala Docker Engine y Compose, y solicita los recursos, la red y las credenciales iniciales. Revisa el resumen y confirma con `CREAR` antes de continuar. El nodo necesita acceso a Internet y una plantilla Ubuntu 24.04 disponible. Para más detalles, consulta [README.docker.md](README.docker.md).

## Manual de usuario

- [Manual en PDF](docs/manual-usuario-escaneo-sorteos.pdf)
- [Fuente HTML](docs/manual-usuario.html)

## Desarrollo

La imagen web usa Apache y PHP 7.4; MariaDB usa la imagen 11.8. Para revisar logs:

```sh
sudo docker compose logs -f web db
```

No uses copias de bases con datos reales para desarrollo o publicación. Mantén credenciales, tokens y archivos `.env` fuera de Git.

## Licencia

Consulta [LICENSE](LICENSE).
