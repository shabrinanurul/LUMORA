const sessionStatusRequest = fetch("auth/status_sesi.php", {
    credentials: "same-origin",
    cache: "no-store",
    headers: { "Accept": "application/json" }
})
    .then(function (response) {
        if (!response.ok) {
            throw new Error("Status login tidak dapat diperiksa: " + response.status);
        }
        return response.json();
    })
    .then(function (status) {
        if (typeof status.authenticated !== "boolean") {
            throw new Error("Respons status login tidak valid.");
        }
        return status;
    });

window.lumoraDetailUrl = function (idKarya) {
    const artworkId = String(idKarya);

    if (!/^[1-9]\d*$/.test(artworkId)) {
        return Promise.reject(new Error("ID karya tidak valid."));
    }

    return sessionStatusRequest.then(function (status) {
        const detailUrl =
            "detail_karya.php?id=" + encodeURIComponent(artworkId);

        return status.authenticated
            ? detailUrl
            : "auth/login.html?redirect=detail_karya.php&id=" +
                  encodeURIComponent(artworkId);
    });
};

sessionStatusRequest
    .then(function (status) {
        if (!status.authenticated) {
            return;
        }

        const actions = document.querySelector(".site-header .nav-action");
        if (!actions) {
            return;
        }

        const loginLink = actions.querySelector(".login-link");
        const registerLink = actions.querySelector(".register-link");

        if (loginLink) {
            loginLink.href = "auth/logout.php";
            loginLink.textContent = "Logout";
        }

        if (registerLink) {
            registerLink.remove();
        }
    })
    .catch(function (error) {
        console.error("Gagal memuat status login untuk navigasi.", error);
    });
