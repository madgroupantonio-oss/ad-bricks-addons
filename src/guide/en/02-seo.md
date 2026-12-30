## SEO

You write a page's data **only once**: the SEO box (metabox) below the page editor and the row in the overview are the same fields. Fill in whichever is handier: what you save in one appears in the other.

| Screen | Where it is | What it contains | When to fill it in |
| --- | --- | --- | --- |
| SEO settings | SupermegaYeah toolkit > Dashboard > SEO tab | Data for the whole site: business, logo, title template, sitemap | Once per site |
| Overview | SupermegaYeah toolkit > SEO > All content | Keyphrase, title and description of every item, in a list | When you want to work on many pages |
| SEO box | WordPress > Pages > Edit, below the content ("SEO" metabox) | The same fields as the overview, for that page | When you are already working on that page |

The site settings do not fill in the pages. They are for the business details and for titles you don't write yourself.

### The home page

"Home page SEO" can mean three different things:

- **The page used as home.** It is a page like any other: fill in its SEO box or its row in the overview. The other pages don't depend on it.
- **The module's SEO settings.** They apply to the whole site and do not replace the home page's title and description.
- **SNN's SEO panel.** With our module on, SNN's SEO no longer writes anything in the pages, so there is no need to fill it in.

If you don't write the home page title, the site uses the one in Bricks' page settings or, failing that, WordPress's name and tagline. The preview in the box shows the title that is really used.

If in Settings > Reading the home page shows the latest posts, there is no page to fill in: title and description come from the name and tagline in Settings > General.

### Do I have to publish?

No, you can fill in the fields once the page has been saved. The overview also lists drafts, marked "draft".

- In the overview press **Save changes** at the bottom: it takes effect right away, without republishing the page.
- In the box the fields are saved with the page, using Update, Publish or Save draft.
- Google only sees published pages.

You can keep both screens open: only the fields you changed are saved. If you change the same field in both, the last save wins.

### The first time on a site

1. In **SupermegaYeah toolkit > Dashboard** turn on **SEO** and press Save.
2. If the site had Yoast, Rank Math or SNN, open **SupermegaYeah toolkit > SEO** and press **Copy from Yoast, Rank Math or SNN**. It fills only empty fields and does not touch the original data.
3. Deactivate the other SEO plugin. While Yoast, Rank Math, SEOPress or All in One SEO is active, ours does not write titles and descriptions in the pages, to avoid duplicates.
4. In the Dashboard's **SEO** tab fill in the business details, the logo and the fallback sharing image.
5. Go back to **SupermegaYeah toolkit > SEO** and leave the page open: the analysis starts by itself.
6. In **Show** choose "Without description" or "With a red light" and fix those pages first.

### Filling in a page

Three fields always matter. Use the others only when you need them.

| Field | What to write | If you leave it empty |
| --- | --- | --- |
| Main keyphrase | The words a person types into Google to find this page. A different one for each page | The SEO light does not turn green |
| Title | Keyphrase first, then what the page offers. The bar tells you if it is too long | The title written in Bricks, or page title, separator and site name |
| Description | 70 to 155 characters that invite people to click | The description written in Bricks or the page's excerpt, if there is one. Otherwise Google chooses |
| Related phrases and synonyms | One per line | No effect on the site: they are for the analysis |
| Social title, description and image | Only if they must differ from the ones for Google | Uses the SEO title and description, then the featured image or the fallback one |
| Canonical address | Only if the page is a copy of another | The address of the page itself |
| Hide from search engines | For pages such as thank-you pages, tests, private areas | The page is visible and is in the sitemap |

The overview shows only keyphrase, title and description. For the other fields click the item's name: the full form opens.

The box is in the WordPress editor, not in the Bricks editor. If title and description are empty, the site uses the ones in Bricks' page settings, and the preview and lights take them into account. The "Without description" filter still lists the pages where our field is empty.

**Events** have their own editor without an SEO box: fill them in from the overview.

### Page structured data

This is invisible information that tells search engines what the page presents. Business, breadcrumbs and articles are already there by themselves: fill in this part only for a service, a product or an FAQ.

The **Page structured data** section is closed: click it to open it. It is in the SEO box below the page editor, and also in the form that opens when you click a name in the overview. In **This page presents** choose the type.

| Type | Fields | Good to know |
| --- | --- | --- |
| Service | Name, areas served, price | Empty fields are not published |
| Product | Name, brand, code, price, availability, rating and number of reviews | Write only true data that is visible on the page. Not needed for WooCommerce products: WooCommerce takes care of it |
| FAQ | Questions and answers | They must also be written on the page. Google no longer shows them in its results |

If you leave the name empty, the page title is used. Prices are in euros.

### The lights

Each page has two lights, **SEO** and **Readability**. Below them is the list of things to do, which turn green when you fix them.

- Title, description and keyphrase are checked as you type. In the lists the light changes when you save.
- For text, images and links save the page and press **Check the page again**.
- "To analyze" means the page has changed since the last check, or has never been checked.

The readability score uses the Gulpease index, designed for Italian. On pages in other languages take it as a rough guide.

#### Analyzing all pages

When you open **SupermegaYeah toolkit > SEO**, new or changed published pages are analyzed by themselves, up to 60 at a time. At the top you see how many are left.

To repeat the check or include drafts use the **Analyze everything** button. It is in the **All content** tab, above the table, just to the right of Search, Type and Show.

- With a filter or a search active the text becomes **Analyze these N** and it checks only the filtered items. To get Analyze everything back, empty Search and set both Type and Show back to "All" and "Everything".
- If it is gray, an analysis is running or there are changes to save: press Save or Cancel at the bottom.

The lights are advice, not a grade from Google.

### The other tabs of the overview

| Tab | What it is for | What to do |
| --- | --- | --- |
| Cannibalization | Finds pages with the same keyphrase | Give each a different phrase, or merge them |
| Google | Shows searches, clicks and average position from Search Console | Connect it once, with the steps below |
| Competitors | Places your pages next to similar ones from another site | Write the domain and press Compare |
| Links | Finds broken links and pages that no text links to | Press Analyze, then Check links, and keep the tab open |
| Images | Lists images without alternative text | Describe what you see, or tick "It's only decorative". It also applies to pages already written |
| Redirects and 404 | Manages changed addresses and pages not found. Only administrators see it | For each address not found choose Create redirect or Ignore |

If you change the address of a published page, the redirect from the old one is created automatically. To move a whole section put an asterisk at the end, like `/blog/*`.

### Connecting Google (Search Console)

The **Google** tab shows which searches your pages appear for, with clicks and average position. It is free and an administrator connects it, once per site. The site must already be in Search Console and you must be its owner.

> The JSON file you will download is a secret, like a password. Don't send it by email or chat, don't upload it to GitHub or among the site's files, don't paste it into an AI assistant.

**1. Create the project and enable the API**

1. Open [Google Cloud](https://console.cloud.google.com/projectcreate) with your Google account, write a name for the project and press **Create**.
2. Open the [Search Console API](https://console.cloud.google.com/apis/library/searchconsole.googleapis.com) page. At the top check that the project you just created is selected, then press **Enable**.

**2. Create the service account and the key**

A service account is an automatic user: the site uses it to read the data on your behalf.

1. Open [Service accounts](https://console.cloud.google.com/iam-admin/serviceaccounts), choose the same project and press **Create service account**.
2. Write a name, for example "search console reading", and press **Done**. No roles are needed.
3. In the list click the email of the account you just created. Copy it: you need it in part 3.
4. Open the **Keys** tab, then **Add key > Create new key**, choose **JSON** and press **Create**. The file is downloaded only once.

**3. Let the account into Search Console**

1. Open [Search Console](https://search.google.com/search-console/users) and choose the site at the top left.
2. Go to **Settings > Users and permissions** and press **Add user**.
3. Paste the service account's email, choose the **Restricted** permission and confirm.

**4. Connect the site**

1. In WordPress open **SupermegaYeah toolkit > SEO > Google**.
2. In step 3 on the screen choose the JSON file. Step 4 shows the account's email: check that it is the one added in Search Console.
3. Press **Connect**. If all goes well the data appears right away.

For another site you don't need to do it all again: add the same email in its Search Console (part 3) and choose the same JSON file (part 4).

#### If the connection fails

| What happens | What to do |
| --- | --- |
| "The key works, but it can't see this site" | The email is missing in Search Console, or was added to another site. Repeat part 3 |
| "Google does not accept this key" | The key was deleted in Google Cloud: create a new one |
| "Google answered: …" | Often the API is not enabled in that project: repeat part 1. If you have just enabled it, wait a few minutes |
| "This is not the right file" | You chose another file: you need the one downloaded from the Keys tab |
| Google Cloud won't let you create the key | Your organization forbids it. It is [the default](https://docs.cloud.google.com/resource-manager/docs/secure-by-default-organizations?hl=en) for those created from 3 May 2024. Ask the administrator, or create the project with a Google account outside the organization |

#### Reading the data

- The data covers about four weeks and stops three days ago, because the most recent data is not complete. It updates when you open the tab, if it is more than a day old, or with **Update**.
- **Close to the first page** lists searches between position 11 and 20 with at least 10 impressions. Start with these: they are the closest to bringing you clicks.
- **Pages** shows each page with its top searches. Click the name to open its SEO form: there you also find **Searches that lead here from Google**. The box below the page editor does not have this list.

#### Protecting the key

- The plugin saves the key in the site's database, does not show it again and does not put it in the settings exports. A database backup does contain it, though.
- With the restricted permission the key reads Search Console data but can't change anything.
- **Disconnect** deletes it from the site, not from Google. If the file ends up in the wrong hands, open the **Keys** tab in Google Cloud and delete the key. Then create a new one and reconnect the sites that used it.

### Comparing with a competitor

The **Competitors** tab reads another site's public pages and places them next to yours.

> The competitor's phrases are not positions measured on Google. They are the ones it seems to target, taken from the titles, subheadings and text of its pages. They don't say whether it really ranks.

1. Open **SupermegaYeah toolkit > SEO > Competitors**.
2. Write the domain, for example `sitename.com`, and choose whether to read 50, 100 or 200 pages.
3. Press **Compare** and keep the tab open. It reads at most one page per second: 50 pages take at least a minute. **Stop** interrupts it without saving anything.

The result has two parts:

- **You and the competitor**: each of your pages, your phrases, the most similar page on the other site and what it targets. Phrases missing from your page are highlighted.
- **Topics found only on the competitor**: pages that don't resemble any of yours. If the topic concerns you, a new page may be worth it.

Below your phrases it says where they come from: from Search Console, if it is connected and has data for that page, otherwise from the keyphrases you chose or from the text.

The last three competitors stay saved. **Read again** updates the comparison. Some sites forbid or refuse automated reading: in that case the plugin stops and says so.

### The site settings

| Group | What it decides |
| --- | --- |
| Titles and sharing | Template for titles not written by hand, separator, fallback image, X profile |
| What to show search engines | Author, date and tag archives to hide. Sitemap at `/wp-sitemap.xml` |
| Changed addresses and pages not found | Automatic redirect and 404 log, without visitor data |
| Business details | Name, logo, address, contacts, VAT number, opening hours, social profiles: they become structured data for Google |
| robots.txt and llms.txt | Extra lines for robots.txt and a list of pages for AI assistants, off at first |

Write opening hours one per line, like `mon-fri 09:00-13:00`. They are not published if the type is "Company or association" or "Person or freelancer".

If after saving the site still shows the old title, clear the cache.
