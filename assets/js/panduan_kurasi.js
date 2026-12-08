
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // FAQ ACCORDION
    // =====================================

    const faqButtons = document.querySelectorAll(".faq-toggle");

    faqButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const targetId = button.getAttribute("aria-controls");
            const target = document.getElementById(targetId);
            const icon = button.querySelector(".faq-icon");

            const isOpen = button.getAttribute("aria-expanded") === "true";

            // Tutup semua FAQ
            faqButtons.forEach(function (otherButton) {

                const otherId = otherButton.getAttribute("aria-controls");
                const otherAnswer = document.getElementById(otherId);
                const otherIcon = otherButton.querySelector(".faq-icon");

                otherButton.setAttribute("aria-expanded", "false");
                otherAnswer.hidden = true;

                if (otherIcon) {
                    otherIcon.style.transform = "rotate(0deg)";
                }

            });

            // Buka FAQ yang dipilih
            if (!isOpen) {

                button.setAttribute("aria-expanded", "true");
                target.hidden = false;

                if (icon) {
                    icon.style.transform = "rotate(180deg)";
                }

            }

        });

    });


    // =====================================
    // DOWNLOAD / PRINT PDF
    // =====================================

    const downloadBtn = document.getElementById("downloadPdfBtn");

    function printGuideAsPdf() {
        faqButtons.forEach(function (button) {
            const targetId = button.getAttribute("aria-controls");
            const answer = document.getElementById(targetId);

            answer.hidden = false;
        });

        window.print();
    }

    if (downloadBtn) {
        downloadBtn.addEventListener("click", printGuideAsPdf);
    }

    if (new URLSearchParams(window.location.search).get("unduh") === "pdf") {
        printGuideAsPdf();
    }

});
