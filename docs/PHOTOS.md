# Pictures of Second Serve

## What is in the project

| Folder | What | Where it shows |
|---|---|---|
| `assets/images/hero-bg.jpg` | warehouse with volunteers | top of the home page |
| `assets/images/auth-login.jpg`, `auth-signup.jpg` | community photos | left side of login and signup |
| `assets/images/banners/` | 6 wide photos | the banner on top of every page (donor, admin, my donations, requests, assistant...) |
| `assets/images/categories/` | cooked, bakery, fruits, vegetables, packaged, other | the six category tiles on the home page |
| `uploads/donations/` | 11 food photos | the demo donations (see `sql/demo-data.sql`) |

All files are small (compressed). If a file is missing the site shows a colour tile instead, nothing breaks.

## Where the pictures come from

You gave the pictures. The people pictures (banners, login, signup, home) are AI-generated illustrations, so no real person
is shown. The footer of the home page says "Some pictures on this site are AI-generated illustrations".

Files that I did NOT use, and why:

| File | Why not |
|---|---|
| `HeftyGyros_23.jpg` | A photo of a real food truck with a brand name and a phone number |
| `Food-Rescue10-920x460.webp` | A real photo of real people from another organisation |
| `Screenshot 2026-12-07 153950.png` | A screenshot with text from another page |
| `pulao.jpg` | It has the name and logo of a food blog on it ("Vegetable Pulao" title and a kitchen logo) |
| The pictures with big texts, logos or web page designs | They show the names of other (made-up) organisations and texts you cannot change |
| `R.jpg` | I used it for the "Packaged Food" tile. If you do not know where it came from, replace `assets/images/categories/packaged.jpg` with a photo you took yourself |

## How to change a picture

Save the new file with the same name in the same folder and press Ctrl + F5.
Banners and category photos should be about 1600 x 560 px and 900 x 600 px, and under 300 KB
(make them smaller at tinypng.com).

## The demo food photos

1. Sign up a donor account.
2. In phpMyAdmin open the SQL tab and run `sql/demo-data.sql`.
3. The donor now has 11 donations with photos. Log in as a recipient to see the Find Food page.

The food in these photos is not real food that someone is giving away. Remove the demo donations
(see the end of `sql/demo-data.sql`) before you show the project to real users.
