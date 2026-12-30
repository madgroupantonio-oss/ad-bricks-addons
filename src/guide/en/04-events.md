## Events

You create events from the **Events > New event** menu and show them on the site with a Bricks element or a shortcode.

### Creating an event

1. Write the title and choose the cover.
2. In **When** enter date and time. If it repeats, choose every day, week or month and when it ends. If the dates don't follow a rule, choose **On dates I choose** and add them one by one.
3. In **Where** choose In person, Online or Both. Write the address and press **Find on the map**, then correct the pin if needed.
4. In **Details** write the description and choose category, tags, price and status. **Featured** is for the slider.
5. If you need them, add the gallery and turn on **Allow bookings**.
6. Press **Publish**.

The color belongs to the category: changing it changes all the events in that category. The price is for information only, the plugin does not take payments.

Fill in an event's SEO title and description from **SupermegaYeah toolkit > SEO**.

### Changing a single date

Save the event, then go to **Dates one by one** and press **Edit** next to the date. You can move it, change its seats, cancel it or remove it. A date with bookings can't be removed: mark it as canceled.

If you cancel or move a date, the plugin does not notify people who booked: write to the participants yourself.

### Who can manage events

To let someone work only on events, go to **Users**, open the person and choose the **Event manager** role. After signing in they go straight to the events, and in the menu they find only **Events** and their profile.

- They can create, publish, edit and trash the site's events, and upload images.
- They don't see pages, posts, settings, bookings or the toolkit's dashboard.
- They use the existing categories, without creating or changing them.

Administrators and editors work on events as before.

### Recovering a trashed event

In **Events** press **Trash**, then **Restore**. The event goes back to the drafts: check it and publish it.

### Network events

For people with several sites in the same WordPress multisite. An event published on one site appears on the others right away.

To turn it on:

1. On every site that should show the events turn on the **Events** module.
2. On the main site turn on **Network events**, in **SupermegaYeah toolkit > Dashboard**.
3. On the main site open the **Network events** tab: you find the sites that take part and those with a different time zone. Times are right only if the time zone is the same everywhere.

How it works:

- **Show on**, in the event screen, chooses the sites where it appears. At first they are all on. The site that created it can't be removed.
- Each site edits only the events created there. The main site can edit them all.
- A change, a cancellation or the trash takes effect right away on all sites.
- Images uploaded from events go to the main site's library. Categories and extra fields are managed from there.
- A category with the same name as the site is suggested by itself in new events. If there is none, the last one used is suggested.
- Bookings are off on all participating sites.

You choose where a shared event opens on the main site, in the **Network events** tab, with **Shared events open**:

| Choice | What happens |
| --- | --- |
| on the site you are on | Each site opens its own page, with its own look. This is the initial choice |
| on the site that created them | Lists, calendar, Bricks tags, calendar files and the **View** button lead to the site that created the event. The pages of the other sites redirect there by themselves and keep the chosen date |

In both cases search engines count a single page, the one on the site that created the event, and the event is only in that site's sitemap. It works with the SEO module, with Yoast and with the WordPress sitemap. When you change the choice the plugin clears the page cache of all sites; if you use a CDN, clear that yourself.

Limits:

- Network events have a single language.
- A secondary site's general search does not find the events. The search inside event lists does.
- Events already on the main site stay only there until you choose the other sites in **Show on**.
- Events created earlier on the other sites are hidden while the module is on.

If you turn off **Network events** nothing is deleted: the events stay on the main site and the other sites show their own again.

### Showing events

In Bricks:

- **SupermegaYeah Events** shows the list. Choose layout, filters for visitors, which events and the look of the cards.
- **SupermegaYeah Event details** shows the parts of a single event, to use in the event page template.
- **Events query**, among the query types, is for building your own cards with the dynamic tags in the "SupermegaYeah Events" group.

#### Automatic category

Useful when each edition of an event has its own content and its own category: you don't have to change the category by hand every year. You find it in Bricks among the **Events query** options and in **SupermegaYeah Events > Events to show**.

| Choice | Which events it shows |
| --- | --- |
| No, I choose | Those in the categories chosen by hand |
| Same as the page | On an event, those in its categories. On a category archive, those in the category. On any other page, those in the category with the same name as the title |
| From the latest content | Those in the category with the same name as the most recently published content |

With **From the latest content** you also choose:

- **Content type**: where to look, for example posts or editions. Drafts, scheduled, private and password-protected content don't count.
- **Latest according to**: the publication date, or the slug. With the slug, `2026` comes after `2025`, but a slug that starts with a letter comes after all numbers.

The category name must match the whole title. Capital letters and extra spaces don't matter. Subcategories are included. If the category does not exist, the list stays empty: in Bricks you can hide the section with `{query_results_count}`.

When you publish new content the plugin clears the page cache of SiteGround, WP Rocket, LiteSpeed, W3 Total Cache and WP Super Cache. If you use a CDN or another hosting cache, clear it yourself.

With other themes paste a shortcode into the page:

- `[ad_events layout="grid"]` shows upcoming events.
- `[ad_events layout="list" per_page="6" cats="music" filters="cat,when,search" paging="more"]` adds filters and pages.
- `[ad_events scope="past" cats="music" paging="numbers"]` shows the past events of a category, most recent first, in numbered pages.
- `[ad_event id="123" parts="info,booking,map"]` shows some parts of an event.

| Layout | Value in the shortcode |
| --- | --- |
| Calendar | `calendar` |
| List by month | `list` |
| Card grid | `grid` |
| Grid with full-card image | `cover` |
| Solid color grid | `color` |
| Slider | `slider` |
| Rows with colored date | `rows` |
| Small list with image | `mini` |

To show only chosen events in the slider, use **Featured only** in Bricks or `featured="1"` in the shortcode.

You can put several lists on the same page, for example one with upcoming events and one with past events of the same category. Each has its own filters and pages. In Bricks add **SupermegaYeah Events** twice and in **Which events** choose **Past** in the second.

With the **Calendar** layout the chosen day's events appear next to it, on phones below. In **Calendar options** you can:

- make every day clickable, even those without events;
- show the image in the day's events;
- add the **Today** button and the menu to choose the month;
- open the last month with events when nothing is scheduled;
- open the day's events in a window, instead of next to the calendar.

In **Card options** add the address and the pin, or remove the word "Ended". **Date format** changes how the date is written: `d.m.Y` becomes 07.11.2027.

In shortcodes the same choices are `calendar="days,images,today,picker,outside,letters,last,popup"`, `show="address,pin,quiet"` and `date="d.m.Y"`.

Each event's page is ready-made: below the text come date, venue, booking, gallery and map. If you create a template for events in Bricks, the template takes over.

In the template add **SupermegaYeah Event details**. The gallery can be a grid or slide with arrows, even by itself. A click enlarges the image.

The map uses OpenStreetMap and the event's pin. If many events have no pin, in **Settings > Map** choose **Google Maps**, which finds the address by itself.

If you build two loops with **Events query** on the same page, the page number moves only the loop chosen in Bricks' Pagination element. The Pagination element works with Bricks 2.2 or later.

### Bookings and emails

Seats apply to each date. Empty means no limit. People who book receive a confirmation with a link to cancel, and you receive a notice.

You find them in **Events > Bookings**, where you can cancel, restore or download them for Excel. If you cancel a booking yourself, the person receives no email.

Before opening bookings:

- Set up SMTP on the site, otherwise emails often end up in spam.
- On SiteGround create a real hourly cron in Site Tools > Devs > Cron Jobs. Without it, reminders go out only when someone visits the site.
- In **Dashboard > Events** check the email that receives the notices and the text of the emails.
- Choose after how many days to delete booking data. With 0 it is kept forever.
- Make a test booking with an email of your own.

The map loads only after consent to CookieFirst cookies or when the visitor presses the button. You choose this in **Consent for the map**.

### Language of the text visitors see

In **Events > Settings** choose **Language of the text visitors see**: automatic, Italian, English or French. It changes labels, buttons, dates, booking form and emails. The panels follow the language in your profile.

- **Automatic** follows the WordPress language. If the site is in French but WordPress is in English, choose **French**.
- If the site has several languages, each page uses its own, whatever you choose.
- A text or email you changed is sent as you wrote it.

### Moving from Events Manager

If the site has Events Manager, the **From Events Manager** tab appears in **Events**. It works even if you have already deactivated it, as long as you don't delete it with its data.

1. Back up the site.
2. Open the tab and read **Good to know**: it lists what can't be converted and the pages to check, with links.
3. Press **Import everything**. The originals don't change and no email is sent.
4. If some addresses have no pin, press **Find the addresses on the map**.
5. If the visitors' language differs from WordPress's, set the **Language of the text visitors see**. Then look at the imported events. While Events Manager is active they are at a temporary address, hidden from search engines.
6. Deactivate Events Manager. From then on the events have their previous addresses and old links still work.

| What | How it arrives |
| --- | --- |
| Title, text, image, categories with their color, tags, SEO | The same |
| Recurring events | One event with all its dates. Dates with a different text stay separate events |
| Venues | Name, address and map inside each event. If you don't want the country at the end of addresses, turn on **Leave the country out of addresses** |
| Events marked "all day" but with a time | They keep the time |
| Custom fields | Extra fields, editable in the Events screen |
| Gallery | In the event's gallery. If an image is missing the others arrive, and **Good to know** says where |
| Bookings | With name, seats and status. Pending ones have a note |
| Bricks template for events | A copy with the same conditions. The original stays |

If the site has custom code that calls Events Manager, change it before deactivating: otherwise the site may break. The tab says where it is.

The `[event]`, `[events_list]` and `[events_calendar]` shortcodes keep working, with their most common placeholders. Other Events Manager shortcodes stay empty.

If you imported with an earlier version, **Correct the imported events** may appear in the tab. The button fixes venues, times and addresses of the events already there, without importing them again. What you changed by hand stays.

To go back, reactivate Events Manager. **Undo the import** moves the created events and templates to the trash.
