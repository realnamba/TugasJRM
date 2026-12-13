const namaPengguna = document.getElementById("nama-pengguna");
const formArtikel = document.getElementById("form-artikel");
const judulFormulir = document.getElementById("judul-formulir");
const tombolSimpan = document.getElementById("tombol-simpan");
const tombolBatal = document.getElementById("tombol-batal");
const isiTabel = document.getElementById("isi-tabel");
const pesan = document.getElementById("pesan");
let idSedangDiedit = null;

function tampilkanPesan(teks, sukses) {
  pesan.textContent = teks || "";
  pesan.classList.toggle("sukses", Boolean(sukses));
}

function dataForm() {
  return {
    judul: document.getElementById("judul").value,
    era: document.getElementById("era").value,
    tahun: document.getElementById("tahun").value,
    ringkasan: document.getElementById("ringkasan").value,
    konten: document.getElementById("konten").value,
    gambar: document.getElementById("gambar").value
  };
}

function resetFormulir() {
  formArtikel.reset();
  idSedangDiedit = null;
  judulFormulir.textContent = "Tambah Artikel";
  tombolSimpan.textContent = "Simpan artikel";
  tombolBatal.hidden = true;
}

function buatSel(teks) {
  const sel = document.createElement("td");
  sel.textContent = teks;
  return sel;
}

async function muatTabel() {
  const respons = await fetch("/api/artikel");
  if (respons.status === 401 || respons.status === 403) {
    window.location.href = "/";
    return;
  }
  const artikel = await respons.json();
  isiTabel.replaceChildren();
  artikel.forEach((item) => {
    const baris = document.createElement("tr");
    const aksi = document.createElement("td");
    const bungkus = document.createElement("div");
    bungkus.className = "row-actions";
    const ubah = document.createElement("button");
    ubah.type = "button";
    ubah.className = "button-quiet";
    ubah.textContent = "Ubah";
    ubah.addEventListener("click", () => mulaiUbah(item.id));
    const hapus = document.createElement("button");
    hapus.type = "button";
    hapus.className = "button-danger";
    hapus.textContent = "Hapus";
    hapus.addEventListener("click", () => hapusArtikel(item));
    bungkus.append(ubah, hapus);
    aksi.appendChild(bungkus);
    baris.append(buatSel(item.judul), buatSel(item.era), buatSel(item.tahun), aksi);
    isiTabel.appendChild(baris);
  });
}

async function mulaiUbah(id) {
  const respons = await fetch(`/api/artikel/${id}`);
  if (!respons.ok) {
    tampilkanPesan("Artikel tidak dapat dibuka.");
    return;
  }
  const artikel = await respons.json();
  document.getElementById("judul").value = artikel.judul;
  document.getElementById("era").value = artikel.era;
  document.getElementById("tahun").value = artikel.tahun;
  document.getElementById("ringkasan").value = artikel.ringkasan;
  document.getElementById("konten").value = artikel.konten;
  document.getElementById("gambar").value = artikel.gambar || "";
  idSedangDiedit = artikel.id;
  judulFormulir.textContent = "Ubah Artikel";
  tombolSimpan.textContent = "Simpan perubahan";
  tombolBatal.hidden = false;
  tampilkanPesan("");
  window.scrollTo(0, 0);
}

async function hapusArtikel(artikel) {
  const yakin = window.confirm(`Hapus artikel "${artikel.judul}"?`);
  if (!yakin) {
    return;
  }
  const respons = await fetch(`/api/artikel/${artikel.id}`, { method: "DELETE" });
  const hasil = await respons.json().catch(() => ({}));
  if (!respons.ok) {
    tampilkanPesan(hasil.pesan || "Artikel gagal dihapus.");
    return;
  }
  if (idSedangDiedit === artikel.id) {
    resetFormulir();
  }
  tampilkanPesan("Artikel dihapus.", true);
  muatTabel();
}

function bacaBerkasSebagaiDataUrl(berkas) {
  return new Promise((resolve, reject) => {
    const pembaca = new FileReader();
    pembaca.addEventListener("load", () => resolve(pembaca.result));
    pembaca.addEventListener("error", () => reject(new Error("Gambar tidak dapat dibaca.")));
    pembaca.readAsDataURL(berkas);
  });
}

async function unggahGambar(berkas) {
  if (berkas.size > 4 * 1024 * 1024) {
    throw new Error("Ukuran gambar maksimal 4 MB.");
  }
  const dataGambar = await bacaBerkasSebagaiDataUrl(berkas);
  const respons = await fetch("/api/unggah-gambar", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ gambar: dataGambar })
  });
  const hasil = await respons.json().catch(() => ({}));
  if (!respons.ok) {
    throw new Error(hasil.pesan || "Gambar gagal diunggah.");
  }
  return hasil.gambar;
}

formArtikel.addEventListener("submit", async (event) => {
  event.preventDefault();
  tampilkanPesan("");
  const berkasGambar = document.getElementById("berkas-gambar").files[0];
  if (berkasGambar) {
    try {
      document.getElementById("gambar").value = await unggahGambar(berkasGambar);
    } catch (error) {
      tampilkanPesan(error.message);
      return;
    }
  }
  const url = idSedangDiedit ? `/api/artikel/${idSedangDiedit}` : "/api/artikel";
  const method = idSedangDiedit ? "PUT" : "POST";
  const respons = await fetch(url, {
    method,
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(dataForm())
  });
  const hasil = await respons.json().catch(() => ({}));
  if (!respons.ok) {
    tampilkanPesan(hasil.pesan || "Artikel gagal disimpan.");
    return;
  }
  resetFormulir();
  tampilkanPesan("Artikel tersimpan.", true);
  muatTabel();
});

tombolBatal.addEventListener("click", () => {
  resetFormulir();
  tampilkanPesan("");
});

document.getElementById("tombol-keluar").addEventListener("click", async () => {
  await fetch("/api/keluar", { method: "POST" });
  window.location.href = "/";
});

fetch("/api/saya").then(async (respons) => {
  if (!respons.ok) {
    window.location.href = "/";
    return;
  }
  const pengguna = await respons.json();
  if (pengguna.role !== "admin") {
    window.location.href = "/beranda";
    return;
  }
  namaPengguna.textContent = pengguna.nama;
  muatTabel();
});
