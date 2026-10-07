#!/usr/bin/env bash
# =====================================================================
# LOCAL OSORIO - Despliegue del modulo de inventario
#
# Pasos que ejecuta (en este orden, se detiene ante cualquier error):
#   1. Verifica la conexion a la base de datos.
#   2. Saca un respaldo completo de la base de datos (sin bloquear al usuario).
#   3. Aplica la migracion 001_inventario.sql (si ya estaba aplicada, la omite).
#   4. Verifica que las tablas nuevas existan.
#   5. (Opcional, con -a) Respalda la carpeta de la aplicacion y copia los
#      archivos nuevos, sin tocar php/conexion/params.php.
#
# La migracion es compatible con el codigo anterior, por eso la base de
# datos se actualiza ANTES que los archivos: el sistema sigue funcionando
# durante todo el proceso.
#
# Uso:
#   documentacion/despliegue/actualizar_inventario.sh -u USUARIO -d BASE [-h HOST] [-a CARPETA_APP]
#
# Ejemplos:
#   # Solo base de datos (los archivos se suben aparte, ej. git pull o FTP)
#   documentacion/despliegue/actualizar_inventario.sh -u root -d local_osorio
#
#   # Base de datos + archivos a la carpeta publicada en Apache
#   sudo documentacion/despliegue/actualizar_inventario.sh -u root -d local_osorio -a /var/www/html/LocalOsorio
#
# La contraseña se pide por teclado; tambien se puede pasar en la variable
# de entorno MYSQL_PWD para ejecuciones automaticas.
# =====================================================================
set -euo pipefail

MIGRACION="001_inventario"
DIR_SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DIR_PROYECTO="$(cd "$DIR_SCRIPT/../.." && pwd)"
ARCHIVO_SQL="$DIR_PROYECTO/documentacion/migraciones/$MIGRACION.sql"
DIR_RESPALDOS="${DIR_RESPALDOS:-$DIR_PROYECTO/../respaldos_localosorio}"
FECHA="$(date +%Y%m%d_%H%M%S)"

DB_HOST="localhost"
DB_USUARIO=""
DB_NOMBRE=""
DIR_APP=""

uso() {
    sed -n '/^# Uso:/,/^# =====/p' "$0" | sed 's/^# \{0,1\}//' | head -n -1
    exit 1
}

while getopts "h:u:d:a:" opcion; do
    case "$opcion" in
        h) DB_HOST="$OPTARG" ;;
        u) DB_USUARIO="$OPTARG" ;;
        d) DB_NOMBRE="$OPTARG" ;;
        a) DIR_APP="$OPTARG" ;;
        *) uso ;;
    esac
done
[[ -z "$DB_USUARIO" || -z "$DB_NOMBRE" ]] && uso

paso()  { echo -e "\n\033[1;35m==> $*\033[0m"; }
ok()    { echo -e "    \033[0;32m✔ $*\033[0m"; }
error() { echo -e "    \033[0;31m✘ $*\033[0m" >&2; exit 1; }

for comando in mysql mysqldump gzip; do
    command -v "$comando" >/dev/null || error "No se encontro el comando '$comando'"
done
[[ -f "$ARCHIVO_SQL" ]] || error "No se encontro la migracion: $ARCHIVO_SQL"

if [[ -z "${MYSQL_PWD:-}" ]]; then
    read -r -s -p "Contraseña de MySQL para '$DB_USUARIO': " MYSQL_PWD
    echo
fi
export MYSQL_PWD

sql() { mysql -h "$DB_HOST" -u "$DB_USUARIO" "$DB_NOMBRE" --batch --skip-column-names "$@"; }

# ---------------------------------------------------------------------
paso "1/5 Verificando conexion a '$DB_NOMBRE' en '$DB_HOST'"
sql -e "SELECT 1" >/dev/null || error "No fue posible conectarse a la base de datos"
sql -e "SELECT 1 FROM facturas_detalle LIMIT 1" >/dev/null 2>&1 || error "La base '$DB_NOMBRE' no parece ser de Local Osorio (no existe facturas_detalle)"
ok "Conexion correcta"

APLICADA="$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sistema_migraciones'")"
if [[ "$APLICADA" == "1" ]]; then
    APLICADA="$(sql -e "SELECT COUNT(*) FROM sistema_migraciones WHERE nombre = '$MIGRACION'")"
fi

# ---------------------------------------------------------------------
paso "2/5 Respaldando la base de datos"
mkdir -p "$DIR_RESPALDOS"
RESPALDO_BD="$DIR_RESPALDOS/${DB_NOMBRE}_antes_${MIGRACION}_${FECHA}.sql.gz"
# --single-transaction: respaldo consistente sin bloquear a quien esta usando el sistema
mysqldump -h "$DB_HOST" -u "$DB_USUARIO" --single-transaction --routines --triggers "$DB_NOMBRE" | gzip > "$RESPALDO_BD"
[[ -s "$RESPALDO_BD" ]] || error "El respaldo quedo vacio, se cancela la actualizacion"
ok "Respaldo: $RESPALDO_BD ($(du -h "$RESPALDO_BD" | cut -f1))"

# ---------------------------------------------------------------------
paso "3/5 Aplicando migracion $MIGRACION"
if [[ "$APLICADA" == "1" ]]; then
    ok "La migracion ya estaba aplicada, se omite"
else
    sql < "$ARCHIVO_SQL" || error "Fallo la migracion. Restaure con: gunzip < $RESPALDO_BD | mysql -u $DB_USUARIO -p $DB_NOMBRE"
    ok "Migracion aplicada"
fi

# ---------------------------------------------------------------------
paso "4/5 Verificando estructura"
for tabla in productos movimientos_inventario categorias_productos tipos_movimientos_inventario sistema_migraciones; do
    existe="$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$tabla'")"
    [[ "$existe" == "1" ]] || error "No existe la tabla $tabla"
done
columna="$(sql -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'facturas_detalle' AND column_name = 'id_productos'")"
[[ "$columna" == "1" ]] || error "No existe facturas_detalle.id_productos"
submodulo="$(sql -e "SELECT COUNT(*) FROM submodulos WHERE submodulo = 'Inventario'")"
[[ "$submodulo" == "1" ]] || error "No se registro el submodulo Inventario"
ok "Tablas, columna y menu de inventario correctos"
ok "Usuarios con acceso a Inventario: $(sql -e "SELECT GROUP_CONCAT(U.correo SEPARATOR ', ') FROM usuarios_has_submodulos US JOIN usuarios U ON U.id_usuarios = US.id_usuario JOIN submodulos S ON S.id_submodulo = US.id_submodulo WHERE S.submodulo = 'Inventario'")"

# ---------------------------------------------------------------------
paso "5/5 Archivos de la aplicacion"
if [[ -z "$DIR_APP" ]]; then
    ok "Se omite (no se indico -a). Suba los archivos por git/FTP despues de este paso."
else
    [[ -d "$DIR_APP" ]] || error "No existe la carpeta $DIR_APP"
    [[ "$(cd "$DIR_APP" && pwd)" == "$DIR_PROYECTO" ]] && error "La carpeta destino es la misma del proyecto; use git pull en su lugar"
    RESPALDO_APP="$DIR_RESPALDOS/app_antes_${MIGRACION}_${FECHA}.tar.gz"
    tar --exclude='./.git' --exclude='./scripts/plugins' --exclude='./php/vendor' -czf "$RESPALDO_APP" -C "$DIR_APP" .
    ok "Respaldo de archivos: $RESPALDO_APP"
    # params.php tiene las credenciales del servidor: nunca se sobrescribe
    tar --exclude='./.git' --exclude='./php/conexion/params.php' -cf - -C "$DIR_PROYECTO" . | tar -xf - -C "$DIR_APP"
    ok "Archivos copiados a $DIR_APP"
fi

echo -e "\n\033[1;32mActualizacion terminada.\033[0m"
echo "IMPORTANTE: los usuarios deben cerrar sesion y volver a ingresar para ver el menu Inventario."
echo "Para revertir: ver documentacion/INVENTARIO.md (seccion 'Reversion')."
