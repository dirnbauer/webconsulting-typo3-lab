#!/bin/sh
# Private TLS preview only. Never copy a production domain key for a rehearsal.
set -eu
cd /opt/typo3-lab-standby
test ! -e tls
umask 077
mkdir tls
openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:prime256v1 -nodes \
  -keyout tls/preview.key -out tls/preview.pem -days 365 \
  -subj '/CN=typo3-lab.webconsulting.at' \
  -addext 'subjectAltName=DNS:typo3-lab.webconsulting.at' \
  -addext 'basicConstraints=critical,CA:FALSE'
chown -R root:101 tls
chmod 0750 tls
chmod 0640 tls/preview.*
