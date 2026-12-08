(function () {



document.addEventListener("submit", function (event) {

    if (event.defaultPrevented) {
        return;
    }

    const form = event.target;

    const button = form.querySelector("button[type='submit']:not([data-no-loading])");

    if (!button) {
        return;
    }

    setTimeout(function () {

        button.dataset.originalHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Please wait...';

    }, 0);
});

window.addEventListener("pageshow", function (event) {

    if (!event.persisted) {
        return;
    }

    document.querySelectorAll("button[data-original-html]").forEach(function (button) {
        button.disabled = false;
        button.innerHTML = button.dataset.originalHtml;
    });
});

document.querySelectorAll(".alert-success").forEach(function (alertBox) {

    setTimeout(function () {

        alertBox.style.transition = "opacity 0.5s ease";
        alertBox.style.opacity = "0";

        setTimeout(function () {
            alertBox.remove();
        }, 500);

    }, 6000);
});

const currentPage = window.location.pathname.split("/").pop();

document.querySelectorAll(".navbar a.btn[href]").forEach(function (link) {

    const target = link.getAttribute("href").split("?")[0].split("/").pop();

    if (target !== "" && target === currentPage) {
        link.classList.add("active");
    }
});

})();
