document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("gallery-search");
    const searchBtn = document.getElementById("search-btn");
    const categoryContainer = document.getElementById("category-pills");
    const grid = document.getElementById("artworks-grid");
    const emptyState = document.getElementById("gallery-empty-state");
    const resultsCount = document.getElementById("results-count");
    const resetBtn = document.getElementById("reset-filter-btn");

    const modal = document.getElementById("art-preview-modal");
    const modalCloseBtn = document.getElementById("modal-close-btn");
    const modalDismissBtn = document.getElementById("modal-dismiss-btn");
    const modalImg = document.getElementById("modal-art-img");
    const modalTitle = document.getElementById("modal-art-title");
    const modalArtist = document.getElementById("modal-art-artist");
    const modalCategory = document.getElementById("modal-art-category");
    const modalMedium = document.getElementById("modal-art-medium");
    const modalYear = document.getElementById("modal-art-year");
    const modalDimension = document.getElementById("modal-art-dimension");
    const modalDesc = document.getElementById("modal-art-desc");
    const modalLoginBtn = document.getElementById("modal-login-btn");

    let categoryPills = [];
    let artCards = [];
    let currentCategory = "all";

    function imageUrl(path) {
        const image = String(path || "").trim();

        if (/^https?:\/\//i.test(image) || /^(assets|uploads)\//i.test(image)) {
            return image;
        }

        return "assets/images/karya/" + image.replace(/^\/+/, "");
    }

    function createArtworkCard(artwork) {
        const card = document.createElement("article");
        card.className = "art-card";
        card.dataset.id = String(artwork.id_karya);
        card.dataset.artist = String(artwork.nama_seniman || "Seniman Lumora");
        card.dataset.category = String(artwork.nama_kategori || "Tanpa kategori");
        card.dataset.desc = String(
            artwork.catatan_kurator || "Catatan Kurator belum tersedia."
        );
        card.dataset.dimension = String(artwork.dimensi_fisik || "-");
        card.dataset.image = imageUrl(artwork.gambar);
        card.dataset.medium = String(artwork.media_bahan || "-");
        card.dataset.title = String(artwork.judul || "");
        card.dataset.year = String(artwork.tahun_pembuatan || "-");

        const imageFrame = document.createElement("div");
        imageFrame.className = "art-image";

        const image = document.createElement("img");
        image.src = card.dataset.image;
        image.alt = card.dataset.title;
        imageFrame.appendChild(image);

        const approved = document.createElement("span");
        approved.className = "approved";
        const approvedIcon = document.createElement("span");
        approvedIcon.className = "material-symbols-outlined";
        approvedIcon.textContent = "check_circle";
        approved.appendChild(approvedIcon);
        approved.appendChild(document.createTextNode(" Approved"));
        imageFrame.appendChild(approved);

        const category = document.createElement("span");
        category.className = "art-category";
        category.textContent = card.dataset.category;
        imageFrame.appendChild(category);
        card.appendChild(imageFrame);

        const information = document.createElement("div");
        information.className = "art-info";

        const metadata = document.createElement("div");
        metadata.className = "art-meta";
        const artistName = document.createElement("span");
        artistName.textContent = card.dataset.artist;
        const year = document.createElement("span");
        year.textContent = card.dataset.year;
        metadata.appendChild(artistName);
        metadata.appendChild(year);
        information.appendChild(metadata);

        const title = document.createElement("h2");
        title.textContent = card.dataset.title;
        information.appendChild(title);

        const footer = document.createElement("div");
        footer.className = "art-footer";
        const medium = document.createElement("span");
        medium.textContent = card.dataset.medium;
        footer.appendChild(medium);

        const previewButton = document.createElement("button");
        previewButton.type = "button";
        previewButton.className = "open-preview-btn";
        previewButton.textContent = "Lihat Preview";
        const previewIcon = document.createElement("span");
        previewIcon.className = "material-symbols-outlined";
        previewIcon.textContent = "arrow_forward";
        previewButton.appendChild(previewIcon);
        footer.appendChild(previewButton);
        information.appendChild(footer);
        card.appendChild(information);

        card.addEventListener("click", function () {
            openModal(card);
        });

        previewButton.addEventListener("click", function (event) {
            event.stopPropagation();
            openModal(card);
        });

        return card;
    }

    function updateEmptyState(title, message) {
        emptyState.querySelector("h3").textContent = title;
        emptyState.querySelector("p").textContent = message;
        emptyState.classList.remove("hidden");
    }

    function filterArtworks() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        artCards.forEach(function (card) {
            const title = card.dataset.title.toLowerCase();
            const artist = card.dataset.artist.toLowerCase();
            const category = card.dataset.category;
            const matchesSearch = title.includes(query) || artist.includes(query);
            const matchesCategory =
                currentCategory === "all" || category === currentCategory;

            if (matchesSearch && matchesCategory) {
                card.classList.remove("hidden");
                card.style.display = "";
                visibleCount++;
            } else {
                card.classList.add("hidden");
                card.style.display = "none";
            }
        });

        if (visibleCount === 0) {
            updateEmptyState(
                "Karya tidak ditemukan",
                "Tidak ada karya seni yang cocok dengan kata kunci pencarian atau kategori yang dipilih."
            );
            resultsCount.textContent = "Menampilkan 0 Karya Terverifikasi";
        } else {
            emptyState.classList.add("hidden");
            resultsCount.textContent =
                "Menampilkan " + visibleCount +
                " Karya Terverifikasi (Status: Approved)";
        }
    }

    function openModal(card) {
        modalImg.src = card.dataset.image;
        modalImg.alt = card.dataset.title;
        modalTitle.textContent = card.dataset.title;
        modalArtist.textContent = card.dataset.artist;
        modalCategory.textContent = card.dataset.category;
        modalMedium.textContent = card.dataset.medium;
        modalYear.textContent = card.dataset.year;
        modalDimension.textContent = card.dataset.dimension;
        modalDesc.textContent = card.dataset.desc;
        const artworkId = card.dataset.id;
        modalLoginBtn.dataset.artworkId = artworkId;
        modalLoginBtn.href =
            "login.html?redirect=detail_karya.php&id=" +
            encodeURIComponent(artworkId);

        if (typeof window.lumoraDetailUrl === "function") {
            window.lumoraDetailUrl(artworkId)
                .then(function (url) {
                    if (modalLoginBtn.dataset.artworkId === artworkId) {
                        modalLoginBtn.href = url;
                    }
                })
                .catch(function (error) {
                    console.error("Gagal memeriksa akses detail karya.", error);
                });
        }

        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }

    function closeModal() {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }

    function renderCategoryFilters(artworks) {
        categoryContainer.replaceChildren();
        const categories = ["all"].concat(
            Array.from(new Set(artworks.map(function (artwork) {
                return String(artwork.nama_kategori || "Tanpa kategori");
            })))
        );

        categories.forEach(function (category) {
            const pill = document.createElement("button");
            pill.type = "button";
            pill.className = "category-pill" + (category === "all" ? " active" : "");
            pill.dataset.category = category;
            pill.textContent = category === "all" ? "Semua" : category;
            pill.addEventListener("click", function () {
                categoryPills.forEach(function (item) {
                    item.classList.remove("active");
                });
                pill.classList.add("active");
                currentCategory = category;
                filterArtworks();
            });
            categoryContainer.appendChild(pill);
        });

        categoryPills = Array.from(
            categoryContainer.querySelectorAll(".category-pill")
        );
    }

    searchInput.addEventListener("input", filterArtworks);
    searchBtn.addEventListener("click", filterArtworks);
    searchInput.addEventListener("keydown", function (event) {
        if (event.key === "Enter") {
            filterArtworks();
        }
    });

    resetBtn.addEventListener("click", function () {
        searchInput.value = "";
        currentCategory = "all";
        categoryPills.forEach(function (pill) {
            pill.classList.toggle("active", pill.dataset.category === "all");
        });
        filterArtworks();
    });

    modalCloseBtn.addEventListener("click", closeModal);
    modalDismissBtn.addEventListener("click", closeModal);
    modalLoginBtn.addEventListener("click", function (event) {
        if (
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            typeof window.lumoraDetailUrl !== "function"
        ) {
            return;
        }

        event.preventDefault();
        const detailLink = this;
        window.lumoraDetailUrl(detailLink.dataset.artworkId)
            .then(function (url) {
                window.location.assign(url);
            })
            .catch(function (error) {
                console.error("Gagal memeriksa akses detail karya.", error);
                window.location.assign(detailLink.href);
            });
    });

    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal();
        }
    });

    grid.replaceChildren();
    fetch("karya_publik.php", {
        headers: { "Accept": "application/json" }
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error("Permintaan karya publik gagal: " + response.status);
            }
            return response.json();
        })
        .then(function (artworks) {
            if (!Array.isArray(artworks)) {
                throw new Error("Respons karya publik tidak valid.");
            }

            renderCategoryFilters(artworks);
            artworks.forEach(function (artwork) {
                grid.appendChild(createArtworkCard(artwork));
            });
            artCards = Array.from(grid.querySelectorAll(".art-card"));

            grid.hidden = false;
            if (artworks.length === 0) {
                updateEmptyState(
                    "Belum ada karya terkurasi",
                    "Karya yang telah disetujui admin akan ditampilkan di sini."
                );
                resultsCount.textContent = "Menampilkan 0 Karya Terverifikasi";
            } else {
                filterArtworks();
            }
        })
        .catch(function (error) {
            console.error("Gagal memuat galeri publik.", error);
            grid.hidden = false;
            resultsCount.textContent = "Galeri tidak dapat dimuat.";
            updateEmptyState(
                "Karya gagal dimuat",
                "Galeri tidak dapat dimuat saat ini. Silakan muat ulang halaman."
            );
        });
});
