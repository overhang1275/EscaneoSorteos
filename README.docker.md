# Ejecutar la app original con MariaDB

Requiere Docker Engine con el plugin Docker Compose. La primera inicializacion carga el esquema de `base2.0.sql` en el volumen `mariadb_base2_data`.

```sh
cp .env.docker.example .env
sudo docker compose up --build -d
```

Abre <http://localhost:8080>. MariaDB queda disponible solo en el equipo local en el puerto `3307`.

Para consultar los servicios y sus logs:

```sh
sudo docker compose ps
sudo docker compose logs -f web db
```

El archivo `base2.0.sql` contiene estructura, pero no registros. El volumen nuevo conserva la base al detener los contenedores; `sudo docker compose down` no lo borra. `sudo docker compose down -v` elimina los volúmenes del proyecto.

La importacion del dump sucede unicamente al crear el volumen por primera vez. Si cambias `.env` despues de inicializarlo, las credenciales de MariaDB existentes no cambian automaticamente.

Los tokens del popup se configuran en `SCANNER_OVERRIDE_TOKENS` dentro de `.env`, con pares `alias:token` separados por coma. Por ejemplo: `supervisor1:token_hex,supervisor2:otro_token_hex`. Si la variable queda vacía, el popup no acepta tokens de desbloqueo.

`base2.0.sql` crea el usuario reservado `0000` (`no_scan`, sin contraseña ni acceso de inicio de sesión). Para crear las cuentas iniciales, agrega temporalmente `INITIAL_ADMIN_USER` y `INITIAL_ADMIN_PASSWORD` a `.env` (contraseña de 12 caracteres o más) y recrea el servicio web. El primer intento de acceso crea al administrador con ID `0001`. En bases existentes, el primer acceso también agrega `0000` si falta. Después de entrar, elimina las dos variables del administrador y recrea el servicio otra vez.

## Instalación automática en Proxmox VE

El repositorio debe estar publicado en GitHub. En la consola de un nodo Proxmox VE como `root`, ejecuta:

```sh
bash -c "$(curl -fsSL https://raw.githubusercontent.com/AnthonyTepach/EscaneoSorteos/main/install-proxmox-lxc.sh)"
```

El asistente crea un contenedor no privilegiado con Ubuntu 24.04 LTS, instala Docker Engine y Compose desde el repositorio oficial de Docker, descarga este repositorio y pregunta los recursos, la red, el usuario y la contraseña del administrador, y los ajustes opcionales de correo y tokens. Antes de crear el contenedor muestra el resumen y pide escribir `CREAR`. La base incluye el usuario reservado `0000 / no_scan`, que no es una cuenta de inicio de sesión.

El nodo Proxmox necesita acceso a Internet y la plantilla `ubuntu-24.04-standard` disponible en `pveam`. Docker dentro del LXC requiere `nesting`, `keyctl` y FUSE; el instalador usa `fuse-overlayfs` como controlador de almacenamiento. Docker Engine admite Ubuntu 24.04 LTS según su [documentación oficial](https://docs.docker.com/engine/install/ubuntu/). La contraseña inicial de administrador se conserva hasta que, tras iniciar sesión por primera vez, ejecutes en el nodo:

```sh
pct exec <CTID> -- escaneo-finalizar-setup
```

Esto elimina las credenciales temporales del `.env` y recrea el contenedor web.
