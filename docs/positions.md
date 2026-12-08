# Lavozimlar

**Sozlamalar → Lavozimlar** sahifasida markaz egasi lavozimlarni ko‘radi, nomi va turi bo‘yicha filtrlaydi, qo‘shadi, tahrirlaydi va o‘chiradi. Jadvalda biriktirilgan xodimlar soni va lavozim yaratilgan vaqt ko‘rinadi.

| Metod | Manzil |
| --- | --- |
| GET, POST | `/api/v1/centers/{center}/positions` |
| PUT, DELETE | `/api/v1/centers/{center}/positions/{position}` |

Har bir so‘rov markaz konteksti va `ManageAccess` ruxsati orqali tekshiriladi. Laravel’dagi `PositionType` va frontenddagi mos enum turlarni belgilaydi. Takrorlangan nom va xodimga biriktirilgan lavozimni o‘chirish API’dan `422` qaytaradi.

Xodim formasidagi lavozimlar `GET /api/v1/centers/{center}/access` orqali yuklanadi. `staff.position_id` faqat shu markaz lavozimiga bog‘lanadi. Avvalgi matnli lavozimlar saqlanadi va ularni ro‘yxatdagi lavozimga qo‘lda bog‘lash mumkin.

Xodim formasidagi **Ish joyi** bo‘limida kompaniyalar yuridik tashkilotlarga biriktirish uchun, filiallar esa xodimning filial ma’lumotlariga kirish doirasini belgilash uchun ishlatiladi. Xodimlar va lavozimlar o‘chirishni tasdiqlash uchun umumiy `ConfirmDialog` komponentidan foydalanadi.


## Boshlang‘ich lavozimlar va demo ma’lumotlar

`DefaultPosition` enumida odatiy lavozimlar va turlari belgilangan. O‘qituvchi roli rus tili, ingliz tili, matematika va biologiya o‘qituvchilariga bir xil tizim ruxsatlarini beradi. Xodim formasi ularning har biriga alohida lavozim tanlashga imkon beradi.

`DefaultPositionSeeder` boshlang‘ich katalogni qo‘shadi. `php artisan db:seed --class=DemoCrmSeeder` lokal yoki test muhitida `admin` egasining yagona ish maydoniga bitta demo kompaniya, uchta filial va o‘nta xodim qo‘shadi. Buyruqni qayta ishga tushirish yozuvlarni takrorlamaydi. Demo xodimlar uchun tasodifiy parollar yaratiladi.

`admin` va `super-admin` tizim rollari xodim tanloviga qo‘shilmaydi. API ham bu nomlarda rol yaratishni yoki mavjud tizim rolini xodimga biriktirishni bloklaydi.

Demo kompaniyada asosiy ofis, direktor, yuridik rekvizitlar va test logotipi bor. Filiallarda alohida manzil, telefon va koordinata saqlanadi. Namuna xodimlarda to‘liq ism, telefon, ishga kirgan sana, ishga oid izoh va bosh harfli avatar bor. Telefonlar, hujjat raqamlari va bank rekvizitlari uydirma test qiymatlaridir.

Seeder avvalgi demo shablonidagi ma’lumotlarni ham boyitadi. Mavjud loginlar, parollar va rol biriktirishlari saqlanadi.
