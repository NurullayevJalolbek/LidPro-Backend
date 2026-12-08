# Kompaniyalar va filiallar

LidPro ish maydoni — bitta mijoz uchun ruxsatlar va ma’lumotlarni ajratadigan kontekst. Bir egada bir nechta mustaqil ish maydoni bo‘lishi mumkin. Har bir ish maydonidagi kompaniya yuridik ma’lumotlari, bank rekvizitlari, direktor ma’lumotlari va asosiy ofis manzilini saqlaydi. Filial o‘sha ish maydonidagi kompaniyaga biriktiriladi va o‘z manzili, telefoni hamda koordinatalariga ega.

**Sozlamalar → Kompaniyalar** ichidagi ikkita tab kompaniya va filial ma’lumotlarini boshqaradi. Eski markaz sozlamalari URL manzillari tegishli ish maydonini saqlagan holda Sozlamalarga yo‘naltiradi.

## API va bazadagi bog‘lanish

- Kompaniyalar va filiallarni saqlash so‘rovlarida ixtiyoriy `latitude` va `longitude` juftligi qabul qilinadi. Juftlikni tozalash uchun ikkalasi ham `null` yuboriladi. Koordinatalar API javobida son sifatida qaytadi.
- `GET /api/v1/centers/{center}/branches/company-options` filialni boshqarishga ruxsati bor foydalanuvchiga tanlangan markazdagi kompaniya ID, nomi va faolligini qaytaradi.
- Yangi filial uchun `company_id` majburiy. Filialning `center_id, company_id` juftligi bazada ham tekshiriladi. Avvalgi filiallar saqlanadi, ularga kompaniyani tahrirlash orqali biriktirish mumkin.
- Filial yozuvlariga ko‘rish va tahrirlash ruxsati markaz a’zoligi va filial biriktirishlari asosida tekshiriladi.

## Yandex xaritasi

Yandex Maps vidjeti kompaniya va filial formasining ichida ochiladi. Xarita ikkala koordinata to‘g‘ri bo‘lganda, qiymat o‘zgarishi to‘xtaganidan keyin yangilanadi.

Kompaniya logosi PNG, JPEG yoki WebP sifatida yuklanadi. API logoni `logo` maydonida qaytaradi. Tahrirlashda shu maydonga `null` yuborish logoni olib tashlaydi.
