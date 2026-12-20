divert(-1)dnl
# Outbound-only submission from the lab web process, with no local SMTP daemon.
divert(0)dnl
define(`_USE_ETC_MAIL_')dnl
include(`/usr/share/sendmail/cf/m4/cf.m4')dnl
OSTYPE(`debian')dnl
DOMAIN(`debian-msp')dnl
define(`confDOMAIN_NAME', `typo3-lab.webconsulting.at')dnl
define(`confTO_CONNECT', `10s')dnl
define(`confTO_ICONNECT', `5s')dnl
define(`confTO_INITIAL', `15s')dnl
define(`confTO_DATAFINAL', `30s')dnl
define(`confQUEUE_LA', `0')dnl
define(`confCACERT', `/etc/ssl/certs/ca-certificates.crt')dnl
LOCAL_RULESETS
SLocal_localaddr
R$+			$: $>ParseRecipient $1
R$+ < @ $+ > $*		$#esmtp $@ $2 $: $1 < @ $2 > $3
R$*			$#error $@ 5.1.3 $: "Fully qualified recipient required"
FEATURE(`msp')dnl
