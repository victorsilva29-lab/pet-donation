#!/bin/sh
set -eu
PATH=/usr/sbin:/usr/bin:/sbin:/bin
export PATH

if [ "$(id -u)" -ne 0 ]; then
    echo 'Execute com sudo. Este script altera somente as regras da interface pdonation0.' >&2
    exit 1
fi
command -v nft >/dev/null
command -v systemctl >/dev/null
umask 077
workdir=$(mktemp -d)
trap 'rm -f "$workdir/rules.nft"; rmdir "$workdir"' EXIT

if nft list table inet pet_donation_isolation >/dev/null 2>&1; then
    printf 'delete table inet pet_donation_isolation\n' > "$workdir/rules.nft"
fi
cat >> "$workdir/rules.nft" <<'RULES'
table inet pet_donation_isolation {
    chain protect_host {
        type filter hook input priority -10; policy accept;
        iifname "pdonation0" ct state established,related counter accept
        iifname "pdonation0" counter drop
    }
    chain restrict_site_egress {
        type filter hook forward priority -10; policy accept;
        iifname "pdonation0" ct state established,related counter accept
        iifname "pdonation0" meta nfproto ipv6 counter drop
        iifname "pdonation0" ip daddr {
            0.0.0.0/8, 10.0.0.0/8, 100.64.0.0/10, 127.0.0.0/8,
            169.254.0.0/16, 172.16.0.0/12, 192.168.0.0/16,
            224.0.0.0/4, 240.0.0.0/4
        } counter drop
        iifname "pdonation0" tcp dport 465 counter accept
        iifname "pdonation0" udp dport 53 counter accept
        iifname "pdonation0" tcp dport 53 counter accept
        iifname "pdonation0" counter drop
    }
}
RULES

nft -c -f "$workdir/rules.nft"
nft -f "$workdir/rules.nft"

if [ "${1:-}" = '--apply' ]; then
    exit 0
fi

install -m 0755 "$0" /usr/local/sbin/pet-donation-isolation
cat > /etc/systemd/system/pet-donation-isolation.service <<'UNIT'
[Unit]
Description=Network isolation for Pet Donation containers
After=local-fs.target
Before=docker.service

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/pet-donation-isolation --apply
RemainAfterExit=yes

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable pet-donation-isolation.service
echo 'Isolamento aplicado e habilitado para os proximos boots.'
echo 'As regras nao alteram as outras interfaces nem publicam novas portas.'
nft list table inet pet_donation_isolation
