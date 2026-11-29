# pendekin
URL Shortener - Aplikasi pemendek URL untuk UMKM dengan statistik klik, Redis cache, dan CI/CD Jenkins.

## Container

1. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY`, `DB_PASSWORD`, dan `DB_ROOT_PASSWORD` dengan nilai khusus lingkungan. Jangan commit `.env`.
2. Validasi konfigurasi dengan `docker compose config -q`.
3. Compose menjalankan image Docker Hub `nielldd/pendekin-app:latest`; image lokal tidak dibangun oleh Compose. Untuk deploy lokal, tarik image lalu jalankan `docker compose pull app` dan `docker compose up -d --wait`.
4. Jalankan `docker compose exec -T app php artisan migrate --force` dan `docker compose exec -T app php artisan db:seed --force` sebelum mencoba redirect contoh `http://localhost:8000/demo01`.

Jenkins memerlukan Secret file credential bernama `pendekin-deploy-env` yang berisi konfigurasi lingkungan produksi. Pipeline memakai tag build untuk deploy, menjalankan migrasi dan seeder, lalu memeriksa `/health` dan redirect contoh `demo01`.
