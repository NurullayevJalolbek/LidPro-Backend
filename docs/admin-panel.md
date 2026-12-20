# LidPro platformasi

Tizim egasi va CRM xodimlari bir xil Next.js /login sahifasidan kiradi. Laravel uchun LIDPRO_FRONTEND_URL qiymati frontendning asosiy manzili bo‘lishi kerak. Laravel GET /, /login va /admin so‘rovlarini shu frontend loginiga yuboradi. Blade faqat ommaviy hujjatlar uchun qolgan.

POST /api/v1/auth/login javobida data.user.panel, GET /api/v1/auth/me javobida data.panel qaytadi. Faqat users.role_slug qiymati super-admin bo‘lganda panel admin bo‘ladi. Markaz egasi va xodimlar uchun panel crm bo‘ladi. Login so‘rovidagi panel yoki rol qabul qilinmaydi.

## Super Admin

Next.js sahifalari src/app/admin ichida. Modul src/modules/admin ichida joylashgan. Backend joriy foydalanuvchining faol holati va tizim rolini har bir himoyalangan so‘rovda tekshiradi.

- GET /api/v1/admin/overview umumiy ko‘rsatkichlarni qaytaradi.
- GET /api/v1/admin/centers markaz nomi yoki rahbar bo‘yicha qidiradi. q ko‘pi bilan 100 belgi, page 1 dan boshlanadi. Natija data, page, pages va total maydonlarini o‘z ichiga oladi.
- GET /api/v1/admin/centers/{id} markaz va filiallar haqida ma’lumot beradi.
- GET va PUT /api/v1/privacy-policy hamda POST /api/v1/privacy-policy/preview/{document} umumiy hujjatlarni boshqaradi.

CRM markazlari uchun /api/v1/centers yo‘llari va alohida markazga tegishli huquqlar saqlanadi. Super Admin ushbu yo‘llar orqali mijoz nomidan ishlamaydi.
