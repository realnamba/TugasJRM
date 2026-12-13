const tabMasuk = document.getElementById("tab-masuk");
const tabDaftar = document.getElementById("tab-daftar");
const formMasuk = document.getElementById("form-masuk");
const formDaftar = document.getElementById("form-daftar");
const pesan = document.getElementById("pesan");

function tampilkanPesan(teks) {
  pesan.textContent = teks || "";
  pesan.classList.remove("sukses");
}

function bukaTab(mode) {
  const masukAktif = mode === "masuk";
  tabMasuk.classList.toggle("active", masukAktif);
  tabDaftar.classList.toggle("active", !masukAktif);
  tabMasuk.setAttribute("aria-selected", String(masukAktif));
  tabDaftar.setAttribute("aria-selected", String(!masukAktif));
  formMasuk.hidden = !masukAktif;
  formDaftar.hidden = masukAktif;
  tampilkanPesan("");
}

function arahkan(peran) {
  window.location.href = peran === "admin" ? "/admin" : "/beranda";
}

async function kirimForm(url, data) {
  const respons = await fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data)
  });
  const hasil = await respons.json().catch(() => ({}));
  if (!respons.ok) {
    throw new Error(hasil.pesan || "Permintaan gagal.");
  }
  return hasil;
}

tabMasuk.addEventListener("click", () => bukaTab("masuk"));
tabDaftar.addEventListener("click", () => bukaTab("daftar"));

formMasuk.addEventListener("submit", async (event) => {
  event.preventDefault();
  tampilkanPesan("");
  const data = new FormData(formMasuk);
  try {
    const hasil = await kirimForm("/api/masuk", {
      email: data.get("email"),
      password: data.get("password")
    });
    arahkan(hasil.role);
  } catch (error) {
    tampilkanPesan(error.message);
  }
});

formDaftar.addEventListener("submit", async (event) => {
  event.preventDefault();
  tampilkanPesan("");
  const data = new FormData(formDaftar);
  try {
    const hasil = await kirimForm("/api/daftar", {
      nama: data.get("nama"),
      email: data.get("email"),
      password: data.get("password")
    });
    arahkan(hasil.role);
  } catch (error) {
    tampilkanPesan(error.message);
  }
});

fetch("/api/saya").then(async (respons) => {
  if (!respons.ok) {
    return;
  }
  const pengguna = await respons.json();
  arahkan(pengguna.role);
});
