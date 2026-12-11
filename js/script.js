function setActiveNavigation() {
    const current = window.location.pathname.split("/").pop() || "index.php";
    document.querySelectorAll(".nav-links a").forEach((link) => {
        const href = link.getAttribute("href");
        if (href && href.split("/").pop() === current) link.classList.add("active");
    });
}

function initializeMobileNavigation() {
    const menu = document.querySelector(".nav-links");
    if (!menu) return;

    let toggle = document.querySelector(".nav-toggle");
    if (!toggle) {
        toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "nav-toggle";
        toggle.setAttribute("aria-expanded", "false");
        toggle.setAttribute("aria-controls", "primary-menu");
        toggle.setAttribute("aria-label", "Open navigation");
        toggle.innerHTML = "<span></span><span></span><span></span>";
        menu.parentElement.insertBefore(toggle, menu);
        menu.id = "primary-menu";
    }

    toggle.addEventListener("click", () => {
        const isOpen = menu.classList.toggle("open");
        toggle.setAttribute("aria-expanded", String(isOpen));
        toggle.setAttribute("aria-label", isOpen ? "Close navigation" : "Open navigation");
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            menu.classList.remove("open");
            toggle.setAttribute("aria-expanded", "false");
        }
    });
}

document.addEventListener("DOMContentLoaded", () => {
    setActiveNavigation();
    initializeMobileNavigation();
});

document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".password-toggle").forEach((toggle) => {
        toggle.addEventListener("click", () => {
            const field = document.getElementById(toggle.getAttribute("aria-controls"));
            if (!field) return;

            const showing = field.type === "text";
            field.type = showing ? "password" : "text";
            toggle.textContent = showing ? "Show" : "Hide";
            toggle.setAttribute("aria-label", showing ? "Show password" : "Hide password");
        });
    });
});

document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("a[href*='delete-']").forEach((link) => {
        link.addEventListener("click", (event) => {
            event.preventDefault();
            const targetUrl = link.href;
            const overlay = document.createElement("div");
            overlay.className = "confirm-modal-backdrop";
            overlay.innerHTML =
                '<div class="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title">' +
                '<span class="confirm-modal-icon" aria-hidden="true">!</span>' +
                '<h2 id="confirm-title">Delete this record?</h2>' +
                '<p>This action cannot be undone.</p>' +
                '<div class="confirm-modal-actions">' +
                '<button type="button" class="confirm-cancel">Cancel</button>' +
                '<button type="button" class="confirm-delete">Delete</button>' +
                '</div></div>';
            document.body.appendChild(overlay);
            overlay.querySelector(".confirm-cancel").addEventListener("click", () => overlay.remove());
            overlay.querySelector(".confirm-delete").addEventListener("click", () => { window.location.href = targetUrl; });
            overlay.addEventListener("click", (clickEvent) => {
                if (clickEvent.target === overlay) overlay.remove();
            });
            overlay.querySelector(".confirm-cancel").focus();
        });
    });
});