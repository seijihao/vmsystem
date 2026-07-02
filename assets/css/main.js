document.addEventListener("DOMContentLoaded", function () {

    console.log("Main JS Loaded");

    /* ================= SIDEBAR TOGGLE ================= */
    const toggleBtn = document.getElementById("toggleBtn");
    const sidebar = document.getElementById("sidebar");

    if (toggleBtn && sidebar) {

        if (localStorage.getItem("sidebarCollapsed") === "true") {
            sidebar.classList.add("collapsed");
        }

        toggleBtn.addEventListener("click", function () {
            console.log("Toggle Clicked");

            sidebar.classList.toggle("collapsed");

            localStorage.setItem(
                "sidebarCollapsed",
                sidebar.classList.contains("collapsed")
            );
        });
    }



});