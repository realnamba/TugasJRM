# Arsip Sejarah Indonesia

Website sederhana untuk membaca dan mengelola artikel sejarah Indonesia.

## Struktur proyek

```text
Tugas UAS/
├── public/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   ├── admin.js
│   │   ├── auth.js
│   │   └── user.js
│   ├── admin.html
│   ├── index.html
│   └── user.html
├── sejarah.db
├── package.json
└── server.js
```

## Dependensi

- express
- express-session
- bcryptjs
- node:sqlite dari Node.js

## Menjalankan aplikasi

Pastikan Node.js versi 22.5 atau lebih baru telah terpasang.

```bash
npm install
npm start
```

Buka http://localhost:3000 di peramban.

## Akun awal

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | admin@sejarah.id | admin123 |
| User | user@sejarah.id | user123 |

Database SQLite dibuat dan diisi otomatis saat aplikasi pertama kali dijalankan. Database berada pada file `sejarah.db`.

## Gambar artikel

Admin dapat mengisi tautan gambar eksternal berawalan `http://` atau `https://`, atau mengunggah JPG, PNG, WEBP, dan GIF hingga 4 MB. Gambar unggahan tersimpan di `public/uploads` dan tampil pada kartu serta detail artikel.
