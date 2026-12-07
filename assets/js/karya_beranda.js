document.addEventListener("DOMContentLoaded", function () {
    const grid = document.getElementById("home-curated-grid");
    const message = document.getElementById("home-curated-message");

    if (!grid || !message) {
        return;
    }

    function imageUrl(path) {
        const image = String(path || "").trim();

        if (/^https?:\/\//i.test(image) || /^(assets|uploads)\//i.test(image)) {
            return image;
        }

        return "assets/images/karya/" + image.replace(/^\/+/, "");
    }

    function addText(parent, tag, className, value) {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = value;
        parent.appendChild(element);
        return element;
    }

    function createArtworkCard(artwork) {
        const title = String(artwork.judul || "");
        const artist = String(artwork.nama_seniman || "Seniman Lumora");
        const category = String(artwork.nama_kategori || "Tanpa kategori");
        const year = String(artwork.tahun_pembuatan || "");
        const image = imageUrl(artwork.gambar);

        const card = document.createElement("article");
        card.className = "group flex flex-col bg-surface-container-lowest rounded-DEFAULT overflow-hidden shadow-sm transition-all duration-300 hover:shadow-md";

        const imageFrame = document.createElement("div");
        imageFrame.className = "relative w-full aspect-[4/3] bg-surface-container-low overflow-hidden";

        const artworkImage = document.createElement("img");
        artworkImage.src = image;
        artworkImage.alt = title;
        artworkImage.className = "w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105";
        imageFrame.appendChild(artworkImage);

        const categoryBadge = document.createElement("span");
        categoryBadge.className = "absolute top-space-sm left-space-sm px-2.5 py-1 bg-surface-container-lowest/95 text-on-surface font-label-sm text-label-sm rounded-DEFAULT uppercase tracking-wider font-semibold";
        categoryBadge.textContent = category;
        imageFrame.appendChild(categoryBadge);

        const approvedBadge = document.createElement("span");
        approvedBadge.className = "absolute top-space-sm right-space-sm inline-flex items-center gap-1 px-2.5 py-1 bg-surface-container-lowest/95 text-primary font-label-sm text-label-sm rounded-full font-semibold";
        approvedBadge.textContent = "Approved";
        imageFrame.appendChild(approvedBadge);
        card.appendChild(imageFrame);

        const content = document.createElement("div");
        content.className = "p-space-lg flex flex-col flex-1 justify-between gap-space-md";

        const details = document.createElement("div");
        details.className = "flex flex-col gap-space-xs";

        const metadata = document.createElement("div");
        metadata.className = "flex items-center justify-between";
        addText(metadata, "span", "font-label-sm text-label-sm uppercase tracking-wider text-secondary", "Katalog No. LUM-" + year + "-" + String(artwork.id_karya).padStart(3, "0"));
        addText(metadata, "span", "font-label-sm text-label-sm text-secondary", year);
        details.appendChild(metadata);

        addText(details, "h3", "font-headline-sm text-headline-sm italic text-on-surface group-hover:text-primary transition-colors", title);
        addText(details, "p", "font-body-md text-body-md text-on-surface font-medium", artist);
        content.appendChild(details);

        const action = document.createElement("div");
        action.className = "pt-space-sm";
        const previewButton = document.createElement("button");
        previewButton.type = "button";
        previewButton.className = "w-full inline-flex items-center justify-center gap-space-xs py-2.5 px-space-md bg-surface-container-low hover:bg-primary hover:text-on-primary text-on-surface font-label-lg text-label-lg rounded-DEFAULT transition-all duration-200";
        const previewIcon = document.createElement("span");
        previewIcon.className = "material-symbols-outlined text-[18px]";
        previewIcon.textContent = "visibility";
        previewButton.appendChild(previewIcon);
        previewButton.appendChild(document.createTextNode("Lihat Preview"));
        previewButton.addEventListener("click", function () {
            window.openArtworkModal(
                title,
                artist,
                String(artwork.media_bahan || "-"),
                String(artwork.catatan_kurator || "Catatan Kurator belum tersedia."),
                image,
                category,
                year,
                artwork.id_karya
            );
        });
        action.appendChild(previewButton);
        content.appendChild(action);
        card.appendChild(content);

        return card;
    }

    grid.replaceChildren();
    fetch("karya_publik.php?limit=3", {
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

            if (artworks.length === 0) {
                message.textContent = "Belum ada karya yang disetujui untuk ditampilkan.";
                message.hidden = false;
                message.classList.remove("hidden");
                return;
            }

            artworks.forEach(function (artwork) {
                grid.appendChild(createArtworkCard(artwork));
            });
            grid.hidden = false;
            grid.classList.remove("hidden");
        })
        .catch(function (error) {
            console.error("Gagal memuat karya terkurasi di beranda.", error);
            message.textContent = "Karya terkurasi tidak dapat dimuat saat ini.";
            message.hidden = false;
            message.classList.remove("hidden");
        });
});
