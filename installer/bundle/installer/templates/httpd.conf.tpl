Define SRVROOT "__ROOT__/runtime/apache"
ServerRoot "${SRVROOT}"
Listen 127.0.0.1:__WEB_PORT__
ServerName 127.0.0.1:__WEB_PORT__

LoadModule access_compat_module modules/mod_access_compat.so
LoadModule alias_module modules/mod_alias.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule authz_user_module modules/mod_authz_user.so
LoadModule autoindex_module modules/mod_autoindex.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule dir_module modules/mod_dir.so
LoadModule env_module modules/mod_env.so
LoadModule expires_module modules/mod_expires.so
LoadModule filter_module modules/mod_filter.so
LoadModule headers_module modules/mod_headers.so
LoadModule log_config_module modules/mod_log_config.so
LoadModule mime_module modules/mod_mime.so
LoadModule negotiation_module modules/mod_negotiation.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule setenvif_module modules/mod_setenvif.so

LoadFile "__ROOT__/runtime/php/php8ts.dll"
LoadFile "__ROOT__/runtime/php/libpq.dll"
LoadFile "__ROOT__/runtime/php/libsqlite3.dll"
LoadModule php_module "__ROOT__/runtime/php/php8apache2_4.dll"

<FilesMatch "\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
<FilesMatch "\.phps$">
    SetHandler application/x-httpd-php-source
</FilesMatch>
PHPIniDir "__ROOT__/runtime/php"

<IfModule mpm_winnt_module>
    ThreadsPerChild 64
    MaxConnectionsPerChild 0
</IfModule>

Timeout 300
KeepAlive On
MaxKeepAliveRequests 100
KeepAliveTimeout 5
UseCanonicalName Off
AccessFileName .htaccess
ServerTokens Prod
ServerSignature Off
HostnameLookups Off

<Directory />
    AllowOverride none
    Require all denied
</Directory>

DocumentRoot "__ROOT__/app/public"
<Directory "__ROOT__/app/public">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

DirectoryIndex index.php index.html
<Files ".ht*">
    Require all denied
</Files>

ErrorLog "__ROOT__/logs/apache-error.log"
LogLevel warn
LogFormat "%h %l %u %t \"%r\" %>s %b" common
CustomLog "__ROOT__/logs/apache-access.log" common
PidFile "__ROOT__/logs/httpd.pid"

TypesConfig conf/mime.types
AddType application/x-compress .Z
AddType application/x-gzip .gz .tgz
AddType application/x-httpd-php .php
AddDefaultCharset UTF-8
