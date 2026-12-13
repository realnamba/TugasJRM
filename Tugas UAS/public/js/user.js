const namaPengguna = document.getElementById("nama-pengguna");
const kataKunci = document.getElementById("kata-kunci");
const filterEra = document.getElementById("filter-era");
const daftarArtikel = document.getElementById("daftar-artikel");
const statusKosong = document.getElementById("status-kosong");
const alatCari = document.getElementById("alat-cari");
const detailArtikel = document.getElementById("detail-artikel");
const detailEra = document.getElementById("detail-era");
const detailJudul = document.getElementById("detail-judul");
const detailTahun = document.getElementById("detail-tahun");
const detailKonten = document.getElementById("detail-konten");

function buatKartu(artikel) {
  const kartu = document.createElement("button");
  kartu.type = "button";
  kartu.className = "article-card";
  if (artikel.gambar) {
    const gambar = document.createElement("img");
    gambar.className = "article-image";
    gambar.src = artikel.gambar;
    gambar.alt = "";
    gambar.loading = "lazy";
    kartu.appendChild(gambar);
  }
  const era = document.createElement("span");
  era.className = "era-tag";
  era.textContent = artikel.era;
  const judul = document.createElement("h2");
  judul.textContent = artikel.judul;
  const tahun = document.createElement("p");
  tahun.textContent = artikel.tahun;
  const ringkasan = document.createElement("p");
  ringkasan.textContent = artikel.ringkasan;
  kartu.append(era, judul, tahun, ringkasan);
  kartu.addEventListener("click", () => bukaDetail(artikel.id));
  return kartu;
}

async function muatArtikel() {
  const parameter = new URLSearchParams({
    q: kataKunci.value.trim(),
    era: filterEra.value
  });
  const respons = await fetch(`/api/artikel?${parameter.toString()}`);
  if (respons.status === 401) {
    window.location.href = "/";
    return;
  }
  const artikel = await respons.json();
  daftarArtikel.replaceChildren();
  artikel.forEach((item) => daftarArtikel.appendChild(buatKartu(item)));
  statusKosong.hidden = artikel.length > 0;
}

async function bukaDetail(id) {
  const respons = await fetch(`/api/artikel/${id}`);
  if (!respons.ok) {
    return;
  }
  const artikel = await respons.json();
  detailEra.textContent = artikel.era;
  detailJudul.textContent = artikel.judul;
  detailTahun.textContent = artikel.tahun;
  detailKonten.replaceChildren();
  if (artikel.gambar) {
    const gambar = document.createElement("img");
    gambar.className = "detail-image";
    gambar.src = artikel.gambar;
    gambar.alt = artikel.judul;
    gambar.loading = "lazy";
    detailKonten.appendChild(gambar);
  }
  artikel.konten.split(/\n{2,}/).forEach((paragraf) => {
    const teks = document.createElement("p");
    teks.textContent = paragraf.trim();
    detailKonten.appendChild(teks);
  });
  alatCari.hidden = true;
  daftarArtikel.hidden = true;
  statusKosong.hidden = true;
  detailArtikel.hidden = false;
  window.scrollTo(0, 0);
}

function kembaliKeDaftar() {
  detailArtikel.hidden = true;
  alatCari.hidden = false;
  daftarArtikel.hidden = false;
  muatArtikel();
}

document.getElementById("tombol-kembali").addEventListener("click", kembaliKeDaftar);
document.getElementById("tombol-keluar").addEventListener("click", async () => {
  await fetch("/api/keluar", { method: "POST" });
  window.location.href = "/";
});
kataKunci.addEventListener("input", muatArtikel);
filterEra.addEventListener("change", muatArtikel);

fetch("/api/saya").then(async (respons) => {
  if (!respons.ok) {
    window.location.href = "/";
    return;
  }
  const pengguna = await respons.json();
  if (pengguna.role !== "user") {
    window.location.href = "/admin";
    return;
  }
  namaPengguna.textContent = pengguna.nama;
  muatArtikel();
});
