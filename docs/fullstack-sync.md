# LidPro — Full-Stack (Backend + Frontend) Avtomatik Ishlash Qoidasi

`LidPro-Backend` va `LidPro-Front` — bitta tizimning ikki qismi. Foydalanuvchi biror sahifa yoki funksiya yaratishni so‘rasa, agent **alohida ko‘rsatma kutmasdan** jarayonni boshidan oxirigacha (Backend API -> Test -> Frontend UI ulash) o‘zi bajarishi shart.

## 1. Loyihalar manzili
- **Backend (Laravel):** `/Users/jalolbeknurullayev/lidpro-backend`
  - Arxitektura: `/Users/jalolbeknurullayev/lidpro-backend/docs/architecture.md`
  - Backend qoidalari: `/Users/jalolbeknurullayev/lidpro-backend/docs/backend-rules.md`
- **Frontend (Next.js):** `/Users/jalolbeknurullayev/lidpro-front`
  - Arxitektura: `/Users/jalolbeknurullayev/lidpro-front/docs/architecture.md`

## 2. Majburiy bajarish zanjiri (Bitta buyruq — to‘liq natija)

Foydalanuvchi yangi sahifa yoki modul so‘raganda quyidagi 3 bosqich ketma-ket va uzluksiz bajariladi:

### 1-bosqich: Backend (`/Users/jalolbeknurullayev/lidpro-backend`)
- `docs/architecture.md` va `docs/backend-rules.md` qoidalari asosida kerakli migratsiya, model, enum, `FormRequest`, `Service` + `Contract`, `Resource`, `Controller` va `routes/api.php` endpointlarini yoz.
- Barcha endpointlar uchun `tests/Feature/...` da test yoz va `php artisan test` ni ishga tushir.
- **Qoida:** Barcha testlar yashil (`PASS`) bo‘lmaguncha va xato/konfliktlar bartaraf etilmaguncha 2-bosqichga o‘tma.

### 2-bosqich: API Kontraktni uzatish
- Backend tayyor bo‘lgach, quyidagilarni aniq qayd et va frontendga to‘g‘ridan-to‘g‘ri qo‘lla:
  - Endpoint URL manzillari va HTTP metodlari (`GET`, `POST`, `PUT/PATCH`, `DELETE`).
  - Query parametrlar (filtr, qidiruv, pagination) va Request body maydonlari.
  - `Resource` qaytaradigan aniq JSON strukturasi va `Enum` qiymatlari.

### 3-bosqich: Frontend (`/Users/jalolbeknurullayev/lidpro-front`) — avtomatik ulash
- Foydalanuvchidan *"endi frontga ula"* deb alohida buyruq kutma — backend testlari o‘tishi bilan darhol `/Users/jalolbeknurullayev/lidpro-front` ichida `docs/architecture.md` asosida quyidagilarni yarat:
  1. `src/features/<modul>/types/` — Backend `Resource` JSON formatiga 100% mos TypeScript interfeyslar.
  2. `src/constants/enums.ts` — Backend `app/Enums/` bilan bir xil enum qiymatlari.
  3. `src/features/<modul>/schemas/` — Backend `FormRequest` qoidalariga mos validatsiya sxemalari.
  4. `src/features/<modul>/api/` va `hooks/` — Backend endpointlarga bog‘langan API funksiyalar va hooklar.
  5. `src/features/<modul>/components/` va `src/app/...` — Foydalanuvchi so‘ragan sahifalar (ro‘yxat, qidiruv/filtr, yaratish, tahrirlash, o‘chirish) va `422` validatsiya xatolarini ko‘rsatish.
- Frontendda build yoki TypeScript xatosi yo‘qligini tekshir (`npm run build` yoki `npx tsc --noEmit`).

## 3. Yakuniy hisobot
Har ikkala loyihada ish tugagach, foydalanuvchiga qisqa hisobot ber:
- Backendda yaratilgan endpointlar va o‘tgan testlar;
- Frontendda yaratilgan sahifalar/komponentlar va ulangan API’lar.