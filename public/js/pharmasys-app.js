document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("psSidebar");
    const toggleBtn = document.getElementById("sidebarToggleBtn");
    const backdrop = document.getElementById("sidebarBackdrop");

    if (toggleBtn && sidebar && backdrop) {
        toggleBtn.addEventListener("click", function () {
            sidebar.classList.toggle("show");
            backdrop.classList.toggle("d-none");
        });

        backdrop.addEventListener("click", function () {
            sidebar.classList.remove("show");
            backdrop.classList.add("d-none");
        });
    }
});
