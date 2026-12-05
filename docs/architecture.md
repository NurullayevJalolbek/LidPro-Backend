## Loyiha maqsadi
**LidPro CRM** — o‘quv markazlari faoliyatini kompleks avtomatlashtirish uchun mo‘ljallangan backend tizimi.
Asosiy vazifasi: o‘quv markazlari, filiallar, foydalanuvchilar, rollar va ruxsatlar, o‘qituvchilar, guruhlar/kurslar, o‘quvchilar/lidlar, davomat, to‘lovlar va hisobotlar bilan ishlash uchun ishonchli, xavfsiz va kengaytiriladigan REST API hamda boshqaruv/admin logikasini taqdim etish.
Ma’lumotlar yaxlitligi, ruxsatlar nazorati (`roles` / `permissions` / `ClientScope`), xatolarni to‘g‘ri qaytarish va testlar orqali barqaror ishlash ustuvor hisoblanadi.



# lidpro-backend — Loyiha arxitekturasi va papkalar strukturasi

## 1. Asosiy arxitektura tamoyillari (OOP va SOLID)

Kod yozish va strukturalashda **OOP** va **SOLID** tamoyillariga qat’iy amal qil — ushbu papka strukturasi aynan shu prinsiplar asosida tuzilgan:

- **OOP (Ob’ektga yo‘naltirilgan dasturlash):** Inkapsulyatsiya (ichki mantiqni yashirib, faqat zarur metodlarni ochiq tutish), meros olish / `Traits` orqali umumiy xatti-harakatni ulashish, polimorfizm (bitta `Contract`/interfeys orqali turlicha implementatsiya ishlatish) va abstraksiya.
- **S — Single Responsibility (Yagona mas’uliyat):** Har bir klass faqat bitta aniq vazifaga javob bersin. `Controller` faqat HTTP so‘rov/javob bilan ishlaydi, `Service` biznes logikani bajaradi, `FormRequest` validatsiya qiladi, `Resource` javobni formatlaydi.
- **O — Open/Closed (Ochiq — kengaytirishga, yopiq — o‘zgartirishga):** Yangi tur, status yoki biznes qoida qo‘shilganda mavjud ishlayotgan kodni buzmasdan, `Enums`, `Contract`/Interface yoki yangi klass orqali kengaytir.
- **L — Liskov Substitution (O‘rin bosish qoidasi):** `Contract` / Interface implementatsiya qiluvchi yoki bazaviy klassdan meros oluvchi har qanday klass o‘rniga qo‘llanganda kutilgan kontrakt, tip va xatti-harakatni buzmasin.
- **I — Interface Segregation (Interfeyslarni bo‘lish):** Katta, hamma narsa tiqilgan `Contract` yaratma; har bir modulga mos, ixcham va aniq metodli `Contract` tuz.
- **D — Dependency Inversion (Bog‘liqliklarni inversiya qilish):** Yuqori darajadagi klasslar (masalan, Controllerlar) konkret `Service` klassga emas, abstraksiya (`Contract` / Interface) ga bog‘lansin (`AppServiceProvider` yoki `BindServiceProvider` orqali bog‘lanadi).

---

## 2. Papkalar strukturasi

```text
lidpro-backend/
├── app/                                           # PHP ilova kodi
│   ├── Enums/                                     # Status, tur va kod enumlari
│   ├── Helpers/                                   # Qayta ishlatiladigan yordamchi funksiyalar/klasslar
│   ├── Http/
│   │   ├── Controllers/                           # Web va API controllerlar (faqat HTTP oqimi)
│   │   ├── Requests/                              # Form Request validatsiya klasslari
│   │   ├── Resources/                             # API javoblarini formatlovchi Resource klasslar
│   │   └── Middleware/                            # HTTP middleware’lar
│   ├── Services/                                  # Biznes logika va service qatlami (Service + Contract)
│   ├── Providers/
│   │   └── AppServiceProvider.php                 # Ilova sozlamalari va Contract -> Service binding’lar
│   ├── Models/                                    # Eloquent modellar va query scope’lar
│   ├── Traits/                                    # Qayta ishlatiladigan trait’lar
│   ├── Rules/                                     # Maxsus validatsiya qoidalari
│   ├── Observers/                                 # Model observer’lari
│   ├── Events/                                    # Ilova hodisalari
│   ├── Listeners/                                 # Hodisalarga javob beruvchi listener’lar
│   ├── Jobs/                                      # Queue job’lar
│   ├── Notifications/                             # Bildirishnomalar
│   ├── Mail/                                      # Email shablon/klasslar
│   ├── Console/Commands/                          # Artisan buyruqlari
│   ├── Imports/                                   # Import klasslari
│   └── Exports/                                   # Export klasslari
│
├── bootstrap/
│   ├── app.php                                    # Laravel bootstrap, route va middleware sozlamalari
│   └── providers.php                              # Service provider’lar ro‘yxati
│
├── config/                                        # Konfiguratsiya fayllari
├── database/
│   ├── migrations/                                # Migratsiyalar
│   ├── seeders/                                   # Seeder’lar
│   └── factories/                                 # Factory’lar
│
├── docs/
│   ├── architecture.md                            # Loyiha arxitekturasi, strukturasi va OOP/SOLID qoidalari
│   ├── backend-rules.md                           # Backend kod sifati (Middle+) va majburiy test qoidalari
│   ├── admin-panel-rules.md                       # Admin panel (Laravel Blade) qoidalari
│   └── fullstack-sync.md                          # Backend va Frontend avtomatik sinxronizatsiya qoidasi
│
├── lang/                                          # Tarjima fayllari
├── public/                                        # Ommaviy fayllar (index.php, asset’lar)
├── resources/
│   ├── views/                                     # Blade shablonlari
│   ├── css/                                       # CSS fayllar
│   └── js/                                        # JS fayllar
│
├── routes/
│   ├── web.php                                    # Veb route’lar
│   ├── api.php                                    # API route’lar
│   └── console.php                                # Konsol buyruqlari/route’lari
│
├── storage/                                       # Log, cache, session va yuklangan fayllar
├── tests/
│   ├── Feature/                                   # Feature testlar
│   └── Unit/                                      # Unit testlar
│
├── vendor/                                        # Composer paketlari
├── AGENTS.md                                      # Agentlar uchun umumiy loyiha yo‘riqnomasi
├── CLAUDE.md                                      # Claude uchun loyiha ko‘rsatmalari
├── artisan                                        # Laravel CLI
├── composer.json                                  # PHP bog‘liqliklari
├── package.json                                   # Node/frontend bog‘liqliklari
└── vite.config.js                                 # Vite build sozlamalari