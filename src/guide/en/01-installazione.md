## Installation, dashboard and updates

### Installing

1. Download `ad-bricks-addons.zip` from the [releases page on GitHub](https://github.com/madgroupantonio-oss/ad-bricks-addons/releases/latest).
2. In WordPress open **Plugins > Add New > Upload Plugin** and choose the zip.
3. Activate it. **SupermegaYeah toolkit** appears in the menu.

The folder and the files are still called `ad-bricks-addons`. Don't rename them: updates would stop arriving.

### Turning modules on

In **SupermegaYeah toolkit > Dashboard** each module has a switch. They are all off at first. Turn on the ones you use and press **Save**.

- A module that is off loads nothing on the site and keeps its settings.
- Modules with settings add a tab at the top of the Dashboard.
- Events and Scenes add their own item to the WordPress menu. SEO, Translations and this guide are under SupermegaYeah toolkit.

| Module | With Bricks and SNN Child | With other themes |
| --- | --- | --- |
| SEO, Translations, Events, Layered scenes | Yes | Yes |
| Progressive scale, Smooth scroll, Maintenance mode | Yes | Yes |
| WebP images and WebM videos | Yes | Yes |
| GSAP animations, Animated text | Yes | No: the switch stays locked |

### Plugin language

The plugin is in Italian. When WordPress is in English, panels, settings, Bricks controls, emails and this guide switch to English by themselves.

- In the admin area the language of your profile counts: **Users > Profile > Language**.
- On the site the site's language counts: **Settings > General > Site Language**.
- With any other language the plugin stays in Italian. The text visitors see in events also exists in French.

### If a page breaks

Add one of these codes at the end of the address to see the page without that module. It applies only to that visit.

| Module | Code |
| --- | --- |
| Progressive scale | `?ad-scale=off` |
| GSAP animations | `?ad-gsap=off` |
| Animated text | `?ad-text=off` |
| Smooth scroll | `?ad-lenis=off` |
| Layered scenes | `?ad-scene=off` |
| WebP images and WebM videos | `?ad-media=off` |

### Updating

From version 0.3.0 WordPress tells you when a new version is out and installs it with one click, as with other plugins. The notice can take about 12 hours. If you don't want to wait, open **Dashboard > Updates** and check again.

A site with an older version, such as 0.2.0, must be updated by hand once: upload the new zip and confirm the replacement.

### Copying the settings to another site

1. On the first site open **Dashboard > Export and import** and press **Download the file**.
2. On the second site, in the same tab, choose the file and press **Check the file**.
3. Read the differences and press **Apply changes**, or Cancel.

The file contains the modules' switches and settings, including the business details: correct them on the new site. It does not contain the pages' SEO data, redirects, events, bookings, scenes, translations or the services' secret keys.
