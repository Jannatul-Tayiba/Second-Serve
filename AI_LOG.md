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

## Features built without AI
- [To be decided and written here before submission.]
