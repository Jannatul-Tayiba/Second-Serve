<div align="center">
  <h1>🍲 Second Serve</h1>
  <h3>An AI-Assisted Community Food Rescue and Donation Management System</h3>
  <p><strong>Share More. Waste Less. Give Every Meal a Second Serve.</strong></p>
  <p>
    <a href="https://secondserve2026.free.nf"><strong>🌐 Visit Live Website</strong></a>
  </p>
  <p>
    <img src="https://img.shields.io/badge/PHP-OOP-777BB4?logo=php&logoColor=white" alt="PHP OOP" />
    <img src="https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white" alt="MySQL" />
    <img src="https://img.shields.io/badge/JavaScript-Fetch%20%2F%20AJAX-F7DF1E?logo=javascript&logoColor=black" alt="JavaScript" />
    <img src="https://img.shields.io/badge/AI-OpenRouter-6B46C1" alt="AI OpenRouter" />
    <img src="https://img.shields.io/badge/Protocol-MCP-16835D" alt="MCP" />
  </p>
</div>

<p align="center">
  <img src="docs/images/food-rescue-banner.png" alt="Community food donation and food rescue" width="100%" />
</p>

> **About the images:** The banner above is an illustrative, AI-generated visual created for this README. The application screenshots below are screenshots from the Second Serve project.

---

## 📌 Project Overview

**Second Serve** is a web-based community food rescue and donation management platform developed to help reduce avoidable food waste and connect food donors with people who need food.

Households, restaurants, bakeries, and other food providers may have surplus food, while individuals and communities can face difficulty accessing meals. Second Serve provides a shared digital platform where:

- **Donors** can publish surplus food and manage donation requests.
- **Recipients** can discover available food, submit requests, and track their requests.
- **Administrators** can monitor users, donations, and platform activity.
- An **AI-powered Food Rescue Assistant** can help users retrieve relevant donation information through an agentic tool-calling workflow.

The application is built with PHP, object-oriented programming, MySQL, JavaScript, Fetch API/AJAX, and an AI integration using OpenRouter and MCP.

## 💚 Why Second Serve?

Food waste and food insecurity are connected community challenges. Food that is still suitable for consumption may go unused, while people nearby may need support. Donors and recipients may also lack a simple way to find one another and coordinate a handover.

Second Serve aims to make community food sharing more organized by providing a place to publish available food, discover donations, manage requests, and bring attention to donations that may need timely collection.

## ✨ Main Features

### 👤 Account and Role Management
- User registration and login.
- Role-based access for Donor, Recipient, and Admin accounts.
- Profile and account-management pages.

### 🍱 Food Donation Management
- Create food donation posts with food name, category, quantity, location, pickup time, expiry time, description, and an optional image.
- View and manage personal donation listings.
- Update donation information and track donation status.

### 🔎 Food Discovery and Donation Requests
- Browse available food listings.
- Search and filter food donations.
- Submit requests for available donations.
- Donors can review and manage recipient requests.
- Recipients can track their submitted requests.

### 🤖 AI-Powered Food Rescue Assistant
- Provides a conversational interface for food-rescue-related questions.
- Uses an AI tool-calling workflow to access application information.
- Connects the AI workflow with application tools through the Model Context Protocol (MCP).

### 🧠 Smart Food Rescue Priority
- Uses donation details such as expiry time and quantity to support prioritization.
- Helps identify donations that may require quicker attention.

### 🔔 Notifications and Feedback
- Notification pages for relevant donation and request updates.
- Feedback submission for users.
- Admin-side feedback and user overview.

### 🛡️ Administration
- Admin dashboard with platform summaries.
- Review recent donation activity.
- Manage inappropriate or invalid donation posts using available admin controls.
- Review registered users and submitted feedback.

---

## 🖥️ Application Screenshots

The following images show the actual Second Serve application interface.

### 1. Registration

<p align="center">
  <img src="docs/screenshots/signup.png" alt="Second Serve signup page" width="90%" />
</p>

### 2. Donor Dashboard

<p align="center">
  <img src="docs/screenshots/donor-dashboard.jpg" alt="Second Serve donor dashboard" width="95%" />
</p>

### 3. Browse and Find Food

<p align="center">
  <img src="docs/screenshots/find-food.png" alt="Second Serve find food page" width="95%" />
</p>

### 4. Add a Donation

<p align="center">
  <img src="docs/screenshots/add-donation.jpg" alt="Second Serve add donation form" width="95%" />
</p>

### 5. My Donations

<p align="center">
  <img src="docs/screenshots/my-donations.jpg" alt="Second Serve my donations page" width="95%" />
</p>

### 6. AI Food Rescue Assistant

<p align="center">
  <img src="docs/screenshots/food-rescue-assistant.jpg" alt="Second Serve AI Food Rescue Assistant" width="95%" />
</p>

### 7. Admin Dashboard

<p align="center">
  <img src="docs/screenshots/admin-dashboard.jpg" alt="Second Serve admin dashboard" width="95%" />
</p>

### 8. Admin Feedback and User Overview

<p align="center">
  <img src="docs/screenshots/admin-feedback-users.jpg" alt="Second Serve admin feedback and user overview" width="95%" />
</p>

---

## 🧰 Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | Styling and responsive layout |
| JavaScript | Client-side interactions |
| Fetch API / AJAX | Asynchronous communication with PHP endpoints |
| PHP | Server-side application development |
| PHP OOP | Object-oriented application structure |
| MySQL | Relational database management |
| OpenRouter API | Access to an AI model for the assistant workflow |
| Model Context Protocol (MCP) | Structured communication between the AI workflow and application tools |

## 🤖 AI and MCP Workflow

The Food Rescue Assistant is designed around an agentic tool-calling workflow. A user submits a question through the assistant interface. The AI workflow can decide when application tools are useful, call the available tools, and use the returned application data to formulate a response.

The project includes MCP-related server and client components to provide a structured way for an AI client to communicate with application tools. The tools expose selected food-donation information for relevant queries. The assistant's capabilities depend on the tools configured and the data available in the application.

## 🗄️ Database

Second Serve uses MySQL. The main application tables include:

- `users` — account details and user roles.
- `categories` — food donation categories and related category information.
- `donations` — food donation records.
- `donation_requests` — recipient requests for donations.
- `notifications` — user notifications.
- `feedback` — submitted user feedback.

## 🚀 Run the Project Locally

### Requirements

- XAMPP (Apache and MySQL)
- PHP with PDO MySQL support
- MySQL / phpMyAdmin
- A web browser
- An OpenRouter API key if you want to run the AI assistant locally

### Setup Steps

1. Clone or download this repository.
2. Place the project folder inside the XAMPP `htdocs` directory.
3. Start **Apache** and **MySQL** from the XAMPP Control Panel.
4. Open phpMyAdmin and create a database named `shareplate_db` (or use the database name configured for your environment).
5. Import `sql/schema.sql` into that database.
6. Open `config/database.php` and configure the local database host, database name, username, and password for your own XAMPP setup.
7. Configure the AI integration using the provided example configuration file and your own OpenRouter API key. Keep real keys private.
8. Open the project in your browser. If the folder is named `shareplate`, visit:

   ```text
   http://localhost/shareplate/
   ```

> **Important:** Never commit real API keys, database passwords, hosting credentials, or other secrets to a public repository. Use your own local configuration and keep private configuration files out of version control.

## 🌐 Live Deployment

The project is deployed on InfinityFree.

**Live Website:** [https://secondserve2026.free.nf](https://secondserve2026.free.nf)

## 🎓 Academic Information

- **Project Name:** Second Serve
- **Project Title:** An AI-Assisted Community Food Rescue and Donation Management System
- **Course:** Web Programming Practice
- **Program:** B.Sc. in Software Engineering
- **Department:** Department of Software Engineering
- **University:** Metropolitan University, Sylhet

## 🎯 Project Goal

The goal of Second Serve is to encourage responsible food sharing, reduce avoidable food waste, and make it easier for surplus food to reach people who need it. By combining a donation-management platform with an AI-assisted information workflow, the project explores how web technologies can support a practical community challenge.

<div align="center">
  <h3>💚 Share More. Waste Less. Give Every Meal a Second Serve.</h3>
  <p><em>Built as an academic Web Programming Practice project.</em></p>
</div>
