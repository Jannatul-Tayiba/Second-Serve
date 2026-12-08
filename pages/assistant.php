<?php

session_start();

// Only logged-in donors and recipients can use the assistant
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION["user_role"] ?? "";

if ($role === "admin") {
    header("Location: admin-dashboard.php");
    exit;
}

if ($role !== "donor" && $role !== "recipient") {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Csrf.php';
require_once __DIR__ . '/../classes/Donation.php';
require_once __DIR__ . '/../includes/helpers.php';

$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);

$categories = $donation->getCategories();

// The "Back" button depends on the role
if ($role === "donor") {
    $homeLink = "dashboard.php";
    $homeText = "Dashboard";
} else {
    $homeLink = "find-food.php";
    $homeText = "Find Food";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Food Rescue Assistant | Second Serve</title>

    <?= Csrf::meta() ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light" data-role="<?= htmlspecialchars($role) ?>">

    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container">

            <a class="navbar-brand fw-bold"
               href="../index.php">
                Second Serve
            </a>

            <div class="ms-auto d-flex flex-wrap gap-2">

                <a href="<?= $homeLink ?>"
                   class="btn btn-outline-light btn-sm">
                    <?= $homeText ?>
                </a>

                <a href="notifications.php"
                   class="btn btn-outline-light btn-sm">
                    Notifications
                </a>

                <a href="profile.php"
                   class="btn btn-outline-light btn-sm">
                    My Profile
                </a>

                <a href="../logout.php"
                   class="btn btn-light btn-sm">
                    Logout
                </a>

            </div>

        </div>

    </nav>


    <header class="page-band">

        <div class="container">

            <div class="d-flex flex-wrap align-items-center gap-3">

                <span class="band-icon"><?= icon('sparkle', 28) ?></span>

                <div>
                    <h1 class="band-title">Food Rescue Assistant</h1>

                    <p class="band-text mb-0">
                        <?php if ($role === "recipient"): ?>
                            Tell the assistant what you need. It checks the real food that is available
                            and suggests what to rescue first. You confirm every request yourself.
                        <?php else: ?>
                            See which of your donations needs attention first.
                            The assistant only gives advice, you decide what to do.
                        <?php endif; ?>
                    </p>
                </div>

                <span id="engineBadge" class="badge bg-light text-dark ms-lg-auto">Suggestions only</span>

            </div>

        </div>

    </header>


    <div class="container py-4">

        <?php if ($role === "recipient"): ?>

            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <form id="assistantForm" class="row g-2">

                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="message">What do you need?</label>
                            <input type="text"
                                   id="message"
                                   class="form-control form-control-lg"
                                   maxlength="200"
                                   placeholder="For example: food for 4 people near Zindabazar">
                        </div>

                        <div class="col-8 col-lg-4">
                            <label class="form-label" for="category">Category (optional)</label>
                            <select id="category" class="form-select form-select-lg">

                                <option value="0">Any category</option>

                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>">
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="col-4 col-lg-2 d-flex align-items-end">
                            <button type="submit"
                                    id="assistantButton"
                                    class="btn btn-success btn-lg w-100"
                                    data-no-loading>
                                Ask
                            </button>
                        </div>

                    </form>

                    <div class="mt-3 d-flex flex-wrap gap-2">

                        <span class="text-muted small align-self-center">Try:</span>

                        <button type="button" class="btn btn-sm btn-outline-secondary example-chip"
                                data-text="food for 4 people near Zindabazar">
                            Food for 4 people near Zindabazar
                        </button>

                        <button type="button" class="btn btn-sm btn-outline-secondary example-chip"
                                data-text="fresh bread or cake">
                            Fresh bread or cake
                        </button>

                        <button type="button" class="btn btn-sm btn-outline-secondary example-chip"
                                data-text="what should be rescued first today?">
                            What should be rescued first?
                        </button>

                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="mb-4">
                <button type="button"
                        id="assistantButton"
                        class="btn btn-success"
                        data-no-loading>
                    Refresh priorities
                </button>
            </div>

        <?php endif; ?>

        <div id="understood" class="text-muted small mb-2"></div>

        <div id="results" aria-live="polite"></div>

    </div>


    <script>
        const role = document.body.dataset.role;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        const resultsBox = document.getElementById("results");
        const understoodBox = document.getElementById("understood");
        const engineBadge = document.getElementById("engineBadge");
        const button = document.getElementById("assistantButton");

        // The number of people the assistant understood (used as the default quantity)
        let peopleHint = 1;

        // Make an element with a class and text (textContent keeps the page safe)
        function make(tag, className, text) {

            const node = document.createElement(tag);

            if (className) {
                node.className = className;
            }

            if (text !== undefined) {
                node.textContent = text;
            }

            return node;
        }

        // The badge of a priority
        function priorityBadge(priority) {

            if (priority === "urgent") {
                return make("span", "badge bg-danger", "Urgent");
            }

            if (priority === "soon") {
                return make("span", "badge bg-warning text-dark", "Expiring soon");
            }

            return make("span", "badge bg-success", "Fresh");
        }

        // The "Confirm request" part of a card: the person decides, not the AI
        function confirmBox(item) {

            const box = make("div", "confirm-box");

            const label = make("label", "form-label small mb-1", "Portions you want");
            box.appendChild(label);

            const row = make("div", "d-flex gap-2");

            const qty = make("input", "form-control form-control-sm");
            qty.type = "number";
            qty.min = "1";
            qty.max = String(item.portions_available);
            qty.value = String(Math.max(1, Math.min(peopleHint, item.portions_available)));
            qty.style.maxWidth = "90px";

            const confirmButton = make("button", "btn btn-success btn-sm flex-fill", "Confirm request");
            confirmButton.type = "button";

            row.appendChild(qty);
            row.appendChild(confirmButton);
            box.appendChild(row);

            const result = make("div", "small mt-2");
            box.appendChild(result);

            confirmButton.addEventListener("click", async function () {

                const formData = new FormData();
                formData.append("csrf_token", csrfToken);
                formData.append("donation_id", String(item.id));
                formData.append("quantity", qty.value);
                formData.append("message", "Requested through the Food Rescue Assistant");

                confirmButton.disabled = true;
                confirmButton.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';

                result.textContent = "";

                try {

                    const response = await fetch("../api/requests.php", {
                        method: "POST",
                        body: formData
                    });

                    const answer = await response.json();

                    if (!response.ok || !answer.success) {
                        throw new Error(answer.message || "Request failed.");
                    }

                    result.className = "small mt-2 text-success";
                    result.textContent = answer.message;
                    confirmButton.textContent = "Requested";

                } catch (error) {

                    result.className = "small mt-2 text-danger";
                    result.textContent = error.message;

                    confirmButton.disabled = false;
                    confirmButton.textContent = "Confirm request";
                }
            });

            return box;
        }

        // A card for one food suggestion (recipient)
        function suggestionCard(item) {

            const column = make("div", "col-md-6");
            const card = make("div", "card shadow-sm border-0 h-100");
            const body = make("div", "card-body");

            const top = make("div", "d-flex justify-content-between align-items-start gap-2 mb-2");
            top.appendChild(make("h5", "fw-bold mb-0", item.food_name));
            top.appendChild(priorityBadge(item.priority));
            body.appendChild(top);

            body.appendChild(make("p", "text-muted small mb-2",
                item.category + " | " + item.portions_available + " portions | " + item.location));

            body.appendChild(make("p", "mb-2", "Time left: " + item.time_left));

            if (item.reasons.length > 0) {

                const list = make("ul", "small ps-3 mb-3");

                item.reasons.forEach(function (reason) {
                    list.appendChild(make("li", "", reason));
                });

                body.appendChild(list);
            }

            body.appendChild(confirmBox(item));

            card.appendChild(body);
            column.appendChild(card);

            return column;
        }

        // A card for one donation (donor)
        function priorityCard(item) {

            const column = make("div", "col-md-6");
            const card = make("div", "card shadow-sm border-0 h-100");
            const body = make("div", "card-body");

            const top = make("div", "d-flex justify-content-between align-items-start gap-2 mb-2");
            top.appendChild(make("h5", "fw-bold mb-0", item.food_name));
            top.appendChild(priorityBadge(item.priority));
            body.appendChild(top);

            body.appendChild(make("p", "text-muted small mb-2",
                item.category + " | " + item.portions_left + " portions left | " + item.location));

            body.appendChild(make("p", "mb-2",
                "Time left: " + item.time_left + " | Pending requests: " + item.pending_requests));

            body.appendChild(make("p", "small mb-3", item.advice));

            const link = make("a", "btn btn-outline-success btn-sm", "Manage Requests");
            link.setAttribute("href", "manage-requests.php");
            body.appendChild(link);

            card.appendChild(body);
            column.appendChild(card);

            return column;
        }

        // The AI's answer and the tools it used
        function aiAnswerBlock(data) {

            const block = make("div", "assistant-answer mb-3");

            block.appendChild(make("div", "answer-label", "Assistant"));
            block.appendChild(make("p", "mb-2", data.answer));

            if (data.trace && data.trace.length > 0) {

                const chips = make("div", "d-flex flex-wrap gap-2");

                data.trace.forEach(function (step) {

                    let args = JSON.stringify(step.arguments);

                    if (args.length > 60) {
                        args = args.slice(0, 57) + "...";
                    }

                    chips.appendChild(make("span", "trace-chip", step.tool + " " + args));
                });

                block.appendChild(make("div", "small text-muted mb-1",
                    data.tools_via === "mcp"
                        ? "Tools the assistant used, through MCP:"
                        : "Tools the assistant used:"));
                block.appendChild(chips);
            }

            return block;
        }

        // Show the answer of the API
        function showResult(data) {

            resultsBox.innerHTML = "";
            understoodBox.textContent = "";

            if (data.mode === "recipient") {

                const isAi = data.engine === "agentic-ai";

                engineBadge.textContent = isAi ? "Agentic AI" : "Rule-based";
                engineBadge.className = isAi ? "badge bg-warning text-dark ms-lg-auto" : "badge bg-light text-dark ms-lg-auto";

                peopleHint = 1;

                if (data.fallback_reason) {
                    resultsBox.appendChild(make("div", "alert alert-info", data.fallback_reason));
                }

                if (isAi) {

                    resultsBox.appendChild(aiAnswerBlock(data));

                } else {

                    peopleHint = Math.max(1, data.understood.people || 1);

                    const parts = [];

                    if (data.understood.people > 0) {
                        parts.push(data.understood.people + " people");
                    }

                    if (data.understood.category) {
                        parts.push("category: " + data.understood.category);
                    }

                    if (data.understood.keywords.length > 0) {
                        parts.push("words: " + data.understood.keywords.join(", "));
                    }

                    understoodBox.textContent = parts.length > 0
                        ? "I understood: " + parts.join(" | ")
                        : "I did not find a number, category or place in your message.";

                    if (data.note) {
                        resultsBox.appendChild(make("div", "alert alert-info", data.note));
                    }
                }

                if (data.suggestions.length === 0 && isAi) {
                    resultsBox.appendChild(make("div", "text-muted", "No matching food to suggest right now."));
                }

                const row = make("div", "row g-3");

                data.suggestions.forEach(function (item) {
                    row.appendChild(suggestionCard(item));
                });

                resultsBox.appendChild(row);

            } else {

                engineBadge.textContent = "Rule-based";

                understoodBox.textContent =
                    data.summary.available + " available donation(s), " +
                    data.summary.urgent + " urgent, " +
                    data.summary.pending_requests + " pending request(s).";

                if (data.items.length === 0) {
                    resultsBox.appendChild(make("div", "alert alert-info",
                        "You have no available donations right now."));
                    return;
                }

                const row = make("div", "row g-3");

                data.items.forEach(function (item) {
                    row.appendChild(priorityCard(item));
                });

                resultsBox.appendChild(row);
            }
        }

        // Ask the assistant (Fetch, no page reload)
        async function askAssistant() {

            const formData = new FormData();
            formData.append("csrf_token", csrfToken);

            if (role === "recipient") {
                formData.append("message", document.getElementById("message").value);
                formData.append("category", document.getElementById("category").value);
            }

            const oldText = button.textContent;

            // Loading indicator
            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-1"></span>Thinking...';

            try {

                const response = await fetch("../api/assistant.php", {
                    method: "POST",
                    body: formData
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Request failed.");
                }

                showResult(result.data);

            } catch (error) {

                resultsBox.innerHTML = "";
                resultsBox.appendChild(make("div", "alert alert-danger", error.message));

            } finally {

                button.disabled = false;
                button.textContent = oldText;
            }
        }

        if (role === "recipient") {

            document.getElementById("assistantForm").addEventListener("submit", function (event) {
                event.preventDefault();
                askAssistant();
            });

            document.querySelectorAll(".example-chip").forEach(function (chip) {
                chip.addEventListener("click", function () {
                    document.getElementById("message").value = chip.dataset.text;
                    askAssistant();
                });
            });

        } else {

            button.addEventListener("click", askAssistant);

            // Donors see their priorities as soon as the page opens
            askAssistant();
        }
    </script>

    <script src="../assets/js/script.js"></script>

</body>
</html>
