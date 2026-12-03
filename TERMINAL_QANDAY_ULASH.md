# Terminalni dasturga qanday ulash

## 1-qadam: Terminal IP manzilini aniqlang

- Hikvision terminalini **kompyuter bilan bir tarmoqda** (bir xil Wi‑Fi yoki LAN) ulang.
- Terminal ekranida: **Sozlamalar (Settings)** → **Tarmoq (Network)** → **IP manzil**.
- Yoki router admin panelida (masalan 192.168.1.1) qurilmalar ro‘yxatidan terminal IP ni toping.
- Misol: `172.20.10.2` yoki `192.168.1.100`

## 2-qadam: Terminal sozlamalarini dasturda kiritish

Sozlamalar **dastur ichida** saqlanadi (.env shart emas).

1. Dasturni ishga tushiring: `cd backend && php artisan serve`
2. Brauzerda **Hikvision sinx** sahifasiga o‘ting.
3. **Terminal sozlamalari** bo‘limida:
   - **Terminal IP manzili** — terminal IP (masalan 172.20.10.2)
   - **Port** — odatda `80` (HTTP) yoki `443` (HTTPS)
   - **HTTPS ishlatish** — port 80 bo‘lsa **o‘chiring** (checkbox bo‘sh)
   - **Login** — odatda `admin`
   - **Parol** — terminal admin paroli
4. **Saqlash** tugmasini bosing, keyin **Tekshirish** orqali ulanishni tekshiring (Online bo‘lishi kerak).

## 3-qadam: Hodim kodini terminal bilan moslashtirish

Dasturda **Hodimlar** bo‘limida har bir hodim uchun **Hodim kodi** yoki **Karta raqami** ni terminaldagi raqam bilan bir xil qiling:

- Terminalda odam **Employee No** yoki **yuz/karta raqami** bilan qanday ro‘yxatda bo‘lsa, dasturda ham **Hodim kodi** (yoki **Karta raqami**) shu raqam bo‘lishi kerak.
- Masalan: terminalda `001` → dasturda Hodim kodi `001`. Uzun raqam (masalan `0bf4745a0a654c51bd1b`) bo‘lsa, aynan shu raqamni **Karta raqami** ga kiriting.

**Yuklash** bosgach agar «0 tasi saqlandi» chiqsa, sahifada **Terminaldan kelgan, lekin hodimlar ro'yxatida topilmagan raqamlar** ro‘yxati chiqadi. U raqamlarni Hodimlar bo‘limida **Karta raqami** ga qo‘ying va **Yuklash** ni qayta bosing.

## 4-qadam: Dasturdan terminalga hodim qo'shish

- **Hodim** sahifasida (har bir hodim uchun): **Terminalga yuborish** tugmasi – shu hodimni terminalga qo‘shadi.
- **Hikvision sinx** sahifasida: **Barcha hodimlarni terminalga yuborish** – barcha faol hodimlarni terminalga yuboradi.

Terminalda hodim **Hodim kodi** yoki **Karta raqami** bilan yoziladi. Yuzni terminalda ro‘yxatdan o‘tkazish yoki kartani bog‘lash keyin terminalda qilinadi (qurilma modeliga qarab).

## 5-qadam: Davomat avtomatik kelishi — terminal o'zi yuboradi (tavsiya)

**Dastur terminaldan ma'lumot tortib olishi shart emas.** Terminal har kirish/chiqishda **o'zi** dasturga yuborishi mumkin (webhook). Bu usul ko'p Hikvision modellarida ishlaydi.

1. Dastur ishlayotgan kompyuterning **IP** va **port**ini biling (masalan `192.168.1.50:8000`).
2. **Terminalda** sozlang:
   - Terminal ekranida: **Sozlamalar** → **Voqealar / Event** → **HTTP notify** (yoki **Alarm server** / **Notification**).
   - **Server URL** (yoki **Notification URL**) maydoniga quyidagini kiriting:
     ```
     http://KOMPYUTER_IP:PORT/hikvision/event
     ```
     Masalan: `http://192.168.1.50:8000/hikvision/event`
   - Method: **POST**. Saqlang.
3. Terminal va kompyuter **bir tarmoqda** (bir xil Wi‑Fi yoki LAN) bo‘lishi kerak.
4. Hodim terminalda kirish/chiqish qilganda dastur avtomatik yozuvni oladi va **Davomat**, **Bugun**, **Live** sahifalarida ko‘rinadi.

Agar terminalda «HTTP notify» bo‘lmasa yoki ishlamasa, 6-qadamda **Qo'lda yuklash** ishlatiladi.

## 6-qadam: Qo'lda yuklash (zaxira)

Terminal o'zi yubormasa, **Hikvision sinx** sahifasida **So'nggi necha kun?** tanlab **Yuklash** tugmasini bosish orqali dastur terminaldan so‘rov yuborib davomatni tortadi. Ba’zi terminal modellarida bu usul ishlamaydi (API cheklov), shuning uchun 5-qadam (terminal o'zi yuboradi) tavsiya etiladi.

## 7-qadam: Avtomatik tortish (cron, ixtiyoriy)

Agar terminal o'zi yubormasa va «Qo'lda yuklash» ishlasa, serverda cron qo‘yib har daqiqada tortishingiz mumkin:

```bash
* * * * * cd /yo'l/backend && php artisan schedule:run
```

## Muammo bo‘lsa

- **Terminal o'zi yuboradi, lekin dasturda davomat ko‘rinmayapti**  
  Terminalda **HTTP notify** URL to‘g‘ri (dastur ishlayotgan kompyuter IP va port), method **POST** ekanligini tekshiring. Terminal va kompyuter bir tarmoqda bo‘lsin. Dastur `php artisan serve` bilan ishlasa, port odatda 8000.

- **«Terminaldan hech qanday yozuv kelmadi»** (Qo'lda yuklash)  
  So‘nggi kun(lar)da terminalda davomat bo‘lmagan bo‘lishi mumkin. **Terminal o'zi yuboradi** usulini sozlab, kirish/chiqish qilib ko‘ring.

- **«X ta yozuv keldi, 0 tasi saqlandi»**  
  Sahifada chiqadigan **terminaldan kelgan raqamlar** ro‘yxatidagi raqamlarni **Hodimlar** bo‘limida **Karta raqami** (yoki **Hodim kodi**) sifatida kiriting, keyin **Yuklash** ni qayta bosing.

- **Ulanish xatosi (400, MessageParametersLack)**  
  Dastur terminal uchun kerakli so‘rov parametrlarini (vaqt oralig‘i, `minor`) yuboradi. Agar boshqa xato chiqsa, **Terminal javobini ko'rish** (debug) orqali terminaldan nima qaytayotganini ko‘ring.

## Debug (terminaldan nima kelishini ko‘rish)

- Brauzerda: **Hikvision sinx** sahifasida **Terminal javobini ko'rish** havolasini oching.
- Yoki terminalda:  
  `cd backend && php artisan hikvision:debug`  
  Natija `storage/logs/hikvision_debug_YYYY-MM-DD_HH-MM-SS.log` faylida. Terminaldan kelgan hodim raqamlari va birinchi event tuzilmasi shu yerda ko‘rinadi.
