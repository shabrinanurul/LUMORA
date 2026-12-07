
document.addEventListener("DOMContentLoaded", function () {

    // Preview foto profil sebelum disimpan
    const photoInput = document.getElementById("foto_profil");
    const photoPreview = document.getElementById("photo-preview");

    if (photoInput && photoPreview) {
        photoInput.addEventListener("change", function () {
            const file = this.files[0];

            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                alert("Ukuran foto maksimal 2 MB.");
                this.value = "";
                return;
            }

            const allowedTypes = ["image/jpeg", "image/png"];

            if (!allowedTypes.includes(file.type)) {
                alert("Foto harus berformat JPG atau PNG.");
                this.value = "";
                return;
            }

            photoPreview.src = URL.createObjectURL(file);
        });
    }

    // Penghitung karakter biografi
    const bio = document.getElementById("bio");
    const bioCounter = document.getElementById("bio-counter");

    function updateBioCounter() {
        if (!bio || !bioCounter) return;

        bioCounter.textContent = bio.value.length + " karakter";
    }

    if (bio) {
        bio.addEventListener("input", updateBioCounter);
        updateBioCounter();
    }

    // Menu sidebar untuk tampilan mobile
    const menuBtn = document.getElementById("menu-btn");
    const sidebar = document.getElementById("sidebar");

    if (menuBtn && sidebar) {
        menuBtn.addEventListener("click", function () {
            sidebar.classList.toggle("show");
        });
    }

    // Konfirmasi sebelum menyimpan
    const form = document.getElementById("profile-form");

    if (form) {
        form.addEventListener("submit", function (event) {
            const nama = document.getElementById("nama").value.trim();
            const email = document.getElementById("email").value.trim();

            if (!nama || !email) {
                event.preventDefault();
                alert("Nama dan email wajib diisi.");
            }
        });
    }

});
