# Second Serve: full project (version 4)

The same folder structure as your project (`shareplate/`). This package has everything:
the whole app, the agentic AI assistant (through MCP), the MCP server, the new design with photos,
and demo data with food photos.

**I could not run PHP or MySQL here, so none of the new code was tested on a real server.**
Test everything on your XAMPP first.

## 1. Copy into `C:\xampp\htdocs\shareplate`

Make a backup copy of your project folder first. Then copy these from the zip and choose "Replace":

- `pages`, `classes`, `api`, `assets`, `includes`, `sql`, `docs` (folders)
- `uploads` (it only adds the demo food photos, your own photos stay)
- `index.php`, `logout.php`, `.gitignore`
- from `config`: only `ai.example.php`

Do NOT replace `config/database.php` and `config/ai.php` (your settings and your OpenRouter key are there).

Then delete the old file `assets/images/hero.jpg` if it is still there (the volunteers photo of another organisation).

## 2. Demo data with photos (optional but recommended before screenshots)

1. Sign up a donor account.
2. phpMyAdmin, database `second_serve`, SQL tab: paste the content of `sql/demo-data.sql`, press Go.
3. Log in as a recipient: Find Food now shows 11 donations with food photos.

Remove them later with the three lines at the end of `sql/demo-data.sql`.

## 3. What changed in the design

| Page | New |
|---|---|
| Home | Dark green hero, sample dashboard, photo category tiles, features, AI section, FAQ |
| Login and Signup | Big community photo on the left |
| Donor dashboard | Photo banner, coloured stat cards, your latest donations with photos |
| Admin dashboard | Photo banner, coloured cards and sections |
| My Donations, Manage Requests, My Requests | Photo banner, coloured top line by status |
| Add and Edit donation, Profile, Notifications, Assistant | Same navigation bar and a photo banner |
| Find Food | Marketplace (the version you liked) |

Every page now has the same navigation bar (it knows if you are a donor, recipient or admin).

## 4. Test order

1. Home page (also on a phone-size window, F12).
2. Login and signup.
3. Donor: dashboard, add a donation with a photo, my donations, requests.
4. Recipient: find food, request, my requests, assistant.
5. Admin: dashboard, remove a donation.
6. MCP demo page.

If a page is white or shows "Oops!": open `config/database.php`, change `APP_DEBUG` to `true`, reload,
and send me the error. Put it back to `false` afterwards.

## 5. For GitHub

- Never upload `config/ai.php`. It holds your key. (`.gitignore` already lists it, but the GitHub web uploader ignores `.gitignore`: do not drag the `config` folder.)
- Do not upload `uploads/donations` (demo and test photos).
- Commit in parts that you tested, not everything in one commit.

## 6. This is still yours

- Community Impact Tracking (the comment in `index.php` shows where).
- AI_LOG.md entries (MCP, assistant, design) in your own words.
- The 4 documents, with screenshots from your running app.
- `docs/PHOTOS.md` says which of your pictures I did not use and why. Please read it.
