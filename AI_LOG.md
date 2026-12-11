# AI Log

This file records how I used AI tools in this project. For each big feature I write the prompt, what the AI gave me, and what I changed and why.

# AI Log

This file records how I used AI tools during the development of Second Serve. It includes the prompts, AI-generated assistance, and the changes I made.

## 1. Project Analysis

- **Prompt:** I uploaded my project proposal, technical documentation, and source code to Claude and asked it to identify completed, incomplete, and pending features.
- **AI Gave:** A list of completed and missing features and differences between the documentation and source code.
- **What I Changed and Why:** I decided to keep Bootstrap because my existing code already uses it and it meets the project requirements. I also renamed the project from SharePlate to Second Serve.

## 2. Database Schema Fix

- **Prompt:** Asked Claude to compare my exported database with the technical documentation.
- **AI Gave:** SQL changes to add `max_safe_hours` to the `categories` table, the `cancelled` status, and the `feedback` table.
- **What I Changed and Why:** I prepared a clean database schema named `second_serve`. I removed existing user, donation, and request records so personal data would not be uploaded to GitHub. I also added the database creation statement so the schema can be imported easily.

## 3. Renaming SharePlate to Second Serve

- **Prompt:** Asked Claude how to change the project name throughout the project.
- **AI Gave:** Steps to use VS Code Replace in Files.
- **What I Changed and Why:** I used Match Case to avoid accidentally changing database names such as `shareplate_db`. I then checked the updated project in the browser.

## 4. Profile Page (Edit Information and Change Password)

- **Prompt:** Asked Claude to create a profile page for donors and recipients with form validation and secure password changing.
- **AI Gave:** The `findById`, `updateProfile`, and `updatePassword` functions in `User.php`, the `profile.php` page, and profile links on relevant pages.
- **What I Changed and Why:** I reviewed the generated code and used the profile functionality within the existing project structure.

## 5. My Requests Page and Cancel Request

- **Prompt:** Asked Claude to create a My Requests page where recipients can view request statuses and cancel pending requests without reloading the page.
- **AI Gave:** Functions in `DonationRequest.php`, the `api/cancel-request.php` endpoint, the `my-requests.php` page, and a link from the Find Food page.
- **What I Changed and Why:** I used the generated functionality to manage recipient requests and added the cancellation feature for pending requests.

## 6. Search, Category Filter, and Pagination on Find Food

- **Prompt:** Asked Claude to add search by food name and location, category filtering, and pagination with 10 items per page.
- **AI Gave:** The `getCategories`, `buildAvailableFilter`, `countAvailableDonations`, and `searchAvailableDonations` functions in `Donation.php`, along with changes to `find-food.php`.
- **What I Changed and Why:** I used these functions to organize the available food listings and support combined search and category filtering with pagination.

## 7. Freshness Guard (Safe Time Rule and Live Countdown)

- **Prompt:** Asked Claude to implement the Freshness Guard from my proposal: prevent expiry times beyond the category's safe limit and show a live countdown on food cards.
- **AI Gave:** The `checkFreshness()` function in `Donation.php`, validation in the add and edit donation pages, a countdown script on the Find Food page, and timezone changes in `database.php`.
- **What I Changed and Why:** I made the edit page calculate the safe time from `created_at`, so a donor cannot extend the safe expiry limit by editing a donation. I also configured PHP and MySQL to use Bangladesh time.

## 8. Pickup and Handover (Mark as Picked Up)

- **Prompt:** Asked Claude to allow donors to mark approved requests as picked up and complete donations after the food is collected.
- **AI Gave:** The `api/complete-request.php` endpoint using a database transaction, along with the button and Fetch script on `manage-requests.php`.
- **What I Changed and Why:** I used the generated functionality to handle the pickup and completion process while keeping the database updates within a transaction.

## Features Built Without AI

- **Login Page:** I created the Login page myself without using AI assistance.


