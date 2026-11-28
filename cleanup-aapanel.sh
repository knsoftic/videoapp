#!/usr/bin/env bash
# =====================================================================
#  Scrollix - purani site ki safai (aaPanel)
#
#  aaPanel > Terminal mein (root) ye chalaiye:
#    bash <(curl -fsSL https://raw.githubusercontent.com/knsoftic/videoapp/main/cleanup-aapanel.sh)
#
#  Ye hunario.com se judi purani cheezein dhoondhta hai:
#    purani files, chal rahe process (node/pm2/php workers), supervisor/systemd
#    services, cron jobs, reverse proxy / redirect, isi domain ki doosri website
#    config, aur extra domains.
#  Pehle poori list dikhata hai, "yes" likhne par hi hatata hai.
#  Kuch bhi permanently delete nahi hota - sab /www/backup/... mein move hota hai.
#  Aakhir mein deploy-aapanel.sh chala kar sirf naya app chalu karta hai.
#
#  Sirf list dekhni ho (kuch nahi hatega):  DRY_RUN=1 bash <(curl ...)
# =====================================================================

set -Eeuo pipefail

DOMAIN="${DOMAIN:-hunario.com}"
APP_DIR="${APP_DIR:-/www/wwwroot/hunario.com}"
BRANCH="${BRANCH:-main}"
DRY_RUN="${DRY_RUN:-0}"
DEPLOY_URL="https://raw.githubusercontent.com/knsoftic/videoapp/$BRANCH/deploy-aapanel.sh"

C_G='\033[1;32m'; C_R='\033[1;31m'; C_Y='\033[1;33m'; C_B='\033[1;36m'; C_0='\033[0m'
step() { printf "\n${C_B}==> %s${C_0}\n" "$*"; }
ok()   { printf "${C_G}  OK  %s${C_0}\n" "$*"; }
warn() { printf "${C_Y}  !!  %s${C_0}\n" "$*"; }
die()  { printf "\n${C_R}  XX  %s${C_0}\n\n" "$*" >&2; exit 1; }
trap 'die "Line $LINENO par command fail hui: $BASH_COMMAND"' ERR

[ "$(id -u)" -eq 0 ] || die "Ye command root user se chalaiye (aaPanel ka Terminal root hota hai)."
command -v curl >/dev/null 2>&1 || die "curl install nahi hai."

cd /
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
STAMP="$(date +%Y%m%d-%H%M%S)"
BK="/www/backup/${DOMAIN}-cleanup-$STAMP"
NGX="/www/server/panel/vhost/nginx"
APC="/www/server/panel/vhost/apache"
MAIN_NGX="$NGX/$DOMAIN.conf"
MAIN_APC="$APC/$DOMAIN.conf"
REWRITE="/www/server/panel/vhost/rewrite/$DOMAIN.conf"
DOM_RE="${DOMAIN//./\\.}"
MATCH=(-e "$APP_DIR" -e "$DOMAIN")

PY=""
for p in /www/server/panel/pyenv/bin/python3 python3 python; do
    if command -v "$p" >/dev/null 2>&1; then PY="$(command -v "$p")"; break; fi
done

# aaPanel ke andar ke records (proxy list, cron list, domain list) ke liye chhota helper
cat > "$TMP/panel.py" <<'PYEOF'
import sys, json, glob, sqlite3

def dbfiles():
    return sorted(set(glob.glob('/www/server/panel/data/*.db') + glob.glob('/www/server/panel/data/db/*.db')))

def table_sql(c, t):
    r = c.execute("SELECT sql FROM sqlite_master WHERE type='table' AND name=?", (t,)).fetchone()
    return (r[0] or '') if r else None

def each_table(t, col=None):
    for f in dbfiles():
        try:
            c = sqlite3.connect(f)
            sql = table_sql(c, t)
            if sql is not None and (col is None or col in sql):
                yield c
        except Exception:
            pass

def load_list(path):
    try:
        data = json.load(open(path))
        return data if isinstance(data, list) else None
    except Exception:
        return None

cmd, args = sys.argv[1], sys.argv[2:]

if cmd == 'json-list':                       # file site  -> names of entries for that site
    data = load_list(args[0]) or []
    for e in data:
        if isinstance(e, dict) and e.get('sitename') == args[1]:
            print(e.get('proxyname') or e.get('redirectname') or e.get('proxydir') or 'entry')

elif cmd == 'json-del':                      # file site  -> remove entries for that site
    data = load_list(args[0])
    if data is not None:
        keep = [e for e in data if not (isinstance(e, dict) and e.get('sitename') == args[1])]
        if len(keep) != len(data):
            json.dump(keep, open(args[0], 'w'))

elif cmd == 'cron-name':                     # hash -> task name shown in aaPanel
    for c in each_table('crontab', 'echo'):
        r = c.execute("SELECT name FROM crontab WHERE echo=?", (args[0],)).fetchone()
        if r:
            print(r[0]); break

elif cmd == 'cron-del':                      # hash... -> remove tasks from aaPanel list
    for c in each_table('crontab', 'echo'):
        for h in args:
            c.execute("DELETE FROM crontab WHERE echo=?", (h,))
        c.commit()

elif cmd == 'domain-del':                    # site domain... -> remove extra domains from aaPanel list
    site, names = args[0], args[1:]
    sid = None
    for c in each_table('sites'):
        r = c.execute("SELECT id FROM sites WHERE name=?", (site,)).fetchone()
        if r:
            sid = r[0]; break
    if sid is not None:
        for c in each_table('domain', 'pid'):
            for n in names:
                c.execute("DELETE FROM domain WHERE pid=? AND name=?", (sid, n))
            c.commit()
PYEOF
panel() { if [ -n "$PY" ]; then "$PY" "$TMP/panel.py" "$@" 2>/dev/null || true; fi; }

# Main nginx config se 'location /' aur proxy_pass wale location blocks hatata hai.
# mode=list -> sirf dikhata hai kya hatega.  (mawk-safe: [ \t] instead of [[:space:]])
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
            if (isroot || buf ~ /proxy_pass/) {
                if (mode == "list") {
                    n = split(buf, L, "\n"); hdr = L[1]; pp = ""
                    for (i = 1; i <= n; i++) if (L[i] ~ /proxy_pass/) pp = L[i]
                    gsub(/^[ \t]+|[ \t]*[{].*$/, "", hdr)
                    gsub(/^[ \t]+|;.*$/, "", pp)
                    print hdr (pp != "" ? "  ->  " pp : "")
                }
            } else if (mode != "list") printf "%s", buf
        }
        next
    }
    if (mode != "list") print
}
END { if (inb && mode != "list") printf "%s", buf }'

printf "\n${C_G}Purani site ki safai  ->  %s  (%s)${C_0}\n" "$DOMAIN" "$APP_DIR"

# =====================================================================
step "1/2  Dhoondh raha hoon (abhi kuch nahi hat raha)"

# ---- Purani files ----------------------------------------------------
OURS=0
if [ -f "$APP_DIR/.git/config" ] && grep -q 'knsoftic/videoapp' "$APP_DIR/.git/config"; then OURS=1; fi

keep_path() {   # naye app ki files jo rehni chahiye
    case "$1" in
        .env|vendor|.user.ini|.well-known|public/.user.ini|public/storage|public/.well-known) return 0 ;;
        storage/app/public/videos|storage/app/public/videos/*) return 0 ;;
        storage/framework|storage/framework/*|storage/logs|storage/logs/*) return 0 ;;
        bootstrap/cache|bootstrap/cache/*) return 0 ;;
    esac
    return 1
}

OLD_FILES=()
if [ -d "$APP_DIR" ]; then
    if [ "$OURS" -eq 1 ]; then
        while IFS= read -r -d '' e; do
            case "${e:0:2}" in '??'|'!!') ;; *) continue ;; esac
            p="${e:3}"; p="${p%/}"
            if ! keep_path "$p"; then OLD_FILES+=("$p"); fi
        done < <(git -c safe.directory="$APP_DIR" -C "$APP_DIR" status --porcelain=v1 -z --ignored --untracked-files=normal 2>/dev/null || true)
    else
        while IFS= read -r -d '' p; do
            p="${p#"$APP_DIR"/}"
            case "$p" in .user.ini|.well-known) continue ;; esac
            OLD_FILES+=("$p")
        done < <(find "$APP_DIR" -mindepth 1 -maxdepth 1 -print0 2>/dev/null || true)
    fi
fi

# ---- Reverse proxy / redirect ----------------------------------------
PROXY_FILES=()
for f in "$NGX/proxy/$DOMAIN"/*.conf "$APC/proxy/$DOMAIN"/*.conf "$NGX/redirect/$DOMAIN"/*.conf "$APC/redirect/$DOMAIN"/*.conf; do
    if [ -f "$f" ]; then PROXY_FILES+=("$f"); fi
done
for f in "$NGX/extension/$DOMAIN"/*.conf; do
    if [ -f "$f" ] && grep -q 'proxy_pass' "$f"; then PROXY_FILES+=("$f"); fi
done
PROXY_JSON="/www/server/panel/data/proxyfile.json"
REDIRECT_JSON="/www/server/panel/data/redirect.conf"
PANEL_PROXIES=()
for j in "$PROXY_JSON" "$REDIRECT_JSON"; do
    if [ -f "$j" ]; then
        while IFS= read -r n; do
            if [ -n "$n" ]; then PANEL_PROXIES+=("$n ($(basename "$j"))"); fi
        done < <(panel json-list "$j" "$DOMAIN")
    fi
done
# Main config ke andar haath se likha proxy, jaise:  location / { proxy_pass http://127.0.0.1:3100; }
INLINE_BLOCKS=()
if [ -f "$MAIN_NGX" ]; then
    while IFS= read -r l; do
        if [ -n "$l" ]; then INLINE_BLOCKS+=("$l"); fi
    done < <(awk -v mode=list "$STRIP_AWK" "$MAIN_NGX" 2>/dev/null || true)
fi
REWRITE_PROXY=""
if [ -f "$REWRITE" ] && grep -q 'proxy_pass' "$REWRITE"; then REWRITE_PROXY="yes"; fi

# ---- Proxy ke peeche chal raha purana app (jaise Next.js on :3100) ----
SAFE=" "; p=$$
while [ -n "$p" ] && [ "$p" -gt 1 ] 2>/dev/null; do
    SAFE="$SAFE$p "
    p="$(awk '/^PPid:/{print $2}' "/proc/$p/status" 2>/dev/null || true)"
done
PANEL_PORT="$(cat /www/server/panel/data/port.pl 2>/dev/null || true)"
PORTS=(); srcs=()
for f in "$MAIN_NGX" "$REWRITE" ${PROXY_FILES[@]+"${PROXY_FILES[@]}"}; do
    if [ -f "$f" ]; then srcs+=("$f"); fi
done
if [ ${#srcs[@]} -gt 0 ]; then
    for port in $(grep -hE '^[[:space:]]*proxy_pass[[:space:]]' "${srcs[@]}" 2>/dev/null \
            | grep -oE 'https?://(127\.0\.0\.1|localhost|0\.0\.0\.0|\[::1\]):[0-9]+' | grep -oE '[0-9]+$' | sort -u || true); do
        case "$port" in 80|443|"$PANEL_PORT") continue ;; esac
        PORTS+=("$port")
    done
fi

port_pids() {
    if command -v ss >/dev/null 2>&1; then
        ss -ltnp "sport = :$1" 2>/dev/null | grep -oE 'pid=[0-9]+' | cut -d= -f2 | sort -u || true
    elif command -v lsof >/dev/null 2>&1; then
        lsof -t -iTCP:"$1" -sTCP:LISTEN 2>/dev/null | sort -u || true
    fi
}
project_dir() {  # /www/wwwroot/X/... -> /www/wwwroot/X   (home/root bhi)
    case "$1" in
        /www/wwwroot/?*) echo "$1" | cut -d/ -f1-4 ;;
        /home/?*/?*)     echo "$1" | cut -d/ -f1-4 ;;
        /root/?*)        echo "$1" | cut -d/ -f1-3 ;;
        *)               echo "" ;;
    esac
}

LISTEN_DESC=(); OLD_APP_DIRS=(); PORT_PIDS=" "; ALL_ANC=" "
for port in ${PORTS[@]+"${PORTS[@]}"}; do
    for lp in $(port_pids "$port"); do
        case "$SAFE" in *" $lp "*) continue ;; esac
        lcomm="$(cat "/proc/$lp/comm" 2>/dev/null || true)"
        lcwd="$(readlink "/proc/$lp/cwd" 2>/dev/null || true)"
        case "$lcomm" in
            nginx|httpd|php-fpm*|mysqld|mariadbd|BT-Panel|BT-Task|sshd) continue ;;
            docker-proxy)
                LISTEN_DESC+=("port $port: Docker container - 'docker ps' se dekh kar 'docker stop <id>' kijiye (script Docker ko nahi chhooti)")
                continue ;;
        esac
        LISTEN_DESC+=("port $port: PID $lp  $lcomm${lcwd:+   (folder: $lcwd)}")
        PORT_PIDS="$PORT_PIDS$lp "
        q="$lp"
        while :; do
            q="$(awk '/^PPid:/{print $2}' "/proc/$q/status" 2>/dev/null || true)"
            if [ -z "$q" ] || ! [ "$q" -gt 1 ] 2>/dev/null; then break; fi
            case "$SAFE" in *" $q "*) break ;; esac
            ALL_ANC="$ALL_ANC$q "
            qc="$(cat "/proc/$q/comm" 2>/dev/null || true)"
            case "$qc" in node|npm*|npx|yarn*|pnpm*|bun|next*|nuxt*) PORT_PIDS="$PORT_PIDS$q " ;; esac
        done
        pd="$(project_dir "$lcwd")"
        if [ -n "$pd" ] && [ "$pd" != "$APP_DIR" ] && [[ "$APP_DIR" != "$pd/"* ]]; then
            shared=0
            for f in "$NGX"/*.conf "$APC"/*.conf; do
                if [ -f "$f" ] && [ "$f" != "$MAIN_NGX" ] && [ "$f" != "$MAIN_APC" ] && grep -qF "$pd" "$f"; then shared=1; fi
            done
            if [ "$shared" -eq 1 ]; then
                LISTEN_DESC+=("   folder $pd kisi aur website mein bhi use hai - ise nahi hataunga")
            else
                case " ${OLD_APP_DIRS[*]-} " in *" $pd "*) ;; *) OLD_APP_DIRS+=("$pd") ;; esac
            fi
        fi
    done
done

# Jin folders se jude process / cron / services dhoondhne hain
APP_REAL="$(readlink -f "$APP_DIR" 2>/dev/null || echo "$APP_DIR")"
DIRS=("$APP_DIR")
if [ "$APP_REAL" != "$APP_DIR" ]; then DIRS+=("$APP_REAL"); fi
for d in ${OLD_APP_DIRS[@]+"${OLD_APP_DIRS[@]}"}; do DIRS+=("$d"); MATCH+=(-e "$d"); done
DIR_MATCH=()
for d in "${DIRS[@]}"; do DIR_MATCH+=(-e "$d"); done

# ---- Chal rahe process ------------------------------------------------
PROC_PIDS=(); PROC_DESC=()
for d in /proc/[0-9]*; do
    pid="${d#/proc/}"
    case "$SAFE" in *" $pid "*) continue ;; esac
    cmd="$(tr '\0' ' ' < "$d/cmdline" 2>/dev/null || true)"
    comm="$(cat "$d/comm" 2>/dev/null || true)"
    if [ -z "$comm" ] && [ -n "$cmd" ]; then comm="$(basename "${cmd%% *}")"; fi
    hit=0
    case "$PORT_PIDS" in *" $pid "*) hit=1 ;; esac
    if [ "$hit" -eq 0 ]; then
        case "$comm" in
            bash|sh|dash|zsh|fish|sshd|login|su|sudo|screen|tmux*|nginx|httpd|php-fpm*|mysqld|mariadbd|BT-Panel|BT-Task|"") continue ;;
        esac
        cwd="$(readlink "$d/cwd" 2>/dev/null || true)"
        for dir in "${DIRS[@]}"; do
            if [ "$cwd" = "$dir" ] || [[ "$cwd" == "$dir/"* ]] || [[ "$cmd" == *"$dir"* ]]; then hit=1; fi
        done
    fi
    if [ "$hit" -eq 1 ]; then
        PROC_PIDS+=("$pid"); PROC_DESC+=("PID $pid  $comm  ${cmd:0:90}")
    fi
done

# ---- PM2 apps ---------------------------------------------------------
PM2_BIN=""; PM2_APPS=()
if pgrep -f 'God Daemon' >/dev/null 2>&1; then
    PM2_BIN="$(command -v pm2 2>/dev/null || ls /www/server/nodejs/*/bin/pm2 2>/dev/null | head -n1 || true)"
fi
if [ -n "$PM2_BIN" ] && [ -n "$PY" ]; then
    export PATH="$(dirname "$PM2_BIN"):$PATH"
    while IFS= read -r n; do
        if [ -n "$n" ]; then PM2_APPS+=("$n"); fi
    done < <("$PM2_BIN" jlist 2>/dev/null | APPD="$(printf '%s\n' "${DIRS[@]}")" PIDS="$PORT_PIDS $ALL_ANC" "$PY" -c '
import sys, json, os
try: apps = json.load(sys.stdin)
except Exception: apps = []
dirs = [d for d in os.environ["APPD"].split("\n") if d]
pids = set(os.environ["PIDS"].split())
for a in apps:
    env = a.get("pm2_env", {})
    where = (env.get("pm_cwd") or "") + " " + (env.get("pm_exec_path") or "")
    if any(d in where for d in dirs) or str(a.get("pid")) in pids:
        print(a.get("name"))
' 2>/dev/null || true)
fi

# ---- Supervisor / systemd --------------------------------------------
SUP_FILES=()
for f in /etc/supervisor/conf.d/*.conf /etc/supervisord.d/*.ini /etc/supervisord.d/*.conf /www/server/panel/plugin/supervisor/profile/*.ini; do
    if [ -f "$f" ] && grep -qF "${MATCH[@]}" "$f"; then SUP_FILES+=("$f"); fi
done
SVC_FILES=()
for f in /etc/systemd/system/*.service; do
    if [ -f "$f" ] && grep -qF "${DIR_MATCH[@]}" "$f"; then SVC_FILES+=("$f"); fi
done

# ---- Cron jobs --------------------------------------------------------
CRON_DESC=(); CRON_SCRIPTS=(); CRON_USERS_HIT=()
for u in root www; do
    crontab -l -u "$u" > "$TMP/cron.$u" 2>/dev/null || : > "$TMP/cron.$u"
    : > "$TMP/cron.$u.del"
    while IFS= read -r line; do
        case "$line" in ''|\#*) continue ;; esac
        hit=0; name=""
        if grep -qF "${MATCH[@]}" <<<"$line"; then hit=1; fi
        for s in $(grep -oE '/www/server/cron/[A-Za-z0-9_]+' <<<"$line" || true); do
            if [ -f "$s" ] && grep -qF "${MATCH[@]}" "$s"; then hit=1; fi
            if [ "$hit" -eq 1 ]; then
                CRON_SCRIPTS+=("$s")
                name="$(panel cron-name "$(basename "$s")")"
            fi
        done
        if [ "$hit" -eq 1 ]; then
            printf '%s\n' "$line" >> "$TMP/cron.$u.del"
            CRON_DESC+=("$u: ${name:+[$name] }${line:0:100}")
        fi
    done < "$TMP/cron.$u"
    if [ -s "$TMP/cron.$u.del" ]; then CRON_USERS_HIT+=("$u"); fi
done
CROND_FILES=()
for f in /etc/cron.d/*; do
    case "$(basename "$f")" in scrollix-*) continue ;; esac     # naye app ka apna compression worker
    if [ -f "$f" ] && grep -qF "${MATCH[@]}" "$f"; then CROND_FILES+=("$f"); fi
done

# ---- Isi domain ki doosri website config -----------------------------
OTHER_VHOSTS=(); OTHER_DESC=()
for f in "$NGX"/*.conf "$APC"/*.conf; do
    if [ ! -f "$f" ] || [ "$f" = "$MAIN_NGX" ] || [ "$f" = "$MAIN_APC" ]; then continue; fi
    if grep -qE "^[[:space:]]*(server_name|ServerName|ServerAlias)[[:space:]](.*[[:space:]])?(www\.)?${DOM_RE}([[:space:];:]|$)" "$f"; then
        root="$(grep -oE '^[[:space:]]*(root|DocumentRoot)[[:space:]]+"?[^";]+' "$f" | head -n1 | awk '{print $2}' | tr -d '"' || true)"
        OTHER_VHOSTS+=("$f"); OTHER_DESC+=("$f${root:+   (folder: $root)}")
    fi
done

# ---- Extra domains on this site --------------------------------------
EXTRA_DOMAINS=(); KEEP_NAMES=""
if [ -f "$MAIN_NGX" ]; then
    names="$(grep -E '^[[:space:]]*server_name[[:space:]]' "$MAIN_NGX" | head -n1 | sed -E 's/^[[:space:]]*server_name[[:space:]]+//; s/;.*$//' || true)"
elif [ -f "$MAIN_APC" ]; then
    names="$(grep -E '^[[:space:]]*ServerAlias[[:space:]]' "$MAIN_APC" | head -n1 | sed -E 's/^[[:space:]]*ServerAlias[[:space:]]+//' || true)"
else
    names=""
fi
for n in $names; do
    case "$n" in
        "$DOMAIN"|"www.$DOMAIN") KEEP_NAMES="$KEEP_NAMES $n" ;;
        *) EXTRA_DOMAINS+=("$n") ;;
    esac
done
KEEP_NAMES="${KEEP_NAMES# }"; KEEP_NAMES="${KEEP_NAMES:-$DOMAIN}"

# ---- Report -----------------------------------------------------------
TOTAL=$(( ${#OLD_FILES[@]} + ${#PROC_PIDS[@]} + ${#PM2_APPS[@]} + ${#SUP_FILES[@]} + ${#SVC_FILES[@]} \
        + ${#CRON_DESC[@]} + ${#CROND_FILES[@]} + ${#PROXY_FILES[@]} + ${#PANEL_PROXIES[@]} \
        + ${#OTHER_VHOSTS[@]} + ${#EXTRA_DOMAINS[@]} + ${#INLINE_BLOCKS[@]} + ${#OLD_APP_DIRS[@]} ))

section() {     # section "Title" items...
    local title="$1"; shift
    [ "$#" -gt 0 ] || return 0
    printf "\n  ${C_Y}%s  (%d)${C_0}\n" "$title" "$#"
    local i=0 x
    for x in "$@"; do
        i=$((i + 1))
        if [ "$i" -le 40 ]; then printf "     - %s\n" "$x"; fi
    done
    if [ "$i" -gt 40 ]; then printf "     ... aur %d\n" $((i - 40)); fi
}
section "Main config mein proxy / 'location /' (hatega)" ${INLINE_BLOCKS[@]+"${INLINE_BLOCKS[@]}"}
section "Proxy ke peeche chal raha purana app"        ${LISTEN_DESC[@]+"${LISTEN_DESC[@]}"}
section "Purane app ka folder (backup mein move hoga)" ${OLD_APP_DIRS[@]+"${OLD_APP_DIRS[@]}"}
section "Purani files/folders ($APP_DIR)"            ${OLD_FILES[@]+"${OLD_FILES[@]}"}
section "Chal rahe purane process (band honge)"      ${PROC_DESC[@]+"${PROC_DESC[@]}"}
section "PM2 apps (delete honge)"                     ${PM2_APPS[@]+"${PM2_APPS[@]}"}
section "Supervisor config"                           ${SUP_FILES[@]+"${SUP_FILES[@]}"}
section "Systemd service"                             ${SVC_FILES[@]+"${SVC_FILES[@]}"}
section "Cron jobs"                                   ${CRON_DESC[@]+"${CRON_DESC[@]}"} ${CROND_FILES[@]+"${CROND_FILES[@]}"}
section "Reverse proxy / redirect files"              ${PROXY_FILES[@]+"${PROXY_FILES[@]}"}
section "aaPanel proxy/redirect list entries"         ${PANEL_PROXIES[@]+"${PANEL_PROXIES[@]}"}
section "Isi domain ki doosri website config"         ${OTHER_DESC[@]+"${OTHER_DESC[@]}"}
section "Extra domains (site se hatenge, sirf '$KEEP_NAMES' rahega)" ${EXTRA_DOMAINS[@]+"${EXTRA_DOMAINS[@]}"}

if [ -n "$REWRITE_PROXY" ]; then warn "URL rewrite mein proxy rule hai - deploy ise Laravel rule se badal dega."; fi
if [ ${#OTHER_VHOSTS[@]} -gt 0 ]; then
    warn "Doosri config ke folders delete nahi honge (wo kisi aur site ke ho sakte hain). Zarurat ho to aaPanel se hataiye."
fi
if [ -z "$PY" ]; then warn "python nahi mila: aaPanel ki proxy/cron list ke records chhoot sakte hain."; fi

if [ "$TOTAL" -eq 0 ]; then
    printf "\n"; ok "Kuch purana nahi mila. Site already saaf hai."
    if [ "$OURS" -eq 1 ]; then exit 0; fi
fi
if [ "$DRY_RUN" = "1" ]; then printf "\n"; ok "DRY_RUN: sirf list dikhayi, kuch nahi hataya."; exit 0; fi

if [ "$TOTAL" -gt 0 ]; then
    printf "\n  Upar ki sab cheezein hat jaayengi. Backup yahan move hoga: %s\n" "$BK"
    read -r -p "  Aage badhne ke liye 'yes' likhiye: " answer </dev/tty || answer=""
    [ "$answer" = "yes" ] || die "Ruk gaya - kuch nahi hataya."
fi

# =====================================================================
step "2/2  Safai"
mkdir -p "$BK"
{
    echo "Cleanup $DOMAIN  $STAMP"
    printf '%s\n' ${INLINE_BLOCKS[@]+"${INLINE_BLOCKS[@]}"} ${LISTEN_DESC[@]+"${LISTEN_DESC[@]}"} ${OLD_APP_DIRS[@]+"${OLD_APP_DIRS[@]}"} \
        ${OLD_FILES[@]+"${OLD_FILES[@]}"} ${PROC_DESC[@]+"${PROC_DESC[@]}"} ${CRON_DESC[@]+"${CRON_DESC[@]}"} \
        ${PROXY_FILES[@]+"${PROXY_FILES[@]}"} ${OTHER_DESC[@]+"${OTHER_DESC[@]}"} ${EXTRA_DOMAINS[@]+"${EXTRA_DOMAINS[@]}"}
} > "$BK/report.txt"

move_to_bk() {  # move_to_bk SRC CATEGORY  -> $BK/CATEGORY/<original full path>  (records moves for undo)
    local dst="$BK/$2$1"
    mkdir -p "$(dirname "$dst")"
    chattr -i "$1" 2>/dev/null || true
    mv -f -- "$1" "$dst"
    MOVED_SRC+=("$1"); MOVED_DST+=("$dst")
}
MOVED_SRC=(); MOVED_DST=()

# aaPanel ke records (sqlite) ka backup - kuch bhi badalne se pehle
mkdir -p "$BK/panel-db"
for f in /www/server/panel/data/*.db /www/server/panel/data/db/*.db; do
    if [ -f "$f" ]; then cp -p "$f" "$BK/panel-db/"; fi
done

# ---- Processes / services --------------------------------------------
for n in ${PM2_APPS[@]+"${PM2_APPS[@]}"}; do "$PM2_BIN" delete "$n" >/dev/null 2>&1 || true; done
if [ ${#PM2_APPS[@]} -gt 0 ]; then "$PM2_BIN" save >/dev/null 2>&1 || true; ok "PM2 apps delete"; fi

for f in ${SUP_FILES[@]+"${SUP_FILES[@]}"}; do move_to_bk "$f" supervisor; done
if [ ${#SUP_FILES[@]} -gt 0 ]; then
    for sc in supervisorctl /www/server/panel/pyenv/bin/supervisorctl; do
        if command -v "$sc" >/dev/null 2>&1; then "$sc" update >/dev/null 2>&1 || true; fi
    done
    ok "Supervisor config hataye"
fi

for f in ${SVC_FILES[@]+"${SVC_FILES[@]}"}; do
    systemctl disable --now "$(basename "$f")" >/dev/null 2>&1 || true
    move_to_bk "$f" systemd
done
if [ ${#SVC_FILES[@]} -gt 0 ]; then systemctl daemon-reload || true; ok "Systemd services band"; fi

if [ ${#PROC_PIDS[@]} -gt 0 ]; then
    for pid in "${PROC_PIDS[@]}"; do kill -TERM "$pid" 2>/dev/null || true; done
    sleep 2
    for pid in "${PROC_PIDS[@]}"; do
        if kill -0 "$pid" 2>/dev/null; then kill -KILL "$pid" 2>/dev/null || true; fi
    done
    ok "${#PROC_PIDS[@]} process band"
fi

# ---- Cron -------------------------------------------------------------
for u in ${CRON_USERS_HIT[@]+"${CRON_USERS_HIT[@]}"}; do
    mkdir -p "$BK/cron"
    cp "$TMP/cron.$u" "$BK/cron/$u.crontab"
    grep -vxF -f "$TMP/cron.$u.del" "$TMP/cron.$u" > "$TMP/cron.$u.new" || true
    crontab -u "$u" "$TMP/cron.$u.new"
done
if [ ${#CRON_SCRIPTS[@]} -gt 0 ]; then
    hashes=()
    for s in "${CRON_SCRIPTS[@]}"; do
        hashes+=("$(basename "$s")")
        for x in "$s" "$s.log" "$s.pl"; do
            if [ -e "$x" ]; then mkdir -p "$BK/cron"; mv -f -- "$x" "$BK/cron/"; fi
        done
    done
    panel cron-del "${hashes[@]}"
fi
for f in ${CROND_FILES[@]+"${CROND_FILES[@]}"}; do move_to_bk "$f" cron.d; done
if [ ${#CRON_DESC[@]} -gt 0 ] || [ ${#CROND_FILES[@]} -gt 0 ]; then ok "Cron jobs hataye"; fi

# ---- Web config (proxy, redirect, doosri config, extra domains) -------
WEB_CHANGED=0
mkdir -p "$BK/web-original"
for f in "$MAIN_NGX" "$MAIN_APC" "$REWRITE" "$PROXY_JSON" "$REDIRECT_JSON"; do
    if [ -f "$f" ]; then cp -p "$f" "$BK/web-original/$(basename "$(dirname "$f")")__$(basename "$f")"; fi
done

for f in ${PROXY_FILES[@]+"${PROXY_FILES[@]}"}; do move_to_bk "$f" web; WEB_CHANGED=1; done
if [ ${#INLINE_BLOCKS[@]} -gt 0 ] && [ -f "$MAIN_NGX" ]; then
    awk "$STRIP_AWK" "$MAIN_NGX" > "$TMP/main.conf"
    cat "$TMP/main.conf" > "$MAIN_NGX"
    WEB_CHANGED=1
fi
for f in ${OTHER_VHOSTS[@]+"${OTHER_VHOSTS[@]}"}; do move_to_bk "$f" web; WEB_CHANGED=1; done
if [ ${#EXTRA_DOMAINS[@]} -gt 0 ]; then
    if [ -f "$MAIN_NGX" ]; then
        sed -i -E "s#^([[:space:]]*server_name[[:space:]]+)[^;]*;#\1$KEEP_NAMES;#" "$MAIN_NGX"
    fi
    if [ -f "$MAIN_APC" ]; then
        sed -i -E "s#^([[:space:]]*ServerAlias[[:space:]]+).*#\1$KEEP_NAMES#" "$MAIN_APC"
    fi
    WEB_CHANGED=1
fi
if [ ${#PANEL_PROXIES[@]} -gt 0 ]; then WEB_CHANGED=1; fi

web_reload() {
    local good=1
    if [ -x /www/server/nginx/sbin/nginx ] && pgrep -x nginx >/dev/null 2>&1; then
        if /www/server/nginx/sbin/nginx -t >/dev/null 2>&1; then /www/server/nginx/sbin/nginx -s reload || good=0; else good=0; fi
    fi
    if [ -x /www/server/apache/bin/apachectl ] && pgrep -x httpd >/dev/null 2>&1; then
        if /www/server/apache/bin/apachectl -t >/dev/null 2>&1; then /www/server/apache/bin/apachectl -k graceful || good=0; else good=0; fi
    fi
    [ "$good" -eq 1 ]
}
if [ "$WEB_CHANGED" -eq 1 ]; then
    if web_reload; then
        # Web server theek chal raha hai - ab aaPanel ki list se bhi hatao
        for j in "$PROXY_JSON" "$REDIRECT_JSON"; do
            if [ -f "$j" ]; then panel json-del "$j" "$DOMAIN"; fi
        done
        if [ ${#EXTRA_DOMAINS[@]} -gt 0 ]; then panel domain-del "$DOMAIN" "${EXTRA_DOMAINS[@]}"; fi
        ok "Proxy / redirect / purani config hata kar web server reload"
    else
        warn "Web server config test fail hua - web config wapas pehle jaisi kar raha hoon."
        i=0
        for src in ${MOVED_SRC[@]+"${MOVED_SRC[@]}"}; do
            case "$src" in "$NGX"/*|"$APC"/*) mv -f -- "${MOVED_DST[$i]}" "$src" ;; esac
            i=$((i + 1))
        done
        for f in "$MAIN_NGX" "$MAIN_APC" "$REWRITE" "$PROXY_JSON" "$REDIRECT_JSON"; do
            b="$BK/web-original/$(basename "$(dirname "$f")")__$(basename "$f")"
            if [ -f "$b" ]; then cp -p "$b" "$f"; fi
        done
        web_reload || true
        warn "Proxy/domain wala hissa aaPanel > Website > $DOMAIN mein haath se hataiye."
    fi
fi

# ---- Purani files -----------------------------------------------------
if [ ${#OLD_FILES[@]} -gt 0 ]; then
    for p in "${OLD_FILES[@]}"; do
        src="$APP_DIR/$p"
        if [ -e "$src" ] || [ -L "$src" ]; then
            mkdir -p "$BK/files/$(dirname "$p")"
            chattr -i "$src" 2>/dev/null || true
            mv -f -- "$src" "$BK/files/$p"
        fi
    done
    ok "${#OLD_FILES[@]} purani files/folders hatayi"
fi
for d in ${OLD_APP_DIRS[@]+"${OLD_APP_DIRS[@]}"}; do
    if [ -e "$d" ]; then move_to_bk "$d" old-app; ok "Purane app ka folder hataya: $d"; fi
done

# =====================================================================
step "Naya app (deploy) chala raha hoon"
curl -fsSL "$DEPLOY_URL" -o "$TMP/deploy.sh" || die "Deploy script download nahi hui: $DEPLOY_URL"
if ! DOMAIN="$DOMAIN" APP_DIR="$APP_DIR" BRANCH="$BRANCH" bash "$TMP/deploy.sh"; then
    die "Deploy mein error aaya (upar dekhiye). Purani cheezon ka backup: $BK"
fi

printf "\n${C_G}Safai poori. Ab %s par sirf naya app chal raha hai.${C_0}\n" "$DOMAIN"
if [ "$TOTAL" -gt 0 ]; then
    printf "Purani cheezon ka backup: %s\n" "$BK"
    printf "Site check karne ke baad backup hamesha ke liye hatane ke liye:\n    rm -rf %s\n\n" "$BK"
else
    rm -rf "$BK"
fi
