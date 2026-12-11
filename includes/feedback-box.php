<?php
// Feedback box for one completed donation.
// The page that includes this file must set:
//   $feedbackDonationId  (the donation id)
//   $feedbackGiven       (true if this user already gave feedback)
?>

<div class="feedback-box mt-3">

    <?php if ($feedbackGiven): ?>

        <span class="text-success small">
            Thank you! You already gave feedback for this food.
        </span>

    <?php else: ?>

        <button type="button"
                class="btn btn-outline-primary btn-sm feedback-toggle">
            Give Feedback
        </button>

        <form class="feedback-form d-none mt-2">
                        <?= Csrf::field() ?>

            <input type="hidden"
                   name="donation_id"
                   value="<?= (int) $feedbackDonationId ?>">

            <div class="mb-2">
                <label class="form-label small mb-1">Rating</label>

                <select name="rating"
                        class="form-select form-select-sm">
                    <option value="">Choose...</option>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Okay</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Very poor</option>
                </select>
            </div>

            <div class="mb-2">
                <textarea name="comment"
                          class="form-control form-control-sm"
                          rows="2"
                          maxlength="500"
                          placeholder="Write a short comment or suggestion (optional)"></textarea>
            </div>

            <button type="submit"
                    class="btn btn-primary btn-sm">
                Submit Feedback
            </button>

        </form>

        <div class="feedback-message small mt-2"></div>

    <?php endif; ?>

</div>