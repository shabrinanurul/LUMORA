
const filterButtons = document.querySelectorAll(".filter-tab");

const artworkItems = document.querySelectorAll(".artwork-item");

const searchInput = document.getElementById("artworkSearch");

const emptyState = document.getElementById("emptyState");

let activeFilter = "all";


function filterArtwork() {

    const keyword = searchInput.value.toLowerCase();

    let visibleCount = 0;

    artworkItems.forEach(item => {

        const status = item.dataset.status;

        const content = item.textContent.toLowerCase();

        const matchStatus =
            activeFilter === "all" ||
            status === activeFilter;

        const matchSearch =
            content.includes(keyword);

        if (matchStatus && matchSearch) {

            item.style.display = "flex";

            visibleCount++;

        } else {

            item.style.display = "none";

        }

    });


    // Tampilkan pesan jika karya tidak ditemukan
    emptyState.style.display =
        visibleCount === 0 ? "block" : "none";

}


// FILTER STATUS
filterButtons.forEach(button => {

    button.addEventListener("click", function() {

        // Hapus class active dari semua tombol
        filterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        // Aktifkan tombol yang dipilih
        this.classList.add("active");

        // Ambil status filter
        activeFilter = this.dataset.filter;

        // Jalankan filter
        filterArtwork();

    });

});


// PENCARIAN KARYA
searchInput.addEventListener("input", filterArtwork);
