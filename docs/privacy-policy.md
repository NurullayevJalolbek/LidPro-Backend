# LidPro maxfiylik sahifalari

Umumiy sahifalar [Maxfiylik siyosati](https://lidpro-crm.duckdns.org/privacy-policy) va [Ma’lumotlarni o‘chirish](https://lidpro-crm.duckdns.org/data-deletion) manzillarida ochiladi. Til parametri `?lang=uz`, `?lang=ru` yoki `?lang=en`. Standart til o‘zbekcha.

## E’lon qilish

- Super-admin umumiy matnlarni `/settings/privacy-policy?center=global` orqali boshqaradi. Birinchi saqlashgacha resurslardagi umumiy matnlar ko‘rsatiladi.
- Markaz egasi **Sozlamalar → Maxfiylik siyosati** bo‘limida markazni tanlaydi. Tashkilot va kamida bitta ommaviy aloqa kanalini kiriting. Tasdiqlangan saqlash muddatini uch tilda yozing. Matnda yangi bo‘lim sarlavhasi uchun satrni `## ` bilan boshlang.
- Oldindan ko‘rish bazaga yozmaydi. Saqlash uch tilni birgalikda e’lon qiladi. Birinchi saqlashdan so‘ng URL nomi o‘zgarmaydi. Masalan, faol markaz uchun `devora-academy` tanlansa, ikkala manzilga ham `/devora-academy` qo‘shiladi. Faol bo‘lmagan yoki siyosati saqlanmagan markaz 404 qaytaradi.
- O‘chirish sahifasi murojaat qilish tartibini tushuntiradi. So‘rovni markaz qabul qiladi. Sahifa ma’lumot o‘chirmaydi va Meta ulanishini yaratmaydi.

## API

Public HTML so‘rovi `GET /api/v1/public/{document}/{slug?}`. Next.js ushbu HTML javobini autentifikatsiyasiz uzatadi. Laravel web route ham bevosita `/{document}/{slug?}` yo‘lida ishlaydi. `document` qiymatlari `privacy-policy` yoki `data-deletion`.

Admin uchun Sanctum token kerak. Umumiy yo‘l `/api/v1/privacy-policy`, markazniki `/api/v1/centers/{center}/privacy-policy`.

- `GET` joriy matnlarni qaytaradi.
- `PUT` birinchi saqlashda 201, tahrirda 200 qaytaradi. Ikkala metod ham `data` ichida `organization`, `email`, `phone`, `slug` va `texts` qaytaradi. PUT tanasi shu obyektni bevosita qabul qiladi. `texts` ichida har bir til uchun `policy`, `deletion` va `retention` majburiy. Umumiy sahifa uchun `slug` null.
- `POST .../preview/{document}?lang=uz` xuddi shu tanani qabul qiladi va `data` ichida HTML matn qaytaradi.

## Deploy

Yangi versiyalarni serverga joylagach, backend katalogida quyidagilarni bajaring.

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force --path=database/migrations/2026_12_16_000000_create_privacy_policies.php
php artisan optimize
```

Frontend katalogida `LIDPRO_API_URL` Laravel serverining `/api/v1` manziliga mos bo‘lsin.

```sh
npm ci
npm run build
npm run start
```

Jarayon menejeri ishlatilsa, start o‘rniga mavjud Next.js xizmatini qayta ishga tushiring. HTTPS proksi ikkala public yo‘lni va markaz qo‘shimchasini login tekshiruvisiz Next.js yoki Laravelga uzatsin.

```sh
for page in privacy-policy data-deletion; do
  curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' "https://lidpro-crm.duckdns.org/$page"
done
```

Ikkala javob ham 200 bo‘lishi va redirect bo‘sh qolishi kerak.

## O‘zgargan fayllar

### lidpro-backend
- `app/Enums/PrivacyLanguage.php`
- `app/Http/Controllers/PrivacyController.php`
- `app/Http/Requests/PrivacyRequest.php`
- `app/Http/Resources/PrivacyResource.php`
- `app/Models/PrivacyPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/Privacy/PrivacyContract.php`
- `app/Services/Privacy/PrivacyService.php`
- `database/migrations/2026_12_16_000000_create_privacy_policies.php`
- `docs/privacy-policy.md`
- `resources/privacy/en.php`
- `resources/privacy/ru.php`
- `resources/privacy/uz.php`
- `resources/views/privacy.blade.php`
- `routes/api.php`
- `routes/web.php`
- `tests/Feature/Crm/PrivacyTest.php`

### lidpro-front
- `src/app/(dashboard)/settings/privacy-policy/page.tsx`
- `src/app/data-deletion/[[...slug]]/route.ts`
- `src/app/privacy-policy/[[...slug]]/route.ts`
- `src/components/layouts/crm-shell.tsx`
- `src/constants/enums.ts`
- `src/constants/routes.ts`
- `src/features/management/components/management-page.tsx`
- `src/features/privacy/api/actions.ts`
- `src/features/privacy/api/client.ts`
- `src/features/privacy/api/public.ts`
- `src/features/privacy/components/privacy-editor.tsx`
- `src/features/privacy/components/privacy-settings.tsx`
- `src/features/privacy/hooks/use-privacy.ts`
- `src/features/privacy/schemas/privacy.ts`
- `src/features/privacy/types/index.ts`
