# Admin Panel (Laravel Blade) — Agent Qoidalari

Ushbu qoidalar loyihaning **Admin Panel** qismi to‘liq **Laravel Blade** orqali qurilganda qo‘llaniladi. Kod yozish yoki o‘zgartirishdan oldin quyidagi hujjatlarga amal qil:
- Arxitektura: `/Users/jalolbeknurullayev/lidpro-backend/docs/architecture.md`
- Umumiy backend va test qoidalari: `/Users/jalolbeknurullayev/lidpro-backend/docs/backend-rules.md`

## 1. Qatlamlar va joylashuv (Blade Admin)
- **Route’lar:** Admin sahifalari va amallarini `routes/admin.php` ichiga joylashtir (va mos middleware/prefix/name konvensiyalariga amal qil).
- **Controller:** `app/Http/Controllers/...` ichida faqat HTTP so‘rovni qabul qilish, `FormRequest` / `Service` chaqirish va Blade view qaytarish yoki redirect qilish bo‘lsin. Biznes logikani controller ichiga yozma.
- **Validatsiya:** Yaratish, tahrirlash va filtrlash/amal so‘rovlarini `app/Http/Requests/...` orqali tekshir; Blade formalarda `$errors` va `old()` orqali xato va kiritilgan qiymatlarni ko‘rsat.
- **Biznes logika:** Asosiy amallarni `app/Services/...` ichidagi `Service` + `Contract` va `app/Traits/...` (`Crud`, `EnumHelper` va hokazo) orqali bajar.
- **Enum va Scope:** Status, rol, tur kabi qiymatlarda `app/Enums/...` enumlarini ishlat; ko‘p ijarachili / client cheklovlarida `ClientScope` va mavjud scope’larni hisobga ol.

## 2. Blade shablonlar strukturasi (`resources/views/admin/`)
Yangi admin modul (masalan, `users`, `teachers`, `contracts` va hokazo) qo‘shilganda `resources/views/admin/<modul>/` ichida mavjud tuzilmaga mos qismlarga ajratib yoz:
- `index.blade.php` — Ro‘yxat sahifasi (filtr/qidiruv, jadval, pagination va asosiy amallar).
- `create.blade.php` — Yangi yozuv yaratish sahifasi.
- `edit.blade.php` — Mavjud yozuvni tahrirlash sahifasi.
- `_form.blade.php` — `create` va `edit` uchun qayta ishlatiladigan umumiy forma.
- `_search.blade.php` — Qidiruv va filtr maydonlari.
- `_columns.blade.php` — Jadval ustunlari va qator amallari (zaruratga qarab).
- Umumiy layout uchun `resources/views/admin/layouts/`, qayta ishlatiladigan qismlar uchun `resources/views/components/` yoki `resources/views/print/` dan foydalan.

## 3. Xavfsizlik, UX va konflikt tekshiruvi
- Har bir `POST`, `PUT`, `PATCH`, `DELETE` formaga `@csrf` qo‘sh; ruxsat tekshiruvlari (`CheckPermissionMiddleware`, policy/gate) va route nomlarida ziddiyat bo‘lmasin.
- Flash xabarlar (`success`, `error`, `warning`) va bo‘sh ro‘yxat (`empty state`) holatlarini Blade’da ko‘zda tut.
- Loyihadagi mavjud UI/CSS/JS yondashuvini buzma; ortiqcha yoki ishlatilmaydigan fayl/kod qoldirma.

## 4. Majburiy test va yakunlash
- `/Users/jalolbeknurullayev/lidpro-backend/docs/backend-rules.md` ga muvofiq `tests/Feature/...` da admin sahifalar va amallar uchun test yoz (sahifa ochilishi `200`, yaratish/tahrirlash/o‘chirish, validatsiya xatolari, ruxsatsiz kirish `401/403`).
- `php artisan test` (yoki tegishli test guruhi) ni ishga tushir; barcha testlar o‘tgach va konfliktlar yo‘qligi tasdiqlangach, qisqa hisobot ber.