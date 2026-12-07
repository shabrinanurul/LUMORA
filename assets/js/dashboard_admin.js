
document.addEventListener("DOMContentLoaded", function () {
    const dateElement = document.getElementById("live-date");

    if (dateElement) {
        const today = new Date();

        dateElement.textContent = today.toLocaleDateString("id-ID", {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }
});
