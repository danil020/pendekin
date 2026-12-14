// Kirim 100 klik ke endpoint redirect, sambil melapor ke Live Metrics Application Insights.
// Pakai: node klik-100.mjs https://web-k01-pendekin.azurewebsites.net/demo01
import appInsights from 'applicationinsights';

const url = process.argv[2];
if (!url || !process.env.APPLICATIONINSIGHTS_CONNECTION_STRING) {
    console.error('Isi URL redirect dan variabel APPLICATIONINSIGHTS_CONNECTION_STRING dulu.');
    process.exit(1);
}

process.env.OTEL_SERVICE_NAME = 'klik-100';
appInsights.setup().setSendLiveMetrics(true).start();
const jeda = (ms) => new Promise((r) => setTimeout(r, ms));

console.log('Buka halaman Live metrics sekarang. Klik dimulai 20 detik lagi.');
await jeda(20_000);

const ms = [];
const status = {};
for (let i = 1; i <= 100; i++) {
    const mulai = performance.now();
    const res = await fetch(url, { redirect: 'manual' });
    const durasi = performance.now() - mulai;
    ms.push(durasi);
    status[res.status] = (status[res.status] ?? 0) + 1;
    // Dicatat manual: pelacakan otomatis SDK tidak menangkap request dari skrip ini.
    appInsights.defaultClient.trackDependency({
        name: 'GET /{code}', target: new URL(url).host, data: url, dependencyTypeName: 'HTTP',
        duration: durasi, resultCode: res.status, success: res.status === 302,
    });
    if (i % 10 === 0) console.log(`${i} klik terkirim`);
    await jeda(500);
}

ms.sort((a, b) => a - b);
console.log('Status      :', status);
console.log('Rata-rata   :', (ms.reduce((a, b) => a + b) / 100).toFixed(1), 'ms');
console.log('Median / p95:', ms[49].toFixed(1), '/', ms[94].toFixed(1), 'ms');
appInsights.defaultClient.flush();
await jeda(5_000);
process.exit(0);
