#!/bin/bash
set -eu
cd /opt/lab-ingress
docker run -d --name lab-ingress --network "$(cat network)" --restart unless-stopped \
 --cap-drop ALL --security-opt no-new-privileges --read-only --memory 256m --pids-limit 128 \
 --label traefik.enable=false -v "$PWD/routes:/routes:ro" -v "$PWD/tls:/tls:ro" \
 "$(cat image)" --entrypoints.https.address=:8443 \
 --entrypoints.https.forwardedheaders.trustedips="$(cat subnet)" \
 --entrypoints.https.transport.respondingtimeouts.readtimeout=35m \
 --entrypoints.https.http.encodequerysemicolons=true \
 --providers.file.directory=/routes --providers.file.watch=true --providers.providersthrottleduration=250ms \
 --global.checknewversion=false --global.sendanonymoususage=false
