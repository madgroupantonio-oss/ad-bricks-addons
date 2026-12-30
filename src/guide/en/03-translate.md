## Translations

Puts the site in several languages: addresses like `/en/`, menus, language switcher and signals for Google. You write the translations, or an external service prepares them and the plugin saves them as drafts, so you can read them over before publishing.

It works with any theme and Polylang is not needed. If the site already has it, read [From Polylang and back](#translate-from-polylang-and-back).

### Preparing the site

1. In **SupermegaYeah toolkit > Dashboard** turn on **Translations** and press Save.
2. Open **SupermegaYeah toolkit > Translations**: choose the main language, tick the others and press **Create the languages**.
3. The pages you already have take the main language and their address does not change.
4. Translate and publish the home page first. A language appears in the switcher only when its home page is online: while it is a draft visitors see nothing, and a notice tells you which page to publish.

If you want a service to translate for you, choose one in the Dashboard's **Translations** tab.

### Seeing one language at a time

In the black bar at the top, the menu with the flag (**All languages**) chooses what you see in the lists: pages, posts, categories, events and SEO. The choice stays until you change it, and applies only to you. New pages are created in the chosen language.

The same buttons, with the number of items, are above every list. **No language** appears only if there is something to fix.

### Translating by hand

In the editor, on the right, there is the **Language and translations** box. **Create** opens a copy of the page to rewrite in the other language, already linked to the original. If the translation already exists, choose its title from the list and save.

You can do the same from the lists: in the **Languages** column press `+EN` to create the English version. Categories and tags work the same way. To set the language of many items at once, select them and use **Bulk actions > Set language**.

### Choosing the service

| Service | When it suits you | What you need |
| --- | --- | --- |
| Google Translate | To get started: the first 500,000 characters each month are free | A Google Cloud API key, with a payment method on file |
| DeepL | If you prefer its style | A DeepL API key |
| AI connected to WordPress | If you want to give instructions about tone | An AI service connected in Settings > Connectors. It is usually pay-as-you-go |

The services decide quotas and prices, which can change: check their sites before translating a lot.

### Creating the Google key

> The key is a secret, like a password. Anyone who finds it can use your quota.

1. In [Google Cloud](https://console.cloud.google.com/projectcreate) create a project, or use one you already have, and link a billing account.
2. Open the [Cloud Translation API](https://console.cloud.google.com/apis/library/translate.googleapis.com) page and press **Enable**.
3. In [Credentials](https://console.cloud.google.com/apis/credentials) create an **API key** and restrict it to the Cloud Translation API only.
4. Paste it in **Dashboard > Translations > Google key** and save.

**Maximum characters per month** stops translations before you exceed the free quota. The count is for one site only: if you use the same key on several sites, split the quota between them.

### Translating with the service

1. Open **SupermegaYeah toolkit > Translations**, **Content** tab, and choose the language.
2. Press **Translate** next to an item, or translate all the missing ones together. Before it starts you see how many characters are needed.
3. Press **Review**: the original is on the left, the translation to correct on the right.
4. Press **Save and publish**, or **Save draft** if you want to finish later.

Keep the page open while it translates. If you close it, text already translated is kept for a day: press Translate again and it resumes from there.

In text with links or bold you find marks like `<1>` and `</1>`. Leave them around the same words: they put links and formatting back in place.

| Status | What it means |
| --- | --- |
| To translate | There is no translation yet |
| To review | The translation is a draft |
| Online | The translation is published and up to date |
| Original changed | You edited the original page after the translation |
| Changes to review | The new text is translated, but the online page does not change until you save |
| Written by hand | You created it: the plugin does not touch it |

### When you change a page

The status becomes **Original changed**. Press **Update**: only new or different text is translated, and your corrections to the rest stay.

The structure of the translation always follows the original. If you add or move blocks by hand on the translated page, the update removes them.

### Glossary and custom fields

- **Glossary**: a word on its own, like `SupermegaYeah`, is never translated. `en: preventivo = quote` always uses that word in English.
- **Custom fields to translate**: the names of the text fields, for example from ACF, one per line. The other fields are copied as they are.

### Events in several languages

You change dates, times, status and seats in the original event and they pass to the translations by themselves. Seats are shared: someone who books in English takes a seat in Italian too.

### Menus

One menu is enough. In the other languages each item leads to the translated page and takes its title. Pages that don't have an online translation yet don't appear.

Items with a name you wrote are translated in the **Site text** tab. If you want a different menu for a language, create one in Appearance > Menus and choose it in **Translations > Menu**.

### Header, footer and other templates

With Bricks, headers, footers, popups and other templates are translated like pages. You find them all in **Translations > Header and footer**, with their status in each language.

- **If the header has only a WordPress menu** you don't need a copy: the items translate by themselves.
- **If it has text, buttons or links you wrote**, press **Create** next to the language, translate the template in Bricks and publish it. You can also start from Bricks > Templates, with `+EN` in the **Languages** column.

Until the translated version is published, that language shows the original.

Conditions are copied from the original and don't need to be redone. If a template applies only to some pages or categories, its translation applies to the same pages and categories in the other language. A template without a language shows in all of them.

### Post lists in Bricks

Every query loop shows content in the page's language by itself: lists, sticky posts, related posts, filters and following pages. Content without a language shows in all of them.

To change this, select the element with the query loop and look for **Language**, just below the query:

| Choice | What it shows |
| --- | --- |
| Page language | Only content in the language being visited. This is the default |
| All languages | All content together |
| A specific language | Always that one, on every page |

If you pick a post or a category by hand in the query, the other languages show its translation. A hand-picked post without an online translation does not appear: to show it anyway use **All languages**.

With the PHP Query editor you can write `'lang' => 'en'` among the arguments, or `'lang' => 'all'` for all of them. It takes precedence over the control.

### Language switcher

| Where | How |
| --- | --- |
| In a menu | Appearance > Menus, **SupermegaYeah Language switcher** box. If you don't see it, turn it on in Screen Options |
| In a page or a block theme | The **SupermegaYeah Language switcher** block |
| In Bricks | The **SupermegaYeah Language switcher** element |
| In a widget area | The **SupermegaYeah Language switcher** widget |
| Anywhere | The `[ad_lingue]` shortcode |

If you don't see it on the site, check **Translations > Languages**: next to each hidden language you find the reason and the link to the home page to publish. In Bricks the **Nav (nestable)** element does not use WordPress menus: add the **SupermegaYeah Language switcher** element there.

You can show names, codes or flags, in a row or in a drop-down menu. With the shortcode, options are written like this: `[ad_lingue menu="1" bandiere="1"]` (drop-down menu, flags). The others are `nomi` (names), `codici` (codes), `senza_attuale` (without the current language) and `solo_tradotte` (translated only).

### Site text

In the **Site text** tab you translate what is not in a page: name and tagline, menu items, widgets, event emails, scenes and plugin labels. The plugin already has its own English; labels in other languages appear in the list after someone has seen them on a translated page.

An empty field shows the original text. There are no drafts here: what you save is online right away.

Image alternative text is translated in each image's details, and there is still a single library. The author's biography is translated in their profile.

### Language addresses

In **Translations > Languages** you choose where the language goes:

- **In a folder**, like `site.com/en/`. This is the simplest choice.
- **In a domain or subdomain**, like `en.site.com`. The domain must already open this same WordPress: whoever manages the hosting prepares it. When you save, the plugin checks that it responds.

**Open the home page in the browser's language** applies only to the first visit to the home page. If you use a page cache, exclude the home page.

> Changing the addresses of a site already on Google makes it lose positions for a while. Decide at the start.

### Fields that stay the same in all languages

In **Keep the same in all languages** you choose what changes together: categories, featured image, order, date and more. For custom fields, for example a price, write the names one per line.

### What search engines see

Each translated page declares the other online versions (hreflang) and has its own canonical. The WordPress sitemap contains all the languages. If you open a page under the wrong language, the plugin leads to the right address.

### From Polylang and back

Languages, links and text are saved in the same places Polylang uses, so nothing is converted.

- **From Polylang to here**: turn on Translations and deactivate Polylang. You find languages, translations, menus and addresses again. While Polylang is active, it manages the languages.
- **From here to Polylang**: in **Translations > Languages** press **Prepare the switch**, which creates a menu for each language, then install and activate Polylang.

With WPML this module's languages stay off.

### If you turn the module off

Pages and translations stay on the site, but without `/en/` in the addresses and all together in the lists. In menus the switcher becomes an item that leads nowhere: remove it. When you turn the module back on, everything returns as before.

### What it does not do

- It does not use the same address for two languages, like `site.com/contact/` and `site.com/en/contact/`: the second page gets `contact-2`, which you can change.
- It does not translate address bases: `/events/` stays `/en/events/`.
- It does not read configuration files written for WPML.
