// Library AI untuk memotong background. Diunduh hanya saat dibutuhkan.
const LIBRARY_URL = "https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.7.0/+esm";
const MAX_SIDE = 4096; // foto yang lebih besar dari ini dikecilkan supaya browser tidak berat

const $ = (id) => document.getElementById(id);
const editor = $("editor");
const resultCanvas = $("result");
const beforeCanvas = $("before");

// Data yang sedang dikerjakan
let cutout = null;       // objek tanpa background
let bgColor = null;      // null = transparan
let bgImage = null;      // gambar background pilihan pengguna
let fileName = "foto";
let currentJob = 0;      // penanda supaya hasil foto lama tidak menimpa foto baru
let bgRequest = 0;       // sama, untuk gambar background

/* ---------- Memilih foto ---------- */

$("file").addEventListener("change", (e) => {
  if (e.target.files[0]) processFile(e.target.files[0]);
  e.target.value = ""; // supaya foto yang sama bisa dipilih lagi
});

// Tombol "Pilih foto" di header dan tombol + di editor
document.querySelectorAll("[data-pick]").forEach((button) => {
  button.addEventListener("click", () => $("file").click());
});

document.addEventListener("dragover", (e) => {
  e.preventDefault();
  $("drop").classList.add("over");
});
document.addEventListener("dragleave", (e) => {
  if (!e.relatedTarget) $("drop").classList.remove("over");
});
document.addEventListener("drop", (e) => {
  e.preventDefault();
  $("drop").classList.remove("over");
  if (e.dataTransfer.files[0]) processFile(e.dataTransfer.files[0]);
});
document.addEventListener("paste", (e) => {
  const file = [...e.clipboardData.files].find((f) => f.type.startsWith("image/"));
  if (file) processFile(file);
});

$("again").addEventListener("click", showStart);

function showStart(message = "") {
  currentJob++; // batalkan proses yang masih jalan
  editor.hidden = true;
  $("start").hidden = false;
  resetSave();
  showError("error", typeof message === "string" ? message : "");
}

function showError(id, message) {
  $(id).textContent = message;
  $(id).hidden = !message;
}

/* ---------- Menghapus background ---------- */

async function processFile(file) {
  const job = ++currentJob;
  let bitmap;
  try {
    if (!file.type.startsWith("image/")) throw new Error("bukan gambar");
    bitmap = await createImageBitmap(file);
  } catch {
    if (job === currentJob) showStart("File ini tidak bisa dibaca. Pakai foto JPG, PNG, atau WebP.");
    return;
  }
  if (job !== currentJob) return;

  fileName = file.name.replace(/\.[^.]+$/, "") || "foto";
  cutout = null;
  resetSave();
  $("saveName").value = fileName;
  setBackground(null);
  drawOriginal(bitmap);
  showError("error", "");
  $("start").hidden = true;
  editor.hidden = false;
  setBusy(true);
  setProgress("Menyiapkan…");
  window.scrollTo({ top: 0 });

  try {
    const input = await toBlob(beforeCanvas, "image/png");
    const { removeBackground } = await import(LIBRARY_URL);
    const output = await removeBackground(input, {
      model: "isnet_fp16",
      progress: (key, current, total) => {
        if (job !== currentJob) return;
        if (key.startsWith("fetch") && current < total) {
          setProgress("Mengunduh model AI…", current / total);
        } else {
          setProgress("Memotong background…");
        }
      },
    });
    const outputBitmap = await createImageBitmap(output);
    if (job !== currentJob) return;

    cutout = outputBitmap;
    render();
    setBusy(false);
    setCompare(50);
  } catch (error) {
    console.error(error);
    if (job === currentJob) {
      showStart("Background gagal dihapus. Cek koneksi internet, lalu pilih fotonya lagi.");
    }
  }
}

function drawOriginal(bitmap) {
  const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
  for (const canvas of [beforeCanvas, resultCanvas]) {
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
  }
  const { width, height } = beforeCanvas;
  beforeCanvas.getContext("2d").drawImage(bitmap, 0, 0, width, height);
  $("photo").style.setProperty("--ratio", width / height);

  // Foto kecil dan keterangan di panel kanan
  const thumb = $("thumb");
  const thumbScale = Math.min(1, 320 / Math.max(width, height));
  thumb.width = Math.max(1, Math.round(width * thumbScale));
  thumb.height = Math.max(1, Math.round(height * thumbScale));
  thumb.getContext("2d").drawImage(beforeCanvas, 0, 0, thumb.width, thumb.height);
  $("metaName").textContent = fileName;
  $("metaName").title = fileName;
  $("metaSize").textContent = `${width} × ${height}`;
}

function setBusy(busy) {
  editor.classList.toggle("busy", busy);
  $("progress").hidden = !busy;
  // Tombol "Mulai lagi" tetap bisa dipakai untuk membatalkan
  document.querySelectorAll("#tools button, #tools input, #downloads button, #saveButton").forEach((el) => (el.disabled = busy));
}

function setProgress(text, ratio) {
  const known = ratio !== undefined;
  $("progressText").textContent = known ? `${text} ${Math.round(ratio * 100)}%` : text;
  $("bar").classList.toggle("busy", !known);
  $("bar").style.width = known ? `${ratio * 100}%` : "";
}

/* ---------- Background baru ---------- */

document.querySelectorAll(".swatch").forEach((button) => {
  const value = button.dataset.bg;
  if (value !== "none") button.style.setProperty("--c", value);
  button.addEventListener("click", () => setBackground(value === "none" ? null : value));
});

$("color").addEventListener("input", (e) => setBackground(e.target.value));

$("bgFile").addEventListener("change", async (e) => {
  const file = e.target.files[0];
  e.target.value = "";
  if (!file) return;
  const request = ++bgRequest;
  try {
    const image = await createImageBitmap(file);
    if (request === bgRequest) setBackground(null, image);
  } catch {
    if (request === bgRequest) showError("panelError", "Gambar background tidak bisa dibaca. Pakai JPG, PNG, atau WebP.");
  }
});

function setBackground(color, image = null) {
  bgRequest++;
  bgColor = color;
  bgImage = image;
  showError("panelError", "");
  document.querySelectorAll(".swatch").forEach((button) => {
    const active = !image && button.dataset.bg === (color ?? "none");
    button.setAttribute("aria-pressed", active);
  });
  const preset = document.querySelector('.swatch[aria-pressed="true"]');
  $("colorTile").classList.toggle("active", Boolean(color && !preset));
  $("imageTile").classList.toggle("active", Boolean(image));
  $("jpgNote").hidden = Boolean(color || image);
  render();
}

// Menggambar background + objek ke sebuah canvas
function compose(canvas, color) {
  const ctx = canvas.getContext("2d");
  const { width, height } = canvas;
  ctx.clearRect(0, 0, width, height);
  if (color) {
    ctx.fillStyle = color;
    ctx.fillRect(0, 0, width, height);
  }
  if (bgImage) {
    // Isi penuh tanpa membuat gambar gepeng (seperti background-size: cover)
    const scale = Math.max(width / bgImage.width, height / bgImage.height);
    const w = bgImage.width * scale;
    const h = bgImage.height * scale;
    ctx.drawImage(bgImage, (width - w) / 2, (height - h) / 2, w, h);
  }
  if (cutout) ctx.drawImage(cutout, 0, 0, width, height);
}

function render() {
  compose(resultCanvas, bgColor);
}

/* ---------- Geser sebelum / sesudah ---------- */

function setCompare(value) {
  $("compare").value = value;
  $("photo").style.setProperty("--cut", `${value}%`);
  // Sembunyikan label kalau sisinya hampir tertutup
  $("chipBefore").classList.toggle("off", value < 22);
  $("chipAfter").classList.toggle("off", value > 78);
}
$("compare").addEventListener("input", (e) => setCompare(e.target.value));

/* ---------- Unduh ---------- */

$("png").addEventListener("click", () => download("image/png", "png"));
$("jpg").addEventListener("click", () => download("image/jpeg", "jpg"));

async function download(type, extension) {
  try {
    const canvas = document.createElement("canvas");
    canvas.width = resultCanvas.width;
    canvas.height = resultCanvas.height;
    compose(canvas, type === "image/jpeg" ? bgColor ?? "#ffffff" : bgColor);

    const url = URL.createObjectURL(await toBlob(canvas, type));
    const link = document.createElement("a");
    link.href = url;
    link.download = `${fileName}-cutout.${extension}`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 10000);
  } catch {
    showError("panelError", "Gagal menyimpan foto. Coba dengan foto yang lebih kecil.");
  }
}

/* ---------- Simpan ke galeri (dikirim ke simpan.php) ---------- */

$("saveForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!cutout) return;
  const job = currentJob;
  const button = $("saveButton");
  button.disabled = true;
  showError("saveError", "");
  $("saveStatus").textContent = "Menyimpan…";

  try {
    // Hasil: objek saja, latarnya transparan
    const hasil = document.createElement("canvas");
    hasil.width = resultCanvas.width;
    hasil.height = resultCanvas.height;
    hasil.getContext("2d").drawImage(cutout, 0, 0, hasil.width, hasil.height);

    // Foto asli disimpan sebagai JPG. Bagian transparan diberi latar putih.
    const asli = document.createElement("canvas");
    asli.width = beforeCanvas.width;
    asli.height = beforeCanvas.height;
    const ctx = asli.getContext("2d");
    ctx.fillStyle = "#ffffff";
    ctx.fillRect(0, 0, asli.width, asli.height);
    ctx.drawImage(beforeCanvas, 0, 0);

    const data = new FormData($("saveForm"));
    data.append("csrf", CSRF_TOKEN);
    data.append("warna_bg", bgColor ?? "");
    data.append("asli", await toBlob(asli, "image/jpeg"), "asli.jpg");
    data.append("hasil", await toBlob(hasil, "image/png"), "hasil.png");

    const response = await fetch("simpan.php", { method: "POST", body: data }).catch(() => {
      throw new Error("Server tidak bisa dihubungi. Pastikan Apache di XAMPP masih jalan.");
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok || !json.ok) throw new Error(json.pesan || "Foto gagal disimpan. Coba lagi.");
    if (job !== currentJob) return;

    const link = document.createElement("a");
    link.href = "galeri.php";
    link.textContent = "Lihat galeri";
    $("saveStatus").replaceChildren("Tersimpan. ", link);
  } catch (error) {
    if (job !== currentJob) return;
    $("saveStatus").textContent = "";
    showError("saveError", error.message);
  } finally {
    button.disabled = editor.classList.contains("busy");
  }
});

function resetSave() {
  $("saveStatus").textContent = "";
  showError("saveError", "");
}

function toBlob(canvas, type) {
  return new Promise((resolve, reject) => {
    canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("Gagal membuat file"))), type, 0.92);
  });
}
