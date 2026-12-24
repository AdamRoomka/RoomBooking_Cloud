#!/bin/bash
set -euo pipefail
source /etc/roombooking/deploy.env
export AWS_REGION ARTIFACT_BUCKET DB_HOST DB_NAME MASTER_SECRET APP_SECRET SNS_TOPIC LOG_GROUP
# Configuration is fetched from Secrets Manager. Never echo secrets.
umask 077
aws secretsmanager get-secret-value --secret-id "$MASTER_SECRET" --query SecretString --output text > /etc/roombooking/master.json
aws secretsmanager get-secret-value --secret-id "$APP_SECRET" --query SecretString --output text > /etc/roombooking/app.json
curl -fsS https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem -o /etc/roombooking/rds-ca.pem
chmod 644 /etc/roombooking/rds-ca.pem
php /opt/roombooking/scripts/init-db.php
rm -f /etc/roombooking/master.json /etc/roombooking/app.json
chgrp apache /etc/roombooking /etc/roombooking/runtime.php
chmod 750 /etc/roombooking
chmod 640 /etc/roombooking/runtime.php
install -d -o apache -g apache -m 750 /var/log/roombooking
touch /var/log/roombooking/app.log
chown apache:apache /var/log/roombooking/app.log
chmod 640 /var/log/roombooking/app.log
# Lab certificate: replace with publicly trusted TLS certificate before production use.
openssl req -x509 -nodes -days 90 -newkey rsa:2048 -keyout /etc/pki/tls/private/roombooking.key -out /etc/pki/tls/certs/roombooking.crt -subj '/CN=RoomBooking educational demo'
chmod 600 /etc/pki/tls/private/roombooking.key
# Remove default TLS virtual host.
if [ -f /etc/httpd/conf.d/ssl.conf ]; then mv /etc/httpd/conf.d/ssl.conf /etc/httpd/conf.d/ssl.conf.disabled; fi
cat >/etc/httpd/conf.d/room-booking.conf <<'APACHE'
Listen 443 https
<VirtualHost *:443>
    SSLEngine on
    SSLCertificateFile /etc/pki/tls/certs/roombooking.crt
    SSLCertificateKeyFile /etc/pki/tls/private/roombooking.key
    DocumentRoot /opt/roombooking/app/public
    <Directory /opt/roombooking/app/public>
        AllowOverride None
        Options -Indexes
        Require all granted
    </Directory>
</VirtualHost>
APACHE
chmod -R a+rX /opt/roombooking/app
systemctl enable --now php-fpm httpd amazon-ssm-agent
httpd -t
systemctl restart httpd
curl -kfsS https://localhost/ >/dev/null
cat >/opt/aws/amazon-cloudwatch-agent/etc/room-booking.json <<JSON
{"logs":{"logs_collected":{"files":{"collect_list":[{"file_path":"/var/log/roombooking/app.log","log_group_name":"$LOG_GROUP","log_stream_name":"{instance_id}-app"},{"file_path":"/var/log/httpd/error_log","log_group_name":"$LOG_GROUP","log_stream_name":"{instance_id}-apache"}]}}}}
JSON
/opt/aws/amazon-cloudwatch-agent/bin/amazon-cloudwatch-agent-ctl -a fetch-config -m ec2 -c file:/opt/aws/amazon-cloudwatch-agent/etc/room-booking.json -s
