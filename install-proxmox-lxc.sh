#!/usr/bin/env bash
set -Eeuo pipefail

REPO_DEFAULT="https://github.com/AnthonyTepach/EscaneoSorteos.git"
BRANCH_DEFAULT="main"
APP_DIR="/opt/escaneo-sorteos"
TEMP_ENV=""
CT_CREATED=0

die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
info() { printf '\n==> %s\n' "$*"; }
warn() { printf 'AVISO: %s\n' "$*" >&2; }

cleanup() {
  if [[ -n "$TEMP_ENV" && -f "$TEMP_ENV" ]]; then
    shred -u "$TEMP_ENV" 2>/dev/null || rm -f "$TEMP_ENV"
  fi
}
trap cleanup EXIT
trap 'status=$?; printf "\nLa instalación se interrumpió (código %s)." "$status" >&2; if (( CT_CREATED )); then printf " El CT %s se conserva para revisar los logs. Usa: pct enter %s\n" "$CTID" "$CTID" >&2; else printf "\n" >&2; fi; exit "$status"' ERR

[[ $EUID -eq 0 ]] || die "Ejecuta este instalador como root en un nodo Proxmox VE."
[[ -d /etc/pve ]] || die "No se detectó Proxmox VE (/etc/pve no existe)."
for command in pct pvesm pveam pvesh curl openssl awk sed grep; do
  command -v "$command" >/dev/null 2>&1 || die "Falta el comando requerido: $command"
done
pveam update

read_default() {
  local prompt="$1" default="$2" answer
  read -r -p "$prompt [$default]: " answer
  printf '%s' "${answer:-$default}"
}

read_secret() {
  local prompt="$1" answer
  read -r -s -p "$prompt: " answer
  printf '\n' >&2
  printf '%s' "$answer"
}

read_number() {
  local prompt="$1" default="$2" min="$3" max="$4" answer
  while true; do
    answer="$(read_default "$prompt" "$default")"
    [[ "$answer" =~ ^[0-9]+$ ]] && (( answer >= min && answer <= max )) && { printf '%s' "$answer"; return; }
    printf 'Ingresa un número entre %s y %s.\n' "$min" "$max" >&2
  done
}

pick_storage() {
  local content="$1" default="$2" answer
  local -a choices=()
  mapfile -t choices < <(pvesm status --content "$content" 2>/dev/null | awk 'NR > 1 && $3 == "active" {print $1}')
  ((${#choices[@]})) || die "No hay almacenamiento activo con contenido '$content'."
  if printf '%s\n' "${choices[@]}" | grep -Fxq "$default"; then
    answer="$(read_default "Almacenamiento para $content" "$default")"
  else
    answer="$(read_default "Almacenamiento para $content (${choices[*]})" "${choices[0]}")"
  fi
  printf '%s\n' "${choices[@]}" | grep -Fxq "$answer" || die "El almacenamiento '$answer' no está disponible para $content."
  printf '%s' "$answer"
}

compose_quote() {
  local value="$1"
  value="${value//\\/\\\\}"
  value="${value//\'/\\\'}"
  printf "'%s'" "$value"
}

printf '%s\n' 'Instalador de EscaneoSorteos para Proxmox VE'
printf '%s\n' 'Crea un contenedor LXC Ubuntu 24.04 LTS e instala Docker Engine y Compose.'
printf '%s\n' 'La base reserva automáticamente el identificador 0000 para no_scan.'

NEXT_ID="$(pvesh get /cluster/nextid)"
CTID="$(read_number 'ID del contenedor' "$NEXT_ID" 100 999999999)"
if pct status "$CTID" >/dev/null 2>&1; then die "El CT $CTID ya existe."; fi
HOSTNAME="$(read_default 'Hostname' 'escaneo-sorteos')"
[[ "$HOSTNAME" =~ ^[A-Za-z0-9][A-Za-z0-9.-]{0,62}$ ]] || die "Hostname inválido."
CORES="$(read_number 'Núcleos de CPU' 2 1 64)"
MEMORY="$(read_number 'Memoria en MB' 3072 1024 1048576)"
DISK="$(read_number 'Disco root en GB' 16 8 1048576)"
WEB_PORT="$(read_number 'Puerto web del nodo' 8080 1 65535)"
BRIDGE="$(read_default 'Bridge de red' 'vmbr0')"
[[ "$BRIDGE" =~ ^[A-Za-z0-9_.:-]{1,32}$ ]] || die "Nombre de bridge inválido."

ROOT_STORAGE="$(pick_storage rootdir local-lvm)"
TEMPLATE_STORAGE="$(pick_storage vztmpl local)"
TEMPLATE="$(pveam available --section system | awk '/ubuntu-24\.04-standard_.*_amd64\.tar\.(zst|gz|xz)$/ {print $2}' | sort -V | tail -n 1)"
[[ -n "$TEMPLATE" ]] || die "No se encontró una plantilla Ubuntu 24.04 en pveam."

NETWORK_MODE="$(read_default 'Red del contenedor (dhcp o static)' 'dhcp')"
if [[ "$NETWORK_MODE" == 'dhcp' ]]; then
  NET_CONFIG="name=eth0,bridge=$BRIDGE,ip=dhcp,ip6=auto"
elif [[ "$NETWORK_MODE" == 'static' ]]; then
  STATIC_CIDR="$(read_default 'IPv4 estática con prefijo (ej. 192.168.1.50/24)' '')"
  GATEWAY="$(read_default 'Gateway IPv4' '')"
  [[ "$STATIC_CIDR" =~ ^[0-9]{1,3}(\.[0-9]{1,3}){3}/[0-9]{1,2}$ ]] || die "La dirección IPv4/CIDR no es válida."
  [[ "$GATEWAY" =~ ^[0-9]{1,3}(\.[0-9]{1,3}){3}$ ]] || die "Gateway IPv4 inválido."
  NET_CONFIG="name=eth0,bridge=$BRIDGE,ip=$STATIC_CIDR,gw=$GATEWAY,ip6=auto"
else
  die "Selecciona 'dhcp' o 'static'."
fi

REPO_URL="$(read_default 'URL pública Git del proyecto' "$REPO_DEFAULT")"
BRANCH="$(read_default 'Rama Git' "$BRANCH_DEFAULT")"
[[ "$REPO_URL" =~ ^https://[^[:space:]]+\.git$ ]] || die "Usa una URL HTTPS de Git terminada en .git."
[[ "$BRANCH" =~ ^[A-Za-z0-9._/-]+$ ]] || die "Nombre de rama inválido."

while true; do
  ADMIN_USER="$(read_default 'Usuario del administrador inicial (3-50 caracteres)' 'admin')"
  [[ "$ADMIN_USER" =~ ^[A-Za-z0-9._-]{3,50}$ && "$ADMIN_USER" != 'no_scan' ]] || { printf 'Usuario inválido; no puede ser no_scan.\n' >&2; continue; }
  ADMIN_PASS="$(read_secret 'Contraseña inicial (12-100 caracteres)')"
  [[ ${#ADMIN_PASS} -ge 12 && ${#ADMIN_PASS} -le 100 ]] || { printf 'Usa una contraseña de 12 a 100 caracteres.\n' >&2; continue; }
  ADMIN_CONFIRM="$(read_secret 'Confirma la contraseña')"
  [[ "$ADMIN_PASS" == "$ADMIN_CONFIRM" ]] && break
  printf 'Las contraseñas no coinciden.\n' >&2
done
unset ADMIN_CONFIRM

BASE_URL="$(read_default 'URL base pública (vacío para detectar IP al terminar)' '')"
SCANNER_TOKENS="$(read_secret 'Tokens de popup alias:token separados por coma (vacío si no se usan)')"
SMTP_HOST="$(read_default 'Servidor SMTP (vacío si no se usa)' '')"
SMTP_PORT="$(read_default 'Puerto SMTP' '587')"
SMTP_USER="$(read_default 'Usuario SMTP (vacío si no se usa)' '')"
SMTP_PASS="$(read_secret 'Contraseña SMTP (vacío si no se usa)')"
MAIL_TO="$(read_default 'Correo destino para reposiciones (vacío si no se usa)' '')"

ROOT_PASSWORD="$(openssl rand -hex 24)"
DB_ROOT_PASSWORD="$(openssl rand -hex 32)"
DB_PASSWORD="$(openssl rand -hex 32)"

cat <<SUMMARY

Se creará:
  CT:          $CTID ($HOSTNAME)
  Recursos:    $CORES CPU, ${MEMORY} MB RAM, ${DISK} GB
  Red:         $NETWORK_MODE por $BRIDGE
  Almacén:     $ROOT_STORAGE (root), $TEMPLATE_STORAGE (plantilla)
  Plantilla:   $TEMPLATE
  Proyecto:    $REPO_URL ($BRANCH)
  Puerto web:  $WEB_PORT
  Admin:       $ADMIN_USER (la aplicación reservará 0000 para no_scan)

El contenedor será no privilegiado y habilitará nesting, keyctl y FUSE para Docker.
La contraseña root del contenedor se generará aleatoriamente y no se mostrará;
puedes entrar desde el nodo con: pct enter $CTID
SUMMARY
read -r -p "Escribe CREAR para continuar: " CONFIRM
[[ "$CONFIRM" == 'CREAR' ]] || die "Cancelado sin crear el contenedor."

info "Comprobando plantilla Ubuntu 24.04 LTS"
if ! pveam list "$TEMPLATE_STORAGE" | awk '{print $1}' | grep -Fq "$TEMPLATE"; then
  pveam download "$TEMPLATE_STORAGE" "$TEMPLATE"
fi

info "Creando el contenedor LXC"
pct create "$CTID" "$TEMPLATE_STORAGE:vztmpl/$TEMPLATE" \
  --hostname "$HOSTNAME" \
  --unprivileged 1 \
  --features nesting=1,keyctl=1,fuse=1 \
  --cores "$CORES" --memory "$MEMORY" --swap 512 \
  --rootfs "$ROOT_STORAGE:$DISK" \
  --net0 "$NET_CONFIG" \
  --password "$ROOT_PASSWORD" \
  --onboot 1 --start 1
CT_CREATED=1
unset ROOT_PASSWORD

info "Esperando que Ubuntu arranque"
for attempt in $(seq 1 60); do
  if pct exec "$CTID" -- test -x /usr/bin/apt-get 2>/dev/null; then break; fi
  sleep 2
done
pct exec "$CTID" -- test -x /usr/bin/apt-get || die "El contenedor no inició Ubuntu."

info "Instalando Docker Engine y Compose dentro del LXC"
pct exec "$CTID" -- bash -s <<'GUEST_DOCKER_SETUP'
set -Eeuo pipefail
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends ca-certificates curl git gnupg fuse-overlayfs
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
printf 'Types: deb\nURIs: https://download.docker.com/linux/ubuntu\nSuites: %s\nComponents: stable\nArchitectures: %s\nSigned-By: /etc/apt/keyrings/docker.asc\n' \
  "$(. /etc/os-release && echo "$VERSION_CODENAME")" "$(dpkg --print-architecture)" \
  > /etc/apt/sources.list.d/docker.sources
apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
install -d -m 0755 /etc/docker
cat > /etc/docker/daemon.json <<'DOCKER_DAEMON'
{"storage-driver":"fuse-overlayfs","log-driver":"local"}
DOCKER_DAEMON
systemctl enable --now docker.socket docker.service
docker compose version
test -S /var/run/docker.sock
GUEST_DOCKER_SETUP

info "Descargando el proyecto"
pct exec "$CTID" -- git clone --depth 1 --branch "$BRANCH" "$REPO_URL" "$APP_DIR"

info "Configurando secretos y ajustes del proyecto"
TEMP_ENV="$(mktemp /tmp/escaneo-sorteos-env.XXXXXX)"
chmod 600 "$TEMP_ENV"
if [[ -z "$BASE_URL" ]]; then
  BASE_URL="http://127.0.0.1:$WEB_PORT/"
elif [[ "$BASE_URL" != */ ]]; then
  BASE_URL="$BASE_URL/"
fi
{
  printf 'WEB_PORT=%s\n' "$WEB_PORT"
  printf 'DB_PORT=3307\n'
  printf 'CI_ENV=production\n'
  printf 'CI_SESSION_SAVE_PATH=/tmp\n'
  printf 'DB_HOST=db\n'
  printf 'DB_NAME=ITSON_07_2026\n'
  printf 'DB_USER=codeigniter\n'
  printf 'DB_PASSWORD=%s\n' "$(compose_quote "$DB_PASSWORD")"
  printf 'DB_ENCRYPT=false\n'
  printf 'MARIADB_ROOT_PASSWORD=%s\n' "$(compose_quote "$DB_ROOT_PASSWORD")"
  printf 'BASE_URL=%s\n' "$(compose_quote "$BASE_URL")"
  printf 'SMTP_HOST=%s\n' "$(compose_quote "$SMTP_HOST")"
  printf 'SMTP_PORT=%s\n' "$SMTP_PORT"
  printf 'SMTP_USER=%s\n' "$(compose_quote "$SMTP_USER")"
  printf 'SMTP_PASS=%s\n' "$(compose_quote "$SMTP_PASS")"
  printf 'REPOSICIONES_EMAIL_TO=%s\n' "$(compose_quote "$MAIL_TO")"
  printf 'SCANNER_OVERRIDE_TOKENS=%s\n' "$(compose_quote "$SCANNER_TOKENS")"
  printf 'INITIAL_ADMIN_USER=%s\n' "$(compose_quote "$ADMIN_USER")"
  printf 'INITIAL_ADMIN_PASSWORD=%s\n' "$(compose_quote "$ADMIN_PASS")"
} > "$TEMP_ENV"
unset ADMIN_PASS DB_PASSWORD DB_ROOT_PASSWORD SCANNER_TOKENS SMTP_PASS
pct push "$CTID" "$TEMP_ENV" /root/escaneo-sorteos.env
pct exec "$CTID" -- install -o root -g root -m 600 /root/escaneo-sorteos.env "$APP_DIR/.env"
pct exec "$CTID" -- rm -f /root/escaneo-sorteos.env
shred -u "$TEMP_ENV" 2>/dev/null || rm -f "$TEMP_ENV"
TEMP_ENV=""

pct exec "$CTID" -- bash -s <<'GUEST_HELPER_SETUP'
set -Eeuo pipefail
cat > /usr/local/sbin/escaneo-finalizar-setup <<'FINALIZE_HELPER'
#!/bin/sh
set -eu
cd /opt/escaneo-sorteos
sed -i '/^INITIAL_ADMIN_USER=/d; /^INITIAL_ADMIN_PASSWORD=/d' .env
docker compose up -d --force-recreate web
echo 'Credenciales temporales retiradas. El administrador ya está creado.'
FINALIZE_HELPER
chmod 0750 /usr/local/sbin/escaneo-finalizar-setup
GUEST_HELPER_SETUP

info "Construyendo y arrancando la aplicación"
pct exec "$CTID" -- bash -lc "cd '$APP_DIR' && docker compose up --build -d"

info "Esperando respuesta HTTP de la aplicación"
for attempt in $(seq 1 90); do
  if pct exec "$CTID" -- curl -fsS "http://127.0.0.1:$WEB_PORT/" -o /dev/null 2>/dev/null; then break; fi
  sleep 2
done
if ! pct exec "$CTID" -- curl -fsS "http://127.0.0.1:$WEB_PORT/" -o /dev/null 2>/dev/null; then
  warn "La app aún no responde. Revisa: pct exec $CTID -- docker compose -f $APP_DIR/docker-compose.yml logs --tail=100 web db"
fi

IP_ADDRESS="$(pct exec "$CTID" -- bash -lc "ip -4 -o addr show dev eth0 | awk '{split(\$4,a,\"/\"); if (a[1] !~ /^169\\.254\\./) {print a[1]; exit}}'" 2>/dev/null || true)"
if [[ -z "$IP_ADDRESS" ]]; then IP_ADDRESS="IP_DEL_CONTENEDOR"; fi
if [[ "$BASE_URL" == "http://127.0.0.1:$WEB_PORT/" && "$IP_ADDRESS" != 'IP_DEL_CONTENEDOR' ]]; then
  BASE_URL="http://$IP_ADDRESS:$WEB_PORT/"
  pct exec "$CTID" -- bash -s -- "$APP_DIR/.env" "$BASE_URL" <<'GUEST_BASE_URL_UPDATE'
set -Eeuo pipefail
env_file="$1"
base_url="$2"
escaped_url="$(printf '%s' "$base_url" | sed 's/[&|\\]/\\&/g')"
sed -i "s|^BASE_URL=.*|BASE_URL='$escaped_url'|" "$env_file"
GUEST_BASE_URL_UPDATE
  pct exec "$CTID" -- bash -lc "cd '$APP_DIR' && docker compose up -d --force-recreate web"
fi

cat <<FINISH

EscaneoSorteos quedó instalado.
  CT:             $CTID
  URL:            $BASE_URL
  Usuario admin:  $ADMIN_USER
  Usuario reservado: 0000 / no_scan (no inicia sesión)

Después del primer inicio de sesión del administrador, ejecuta en el nodo:
  pct exec $CTID -- escaneo-finalizar-setup

Comandos útiles:
  pct enter $CTID
  pct exec $CTID -- bash -lc 'cd $APP_DIR && docker compose ps'
  pct exec $CTID -- bash -lc 'cd $APP_DIR && docker compose logs -f web db'
FINISH
