#!/usr/bin/env bash
# =====================================================================
#  Scrollix - one-command install / update for aaPanel
#
#  aaPanel > Terminal mein (root) ye chalaiye:
#    bash <(curl -fsSL https://raw.githubusercontent.com/knsoftic/videoapp/main/deploy-aapanel.sh)
#
#  Pehli baar: code download, composer, database, nginx/apache sab set karta hai.
#  Baad mein:  wahi command dobara chalaiye -> site GitHub ke latest code par update.
# =====================================================================

set -Eeuo pipefail

DOMAIN="${DOMAIN:-hunario.com}"
APP_DIR="${APP_DIR:-/www/wwwroot/hunario.com}"
REPO="${REPO:-https://github.com/knsoftic/videoapp.git}"
BRANCH="${BRANCH:-main}"
WEB_USER="www"
REQ_EXT="ctype curl dom fileinfo mbstring openssl pdo_mysql tokenizer xml"

C_G='\033[1;32m'; C_R='\033[1;31m'; C_Y='\033[1;33m'; C_B='\033[1;36m'; C_0='\033[0m'
step() { printf "\n${C_B}==> %s${C_0}\n" "$*"; }
ok()   { printf "${C_G}  OK  %s${C_0}\n" "$*"; }
warn() { printf "${C_Y}  !!  %s${C_0}\n" "$*"; }
die()  { printf "\n${C_R}  XX  %s${C_0}\n\n" "$*" >&2; exit 1; }
trap 'die "Line $LINENO par command fail hui: $BASH_COMMAND"' ERR

ask() {        # ask VAR "Question" [default]
    local __v="$1" __q="$2" __d="${3:-}" __a=""
    if [ -n "$__d" ]; then read -r -p "  $__q [$__d]: " __a </dev/tty || true; __a="${__a:-$__d}"
    else read -r -p "  $__q: " __a </dev/tty || true; fi
    printf -v "$__v" '%s' "$__a"
}
ask_secret() { # ask_secret VAR "Question"
    local __v="$1" __q="$2" __a=""
    read -r -s -p "  $__q: " __a </dev/tty || true; echo >/dev/tty 2>/dev/null || echo
    printf -v "$__v" '%s' "$__a"
}

[ "$(id -u)" -eq 0 ] || die "Ye command root user se chalaiye (aaPanel ka Terminal root hota hai)."

# Nginx config se 'location /' aur proxy_pass wale location blocks hatane ka awk (mawk-safe)
STRIP_AWK='
function cnt(s, re) { return gsub(re, "", s) }
{
    if (!inb && $0 ~ /^[ \t]*location[ \t]/) {
        inb = 1; buf = ""; depth = 0; opened = 0
        isroot = ($0 ~ /^[ \t]*location[ \t]+\/[ \t]*([{].*)?$/)
    }
    if (inb) {
        buf = buf $0 "\n"
        o = cnt($0, "[{]"); c = cnt($0, "[}]")
        depth += o - c
        if (o > 0) opened = 1
        if (opened && depth <= 0) {
            inb = 0
            if (!(isroot || buf ~ /proxy_pass/)) printf "%s", buf
        }
        next
    }
    print
}
END { if (inb) printf "%s", buf }'

printf "\n${C_G}Scrollix deploy  ->  %s  (%s)${C_0}\n" "$DOMAIN" "$APP_DIR"

# ---------------------------------------------------------------------
step "1/9  Zaroori tools (git, curl, unzip, xz)"
pkg_install() {  # pkg_install apt-name yum-name ...  (pairs)
    local apt=() yum=()
    while [ $# -gt 1 ]; do apt+=("$1"); yum+=("$2"); shift 2; done
    if command -v apt-get >/dev/null 2>&1; then apt-get update -qq >/dev/null 2>&1 || true; apt-get install -y -qq "${apt[@]}"
    elif command -v dnf >/dev/null 2>&1; then dnf install -y -q "${yum[@]}"
    elif command -v yum >/dev/null 2>&1; then yum install -y -q "${yum[@]}"
    else return 1; fi
}
need=()
for t in git curl unzip; do command -v "$t" >/dev/null 2>&1 || need+=("$t" "$t"); done
command -v xz >/dev/null 2>&1 || need+=(xz-utils xz)
if [ ${#need[@]} -gt 0 ]; then
    warn "Install ho raha hai: ${need[*]}"
    pkg_install "${need[@]}" || die "Ye tools install kijiye: git curl unzip xz"
fi
ok "Tools ready"

# ---------------------------------------------------------------------
step "2/9  ffmpeg (video compression)"
has_x264() { [ -n "$1" ] && "$1" -hide_banner -encoders 2>/dev/null | grep -q libx264; }
FFMPEG_BIN="$(command -v ffmpeg 2>/dev/null || true)"
if ! has_x264 "$FFMPEG_BIN" && command -v apt-get >/dev/null 2>&1; then
    warn "ffmpeg install ho raha hai (apt)..."
    apt-get install -y -qq ffmpeg >/dev/null 2>&1 || true
    FFMPEG_BIN="$(command -v ffmpeg 2>/dev/null || true)"
fi
if ! has_x264 "$FFMPEG_BIN"; then
    # Static build (works on any Linux, includes libx264)
    case "$(uname -m)" in x86_64|amd64) FF_ARCH=amd64 ;; aarch64|arm64) FF_ARCH=arm64 ;; *) FF_ARCH="" ;; esac
    if [ -n "$FF_ARCH" ]; then
        warn "ffmpeg static build download ho raha hai (~40 MB)..."
        rm -rf /tmp/scrollix-ffmpeg && mkdir -p /tmp/scrollix-ffmpeg
        if curl -fsSL "https://johnvansickle.com/ffmpeg/releases/ffmpeg-release-$FF_ARCH-static.tar.xz" -o /tmp/scrollix-ffmpeg/ff.tar.xz \
            && tar -xJf /tmp/scrollix-ffmpeg/ff.tar.xz -C /tmp/scrollix-ffmpeg --strip-components=1; then
            install -m 755 /tmp/scrollix-ffmpeg/ffmpeg /usr/local/bin/ffmpeg
            install -m 755 /tmp/scrollix-ffmpeg/ffprobe /usr/local/bin/ffprobe 2>/dev/null || true
            FFMPEG_BIN=/usr/local/bin/ffmpeg
        fi
        rm -rf /tmp/scrollix-ffmpeg
    fi
fi
if has_x264 "$FFMPEG_BIN"; then
    ok "ffmpeg ready ($FFMPEG_BIN) - uploads compress ho kar save hongi"
else
    FFMPEG_BIN=""
    warn "ffmpeg nahi laga - videos bina compression ke save hongi (site phir bhi chalegi)."
fi

# ---------------------------------------------------------------------
step "3/9  PHP 8.2+ dhoondh raha hoon"
NGINX_VHOST="/www/server/panel/vhost/nginx/$DOMAIN.conf"
APACHE_VHOST="/www/server/panel/vhost/apache/$DOMAIN.conf"
WEB=""
if [ -f "$NGINX_VHOST" ] && [ -x /www/server/nginx/sbin/nginx ]; then WEB="nginx"
elif [ -f "$APACHE_VHOST" ] && [ -x /www/server/apache/bin/apachectl ]; then WEB="apache"; fi

SITE_PHP=""
if [ "$WEB" = "nginx" ]; then
    SITE_PHP="$(grep -oE 'enable-php-[0-9]+' "$NGINX_VHOST" | head -n1 | grep -oE '[0-9]+$' || true)"
elif [ "$WEB" = "apache" ]; then
    SITE_PHP="$(grep -oE 'php-cgi-[0-9]+\.sock' "$APACHE_VHOST" | head -n1 | grep -oE '[0-9]+' || true)"
fi

missing_ext() {
    local mods m="" e
    mods="$("$1" -m 2>/dev/null | tr 'A-Z' 'a-z' || true)"
    for e in $REQ_EXT; do grep -qx "$e" <<<"$mods" || m="$m $e"; done
    echo "${m# }"
}

candidates=()
[ -n "$SITE_PHP" ] && candidates+=("/www/server/php/$SITE_PHP/bin/php")
for v in 84 83 82; do candidates+=("/www/server/php/$v/bin/php"); done
if command -v php >/dev/null 2>&1; then candidates+=("$(command -v php)"); fi

PHP_BIN=""; NEAR_BIN=""; NEAR_MISSING=""
for bin in "${candidates[@]}"; do
    [ -x "$bin" ] || continue
    "$bin" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' >/dev/null 2>&1 || continue
    miss="$(missing_ext "$bin")"
    if [ -z "$miss" ]; then PHP_BIN="$bin"; break; fi
    if [ -z "$NEAR_BIN" ]; then NEAR_BIN="$bin"; NEAR_MISSING="$miss"; fi
done

if [ -z "$PHP_BIN" ]; then
    if [ -n "$NEAR_BIN" ]; then
        ver="$("$NEAR_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
        die "PHP $ver mein ye extensions nahi hain: $NEAR_MISSING
      aaPanel > App Store > PHP-$ver > Setting > Install extensions se install kijiye,
      phir ye command dobara chalaiye."
    fi
    die "PHP 8.2 ya naya nahi mila. aaPanel > App Store se PHP 8.3 install kijiye, phir dobara chalaiye."
fi

PHP_VER_NUM="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;')"
# aaPanel CLI mein proc_open/putenv band hote hain - sirf in commands ke liye khol rahe hain.
PHP=("$PHP_BIN" -d disable_functions= -d memory_limit=-1)
ok "PHP $("$PHP_BIN" -r 'echo PHP_VERSION;')  ($PHP_BIN)"

# ---------------------------------------------------------------------
step "4/9  Code GitHub se download"
mkdir -p "$APP_DIR"
if [ ! -d "$APP_DIR/.git" ]; then
    others="$(find "$APP_DIR" -mindepth 1 -maxdepth 1 ! -name index.html ! -name 404.html \
        ! -name .user.ini ! -name .htaccess ! -name .well-known -printf '%f ' 2>/dev/null || true)"
    if [ -n "$others" ]; then
        warn "$APP_DIR mein pehle se files hain: $others"
        ask confirm "In files ke upar app install karein? (y/N)"
        case "$confirm" in y|Y|yes|YES) ;; *) die "Ruk gaya. Folder khaali karke dobara chalaiye." ;; esac
    fi
fi
cd "$APP_DIR"
git config --global --get-all safe.directory 2>/dev/null | grep -qxF "$APP_DIR" \
    || git config --global --add safe.directory "$APP_DIR"
[ -d .git ] || { git init -q; git remote add origin "$REPO"; }
git remote set-url origin "$REPO"
git fetch -q --depth 1 origin "$BRANCH"
git checkout -q -f -B "$BRANCH" FETCH_HEAD
git reset -q --hard FETCH_HEAD
ok "Code: $(git log -1 --format='%h  %s')"

# ---------------------------------------------------------------------
step "5/9  PHP packages (composer install)"
COMPOSER_PHAR="/tmp/composer-scrollix.phar"
if [ ! -s "$COMPOSER_PHAR" ] || [ -n "$(find "$COMPOSER_PHAR" -mtime +30 2>/dev/null || true)" ]; then
    curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$COMPOSER_PHAR"
fi
COMPOSER_ALLOW_SUPERUSER=1 "${PHP[@]}" "$COMPOSER_PHAR" install \
    --no-dev --optimize-autoloader --no-interaction --no-progress
# Purane deploy ki cached settings hatao (database ki zarurat nahi)
for c in config:clear route:clear view:clear event:clear; do "${PHP[@]}" artisan "$c" -q || true; done
ok "Packages install ho gaye"

# ---------------------------------------------------------------------
step "6/9  Database & admin"
FRESH_ENV=0
if [ ! -f .env ]; then cp .env.example .env; FRESH_ENV=1; fi

set_env() {    # set_env KEY VALUE   (.env file mein likhta/badalta hai)
    K="$1" V="$2" awk 'BEGIN { k = ENVIRON["K"]; v = ENVIRON["V"]; done = 0 }
        $0 ~ ("^#? *" k "=") { if (!done) { print k "=" v; done = 1 } next }
        { print }
        END { if (!done) print k "=" v }' .env > .env.tmp
    cat .env.tmp > .env && rm -f .env.tmp
}
get_env() {
    grep -E "^$1=" .env | tail -n1 | cut -d= -f2- | sed -E "s/^['\"]//; s/['\"]\$//" || true
}
db_check() {   # db_check HOST NAME USER PASS
    DBH="$1" DBN="$2" DBU="$3" DBP="$4" "${PHP[@]}" -r '
        try {
            new PDO("mysql:host=".getenv("DBH").";port=3306;dbname=".getenv("DBN"),
                    getenv("DBU"), getenv("DBP"), [PDO::ATTR_TIMEOUT => 5]);
        } catch (Throwable $e) { fwrite(STDERR, "      MySQL: ".$e->getMessage()."\n"); exit(1); }'
}
db_connect() { # tries 127.0.0.1 then localhost (socket); sets DB_HOST_OK
    DB_HOST_OK=""
    if db_check 127.0.0.1 "$1" "$2" "$3" 2>/dev/null; then DB_HOST_OK="127.0.0.1"; return 0; fi
    if db_check localhost "$1" "$2" "$3"; then DB_HOST_OK="localhost"; return 0; fi
    return 1
}

ASK_DB=1
if [ "$FRESH_ENV" -eq 0 ]; then
    CUR_DB="$(get_env DB_DATABASE)"
    if [ -n "$CUR_DB" ] && db_connect "$CUR_DB" "$(get_env DB_USERNAME)" "$(get_env DB_PASSWORD)" 2>/dev/null; then
        ask keep "Database '$CUR_DB' pehle se set hai. Wahi rakhein? (Y/n)"
        case "$keep" in n|N|no|NO) ASK_DB=1 ;; *) ASK_DB=0 ;; esac
    fi
fi

if [ "$ASK_DB" -eq 1 ]; then
    echo "  aaPanel > Databases mein jo database banaya hai, uski details daaliye:"
    tries=0
    while :; do
        tries=$((tries + 1))
        ask DB_NAME "Database name"
        if [ -z "$DB_NAME" ]; then
            warn "Database name khaali nahi ho sakta."
        else
            ask DB_USER "Database username" "$DB_NAME"
            ask_secret DB_PASS "Database password"
            case "$DB_PASS$DB_NAME$DB_USER" in
                *"'"*|*\\*) warn "Name/password mein ' ya \\ nahi chalega. aaPanel mein password badal kar daaliye." ;;
                *) if db_connect "$DB_NAME" "$DB_USER" "$DB_PASS"; then break; fi
                   warn "Database connect nahi hua. Name / username / password check kijiye." ;;
            esac
        fi
        [ "$tries" -lt 3 ] || die "3 baar try ho gaya. aaPanel > Databases mein details check karke command dobara chalaiye."
    done
    set_env DB_CONNECTION mysql
    set_env DB_HOST "$DB_HOST_OK"
    set_env DB_PORT 3306
    set_env DB_DATABASE "'$DB_NAME'"
    set_env DB_USERNAME "'$DB_USER'"
    set_env DB_PASSWORD "'$DB_PASS'"
fi
ok "Database connect ho gaya ($(get_env DB_DATABASE))"

SCHEME="http"
[ -f "/www/server/panel/vhost/cert/$DOMAIN/fullchain.pem" ] && SCHEME="https"
set_env APP_NAME Scrollix
set_env APP_ENV production
set_env APP_DEBUG false
set_env LOG_LEVEL error
set_env APP_URL "$SCHEME://$DOMAIN"
set_env QUEUE_CONNECTION database
set_env FFMPEG_PATH "${FFMPEG_BIN:-ffmpeg}"
[ -n "$(get_env APP_KEY)" ] || "${PHP[@]}" artisan key:generate --force --no-interaction -q

"${PHP[@]}" artisan migrate --force --no-interaction
ok "Tables ready"

# Admin panel account (only asked while no admin exists)
if ! "${PHP[@]}" artisan scrollix:admin --check >/dev/null 2>&1; then
    echo "  Admin panel ($DOMAIN/admin) ke liye admin account banaiye."
    echo "  (Pehle se website par account hai to wahi email daaliye - use admin bana diya jaayega.)"
    ask ADMIN_EMAIL "Admin email (Enter = baad mein)"
    if [ -n "$ADMIN_EMAIL" ]; then
        ask_secret ADMIN_PASS "Admin password (naye account ke liye, kam se kam 6 characters)"
        if ADMIN_PASSWORD="$ADMIN_PASS" "${PHP[@]}" artisan scrollix:admin "$ADMIN_EMAIL"; then
            ok "Admin ready: $ADMIN_EMAIL"
        else
            warn "Admin nahi bana. Baad mein: php artisan scrollix:admin aapki@email.com --password=..."
        fi
    else
        warn "Admin baad mein bana sakte hain: is command ko dobara chalaiye."
    fi
fi

# ---------------------------------------------------------------------
step "7/9  Video storage + upload limit (100 MB)"
mkdir -p storage/app/public/videos
if [ -L public/storage ] || [ ! -e public/storage ]; then
    ln -sfn "$APP_DIR/storage/app/public" public/storage
fi
# PHP upload limit sirf is site ke liye (public/.user.ini)
[ -e public/.user.ini ] && { chattr -i public/.user.ini 2>/dev/null || true; }
cat > public/.user.ini <<EOF
open_basedir=$APP_DIR/:/tmp/
upload_max_filesize=110M
post_max_size=110M
max_execution_time=300
max_input_time=300
memory_limit=256M
EOF
ok "Storage link + upload limit set"

# ---------------------------------------------------------------------
step "8/9  Cache, permissions, worker"
"${PHP[@]}" artisan optimize --no-interaction -q
if id "$WEB_USER" >/dev/null 2>&1; then chown -R "$WEB_USER:$WEB_USER" "$APP_DIR" 2>/dev/null || true; fi
chmod -R ug+rwX storage bootstrap/cache
chmod 640 .env
ok "Ready"

# Background worker: compresses new uploads (runs every minute as 'www', exits when there is nothing to do)
CRON_FILE="/etc/cron.d/scrollix-${DOMAIN//./_}"
RUN_AS="root"
if id "$WEB_USER" >/dev/null 2>&1; then RUN_AS="$WEB_USER"; fi
cat > "$CRON_FILE" <<EOF
# Scrollix video compression queue for $DOMAIN (created by deploy-aapanel.sh)
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
* * * * * $RUN_AS cd $APP_DIR && flock -n /tmp/scrollix-queue-${DOMAIN//./_}.lock $PHP_BIN -d disable_functions= -d memory_limit=512M artisan queue:work --stop-when-empty --tries=2 --timeout=1700 >/dev/null 2>&1
EOF
chmod 644 "$CRON_FILE"
ok "Compression worker on (har minute check karta hai)"

# ---------------------------------------------------------------------
step "9/9  Web server ($([ -n "$WEB" ] && echo "$WEB" || echo 'nahi mila'))"
STAMP="$(date +%Y%m%d%H%M%S)"
MANUAL=0
if [ "$WEB" = "nginx" ]; then
    REWRITE="/www/server/panel/vhost/rewrite/$DOMAIN.conf"
    cp "$NGINX_VHOST" "$NGINX_VHOST.bak-$STAMP"
    [ -f "$REWRITE" ] && cp "$REWRITE" "$REWRITE.bak-$STAMP"

    # Purana 'location / {...}' ya proxy_pass wala block hatao (warna Laravel ka rule takrayega
    # aur purani site / proxy hi khulti rahegi). Laravel ka 'location /' rewrite file mein jaata hai.
    awk "$STRIP_AWK" "$NGINX_VHOST" > /tmp/scrollix-vhost.$$
    if ! cmp -s /tmp/scrollix-vhost.$$ "$NGINX_VHOST"; then
        cat /tmp/scrollix-vhost.$$ > "$NGINX_VHOST"
        ok "Purana 'location /' / proxy_pass block config se hataya"
    fi
    rm -f /tmp/scrollix-vhost.$$
    # Site ka root -> /public
    sed -i -E "s#^(\s*root\s+)${APP_DIR}/?;#\1${APP_DIR}/public;#" "$NGINX_VHOST"
    # Site ka PHP version -> jo upar mila
    if [ -f "/www/server/nginx/conf/enable-php-$PHP_VER_NUM.conf" ]; then
        sed -i -E "s#enable-php-[0-9]+\.conf#enable-php-$PHP_VER_NUM.conf#" "$NGINX_VHOST"
    fi
    # 100 MB tak ki video upload
    grep -q 'client_max_body_size' "$NGINX_VHOST" \
        || sed -i -E "0,/^\s*root\s+[^;]+;/s//&\n    client_max_body_size 110m;/" "$NGINX_VHOST"
    # Laravel URL rewrite
    if grep -q "rewrite/$DOMAIN.conf" "$NGINX_VHOST"; then
        cat > "$REWRITE" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF
    else
        warn "Rewrite include nahi mila: aaPanel > Website > $DOMAIN > URL rewrite > 'laravel5' select karke Save kijiye."
        MANUAL=1
    fi

    if /www/server/nginx/sbin/nginx -t >/dev/null 2>&1; then
        /www/server/nginx/sbin/nginx -s reload
        ok "Nginx config update + reload (backup: $NGINX_VHOST.bak-$STAMP)"
    else
        cp "$NGINX_VHOST.bak-$STAMP" "$NGINX_VHOST"
        if [ -f "$REWRITE.bak-$STAMP" ]; then cp "$REWRITE.bak-$STAMP" "$REWRITE"; fi
        warn "Nginx config test fail hua, purani config wapas laga di."
        MANUAL=1
    fi
    grep -qE "^\s*root\s+${APP_DIR}/public;" "$NGINX_VHOST" || MANUAL=1

elif [ "$WEB" = "apache" ]; then
    cp "$APACHE_VHOST" "$APACHE_VHOST.bak-$STAMP"
    sed -i -E "s#(DocumentRoot\s+\"?)${APP_DIR}/?(\"|\s*$)#\1${APP_DIR}/public\2#" "$APACHE_VHOST"
    if [ -S "/tmp/php-cgi-$PHP_VER_NUM.sock" ]; then
        sed -i -E "s#php-cgi-[0-9]+\.sock#php-cgi-$PHP_VER_NUM.sock#g" "$APACHE_VHOST"
    fi
    if /www/server/apache/bin/apachectl -t >/dev/null 2>&1; then
        /www/server/apache/bin/apachectl -k graceful
        ok "Apache config update + reload (backup: $APACHE_VHOST.bak-$STAMP)"
    else
        cp "$APACHE_VHOST.bak-$STAMP" "$APACHE_VHOST"
        warn "Apache config test fail hua, purani config wapas laga di."
        MANUAL=1
    fi
    grep -qE "DocumentRoot\s+\"?${APP_DIR}/public" "$APACHE_VHOST" || MANUAL=1
else
    warn "aaPanel mein '$DOMAIN' ki website config nahi mili."
    MANUAL=1
fi

if [ "$MANUAL" -eq 1 ]; then
    warn "Ye aaPanel mein haath se kar dijiye (Website > $DOMAIN > Conf):"
    warn "  - Site directory > Running directory: /public  (Save)"
    warn "  - URL rewrite: laravel5  (Save)"
    warn "  - PHP version: $PHP_VER_NUM"
fi

# ---------------------------------------------------------------------
step "Site check"
code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 --resolve "$DOMAIN:80:127.0.0.1" "http://$DOMAIN/" || true)"
if [ "$code" = "301" ] || [ "$code" = "302" ]; then
    code="$(curl -sk -o /dev/null -w '%{http_code}' --max-time 20 --resolve "$DOMAIN:443:127.0.0.1" "https://$DOMAIN/" || true)"
fi
if [ "$code" = "200" ]; then
    ok "Site chal rahi hai (HTTP 200)"
else
    warn "Site ne HTTP $code diya."
    if [ -f storage/logs/laravel.log ]; then
        warn "Laravel error log (last 15 lines):"
        tail -n 15 storage/logs/laravel.log || true
    fi
fi

printf "\n${C_G}Ho gaya!  %s://%s${C_0}\n" "$SCHEME" "$DOMAIN"
printf "Update ke liye yahi command dobara chalaiye.\n"
[ "$SCHEME" = "https" ] || printf "SSL (https) ke liye: aaPanel > Website > %s > SSL > Let's Encrypt.\n" "$DOMAIN"
echo
