// Skrip kecil untuk halaman Galeri, Kategori, dan Edit foto

// Minta konfirmasi sebelum form hapus dikirim (form yang punya data-confirm)
document.addEventListener("submit", (e) => {
  const pesan = e.target.dataset.confirm;
  if (pesan && !confirm(pesan)) e.preventDefault();
});

/* ---------- Halaman Edit foto ---------- */

const preview = document.getElementById("preview");
const editForm = document.getElementById("editForm");

if (preview && editForm) {
  const warna = document.getElementById("warna");

  // Warna latar yang sedang dipilih, atau null kalau transparan
  const warnaDipilih = () => (editForm.elements.latar.value === "warna" ? warna.value : null);

  // Pratinjau langsung berubah saat warna dipilih
  const perbaruiPreview = () => {
    const pilihan = warnaDipilih();
    preview.classList.toggle("checker", !pilihan);
    preview.style.backgroundColor = pilihan ?? "";
  };
  editForm.addEventListener("change", perbaruiPreview);
  warna.addEventListener("input", () => {
    editForm.elements.latar.value = "warna";
    perbaruiPreview();
  });

  // Unduh PNG: gambar warna latar + objek ke canvas, lalu simpan
  document.getElementById("unduh").addEventListener("click", async (e) => {
    const gambar = document.getElementById("previewImg");
    await gambar.decode();
    const canvas = document.createElement("canvas");
    canvas.width = gambar.naturalWidth;
    canvas.height = gambar.naturalHeight;
    const ctx = canvas.getContext("2d");
    const pilihan = warnaDipilih();
    if (pilihan) {
      ctx.fillStyle = pilihan;
      ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    ctx.drawImage(gambar, 0, 0);
    canvas.toBlob((blob) => {
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `${e.target.dataset.nama}-cutout.png`;
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 10000);
    }, "image/png");
  });
}
