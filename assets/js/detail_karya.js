// Lightbox & Exhibition Micro-Interactions

const interactiveBox = document.getElementById('artworkInteractiveBox');
const fullscreenTrigger = document.getElementById('viewFullscreenBtn');
const lightbox = document.getElementById('galleryLightbox');
const closeBtn = document.getElementById('closeLightboxBtn');

// Fungsi membuka lightbox
function openExhibitionModal() {
    if (lightbox) {
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');

        document.body.style.overflow = 'hidden';
    }
}

// Fungsi menutup lightbox
function closeExhibitionModal() {
    if (lightbox) {
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');

        document.body.style.overflow = '';
    }
}

// Event klik pada gambar lukisan
if (interactiveBox) {
    interactiveBox.addEventListener('click', openExhibitionModal);
}

// Event klik tombol fullscreen
if (fullscreenTrigger) {
    fullscreenTrigger.addEventListener('click', openExhibitionModal);
}

// Event klik tombol tutup
if (closeBtn) {
    closeBtn.addEventListener('click', closeExhibitionModal);
}

// Menutup lightbox menggunakan tombol Escape
window.addEventListener('keydown', (e) => {
    if (
        e.key === 'Escape' &&
        lightbox &&
        !lightbox.classList.contains('hidden')
    ) {
        closeExhibitionModal();
    }
});


// Membuka gambar dalam tampilan besar
function openLightbox(imageSrc) {
    document.getElementById("lightbox").style.display = "flex";
    document.getElementById("lightbox-image").src = imageSrc;
}

// Menutup tampilan gambar
function closeLightbox() {
    document.getElementById("lightbox").style.display = "none";
}

// Menutup gambar jika area luar gambar diklik
document.getElementById("lightbox").addEventListener("click", function(event) {
    if (event.target === this) {
        closeLightbox();
    }
});
