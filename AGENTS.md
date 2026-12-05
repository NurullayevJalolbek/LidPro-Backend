# PHP Backend — Agent Qoidalari

Ushbu qoidalar faqat PHP / Laravel backend qismiga taalluqli. Kod yozish yoki o‘zgartirishdan oldin `docs/architecture.md` dagi papka va arxitektura tuzilmasiga amal qil.

## 1. Arxitektura va joylashuv
- Controllerlarni semirtirma: biznes logikani `app/Services/...` ichidagi Service va Contract klasslarga yoz.
- Kiruvchi ma’lumotlarni tekshirishni `app/Http/Requests/...` (FormRequest / Rules) orqali bajar.
- API javoblarini `app/Http/Resources/...` (yoki loyihadagi mavjud response helper/format) orqali bir xil strukturada qaytar.
- Status, tur, rol va boshqa o‘zgarmas qiymatlar uchun `app/Enums/...` enumlarini ishlat; kod ichida hardcode string/magic number qoldirma.
- Mavjud `app/Traits/...`, `app/Helpers/...`, query scope’lar va middleware’larni qayta ishlat — bir xil logikani takrorlama.

## 2. API chiqarish va majburiy test yozish
- Har qanday yangi API endpoint, service metodi yoki biznes o‘zgarish qo‘shilganda **albatta avtomatlashtirilgan test yoz** (`tests/Feature/...` da API endpoint/oqim testlari, `tests/Unit/...` da alohida mantiq/service testlari).
- Mavjud funksionallik o‘zgartirilsa, unga mos testlarni ham yangila yoki qo‘sh.
- Testlarda kamida quyidagi holatlarni qamrab ol:
  - Muvaffaqiyatli ssenariy (to‘g‘ri status kod va kutilgan JSON struktura).
  - Validatsiya xatosi (noto‘g‘ri yoki bo‘sh maydonlar — `422` va xato xabarlari).
  - Ruxsat/autentifikatsiya holatlari (`401` / `403`, agar endpoint himoyalangan bo‘lsa).
  - Topilmagan yoki noto‘g‘ri ID/holat (`404` yoki mos biznes xato).

## 3. Tekshiruv, konfliktlar va xatoliksiz yakunlash
- Kod yozib bo‘lgach, o‘zing testlarni va tekshiruvlarni ishga tushir (masalan, `php artisan test` yoki tegishli test fayli).
- Agar test yiqilsa yoki xato chiqsa, sababini topib tuzat va testlarni qaytadan yurgiz — **barcha testlar yashil (pass) bo‘lmaguncha** vazifani tugallangan deb hisoblama.
- Konfliktlar va mos kelmasliklarni tekshir:
  - Route nomlari, HTTP metodlari, controller/service/request/resource importlari va namespace’larda xato yoki konflikt yo‘qligini tekshir.
  - Database migratsiyalari, model bog‘lanishlari (`relations`), fillable/casts va enum qiymatlari bir-biriga zid emasligiga ishonch hosil qil.
  - Git / fayl o‘zgarishlarida merge konflikt belgilari (`<<<<<<<`, `=======`, `>>>>>>>`) yoki chala qolgan kod qolmasin.
- Faqat barcha testlar o‘tgan, xatolar bartaraf etilgan va konfliktlar yo‘qligi tasdiqlangandan keyingina o‘zgarishni **"frontga ulashga tayyor"** deb belgilab, qisqa hisobot ber (qaysi endpointlar qo‘shildi, qaysi testlar yozildi va o‘tdi).


## Loyiha qoidalari va Full-Stack sinxronizatsiya
- Loyiha arxitekturasi: `/Users/jalolbeknurullayev/lidpro-backend/docs/architecture.md`
- Backend qoidalari: `/Users/jalolbeknurullayev/lidpro-backend/docs/backend-rules.md`
- Full-Stack sinxronizatsiya (Backend + Frontend): `/Users/jalolbeknurullayev/lidpro-backend/docs/fullstack-sync.md`
- Foydalanuvchi yangi sahifa yoki funksiya so‘rasa, `docs/fullstack-sync.md` dagi 3 bosqichni (Backend API -> Test -> `/Users/jalolbeknurullayev/lidpro-front` ga ulash) alohida buyruq kutmasdan to‘liq bajar.


- Admin panel (Laravel Blade) qoidalari: `/Users/jalolbeknurullayev/lidpro-backend/docs/admin-panel-rules.md`
