#!/bin/sh
# Tạo file .env với khóa ngẫu nhiên. Chạy một lần lúc cài đặt.
set -eu
cd "$(dirname "$0")"

if [ -f .env ]; then
    echo "Đã có file .env, không ghi đè vì trong đó có khóa mã hóa mật khẩu."
    exit 1
fi

email="${1:-}"
if [ -z "$email" ]; then
    printf 'Gmail của chủ tài khoản: '
    read -r email
fi
case "$email" in *@*.*) ;; *) echo "Gmail chưa đúng."; exit 1 ;; esac

umask 077
sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
    -e "s|^VAULT_KEY=.*|VAULT_KEY=base64:$(openssl rand -base64 32)|" \
    -e "s|^OWNER_EMAILS=.*|OWNER_EMAILS=$email|" .env.example > .env

echo "Đã tạo .env. Cất VAULT_KEY trong file này vào một nơi an toàn khác."
echo "Bước tiếp theo: docker compose up -d --build"
