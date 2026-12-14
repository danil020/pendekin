#!/usr/bin/env bash
# Uji fitur wajib dan aturan bisnis K01 pada aplikasi yang sudah di-deploy.
# Pakai: bash uji-fitur.sh http://<IP-VM>   atau   bash uji-fitur.sh https://web-k01-pendekin.azurewebsites.net
set -u
B=${1:?Isi URL aplikasi}; B=${B%/}
S=$(date +%s); gagal=0
minta() { # metode path [json] -> isi $KODE dan $ISI
  local a=(-s -m 60 -w '\n%{http_code}' -X "$1" "$B$2" -H 'Accept: application/json' -H 'Content-Type: application/json')
  [ -n "${T:-}" ] && a+=(-H "Authorization: Bearer $T")
  [ -n "${3:-}" ] && a+=(-d "$3")
  local r; r=$(curl "${a[@]}"); KODE=${r##*$'\n'}; ISI=${r%$'\n'*}
}
cek() { if [ "$KODE" = "$2" ]; then echo "LULUS  $KODE  $1"; else echo "GAGAL  $KODE (harus $2)  $1"; gagal=1; fi; }

echo "Target: $B   $(date '+%F %T')"
minta GET /health; cek "health: database terhubung" 200
P=$(openssl rand -hex 8)
minta POST /api/register "{\"name\":\"Uji\",\"email\":\"uji$S@example.com\",\"password\":\"$P\",\"password_confirmation\":\"$P\"}"; cek "daftar akun" 201
T=$(echo "$ISI" | jq -r .token)
minta POST /api/links '{"original_url":"https://example.com/katalog"}'; cek "buat link, kode acak" 201
KODE_ACAK=$(echo "$ISI" | jq -r .data.code); [ ${#KODE_ACAK} = 6 ] && echo "LULUS       kode acak 6 karakter" || { echo "GAGAL       panjang kode acak"; gagal=1; }
minta POST /api/links "{\"original_url\":\"https://example.com/promo\",\"alias\":\"uji-$S\"}"; cek "buat link, alias kustom" 201
ID=$(echo "$ISI" | jq -r .data.id)
minta POST /api/links "{\"original_url\":\"https://example.com/x\",\"alias\":\"uji-$S\"}"; cek "alias dobel ditolak" 422
minta POST /api/links '{"original_url":"https://example.com/x","alias":"uji_salah!"}'; cek "alias karakter terlarang ditolak" 422
minta POST /api/links '{"original_url":"ftp://example.com"}'; cek "URL selain http/https ditolak" 422
minta GET "/uji-$S"; cek "redirect" 302
minta GET /api/links; cek "daftar link milik pengguna" 200
minta GET "/api/links/$ID/stats"; cek "statistik klik: total $(echo "$ISI" | jq -c '.. | .total_clicks? // empty' | head -1)" 200
minta PATCH "/api/links/$ID/deactivate"; cek "nonaktifkan link" 200
minta GET "/uji-$S"; cek "link nonaktif" 410
minta GET /kedaluwarsa; cek "link kedaluwarsa" 410
[ $gagal = 0 ] && echo "SEMUA LULUS" || echo "ADA YANG GAGAL"
exit $gagal
