document.querySelectorAll(".feedback-box").forEach(function (box) {

    const toggle = box.querySelector(".feedback-toggle");
    const form = box.querySelector(".feedback-form");
    const messageBox = box.querySelector(".feedback-message");

    if (!toggle || !form) {
        return;
    }

    toggle.addEventListener("click", function () {
        form.classList.toggle("d-none");
    });

    form.addEventListener("submit", async function (event) {

        event.preventDefault();

        const rating = form.querySelector("[name='rating']").value;

        if (rating === "") {
            messageBox.textContent = "Please choose a rating.";
            messageBox.className = "feedback-message small mt-2 text-danger";
            return;
        }

        const button = form.querySelector("button[type='submit']");

        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        messageBox.textContent = "";

        try {

            const response = await fetch("../api/submit-feedback.php", {
                method: "POST",
                body: new FormData(form)
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Request failed.");
            }

            box.innerHTML =
                '<span class="text-success small">Thank you for your feedback!</span>';

        } catch (error) {

            messageBox.textContent = error.message;
            messageBox.className = "feedback-message small mt-2 text-danger";

            button.disabled = false;
            button.textContent = "Submit Feedback";
        }
    });
});