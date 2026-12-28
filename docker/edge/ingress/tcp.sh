#!/bin/bash
set -eu
cd /opt/lab-ingress
umask 077
addr=$(python3 -c 'from ipaddress import IPv4Address;print(IPv4Address(input()))' <edge.ip)
cd /data/coolify/proxy
cat >lab-ingress.pending <<EOF
tcp:
  routers:
    lab-ingress:
      entryPoints: [https]
      rule: 'HostSNI(\`lab-ingress.internal\`) && ClientIP(\`$addr/32\`)'
      tls:
        passthrough: true
      service: lab-ingress
  services:
    lab-ingress:
      loadBalancer:
        servers:
          - address: "lab-ingress:8443"
EOF
mv lab-ingress.pending dynamic/lab-ingress.yaml
