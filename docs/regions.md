# O‘zbekiston hududlari

`regions` barcha markazlar uchun umumiy ma’lumotnoma. Har bir hududning barqaror `code` qiymati rasmiy MHOBT (SOATO) kodi. `region_id` tashqi kaliti `regions.id` ga ishora qiladi. Yuqori darajadagi hududlarda `region_id` bo‘sh bo‘ladi. Toshkent shahri mustaqil yuqori darajadagi hudud. Namangan shahri ichidagi tumanlar va Angren tarkibidagi Yangiobod shahri o‘z shahriga bog‘langan.

Katalog 310 yozuvdan iborat. Unda 12 viloyat, Qoraqalpog‘iston Respublikasi, 177 tuman va Toshkentni ham o‘z ichiga olgan 120 shahar bor. Shaharcha, qishloq va mahallalar alohida toifalardir.

`php artisan migrate` bajarilgach, joriy bazaga katalogni alohida qo‘shish uchun `php artisan db:seed --class=RegionSeeder` ishlatiladi. Standart `DatabaseSeeder` ham katalogni yuklaydi. Seeder katalogdagi ota hudud kodidan bazadagi haqiqiy ID’ni topadi. Qayta ishlatish yozuvning ID qiymatini saqlaydi. [RegionType](../app/Enums/RegionType.php) enum’i hudud turlarining qiymatlarini belgilaydi.

## Ma’lumot manbalari

- Yuqori darajadagi hududlar, tumanlar va shaharlar bo‘yicha 2026-yil boshidagi rasmiy SIAT jadvallari. Har bir viloyat kesimida yakuniy katalog soni jadvallar bilan solishtirilgan. [Shaharlar](https://siat.stat.uz/data/290/?lang=uz), [tumanlar](https://api.siat.stat.uz/media/uploads/sdmx/sdmx_data_307.json).
- Tuman tasarrufidagi shaharlar va Namangan shahrining ichki tumanlari uchun qo‘shimcha kodlar. [Uzbekistan regions data](https://github.com/MIMAXUZ/uzbekistan-regions-data/tree/master/JSON).
- Yangiobod shahri uchun MHOBT kodi va Pitnakning Tuproqqal’a tumanidagi kodi. [MHOBT](https://stat.uz/uploads/docs/SOATO%20enkbc.pdf#page=93), [Tuproqqal’a tibbiyot birlashmasi](https://tuproqqala-ttb.uz/).
