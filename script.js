document.addEventListener("DOMContentLoaded", () => {
    
    // 1. Password Match Validation Layer (Runs on register.php)
    const password = document.getElementById("password");
    const confirmPassword = document.getElementById("confirm_password");
    const matchMsg = document.getElementById("pass-match-msg");

    if (password && confirmPassword && matchMsg) {
        const checkMatch = () => {
            if (confirmPassword.value === "") {
                matchMsg.textContent = "";
            } else if (password.value === confirmPassword.value) {
                matchMsg.textContent = "Passwords align perfectly.";
                matchMsg.style.color = "#2ecc71";
            } else {
                matchMsg.textContent = "Passwords do not match.";
                matchMsg.style.color = "#e50914";
            }
        };
        password.addEventListener("input", checkMatch);
        confirmPassword.addEventListener("input", checkMatch);
    }

    // 2. High-Utility Live Database Filter Search Engine (Runs on dashboard.php)
    const dbSearchInput = document.getElementById("dbSearchInput");
    const searchItems = document.querySelectorAll(".search-item");
    const noResultsMsg = document.getElementById("noResultsMsg");

    if (dbSearchInput) {
        dbSearchInput.addEventListener("input", (e) => {
            const query = e.target.value.toLowerCase().trim();
            let visibleCount = 0;

            searchItems.forEach(item => {
                const title = item.getAttribute("data-title") || "";
                const genre = item.getAttribute("data-genre") || "";
                const director = item.getAttribute("data-director") || "";

                // Match query terms across multiple fields
                if (title.includes(query) || genre.includes(query) || director.includes(query)) {
                    item.style.display = "flex"; // Keep grid architecture intact
                    visibleCount++;
                } else {
                    item.style.display = "none";
                }
            });

            // Toggle no results fallback box dynamically
            if (visibleCount === 0) {
                noResultsMsg.style.display = "block";
            } else {
                noResultsMsg.style.display = "none";
            }
        });
    }
});
