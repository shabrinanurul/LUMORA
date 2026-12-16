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

    var authPathIndex = currentLocation.pathname.lastIndexOf("/auth/");
    var appPath = authPathIndex >= 0
        ? currentLocation.pathname.substring(authPathIndex + 1)
        : decodeURIComponent(currentLocation.pathname.split("/").pop() || "index.html");
    var target = new URL(appPath.split("/").map(encodeURIComponent).join("/"), projectUrl);
    target.search = currentLocation.search;
    target.hash = currentLocation.hash;

    window.location.replace(target.href);
})();
