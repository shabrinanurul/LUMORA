(function () {
    var projectUrl = "http://localhost/Project%20RPL/";
    var projectLocation = new URL(projectUrl);
    var currentLocation = new URL(window.location.href);

    if (
        currentLocation.origin === projectLocation.origin &&
        currentLocation.pathname.indexOf(projectLocation.pathname) === 0
    ) {
        return;
    }

    var fileName = decodeURIComponent(
        currentLocation.pathname.split("/").pop() || "beranda.html"
    );
    var target = new URL(encodeURIComponent(fileName), projectUrl);
    target.search = currentLocation.search;
    target.hash = currentLocation.hash;

    window.location.replace(target.href);
})();
