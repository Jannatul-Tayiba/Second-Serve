// Small helpers shared by every page
(function () {


// 1. After a normal form is sent, the submit button shows a spinner.
//    This also stops a double click from sending the form twice.
document.addEventListener("submit", function (event) {

    // Fetch forms and forms with a browser check already stopped the event
    if (event.defaultPrevented) {
        return;
    }

    const form = event.target;

    const button = form.querySelector("button[type='submit']:not([data-no-loading])");

    if (!button) {
        return;
    }

    // Wait one moment so the form data is collected before the button is disabled
    setTimeout(function () {

        button.dataset.originalHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Please wait...';

    }, 0);
});

// If the person comes back with the browser Back button, make the button normal again
window.addEventListener("pageshow", function (event) {

    if (!event.persisted) {
        return;
    }

    document.querySelectorAll("button[data-original-html]").forEach(function (button) {
        button.disabled = false;
        button.innerHTML = button.dataset.originalHtml;
    });
});

// 2. Success messages fade away after a few seconds
document.querySelectorAll(".alert-success").forEach(function (alertBox) {

    setTimeout(function () {

        alertBox.style.transition = "opacity 0.5s ease";
        alertBox.style.opacity = "0";

        setTimeout(function () {
            alertBox.remove();
        }, 500);

    }, 6000);
});

// 3. The navbar button of the page you are on gets the "active" look
const currentPage = window.location.pathname.split("/").pop();

document.querySelectorAll(".navbar a.btn[href]").forEach(function (link) {

    const target = link.getAttribute("href").split("?")[0].split("/").pop();

    if (target !== "" && target === currentPage) {
        link.classList.add("active");
    }
});

})();
