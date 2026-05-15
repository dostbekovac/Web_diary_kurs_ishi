# SHAXSIY KUNDALIK VA ESLATMALAR ILOVASI

## Loyiha haqida
Ushbu loyiha foydalanuvchilarning kundalik yozuvlari va eslatmalarini boshqarishga mo‘ljallangan veb-ilova hisoblanadi. Tizim foydalanuvchilarga kundalik qaydlar yaratish, eslatmalar qo‘shish, ma’lumotlarni tahrirlash, o‘chirish va boshqarish imkonini beradi. Loyihada xavfsizlik, qulay interfeys va zamonaviy veb-texnologiyalardan foydalanishga alohida e’tibor qaratilgan.

---

# TEXNIK TALABLAR

- OpenServer (Apache + PHP + MySQL)
- PHP 7.2 yoki undan yuqori
- MySQL 5.7 yoki undan yuqori

---

# O‘RNATISH YO‘RIQNOMASI

## 1. Loyihani joylashtirish

Loyiha papkasini quyidagi manzilga joylashtiring:

```bash
C:/OSPanel/domains/myproject.loc/
```

## 2. OpenServer ni ishga tushirish

OpenServer dasturini ishga tushiring va Apache hamda MySQL servislarini yoqing.

## 3. Ma’lumotlar bazasini yaratish

Brauzer orqali phpMyAdmin sahifasiga kiring:

```bash
http://localhost/phpmyadmin
```

Yangi ma’lumotlar bazasi yarating:

```sql
diary_app
```

## 4. SQL faylni import qilish

`database/diary_app.sql` faylini import qiling.

## 5. Database konfiguratsiyasini tekshirish

`config/db.php` faylida quyidagi ma’lumotlarni tekshiring:

```php
DB_HOST = localhost
DB_NAME = diary_app
DB_USER = root
DB_PASS =
```

---

# LOYIHANI ISHGA TUSHIRISH

Brauzer orqali quyidagi manzilga kiring:

```bash
http://myproject.loc/diary_app/
```

---

# ASOSIY IMKONIYATLAR

- Foydalanuvchini ro‘yxatdan o‘tkazish
- Tizimga kirish va chiqish
- Kundalik yozuvlarini yaratish
- Kundaliklarni tahrirlash va o‘chirish
- Eslatmalar bilan ishlash
- Qidiruv funksiyasi
- Dark mode rejimi
- Responsive dizayn

---

# LOYIHA TUZILMASI

```bash
diary_app/
│
├── config/
│   └── db.php
│
├── classes/
│
├── includes/
│
├── css/
│   └── style.css
│
├── database/
│   └── diary_app.sql
│
└── *.php
```

---

# XAVFSIZLIK MEXANIZMLARI

Loyihada quyidagi xavfsizlik texnologiyalaridan foydalanilgan:

- PDO Prepared Statements — SQL Injection himoyasi
- htmlspecialchars() — XSS himoyasi
- password_hash() — parollarni shifrlash
- CSRF Token — forma himoyasi
- Session Timeout — sessiya nazorati
- Rate Limiting — urinishlarni cheklash
- CAPTCHA — avtomatik urinishlardan himoya

---

# FOYDALANILGAN TEXNOLOGIYALAR

- PHP
- MySQL
- HTML5
- CSS3
- Bootstrap 5
- JavaScript

---

# MUALLIF

MIRZO ULUG‘BEK NOMIDAGI OʻZBEKISTON MILLIY UNIVERSITETININIG JIZZAX FILIALI “AMALIY MATEMATIKA” FAKULTETI
KOMPYUTER ILMLARI VA DASTURLASH TEXNOLOGIYALARI YO'NALISHI 171-23 GURUH TALABASI DO'STBEKOVA CHAROS


Kurs ishi:
“Shaxsiy kundalik va eslatmalarni boshqarish veb-ilovasi”