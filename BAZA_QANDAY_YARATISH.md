# MySQL baza qanday yaratish

## 1. phpMyAdmin da baza yaratish

1. phpMyAdmin ni oching (odatda http://localhost/phpmyadmin).
2. Chap panelda **"New"** (yoki **"Yangi"**) tugmasini bosing.
3. **Baza nomi** maydoniga yozing: **hdr_attendance**
4. **Collation** ni **utf8mb4_unicode_ci** qilib qoldiring.
5. **Create** (Yaratish) tugmasini bosing.

Shu bilan `hdr_attendance` bazasi yaratiladi.

## 2. Jadvallarni yaratish (migratsiya)

Baza yaratilgach, terminalda:

```bash
cd /Users/azizbeksmac/Desktop/hdr/backend
php artisan migrate
```

(yoki XAMPP dan PHP ishlatayotgan bo'lsangiz:  
`/Applications/XAMPP/xamppfiles/bin/php artisan migrate`)

Bu buyruq `employees`, `attendance_logs`, `monthly_summaries` va boshqa kerakli jadvallarni avtomatik yaratadi.

## 3. Parol bo'lsa

Agar MySQL da root uchun parol qo'ygan bo'lsangiz, `backend/.env` faylida o'zgartiring:

```
DB_PASSWORD=parolingiz
```
