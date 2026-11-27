// --- FUNGSI FORMAT RUPIAH OTOMATIS PADA INPUT NOMINAL ---
function formatRupiah(element) {
    let angka = element.value.replace(/[^,\d]/g, "").toString();
    let split = angka.split(",");
    let sisa = split[0].length % 3;
    let rupiah = split[0].substr(0, sisa);
    let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    if (ribuan) {
        let separator = sisa ? "." : "";
        rupiah += separator + ribuan.join(".");
    }

    rupiah = split[1] !== undefined ? rupiah + "," + split[1] : rupiah;
    element.value = rupiah;
}

// --- FUNGSI LIVE SEARCH PADA TABEL TRANSAKSI ---
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("searchInput");
    const table = document.getElementById("tabelTransaksi");

    if (searchInput && table) {
        searchInput.addEventListener("keyup", function () {
            const filter = searchInput.value.toLowerCase();
            const rows = table.getElementsByTagName("tr");

            for (let i = 1; i < rows.length; i++) {
                const text = rows[i].textContent.toLowerCase();
                rows[i].style.display = text.includes(filter) ? "" : "none";
            }
        });
    }
});
// --- WARNA DROPDOWN JENIS TRANSAKSI SESUAI PILIHAN ---
(function () {
    const jenisSelect = document.getElementById("trxJenis");
    if (!jenisSelect) return;

    function perbaruiWarnaJenis() {
        jenisSelect.classList.remove("pemasukan", "pengeluaran");
        jenisSelect.classList.add(jenisSelect.value);
    }

    jenisSelect.addEventListener("change", perbaruiWarnaJenis);
    perbaruiWarnaJenis();
})();