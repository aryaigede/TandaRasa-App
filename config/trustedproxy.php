<?php

/*
|--------------------------------------------------------------------------
| Proxy tepercaya
|--------------------------------------------------------------------------
|
| Dibaca middleware TrustProxies bawaan Laravel. Isi TRUSTED_PROXIES hanya bila aplikasi berada di
| belakang proxy atau load balancer (misalnya Cloudflare), dengan IP/CIDR proxy dipisah koma, atau
| "*" bila proxy-nya satu-satunya jalan masuk ke server. Kosong berarti tidak ada proxy yang
| dipercaya, sehingga header X-Forwarded-* dari pengunjung diabaikan dan IP untuk pembatasan
| percobaan login tidak bisa dipalsukan (NFR-07). Lihat docs/deployment.md.
|
*/

return [

    'proxies' => env('TRUSTED_PROXIES'),

];
