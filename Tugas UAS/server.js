const path = require("path");
const fs = require("fs");
const crypto = require("crypto");
const express = require("express");
const session = require("express-session");
const bcrypt = require("bcryptjs");
const { DatabaseSync } = require("node:sqlite");

const PORT = process.env.PORT || 3000;
const DAFTAR_ERA = ["Kerajaan Nusantara", "Masa Kolonial", "Kemerdekaan", "Reformasi"];
const DIREKTORI_UNGGAHAN = path.join(__dirname, "public", "uploads");
const db = new DatabaseSync(path.join(__dirname, "sejarah.db"));

const artikelAwal = [
  {
    judul: "Kebangkitan Kerajaan Majapahit",
    era: "Kerajaan Nusantara",
    tahun: "1293",
    ringkasan: "Majapahit tumbuh di Jawa Timur dan mencapai puncak pengaruhnya pada abad ke-14 di bawah Hayam Wuruk serta Gajah Mada.",
    konten: "Kerajaan Majapahit berdiri pada tahun 1293 di lembah Sungai Brantas, Jawa Timur. Raden Wijaya mendirikan pusat kekuasaan baru setelah Singhasari runtuh dan pasukan Kubilai Khan gagal menancapkan kendali di Jawa. Ibu kota kerajaan berada di kawasan yang kini dikenal sebagai Trowulan.\n\nPada abad ke-14, masa pemerintahan Hayam Wuruk bersama patih Gajah Mada sering disebut sebagai puncak Majapahit. Sumpah Palapa mencerminkan cita-cita politik untuk merangkul wilayah Nusantara dalam satu mandala. Kakawin Negarakertagama karya Mpu Prapanca, beserta prasasti dan tinggalan candi, menyimpan gambaran tentang tata pemerintahan, perdagangan, dan kehidupan keagamaan.\n\nPengaruh Majapahit menyebar melalui pelabuhan dan hubungan dengan daerah bawahan. Kekuasaannya tidak selalu berbentuk pemerintahan yang seragam di setiap pulau, melainkan pengakuan, upeti, dan pertukaran. Memasuki abad ke-15, perebutan takhta dan menguatnya bandar pesisir membuat kerajaan melemah. Namanya tetap dikenang sebagai salah satu kerajaan besar dalam sejarah Nusantara."
  },
  {
    judul: "Sistem Tanam Paksa di Jawa",
    era: "Masa Kolonial",
    tahun: "1830–1870",
    ringkasan: "Cultuurstelsel mewajibkan petani menyerahkan hasil tanaman ekspor kepada pemerintah kolonial dan meninggalkan beban berat di pedesaan Jawa.",
    konten: "Sistem Tanam Paksa, atau Cultuurstelsel, diberlakukan pemerintah Hindia Belanda pada tahun 1830. Johannes van den Bosch merancangnya untuk mengisi kas negeri setelah Perang Jawa. Penduduk diwajibkan memakai sebagian lahan bagi tanaman ekspor seperti kopi, tebu, dan nila, lalu menyerahkan hasilnya kepada pemerintah.\n\nDalam praktik, beban sering lebih berat daripada aturan di atas kertas. Kerja wajib dan setoran yang menekan ikut dirasakan petani. Kelaparan di sejumlah daerah, termasuk Grobogan dan Demak pada 1840-an, menunjukkan dampak paling pahit dari kebijakan ini. Sementara itu, kopi dan gula Jawa mengalirkan keuntungan besar ke Belanda.\n\nKritik dari kalangan liberal, termasuk tulisan Eduard Douwes Dekker yang dikenal sebagai Multatuli, mendorong perubahan. Tanam Paksa dihapus secara bertahap. Undang-Undang Agraria 1870 kemudian membuka jalan bagi modal swasta. Kebijakan itu tetap menjadi contoh bagaimana pemerintahan kolonial mengubah pertanian dan kehidupan sehari-hari petani Jawa."
  },
  {
    judul: "Proklamasi Kemerdekaan Indonesia",
    era: "Kemerdekaan",
    tahun: "1945",
    ringkasan: "Pada 17 Agustus 1945 Soekarno dan Mohammad Hatta membacakan proklamasi yang menjadi pernyataan kemerdekaan Indonesia.",
    konten: "Pada 17 Agustus 1945, Soekarno dan Mohammad Hatta membacakan naskah proklamasi di Jalan Pegangsaan Timur 56, Jakarta. Pembacaan itu menjadi pernyataan kemerdekaan Indonesia setelah pendudukan Jepang berakhir dan Perang Dunia II memasuki babak akhir.\n\nNaskah yang singkat disusun di tengah desakan pemuda dan perhitungan para pemimpin pergerakan. Keesokan harinya, 18 Agustus 1945, Panitia Persiapan Kemerdekaan Indonesia mengesahkan Undang-Undang Dasar 1945. Soekarno dan Hatta diangkat sebagai presiden dan wakil presiden.\n\nProklamasi tidak langsung diakui semua pihak. Belanda berusaha kembali melalui agresi militer, sementara rakyat mempertahankan kemerdekaan selama revolusi fisik hingga pengakuan kedaulatan pada tahun 1949. Tanggal 17 Agustus kemudian diperingati setiap tahun sebagai Hari Kemerdekaan Indonesia."
  },
  {
    judul: "Gerakan Reformasi 1998",
    era: "Reformasi",
    tahun: "1998",
    ringkasan: "Krisis ekonomi dan tuntutan politik mendorong pengunduran diri Soeharto serta pembaruan lembaga negara setelah Orde Baru.",
    konten: "Gerakan Reformasi 1998 tumbuh dari krisis moneter tahun 1997, kenaikan harga kebutuhan pokok, dan penolakan terhadap korupsi, kolusi, serta nepotisme pada masa Orde Baru. Demonstrasi mahasiswa meluas di berbagai kota. Pada 12 Mei 1998, empat mahasiswa Universitas Trisakti tewas tertembak saat aksi di Jakarta. Peristiwa itu mempercepat tekanan terhadap pemerintahan.\n\nPada 21 Mei 1998, Presiden Soeharto mengundurkan diri setelah berkuasa selama 32 tahun. Bacharuddin Jusuf Habibie kemudian dilantik sebagai presiden. Tuntutan reformasi mencakup pembatasan kekuasaan presiden, kebebasan pers, pemilu yang lebih terbuka, dan pencabutan aturan yang memasung kehidupan politik.\n\nPemilu 1999 menjadi pemilu multipartai pertama setelah masa Orde Baru. Amendemen Undang-Undang Dasar 1945 menata ulang lembaga negara, termasuk pembatasan masa jabatan presiden. Reformasi tidak menyelesaikan seluruh persoalan, tetapi mengubah cara kekuasaan dijalankan di Indonesia."
  }
];

function siapkanBasisData() {
  db.exec(`
    CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      nama TEXT NOT NULL,
      email TEXT NOT NULL UNIQUE,
      password TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'user'
    );

    CREATE TABLE IF NOT EXISTS artikel_sejarah (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      judul TEXT NOT NULL,
      era TEXT NOT NULL,
      tahun TEXT NOT NULL,
      ringkasan TEXT NOT NULL,
      konten TEXT NOT NULL,
      gambar TEXT NOT NULL DEFAULT '',
      created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
    );
  `);

  const kolomArtikel = db.prepare("PRAGMA table_info(artikel_sejarah)").all();
  if (!kolomArtikel.some((kolom) => kolom.name === "gambar")) {
    db.exec("ALTER TABLE artikel_sejarah ADD COLUMN gambar TEXT NOT NULL DEFAULT ''");
  }

  const jumlahPengguna = db.prepare("SELECT COUNT(*) AS jumlah FROM users").get().jumlah;
  if (jumlahPengguna === 0) {
    const simpanPengguna = db.prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
    simpanPengguna.run("Admin Arsip", "admin@sejarah.id", bcrypt.hashSync("admin123", 10), "admin");
    simpanPengguna.run("Pengunjung", "user@sejarah.id", bcrypt.hashSync("user123", 10), "user");
  }

  const jumlahArtikel = db.prepare("SELECT COUNT(*) AS jumlah FROM artikel_sejarah").get().jumlah;
  if (jumlahArtikel === 0) {
    const simpanArtikel = db.prepare("INSERT INTO artikel_sejarah (judul, era, tahun, ringkasan, konten) VALUES (?, ?, ?, ?, ?)");
    artikelAwal.forEach((artikel) => {
      simpanArtikel.run(artikel.judul, artikel.era, artikel.tahun, artikel.ringkasan, artikel.konten);
    });
  }
}

function ambilPengguna(id) {
  return db.prepare("SELECT id, nama, email, role FROM users WHERE id = ?").get(id);
}

function wajibMasuk(req, res, next) {
  if (!req.session.userId) {
    return res.status(401).json({ pesan: "Silakan masuk terlebih dahulu." });
  }
  const pengguna = ambilPengguna(req.session.userId);
  if (!pengguna) {
    req.session.destroy(() => {});
    return res.status(401).json({ pesan: "Sesi tidak berlaku." });
  }
  req.pengguna = pengguna;
  next();
}

function wajibAdmin(req, res, next) {
  wajibMasuk(req, res, () => {
    if (req.pengguna.role !== "admin") {
      return res.status(403).json({ pesan: "Halaman ini hanya untuk admin." });
    }
    next();
  });
}

function lamanTerlindungi(peran) {
  return (req, res, next) => {
    if (!req.session.userId) {
      return res.redirect("/");
    }
    const pengguna = ambilPengguna(req.session.userId);
    if (!pengguna) {
      return res.redirect("/");
    }
    if (pengguna.role !== peran) {
      return res.redirect(pengguna.role === "admin" ? "/admin" : "/beranda");
    }
    next();
  };
}

function bacaArtikel(body) {
  const judul = String(body.judul || "").trim();
  const era = String(body.era || "").trim();
  const tahun = String(body.tahun || "").trim();
  const ringkasan = String(body.ringkasan || "").trim();
  const konten = String(body.konten || "").trim();
  const gambar = String(body.gambar || "").trim();
  if (!judul || !era || !tahun || !ringkasan || !konten) {
    return { error: "Semua kolom artikel wajib diisi." };
  }
  if (!DAFTAR_ERA.includes(era)) {
    return { error: "Era tidak dikenali." };
  }
  if (judul.length > 180 || tahun.length > 40 || ringkasan.length > 400 || konten.length > 8000) {
    return { error: "Isi artikel melebihi batas yang diizinkan." };
  }
  if (gambar && !gambarValid(gambar)) {
    return { error: "Tautan gambar tidak valid." };
  }
  return { judul, era, tahun, ringkasan, konten, gambar };
}

function gambarValid(gambar) {
  if (/^\/uploads\/[a-zA-Z0-9._-]+$/.test(gambar)) {
    return true;
  }
  try {
    const url = new URL(gambar);
    return ["http:", "https:"].includes(url.protocol) && gambar.length <= 2000;
  } catch {
    return false;
  }
}

function simpanGambar(dataGambar) {
  const cocok = /^data:(image\/(?:jpeg|png|webp|gif));base64,([A-Za-z0-9+/=]+)$/.exec(dataGambar);
  if (!cocok) {
    return null;
  }
  const ekstensi = { "image/jpeg": "jpg", "image/png": "png", "image/webp": "webp", "image/gif": "gif" }[cocok[1]];
  const isi = Buffer.from(cocok[2], "base64");
  if (!isi.length || isi.length > 4 * 1024 * 1024) {
    return null;
  }
  fs.mkdirSync(DIREKTORI_UNGGAHAN, { recursive: true });
  const namaBerkas = `${Date.now()}-${crypto.randomBytes(8).toString("hex")}.${ekstensi}`;
  fs.writeFileSync(path.join(DIREKTORI_UNGGAHAN, namaBerkas), isi);
  return `/uploads/${namaBerkas}`;
}

siapkanBasisData();

const app = express();
app.disable("x-powered-by");
app.use(session({
  name: "arsip.sid",
  secret: "arsip-sejarah-indonesia-lokal",
  resave: false,
  saveUninitialized: false,
  cookie: {
    httpOnly: true,
    sameSite: "lax",
    maxAge: 1000 * 60 * 60 * 8
  }
}));
app.use("/css", express.static(path.join(__dirname, "public", "css")));
app.use("/js", express.static(path.join(__dirname, "public", "js")));
app.use("/uploads", express.static(DIREKTORI_UNGGAHAN));
app.post("/api/unggah-gambar", express.json({ limit: "6mb" }), wajibAdmin, (req, res) => {
  const gambar = simpanGambar(String(req.body.gambar || ""));
  if (!gambar) {
    return res.status(400).json({ pesan: "Gunakan gambar JPG, PNG, WEBP, atau GIF dengan ukuran maksimal 4 MB." });
  }
  res.status(201).json({ gambar });
});
app.use(express.json({ limit: "80kb" }));

app.get("/", (req, res) => {
  if (req.session.userId) {
    const pengguna = ambilPengguna(req.session.userId);
    if (pengguna) {
      return res.redirect(pengguna.role === "admin" ? "/admin" : "/beranda");
    }
  }
  res.sendFile(path.join(__dirname, "public", "index.html"));
});

app.get("/beranda", lamanTerlindungi("user"), (req, res) => {
  res.sendFile(path.join(__dirname, "public", "user.html"));
});

app.get("/admin", lamanTerlindungi("admin"), (req, res) => {
  res.sendFile(path.join(__dirname, "public", "admin.html"));
});

app.post("/api/daftar", (req, res) => {
  const nama = String(req.body.nama || "").trim();
  const email = String(req.body.email || "").trim().toLowerCase();
  const password = String(req.body.password || "");
  if (!nama || !email || !password) {
    return res.status(400).json({ pesan: "Nama, email, dan kata sandi wajib diisi." });
  }
  if (nama.length > 80 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || password.length < 6 || password.length > 72) {
    return res.status(400).json({ pesan: "Periksa kembali nama, email, dan kata sandi. Kata sandi minimal 6 karakter." });
  }
  try {
    const hasil = db.prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')").run(nama, email, bcrypt.hashSync(password, 10));
    req.session.userId = Number(hasil.lastInsertRowid);
    res.status(201).json({ nama, email, role: "user" });
  } catch (error) {
    if (String(error.message).includes("UNIQUE")) {
      return res.status(409).json({ pesan: "Email sudah terdaftar." });
    }
    res.status(500).json({ pesan: "Pendaftaran gagal diproses." });
  }
});

app.post("/api/masuk", (req, res) => {
  const email = String(req.body.email || "").trim().toLowerCase();
  const password = String(req.body.password || "");
  const pengguna = db.prepare("SELECT id, nama, email, password, role FROM users WHERE email = ?").get(email);
  if (!pengguna || !bcrypt.compareSync(password, pengguna.password)) {
    return res.status(401).json({ pesan: "Email atau kata sandi salah." });
  }
  req.session.userId = pengguna.id;
  res.json({ nama: pengguna.nama, email: pengguna.email, role: pengguna.role });
});

app.post("/api/keluar", (req, res) => {
  req.session.destroy(() => {
    res.clearCookie("arsip.sid");
    res.json({ berhasil: true });
  });
});

app.get("/api/saya", wajibMasuk, (req, res) => {
  res.json(req.pengguna);
});

app.get("/api/artikel", wajibMasuk, (req, res) => {
  const kataKunci = String(req.query.q || "").trim();
  const era = String(req.query.era || "").trim();
  if (era && !DAFTAR_ERA.includes(era)) {
    return res.status(400).json({ pesan: "Era tidak dikenali." });
  }
  const artikel = db.prepare(`
    SELECT id, judul, era, tahun, ringkasan, gambar, created_at
    FROM artikel_sejarah
    WHERE judul LIKE ? AND (? = '' OR era = ?)
    ORDER BY id DESC
  `).all(`%${kataKunci}%`, era, era);
  res.json(artikel);
});

app.get("/api/artikel/:id", wajibMasuk, (req, res) => {
  const artikel = db.prepare("SELECT id, judul, era, tahun, ringkasan, konten, gambar, created_at FROM artikel_sejarah WHERE id = ?").get(req.params.id);
  if (!artikel) {
    return res.status(404).json({ pesan: "Artikel tidak ditemukan." });
  }
  res.json(artikel);
});

app.post("/api/artikel", wajibAdmin, (req, res) => {
  const artikel = bacaArtikel(req.body);
  if (artikel.error) {
    return res.status(400).json({ pesan: artikel.error });
  }
  const hasil = db.prepare("INSERT INTO artikel_sejarah (judul, era, tahun, ringkasan, konten, gambar) VALUES (?, ?, ?, ?, ?, ?)").run(artikel.judul, artikel.era, artikel.tahun, artikel.ringkasan, artikel.konten, artikel.gambar);
  res.status(201).json({ id: Number(hasil.lastInsertRowid) });
});

app.put("/api/artikel/:id", wajibAdmin, (req, res) => {
  const artikel = bacaArtikel(req.body);
  if (artikel.error) {
    return res.status(400).json({ pesan: artikel.error });
  }
  const hasil = db.prepare("UPDATE artikel_sejarah SET judul = ?, era = ?, tahun = ?, ringkasan = ?, konten = ?, gambar = ? WHERE id = ?").run(artikel.judul, artikel.era, artikel.tahun, artikel.ringkasan, artikel.konten, artikel.gambar, req.params.id);
  if (hasil.changes === 0) {
    return res.status(404).json({ pesan: "Artikel tidak ditemukan." });
  }
  res.json({ berhasil: true });
});

app.delete("/api/artikel/:id", wajibAdmin, (req, res) => {
  const hasil = db.prepare("DELETE FROM artikel_sejarah WHERE id = ?").run(req.params.id);
  if (hasil.changes === 0) {
    return res.status(404).json({ pesan: "Artikel tidak ditemukan." });
  }
  res.json({ berhasil: true });
});

app.use((req, res) => {
  res.status(404).json({ pesan: "Halaman tidak ditemukan." });
});

app.listen(PORT, () => {
  console.log(`Arsip Sejarah Indonesia berjalan di http://localhost:${PORT}`);
});
