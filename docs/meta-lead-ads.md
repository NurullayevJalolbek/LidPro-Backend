# Facebook va Instagram Instant Form lidlari

LidPro’da **Sozlamalar → Lidlar va integratsiyalar** bo‘limini markaz egasi boshqaradi. Savdo doskalarini yaratish va bosqich nomlarini tahrirlash ham shu bo‘limda. Har bir Facebook Page bitta ish maydoniga bog‘lanadi. Ulanishda lidlar tushadigan filial va savdo doskasi tanlanadi. Shu Page orqali Facebook va Instagram Instant Form topshiriqlari keladi. Agar Meta platformani ko‘rsatgan bo‘lsa, lidda Facebook yoki Instagram belgisi chiqadi. Qolganlari Meta Lead Ads manbasi bilan ko‘rinadi.

Bu oqim Meta reklamasining Instant Form topshiriqlarini qabul qiladi. Instagram Direct, izohlar va tashqi veb-formalar o‘z integratsiya yo‘liga ega.

## Birinchi ulanish

1. Meta Business Portfolio’da Facebook Page va reklamalar hisobiga kirishingizni tekshiring. Instagram joylashuvi bilan test qilish uchun professional Instagram akkauntini tegishli Facebook Page bilan bog‘lang. Meta Ads Manager’da shu Page uchun Instant Form yarating va Page ID’ni hamda forma ID’sini yozib oling.
2. [Meta for Developers](https://developers.facebook.com/apps/) orqali Lead Ads va Page webhooks’ni qo‘llaydigan ilovani sozlang. Backend serverida `META_LEADS_APP_ID`, `META_LEADS_APP_SECRET`, `META_LEADS_VERIFY_TOKEN` va, zarur bo‘lsa, `META_LEADS_GRAPH_VERSION` muhit o‘zgaruvchilarini kiriting. Verify Token — server operatori tanlaydigan tasodifiy maxfiy qiymat. Masalan, `openssl rand -hex 32` yangi qiymat yaratadi.
3. Laravel uchun tashqaridan ochiladigan **HTTPS** manzil bo‘lishi kerak. Sozlamalar ekranida ko‘rsatilgan callback URL’ni Meta’ga kiriting. Agar `APP_URL` mahalliy manzil bo‘lsa, `META_LEADS_CALLBACK_URL` orqali tashqi HTTPS callback’ni to‘liq belgilang. Yo‘li **/api/v1/webhooks/meta/leads**. Meta Webhooks’da **Page** obyektini tanlang va **leadgen** maydoniga obuna bo‘ling. Tekshiruv so‘rovida Meta’ga aynan 2-bosqichdagi Verify Token’ni bering. Mahalliy test uchun tashqi HTTPS manzilni faqat shu API’ga yo‘naltiring va xavfsiz server konfiguratsiyasidan foydalaning. [Meta Page leadgen sozlamalari](https://developers.facebook.com/docs/graph-api/webhooks/getting-started/webhooks-for-leadgen/)
4. [Graph API Explorer](https://developers.facebook.com/tools/explorer/) yoki Meta token oqimi orqali aynan shu ilovaga tegishli **Page access token** oling. Sahifada reklama yuritish va liddan foydalanish huquqi kerak. Meta hujjatlarida `leads_retrieval`, `pages_manage_metadata`, `pages_show_list`, `pages_read_engagement` va konfiguratsiyaga qarab reklama ruxsatlari ko‘rsatilgan. Business Settings’da Leads Access mos Page va CRM ilovasiga berilganini tekshiring. Jonli mijozlar uchun Meta talab qilgan App Review va Advanced Access jarayonlaridan o‘ting. [Lidlarni olish bo‘yicha Meta yo‘riqnomasi](https://developers.facebook.com/documentation/ads-commerce/marketing-api/guides/lead-ads/retrieving)
5. LidPro’da **Sahifa ulash** tugmasini bosing. Page ID, Page access token, doska hamda filialni kiriting. Faqat bitta Instant Form bilan ishlash uchun uning ID’sini ham kiriting. LidPro token ilovaga va Page’ga tegishli ekanini tekshiradi hamda Page’ga `leadgen` obunasini o‘rnatadi.
6. Laravel scheduler ishga tushganini tekshiring. Mahalliy serverda `php artisan schedule:work` jarayonini ochiq tuting yoki sinov yuborgach `php artisan meta:import-leads` buyrug‘ini ishga tushiring. Serverda scheduler’ni har daqiqa `php artisan schedule:run` orqali chaqiring. Webhook signalni navbatga yozadi, scheduler Meta’dan forma javoblarini oladi.

Meta App Secret, Verify Token va Page access token maxfiy bo‘lib qoladi. Dastlabki ikkitasi backend muhitida turadi, Page token esa LidPro bazasida shifrlanadi va API javobida qaytarilmaydi.

## Sinov tartibi

1. [Lead Ads Testing Tool](https://developers.facebook.com/tools/lead-ads-testing/) sahifasida Page va Instant Form’ni tanlang. Meta test vositasi uchun joriy app rejimi hamda sahifa huquqlari talablarini tekshiring. [Meta sinov va diagnostika yo‘riqnomasi](https://developers.facebook.com/docs/marketing-api/guides/lead-ads/testing-troubleshooting/)
2. Sinov lidini yuboring. **Sozlamalar → Lidlar va integratsiyalar** sahifasida **Oxirgi signal** va navbat soni yangilanadi.
3. **Lidlar** bo‘limida ulanishdagi doskani tanlang va **Yangi lidlar** ustunini tekshiring. Kartani ochib forma javoblari hamda platformani ko‘ring. Lead Ads Testing Tool umumiy delivery oqimini sinaydi. Instagram joylashuvini alohida tekshirish uchun Meta Ads Manager’da aynan Instagram joylashuvidagi Instant Form reklamasini sinang.
4. Signal yozilib, lid chiqmasa, **Oxirgi xato**ni tekshiring. Tokenni yangilagach, **Qayta ishlash** tugmasi muvaffaqiyatsiz yozuvlarni navbatga qaytaradi.
5. LidPro’dagi **To‘xtatish** mahalliy qabulni o‘chiradi va saqlangan Page tokenni tozalaydi. Meta tarafidagi Page obunasini Meta sozlamalaridan olib tashlash mumkin.

## API

Boshqaruv API’lari `/api/v1/centers/{center}` ostida ishlaydi.

- `GET /leads/options` — doskalar, bosqichlar, filiallar va mas’ullar.
- `GET /leads` — doska yoki sahifalangan jadval, `pipeline_id` majburiy. Ism, telefon, email va lid ID bo‘yicha qidiruv, manba, filial, mas’ul va bosqich filtrlari mavjud.
- `POST /leads`, `GET /leads/{lead}`, `PUT /leads/{lead}` — lid yaratish, ko‘rish va tahrirlash.
- `PATCH /leads/{lead}/stage`, `POST /leads/{lead}/accept`, `POST /leads/{lead}/archive`, `POST /leads/{lead}/restore` — bosqich va arxiv amallari.
- `POST /leads/pipelines`, `PUT /leads/pipelines/{pipeline}` — doska va bosqich nomlarini boshqarish.
- `GET|POST /lead-integrations/meta`, `DELETE /lead-integrations/meta/{connection}`, `POST /lead-integrations/meta/{connection}/retry` — Meta ulanishi va navbati.

`GET|POST /api/v1/webhooks/meta/leads` Meta challenge va imzolangan bildirishnomalar uchun. Takror yetkazilgan `leadgen_id` bitta yozuvga olib keladi. Liddagi shaxsiy ma’lumotlar filial ruxsati bilan ko‘rinadi.
