/* FILTER KATEGORI */
const filterButtons = document.querySelectorAll(".filter-btn");
const artworkCards = document.querySelectorAll(".art-card");

filterButtons.forEach(button => {

    button.addEventListener("click", function () {

        // Mengubah tombol aktif
        filterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        this.classList.add("active");

        // Mengambil kategori yang dipilih
        const selectedCategory = this.dataset.filter;

        // Menampilkan karya sesuai kategori
        artworkCards.forEach(card => {

            const category = card.dataset.category;

            if (
                selectedCategory === "all" ||
                category === selectedCategory
            ) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }

        });

    });

});


/* PREVIEW KARYA SENI */
function showPreview(title, artist, image, idKarya) {

    document.getElementById("previewTitle").textContent = title;
    document.getElementById("previewArtist").textContent = "Oleh: " + artist;
    document.getElementById("previewImage").src = image;

    document.getElementById("modalLoginBtn").href =
        "auth/login.html?redirect=detail_karya.php&id=" + encodeURIComponent(idKarya);

    const modal = document.getElementById("previewModal");

    modal.classList.add("show");
    document.body.style.overflow = "hidden";
}


/* MENUTUP PREVIEW */
function closePreview() {

    const modal = document.getElementById("previewModal");

    modal.classList.remove("show");

    document.body.style.overflow = "";

}


/* MENUTUP MODAL KETIKA KLIK DI LUAR */
document.getElementById("previewModal").addEventListener("click", function(event) {

    if (event.target === this) {
        closePreview();
    }

});


/* MENUTUP MODAL DENGAN TOMBOL ESC */
document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closePreview();
    }

});
