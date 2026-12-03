# Hikvision FaceController terminalni dasturga ulash

## 1. Tarmoq

- Kompyuter va terminal **bir xil tarmoqda** (Wi‑Fi yoki LAN) bo‘lishi kerak.
- Terminalning **IP manzilini** biling (terminal ekranidagi Sozlamalar → Tarmoq yoki router admin panelidan).

## 2. .env da terminal ma’lumotlari

`backend/.env` faylida quyidagilarni **o‘z terminalingizga** moslashtiring:

```env
HIKVISION_HOST=192.168.1.64    # Terminal IP manzili (o‘zingiznikini yozing)
HIKVISION_PORT=443            # Odatda 443 (HTTPS) yoki 80 (HTTP)
HIKVISION_USE_HTTPS=true      # Terminal HTTPS qo‘llasa true, HTTP bo‘lsa false
HIKVISION_USERNAME=admin      # Terminal admin logini
HIKVISION_PASSWORD=           # Terminal admin paroli
HIKVISION_VERIFY_SSL=false    # SSL sertifikat xatosi bo‘lsa false qoldiring
```

**Muhim:** `HIKVISION_HOST` ni terminalning haqiqiy IP manziliga almashtiring.

## 3. Hodimlarni terminal bilan moslashtirish

Dasturda **Hodimlar** bo‘limida har bir hodim uchun **Hodim kodi** (yoki **Karta raqami**) ni **terminalda ro‘yxatdagi raqam bilan bir xil** qiling:

- Terminalda odam "Employee No" yoki kartasi bilan ro‘yxatda qanday raqam bilan bo‘lsa, dasturda ham shu raqamni **Hodim kodi** ga yozing.
- Masalan: terminalda `001` bo‘lsa, dasturda ham hodim kodi `001` bo‘ladi.

## 4. Davomatni terminaldan yuklash

1. Dasturni oching: **http://127.0.0.1:8002** (yoki o‘zingiz ishlatayotgan port).
2. Menyudan **«Hikvision sinx»** (yoki **Hikvision sinxronlash**) sahifasiga o‘ting.
3. **So‘nggi necha kun?** dan kunlarni tanlang (masalan 1 kun).
4. **Yuklash** tugmasini bosing.

Agar terminal IP va login/parol to‘g‘ri bo‘lsa, davomat yozuvlari terminaldan olinib, **Davomat** va **Bugun** sahifalarida ko‘rinadi.

## 5. Tekshirish

- Terminaldan biror kishini o‘tkazing (yoki test rejimida), keyin dasturda **Hikvision sinx** da «Yuklash» bosing.
- **Bugun** yoki **Davomat** sahifasida shu hodimning kirish/chiqish yozuvi paydo bo‘lishi kerak.
- Agar yozuv kelmasa: terminal IP to‘g‘rimi, parol to‘g‘rimi, hodim kodi terminaldagi raqam bilan mosmi — .env va hodimlar ro‘yxatini tekshiring.
