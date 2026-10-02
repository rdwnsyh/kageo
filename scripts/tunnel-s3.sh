#!/usr/bin/env bash
#
# Helper script to establish SSH tunnel for S3 ESDM access on local development
#
PORT="${PORT:-8443}"
SERVER="${SERVER:-kolmusdev@10.22.4.207}"
REMOTE_HOST="${REMOTE_HOST:-172.16.25.245}"
REMOTE_PORT="${REMOTE_PORT:-443}"

# Cek apakah tunnel sudah jalan
if lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null ; then
    echo "✓ SSH Tunnel ke S3 ESDM sudah aktif di 127.0.0.1:$PORT"
    exit 0
fi

echo "Membuka SSH Tunnel ke S3 ESDM ($REMOTE_HOST:$REMOTE_PORT via $SERVER)..."
if command -v sshpass >/dev/null 2>&1; then
    SSHPASS='k0l3ks!@2040' sshpass -e ssh -o StrictHostKeyChecking=no -L $PORT:$REMOTE_HOST:$REMOTE_PORT -N -f $SERVER
else
    ssh -o StrictHostKeyChecking=no -L $PORT:$REMOTE_HOST:$REMOTE_PORT -N -f $SERVER
fi

if [ $? -eq 0 ]; then
    echo "✓ Berhasil! S3 ESDM dapat diakses di https://127.0.0.1:$PORT"
else
    echo "✗ Gagal membuka tunnel. Pastikan VPN aktif dan SSH ke $SERVER dapat dijangkau."
fi
