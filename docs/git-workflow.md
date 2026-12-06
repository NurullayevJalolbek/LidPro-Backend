# Git va GitHub Ishlash Qoidasi

Ushbu qoidalar `/Users/jalolbeknurullayev/lidpro-backend` va `/Users/jalolbeknurullayev/lidpro-front` repozitoriyalarida kod yozishda majburiy bajariladi.

## 1. Branch tuzilmasi
- **`main`** — asosiy (production/barqaror) branch. Agent **`main` branchga to‘g‘ridan-to‘g‘ri o‘zgartirish kiritmasligi** va push qilmasligi shart.
- **`developer`** — asosiy ishchi (development) branch. Yangi vazifalar shu branchda yoki undan olingan `feature/<modul-nomi>` branchda bajariladi.

## 2. Har bir yangi chat / vazifa boshlanishida majburiy qadamlar
Foydalanuvchi yangi vazifa berganda (masalan, *"developer branch yaratib shunda ishlaymiz"* yoki yangi modul yaratishni so‘raganda) ikkala loyihada ham quyidagilarni bajar:
1. Hozirgi branch va holatni tekshir (`git status`, `git branch -a`).
2. Agar `developer` branch mavjud bo‘lmasa, `main` dan yangi `developer` branch yarat (`git checkout -b developer` va `git push -u origin developer`).
3. Agar `developer` branch mavjud bo‘lsa, unga o‘t (`git checkout developer` va kerak bo‘lsa `git pull origin developer`).
4. Zarurat bo‘lsa `developer` dan alohida vazifa branchi och (masalan: `feature/auth-login`, `feature/teachers-crud`).

## 3. Ish yakunidagi Git qoidalari
- Barcha backend testlar (`php artisan test`) va frontend tekshiruvlari (`npm run build` / `tsc --noEmit`) o‘tgach:
  - O‘zgarishlarni tekshir (`git status`, `git diff`).
  - `.env` yoki maxfiy kalitlar commit bo‘lib ketmasligiga ishonch hosil qil.
  - Tushunarli commit xabari bilan saqla (masalan: `feat(auth): add CRM login API and Next.js login page`).
  - Foydalanuvchi so‘rasa yoki vazifa yakunida `origin developer` (yoki joriy feature branch) ga push qil (`git push -u origin developer`).