# AI Log

This file records how I used AI tools in this project. For each big feature I write the prompt, what the AI gave me, and what I changed and why.

## 1. Project analysis
- **Prompt:** I uploaded my proposal, technical document and source code to Claude and asked it to check which features are done, incomplete or pending.
- **AI gave:** A list of completed and missing features, and differences between the document and the code.
- **What I changed and why:** I decided to keep Bootstrap because my teacher requires Bootstrap or Tailwind and my code already uses it. I also decided to rename the project from SharePlate to Second Serve.

## 2. Database schema fix
- **Prompt:** Asked Claude to compare my exported database with the technical document.
- **AI gave:** SQL to add `max_safe_hours` to `categories`, the `cancelled` status, and the `feedback` table.
- **What I changed and why:** I copied the database to `second_serve`. I removed user, donation and request data from `schema.sql` so no email or password hash goes on GitHub. I removed the old AUTO_INCREMENT numbers so a fresh import starts from 1. I added `CREATE DATABASE` so setup works with one import.

## 3. Renaming SharePlate to Second Serve
- **Prompt:** Asked how to change the project name everywhere.
- **AI gave:** Steps to use VS Code Replace in Files.
- **What I changed and why:** I turned on Match Case so `shareplate_db` was not changed by mistake, then checked the pages in my browser.

## 4. Profile page (edit info and change password)
- **Prompt:** Asked Claude to build the profile page for donors and recipients, with form checks and safe password change.
- **AI gave:** `findById`, `updateProfile` and `updatePassword` in `User.php`, the full `profile.php`, and profile links on the dashboard and find-food page.
- **What I changed and why:** [Write what you tested or changed, for example: I tested a wrong current password and a short new password. I checked in phpMyAdmin that the new password is saved as a hash.]

## 5. My Requests page and cancel request
- **Prompt:** Asked Claude to build the My Requests page so a recipient can see request status and cancel a pending request without reloading.
- **AI gave:** Two new functions in `DonationRequest.php`, the new `api/cancel-request.php`, the full `my-requests.php`, and a link on the find-food page.
- **What I changed and why:** [Write what you tested, for example: I tried cancelling an approved request to check it is refused, and checked the status in phpMyAdmin.]
  
## 6. Search, category filter and pagination on Find Food
- **Prompt:** Asked Claude to add search by name, category and location, a category filter, and pagination with 10 items per page on the Find Food page.
- **AI gave:** Four new functions in `Donation.php` (`getCategories`, `buildAvailableFilter`, `countAvailableDonations`, `searchAvailableDonations`) and a new `find-food.php`.

## 7. Freshness Guard (safe time rule and live countdown)
- **Prompt:** Asked Claude to add the Freshness Guard from my proposal: reject an expiry time longer than the category's safe hours, and show a live countdown on food cards.
- **AI gave:** `checkFreshness()` in `Donation.php`, the check in add and edit donation, a countdown script on the Find Food page, and a timezone fix in `database.php`.
  
**What I changed and why:** The edit page counts the safe time from `created_at` so a donor cannot extend the expiry by editing. I set both PHP and MySQL to Bangladesh time so the hours are calculated correctly. [Write what you tested, for example: I tried Cooked Food with a 6 hour expiry and got the error.]
- **What I changed and why:** The old search only hid cards in the browser, so it would only search the current page after pagination. I replaced it with a server-side search using a GET form. [Write what you tested, for example: I added 12 test rows to check page 2 and the "no results" message.]

## 7. Freshness Guard (safe time rule and live countdown)
- **Prompt:** Asked Claude to add the Freshness Guard from my proposal: reject an expiry time longer than the category's safe hours, and show a live countdown on food cards.
- **AI gave:** `checkFreshness()` in `Donation.php`, the check in add and edit donation, a countdown script on the Find Food page, and a timezone fix in `database.php`.
- **What I changed and why:** The edit page counts the safe time from `created_at` so a donor cannot extend the expiry by editing. I set both PHP and MySQL to Bangladesh time so the hours are calculated correctly. [Write what you tested, for example: I tried Cooked Food with a 6 hour expiry and got the error.]
  
## Features built without AI
- [To be decided and written here before submission.]
