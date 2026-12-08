
document.addEventListener("DOMContentLoaded", function () {

    const artworkImage = document.getElementById("artworkImage");
    const zoomBtn = document.getElementById("zoomBtn");
    const fullscreenBtn = document.getElementById("fullscreenBtn");
    const artworkPreview = document.getElementById("artworkPreview");
    const revisionFormToggle = document.getElementById("toggleRevisionForm");
    const revisionForm = document.getElementById("revisionForm");

    let isZoomed = false;

    // =====================================
    // ZOOM GAMBAR
    // =====================================

    if (zoomBtn && artworkImage) {
        zoomBtn.addEventListener("click", function () {

            isZoomed = !isZoomed;

            if (isZoomed) {
                artworkImage.style.transform = "scale(1.7)";
                artworkImage.style.cursor = "zoom-out";
                zoomBtn.innerHTML = `
                    <span class="material-symbols-outlined">zoom_out</span>
                    Perkecil
                `;
            } else {
                artworkImage.style.transform = "scale(1)";
                artworkImage.style.cursor = "default";
                zoomBtn.innerHTML = `
                    <span class="material-symbols-outlined">zoom_in</span>
                    Perbesar
                `;
            }

        });
    }

    // =====================================
    // FULLSCREEN GAMBAR
    // =====================================

    if (fullscreenBtn && artworkPreview) {
        fullscreenBtn.addEventListener("click", async function () {

            try {
                if (!document.fullscreenElement) {
                    await artworkPreview.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            } catch (error) {
                alert("Mode layar penuh tidak dapat dibuka pada browser ini.");
            }

        });
    }

    if (revisionFormToggle && revisionForm) {
        revisionFormToggle.addEventListener("click", function () {
            const isExpanded = revisionFormToggle.getAttribute("aria-expanded") === "true";
            revisionFormToggle.setAttribute("aria-expanded", String(!isExpanded));
            revisionForm.hidden = isExpanded;

            if (!isExpanded) {
                revisionForm.querySelector("select").focus();
            }
        });
    }

});
