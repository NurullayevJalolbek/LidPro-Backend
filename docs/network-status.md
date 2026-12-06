# CRM aloqa indikatori

Header Laravel Reverb bilan WebSocket ulanishini kuzatadi. Wi-Fi belgisi holatni qisqa yozuv bilan ko‘rsatadi. Belgi ustiga kursor olib borilsa yoki klaviatura orqali fokus berilsa, izoh ochiladi. Laravel Echo va Pusher yordamida faol oynada har 5 soniyada kichik protokol ping yuboriladi. Pong qaytganda servergacha borib-kelish vaqti (RTT) o‘lchanadi. Brauzer qo‘llasa, `navigator.connection.downlink` taxminiy Mbps qiymatini beradi.

Brauzer `offline` hodisasi yoki WebSocket uzilishi haqida xabar berganda qizil holat chiqadi. Uzilish hodisasi kelmasa, navbatdagi ping 2,5 soniya ichida javob kutadi. 600 ms dan yuqori RTT yoki 0,5 Mbps dan past taxminiy tezlik sariq indikatorni yoqadi. Aloqa barqarorlashsa, **Aloqa tiklandi** yozuvi 3,5 soniya ko‘rinadi. Qizil holatda CRM saqlash tugmalari bloklanadi, formadagi qiymatlar turadi. Avval yuborilgan o‘zgarishlar avtomatik takrorlanmaydi.

Next.js dagi `GET /api/connection` Laravel’ning `GET /api/v1/health` manziliga murojaat qiladi. Laravel javobi 204, tanasiz va keshga yozilmaydi. Sog‘lom holatda API tekshiruvi 15 soniyada bir marta yuguradi. WebSocket sozlanmagan muhitda shu so‘rov RTT o‘lchovi uchun ham ishlatiladi.

## Mahalliy ishga tushirish

Backend `.env` faylida `.env.example` dagi Reverb parametrlarini sozlang. `REVERB_APP_SECRET` uchun tasodifiy maxfiy qiymat yarating va uni backend muhitida saqlang. So‘ng `php artisan reverb:start` ni backend API bilan birga ishga tushiring. Frontend `.env.local` fayliga frontend namunasidagi `NEXT_PUBLIC_REVERB_*` qiymatlarini joylang va Next.js’ni qayta ishga tushiring. Ikkala tomondagi ochiq `APP_KEY` qiymati mos bo‘lishi kerak.

HTTPS muhitida frontendni `wss` ishlaydigan Reverb hostiga ulang. `REVERB_ALLOWED_ORIGINS` ga frontend domenlarini (host, sxema yoki portsiz) vergul bilan ajratib kiriting. Reverse proxy Reverb’ga WebSocket Upgrade so‘rovini uzatishi kerak. `NEXT_PUBLIC_*` qiymatlari Next.js build vaqtida o‘qiladi. [Laravel Reverb](https://laravel.com/php/docs/13.x/reverb)
