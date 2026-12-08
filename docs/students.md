# O‘quvchilar moduli

Ixcham sidebar’dagi uchinchi tugma uchta sahifani ochadi.

| Sahifa | Manzil | Vazifasi |
| --- | --- | --- |
| O‘quvchilar bazasi | `/students` | O‘quvchi qo‘shish, ko‘rish, tahrirlash, filtrlash va Excel amallari |
| O‘quvchilarni biriktirish | `/students/assignment` | Filialda guruh yaratish, o‘quvchini guruhga biriktirish yoki guruhdan chiqarish |
| O‘quvchilar statistikasi | `/students/statistics` | Holatlar, arxiv va guruhsiz o‘quvchilar soni hamda filiallar kesimi |

Arxiv o‘quvchilar bazasidagi **Arxiv** tugmasi orqali ochiladi. Arxivdan qaytarilganda avvalgi holat saqlanadi. Faol, vaqtincha to‘xtatilgan va tugatgan holatlari mavjud. Ro‘yxat serverda sahifalanadi. Har sahifadagi yozuvlar soni 1–100 oralig‘ida tanlanadi.

## Ma’lumotlar va ruxsatlar

Ism, familiya va filial majburiy. Tug‘ilgan sana, kursni boshlagan sana, otasining ismi, aloqa, yashash manzili, vasiy va hujjat ma’lumotlari ixtiyoriy. Kursni boshlagan sana API’da `course_started_on` (`YYYY-MM-DD`) sifatida uzatiladi. Pasport, guvohnoma va JSHSHIR bazada shifrlanadi. Ular ro‘yxat javobida berilmaydi, tafsilot sahifasida markaz egasiga ko‘rinadi. Excel funksiyalari ham markaz egasiga tegishli.

Tizim barcha o‘quvchi amallarida ish maydoni va filialga kirishni tekshiradi. O‘quvchida joriy bitta guruh bo‘lishi mumkin. Guruh shu o‘quvchining filialida bo‘lishi shart. Guruh biriktirilgan bo‘lsa, filialni almashtirishdan oldin guruhdan chiqaring. Keyingi kurs va guruh jadvallari uchun ushbu modul minimal filial guruhini boshqaradi.

## API

API manzillari `/api/v1/centers/{center}/students` ostida joylashadi.

- `GET /`, `POST /`, `GET /{student}`, `PUT /{student}` ro‘yxat, yaratish, profil va tahrir uchun.
- `GET /options`, `GET /statistics` ma’lumotnomalar va statistikani qaytaradi.
- `POST /groups`, `PUT /{student}/assignment` guruh yaratadi va biriktirishni o‘zgartiradi.
- `POST /{student}/archive`, `POST /{student}/restore` arxiv va qaytarish uchun.
- `GET /template`, `GET /export`, `POST /import` Excel amallari uchun.

Excel shablonida filial, ism va familiya majburiy. Viloyat ixtiyoriy, shahar yoki tuman ro‘yxati tanlangan viloyatga bog‘liq. Viloyatni almashtirganda shahar yoki tumanni qayta tanlang. Bitta misol «Namuna» varag‘ida beriladi. Import faqat birinchi varaqdagi yozuvlarni oladi. Oldingi to‘liq shablonlar ham qabul qilinadi. Import fayli maksimal 5 MB va 500 o‘quvchi. Fayl ichidagi istalgan xato importni to‘liq bekor qiladi hamda xatoli qatorni ko‘rsatadi. Eksport joriy filtrga mos yozuvlarni barcha sahifalardan yig‘adi.

Migratsiyadan so‘ng ruxsat keshini `php artisan permission:cache-reset` orqali yangilang.
