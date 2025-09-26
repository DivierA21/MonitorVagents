#!/usr/bin/env bash
# Deploy "AI Agent Monitor" (sin rsync ni clon, asume repo ya en APP_DIR)
# Issabel 5 (Rocky) — SIN SELinux

set -u

APP_NAME="AI Agent Monitor"
MENU_ID="ai_agent_monitor"
APP_DIR="/var/www/html/ai-agent-monitor"
APP_URL="/ai-agent-monitor/"
AUTH_FILE="$APP_DIR/auth_issabel.php"

APACHE_USER="asterisk"
APACHE_GROUP="asterisk"

MENU_DB="/var/www/db/menu.db"
ACL_DB="/var/www/db/acl.db"

echo ">>> Comprobaciones previas"
if ! command -v sqlite3 >/dev/null 2>&1; then
  echo "ERROR: sqlite3 no está instalado. Instálalo y reintenta." >&2
  exit 1
fi
if [ ! -d "$APP_DIR" ]; then
  echo "ERROR: No existe $APP_DIR. Clona tu repo primero (git clone ...) y reintenta." >&2
  exit 1
fi
if [ ! -f "$APP_DIR/index.php" ]; then
  echo "ADVERTENCIA: No encuentro $APP_DIR/index.php. Creo uno mínimo temporal."
  cat > "$APP_DIR/index.php" <<'PHP'
<?php /* index temporal */ ?>
<!doctype html><meta charset="utf-8"><title>AI Agent Monitor</title>
<h2 style="font-family:sans-serif">AI Agent Monitor</h2>
<p>Index temporal. Sustituye este archivo por el de tu aplicación.</p>
PHP
fi
if [ ! -f "$AUTH_FILE" ]; then
  echo "ADVERTENCIA: No encuentro $AUTH_FILE. Continúo, pero asegúrate de que tu repo lo incluya."
fi

echo ">>> (1) .user.ini para auto_prepend (auth obligatorio)"
cat > "$APP_DIR/.user.ini" <<EOF
auto_prepend_file=$AUTH_FILE
EOF

echo ">>> (2) .htaccess (bloquear fuera de iframe y rutas amigables)"
cat > "$APP_DIR/.htaccess" <<'APACHE'
<IfModule mod_rewrite.c>
  RewriteEngine On
  DirectoryIndex index.php

  # Permite assets estáticos sin filtros extra
  RewriteCond %{REQUEST_URI} \.(css|js|png|jpg|gif|svg|ico|woff2?|ttf|map)$ [NC]
  RewriteRule ^ - [L]

  # Si NO viene en iframe del mismo host => 403 (para html/php)
  RewriteCond %{HTTP:Sec-Fetch-Dest} !^iframe$ [NC]
  RewriteCond %{HTTP_REFERER} !^https?://%{HTTP_HOST}/ [NC]
  RewriteRule ^ - [F]

  # Front controller
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule ^ index.php [L]
</IfModule>
APACHE

echo ">>> (3) Permisos (sin SELinux)"
chown -R "$APACHE_USER":"$APACHE_GROUP" "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} \;
find "$APP_DIR" -type f -exec chmod 644 {} \;

echo ">>> (4) Recarga PHP/Apache (si aplica)"
systemctl reload php-fpm 2>/dev/null || true
systemctl reload httpd || true

echo ">>> (5) Botón de menú en Extras (Type=frame -> $APP_URL)"
cp "$MENU_DB" "$MENU_DB.bak.$(date +%F)" 2>/dev/null || true
sqlite3 "$MENU_DB" "INSERT OR IGNORE INTO menu (id, IdParent, Link, Name, Type, order_no) VALUES ('extras','','','Extras','folder',9);"
sqlite3 "$MENU_DB" "INSERT OR REPLACE INTO menu (id, IdParent, Link, Name, Type, order_no) VALUES ('$MENU_ID','extras','$APP_URL','$APP_NAME','frame',50);"

echo ">>> (6) Visibilidad por grupo en menú (si existe tabla menu_group)"
if sqlite3 "$MENU_DB" ".tables" | grep -q "^menu_group$"; then
  ADMIN_ID=$(sqlite3 "$ACL_DB" "SELECT id FROM acl_group WHERE lower(name)='administrator';")
  OPER_ID=$(sqlite3 "$ACL_DB"  "SELECT id FROM acl_group WHERE lower(name)='operator';")
  if [ -n "${ADMIN_ID:-}" ]; then
    sqlite3 "$MENU_DB" "INSERT OR IGNORE INTO menu_group (menuid, id_group) VALUES ('$MENU_ID', $ADMIN_ID);"
  fi
  if [ -n "${OPER_ID:-}" ]; then
    sqlite3 "$MENU_DB" "INSERT OR IGNORE INTO menu_group (menuid, id_group) VALUES ('$MENU_ID', $OPER_ID);"
  fi
else
  echo "    (No hay tabla menu_group; tu build muestra el botón sin asociaciones explícitas.)"
fi

echo ">>> (7) Recurso ACL (opcional para evitar errores en GUI 'enabled resources')"
cp "$ACL_DB" "$ACL_DB.bak.$(date +%F)" 2>/dev/null || true
sqlite3 "$ACL_DB" "INSERT OR IGNORE INTO acl_resource (name, description) VALUES ('$MENU_ID','Acceso a $APP_NAME');"
sqlite3 "$ACL_DB" "INSERT OR IGNORE INTO acl_group_permission (id_group, id_resource)
  SELECT g.id, r.id FROM acl_group g, acl_resource r
  WHERE lower(g.name)='administrator' AND r.name='$MENU_ID';"
sqlite3 "$ACL_DB" "INSERT OR IGNORE INTO acl_group_permission (id_group, id_resource)
  SELECT g.id, r.id FROM acl_group g, acl_resource r
  WHERE lower(g.name)='operator' AND r.name='$MENU_ID';"

echo ">>> (8) Verificaciones"
echo "menu:" && sqlite3 "$MENU_DB" "SELECT id,IdParent,Type,Link,Name FROM menu WHERE id='$MENU_ID';"
if sqlite3 "$MENU_DB" ".tables" | grep -q "^menu_group$"; then
  echo "menu_group:" && sqlite3 "$MENU_DB" "SELECT menuid,id_group FROM menu_group WHERE menuid='$MENU_ID';"
fi
echo "acl_resource:" && sqlite3 "$ACL_DB" "SELECT id,name FROM acl_resource WHERE name='$MENU_ID';"
echo "acl_group_permission:" && sqlite3 "$ACL_DB" "SELECT g.name, r.name FROM acl_group_permission gp JOIN acl_group g ON g.id=gp.id_group JOIN acl_resource r ON r.id=gp.id_resource WHERE r.name='$MENU_ID';"

echo
echo ">>> Listo."
echo "    - Cierra sesión y vuelve a entrar al panel Issabel."
echo "    - Verás: Extras → $APP_NAME (abre $APP_URL en iframe)."
echo "    - Accesos directos a $APP_URL se bloquean por auth + .htaccess."

