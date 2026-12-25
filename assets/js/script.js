
// TaskFlow - Main JavaScript

document.addEventListener("DOMContentLoaded", () => {
    const search = document.getElementById("search");
    const filter = document.getElementById("filter");

    function filterTasks() {
        const query = search?.value.toLowerCase() || "";
        const status = filter?.value || "all";

        document.querySelectorAll(".task").forEach(task => {
            const title = task.dataset.title || "";
            const taskStatus = task.dataset.status || "";

            const matchesSearch = title.includes(query);
            const matchesStatus =
                status === "all" || status === taskStatus;

            task.style.display =
                matchesSearch && matchesStatus ? "flex" : "none";
        });
    }

    search?.addEventListener("input", filterTasks);
    filter?.addEventListener("change", filterTasks);
});
