Aqara Trade Partner Portal — WordPress theme
Version 2.10.0

EDITING SHORTCUTS
- A "Trade Portal" menu appears in the WordPress admin bar (for anyone who can edit pages) with one-click links to Theme options, Demo content, Menus and "Edit homepage (Elementor)".
- Pages built with Elementor or Beaver Builder render without the theme's title/breadcrumbs on top, so you never get a duplicate heading. Plain WordPress pages keep the theme title and breadcrumbs.
- The announcements-per-page option only affects the front end, not admin list tables.

BRANDING
This build uses sample Aqara-style product names (Hub M3, sensors, switches) and a teal-green accent as placeholders. As an Aqara distributor, use only the official Aqara logo, imagery, copy and product data that you are licensed to use. Replace the site name and logo under Site Identity, upload your licensed logo, and swap the accent/deep colours in Trade Portal Options. Verify current product names, SKUs, regional model variants and imagery against Aqara's official partner materials before publishing. Do not enter pricing or customer/order data in catalogue mode.

QUICK START
1. Back up your site and try this theme on a staging site first.
2. Upload the ZIP in Appearance > Themes > Add New > Upload Theme. Activate it. For an existing installation of this theme, WordPress may offer to replace the installed version; back up before updating. This version retains your existing theme settings and old demo content.
3. Install and activate the FREE Elementor plugin (Plugins > Add New). Elementor Pro is not required.
4. Open Appearance > Portal Demo Content. Select whether to set the demo Home page and primary menu, and whether to add sample news and optional WooCommerce products. Click Create Elementor demo.
5. The installer creates eight NEW pages. It does not overwrite an existing page with the same slug. If the earlier Nexora demo exists, it is kept separately. The imported pages are listed with "Edit with Elementor" and "View page" links in the installer.
6. Open a demo page in Elementor to edit each section, column, heading, text, button, icon and image individually. Edit the hero image by selecting its section > Style > Background. Edit resource button URLs directly in Elementor.
7. Go to Appearance > Customize > Trade Portal Options. Upload the company logo under Site Identity and manage menus under Appearance > Menus.

LICENSED PLUGINS YOU ALREADY OWN
- Elementor Free vs Beaver Builder: both are page builders and store content differently, so a page built in one cannot be edited in the other. Pick one as your standard. Keep the other installed if you like, but do not build a single page with both. The included demo layouts are Elementor-native. If Beaver Builder is your choice, skip the Elementor demo and build your own layouts; the theme is a classic theme, so Beaver Builder works normally (no sidebar issues, and the "Trade Portal Full Width" template gives a clean canvas).
- Max Mega Menu: a good fit here, because this theme renders the header and menu itself. Assign Max Mega Menu to the "Primary navigation" location. The theme detects this and hides its own mobile toggle, so you do not get two hamburger buttons. The menu's colours, fonts and dropdown styling are edited in Mega Menu > Menu Themes (the plugin's own editor) — set them there to match your brand; the theme deliberately does not override them, so your Mega Menu settings always win. If you later add an Elementor Pro header, use one menu system only.
- Smart Slider 3: use it for a richer hero without Elementor Pro. Paste its shortcode (e.g. [smartslider3 slider="1"]) into Trade Portal Options > Default Homepage > "Homepage hero slider shortcode" to replace the static hero on the built-in homepage, or add an Elementor Shortcode widget to a page. Because it loads its own CSS/JS, check that the slider width and z-index look right against the sticky header, and verify performance on mobile.
- Conflict checks that matter: two page builders on one page; two menu systems in the header; two lightbox/gallery scripts on product pages; two slider scripts competing for full-width layout. Each of these is a configuration choice, not a code incompatibility.

THEME OPTIONS (Appearance > Customize > Trade Portal Options)
- Brand, Colours & Layout: accent, deep, background and text colours; content width; card corners; typography (modern webfonts or system fonts); base text size; constrained or full-width theme pages; logo height; load Google webfonts on/off (useful for privacy or offline hosting); sticky header on/off; small label beside the logo; and the optional dark-mode logo.
- Dark Mode: a light/dark switch in the header. Set the starting scheme (match the visitor's device, always light or always dark), show or hide the switch, and recolour every part of the dark palette (page, cards, raised areas, borders, text, secondary text, accent, header) plus both states of the switch button. Visitors' choices are remembered in their browser; the switch is keyboard accessible and labelled for screen readers.
- LOGOS: upload the standard logo under Site Identity, then a light or white version under Trade Portal Options > Brand, Colours & Layout > "Logo for dark mode". The header swaps to it automatically in dark mode and the footer uses it by default (switch this off under Dark Mode if you prefer). Leave it blank to use one logo everywhere.
- Header & Navigation: portal label, navigation note, support label, search placeholder, account/login/logout labels, show or hide the search field, support link and account links, support page URL, support form recipient email.
- Announcement Bar: a slim bar above the header for current news, with its own text, link and background colour. Useful for "New products launched" or "Updated documentation".
- Footer & Contact: brand description, support column text and link, footer tagline note, copyright line with {year} and {sitename} placeholders, plus phone, email, address and opening hours with a show/hide switch. Footer columns can use assigned menus instead of the defaults.
- Products & Catalogue: catalogue-only mode (hide prices and purchasing, redirect cart/checkout/WooCommerce account), product enquiry button with custom text and destination, hide related and upsell products, show or hide SKU/category meta, products per row. Turn catalogue-only mode off if you ever want WooCommerce to sell normally.
- News & Private Areas: announcements per page, show or hide dates, and a comma-separated list of page slugs that require login (for example "downloads, technical"). This is a simple gate only: for genuine partner access control use a membership plugin, protect uploaded files and test while logged out.
- Login & Account: branded login screen with your logo, colours and heading, plus where partners are sent after login.
- 404 Page & Notices: heading, text and button for missing pages, and a sample-content reminder shown only to logged-in administrators while demo content is installed.
- Default Homepage: hero image, heading, description and resource links for the built-in homepage used before you build one in Elementor. It does not override Elementor pages.

WHAT IS EDITED WHERE
- Page content and demo homepage: Edit with Elementor. The layouts are native Elementor Free sections, columns and widgets, not a single HTML block. The theme uses normal classic sections for compatibility; Elementor may offer to convert sections into Flexbox containers.
- Header, colours and menus: WordPress Customizer and Menus, supplied by the theme. The header logo defaults to 56px tall (up from 48px) and can be set from 24px to 160px under Trade Portal Options > Brand, Colours & Layout > Logo height; the header grows with it on desktop and caps the logo at 46px on small screens. Elementor Free does not provide Elementor Pro's Theme Builder; the theme header and footer are not Elementor templates.
- News: WordPress Posts. A shortcode widget displays recent published posts. Click the widget to change the shortcode or replace it.
- Products: the Products page is an editable Elementor page with a [nexora_products] shortcode widget. With WooCommerce active and published products, it shows the WooCommerce product grid; without products it shows examples. The actual WooCommerce product archive and single-product pages use theme/WooCommerce templates, not Elementor Pro templates. Maintain products in Products > All Products.
- Support: the [nexora_partner_support] shortcode widget supplies a basic form using WordPress wp_mail. Set the recipient in Trade Portal Options > Header & Navigation and configure and test SMTP/delivery on your host. You can replace the shortcode with another form plugin if desired. The FAQ accordion beside it is [aqara_faq]: publish FAQs in the companion plugin's FAQs menu (question = title, answer = editor, category = group, Order = position) or use the Customizer fallback in Trade Portal Options > Installer FAQ when the plugin is not active.
- PDFs: three demonstration PDFs are imported to Media and linked to the editable buttons. They are sample documents, not official specifications. Replace them and the sample images before publishing. Trade Portal Options > Default Homepage only applies to the fallback homepage shown before an Elementor homepage is created; it does not overwrite Elementor page edits.

OPTIONAL WOOCOMMERCE
Install WooCommerce before importing to include four sample products, or use the Add example WooCommerce products button after installing it. The theme marks products non-purchasable, hides prices and add-to-cart output, and redirects normal cart, checkout and WooCommerce My Account pages. WordPress login/profile/logout are separate. Do not enter prices or sensitive sales/customer data if these must not be exposed: APIs and third-party extensions may expose stored values. Test with your plugins and block templates. The Products demo page is intentionally not assigned as the WooCommerce Shop archive, keeping it editable in Elementor Free.

DEMO REMOVAL
The Elementor demo importer tracks the new pages, files, news, products and menu it created. Remove Elementor demo permanently deletes those items, including your edits to them. Duplicate or back up anything you want to keep first. It restores the previous homepage/menu only if the site still points to the demo. It does not remove earlier demo imports or pages it did not create.

PRIVATE ACCESS AND LAUNCH
The theme alone does not restrict access. Configure a suitable membership/access-control plugin, secure uploaded files, and test while logged out before publishing private partner material. Configure WordPress email delivery, replace all placeholder content, test responsive layouts and forms, and use a child theme for code changes. The separate Next.js preview is a design demonstration and does not import its database or resources into WordPress.

== 2.10.0 ==
* The Support page FAQ is now customisable instead of a hard-coded sample list.
  Install/activate the companion Aqara Partner Resources plugin and use the new FAQs
  menu: the question is the title, the answer is the editor, FAQ categories are the
  group headings, and Page Attributes > Order controls the sequence. [aqara_faq]
  automatically uses published FAQs and falls back to the built-in samples when none exist.
* Without the plugin, edit FAQs in Appearance > Customize > Trade Portal Options >
  Installer FAQ using one "Category | Question | Answer" line per entry. That section
  also controls category grouping, one-open-per-category accordion behaviour, opening
  the first answer, and the sample-answer reminder.
* [aqara_faq] accepts category="setup,installation", limit="6", group="no",
  accordion="yes", open_first="yes", title="" and description="". [apr_faq] adds
  show_updated and FAQPage structured data (schema="no" to disable).
* FAQ output keeps the native <details> accordion, works with dark mode and prints cleanly.

== 2.9.0 ==
* Refreshed WordPress dropdown submenus with a floating card treatment, clear hover/focus states,
  smoother opening, better touch-friendly disclosure buttons and nested dropdown support.
* Added submenu theme controls under Appearance > Customize > Trade Portal Options > Header & Navigation:
  background, text, hover colours, border, width, corner style and shadow.
* These controls apply to regular WordPress menus and leave Max Mega Menu styling under that plugin's control.

== 2.8.0 ==
* Dark mode: a header switch with a dark palette for the header, cards, forms, footer, Elementor demo
  layouts and the companion plugin's resource library. No white flash on load, keyboard accessible,
  and screen-reader labelled.
* Dark mode starting scheme: match the visitor's device (default), always light or always dark.
  Visitor choices are remembered per browser.
* Dark-mode logo: upload a separate light/white logo for dark backgrounds. The header swaps
  automatically and the footer uses it by default.
* Elementor pages you build yourself keep their own widget colours; use Elementor's global colours and
  per-widget settings if you add custom backgrounds. The included demo layouts and the theme's own
  templates, shortcodes, forms and the companion plugin's library all follow dark mode automatically.
* Logo is now larger by default (56px, was 48px); the Logo height setting accepts 24-160px and the
  header grows with it. Small screens cap the logo at 46px so the header stays tidy.
* All dark-mode colours and both states of the switch button are editable in the Customizer.

== 2.6.0 ==
* Product "Ask about this product" button now pre-fills the Support form with product name and SKU.
* Support form pre-fills topic/product from apr_topic / apr_product links (works without the companion plugin).
* Products page shows the companion plugin's protocol / works-with filter bar when the plugin is active.
* Contrast fixes (breadcrumbs, text links, logout link) and WooCommerce button colour override fix.
* COMPANION PLUGIN: install "Aqara Partner Resources" for the resource library, partner-only downloads,
  firmware notes, product spec fields, comparison and enquiry list. See its readme.

GitHub updates
--------------
The active theme and active Aqara Partner Resources plugin check the latest published release of the public sigooding/wp GitHub repository for updates.
- Plugins screen (Plugins > Installed Plugins): shows "Enable auto-updates" in the Automatic Updates column, a "Check for updates" link under the plugin description, and an "Update now" notice whenever a newer GitHub release is published.
- Themes screen (Appearance > Themes): click the Aqara Trade Partner Portal theme card to open Theme Details, where "Enable auto-updates" and "Check for GitHub updates" appear alongside any available update banner.
- Dashboard > Updates: clicking "Check again" clears the 1-hour GitHub release cache and checks immediately.

Update checks are cached for up to an hour (with a 5-minute retry backoff if GitHub is unreachable or rate-limited). The updater does not use unreleased commits or prereleases, and it does not support private repositories. An inactive plugin or inactive theme cannot run its own update checker; keep it active to check for updates.

Keeping your WordPress changes across updates
---------------------------------------------
- Pages (including Elementor layouts), posts, WooCommerce products, media uploads, menus, Resources and Firmware live in the WordPress database and are not overwritten by theme or plugin updates.
- Customizer options (Trade Portal Options), logos, menu location assignments and Additional CSS are tied by WordPress to the active theme folder name. The updater now keeps your existing installation folder even during manual ZIP uploads ("Add New > Upload Theme / Upload Plugin" -> "Replace active with uploaded"), backs up your settings independently of the folder name, and automatically migrates your previous Customizer settings, logos, menus and Additional CSS if the theme was previously installed under a different folder name (such as wp-main).
- Do not edit PHP, CSS or JS files directly in Appearance > Theme File Editor or Plugins > Plugin File Editor: WordPress replaces the theme and plugin directories on every update. Put CSS overrides in Appearance > Customize > Additional CSS, or create a Child Theme (Template: aqara-trade-theme) — the parent theme automatically loads its own stylesheet before your child theme's style.css.

Once this workflow is merged into main, each push to main automatically builds both ZIPs and publishes a GitHub release. It adds the workflow run number and attempt to each component's three-part base version in the packaged files, so both receive an update on every release. Source versions stay unchanged; if you change a base version in the source, increase it and keep APR_VERSION equal to the plugin header. Do not decrease base versions. The updater only checks the latest full release; avoid publishing a manual release without both correctly versioned ZIPs. Enable auto-updates for the theme and plugin in WordPress to install future updates automatically. The first installation remains manual. GitHub Actions must be enabled with permission to write repository contents.

Why the visible menu may not appear in Appearance > Menus
--------------------------------------------------------
If no menu is assigned to Primary navigation, the header renders built-in fallback links (Home, Products, Technical, Marketing, Training, Downloads, News and Support). These links are theme code, not a saved WordPress menu. The two footer columns also have built-in fallback links unless their respective menu locations are assigned. Create a menu in Appearance > Menus, add the desired pages or custom links, and assign it to Primary navigation. Create/assign menus to Footer: Explore and Footer: Partner resources to replace the footer links. On sites where the Menus screen is hidden, use Appearance > Customize > Menus, if available. The demo importer also creates an 'Aqara Elementor Demo ...' menu and can assign it to Primary navigation when its checkbox is selected; importing creates demo content, so do not run it just to edit your existing navigation. Max Mega Menu, if enabled for the location, controls that menu's presentation.

Adding menu subheadings / dropdown items
---------------------------------------
Create and assign a Primary navigation menu as described above. In Appearance > Menus, add your pages or custom links, then drag an item slightly to the right beneath its parent to make it a sub-item; save the menu. The theme displays sub-items as polished dropdown cards on desktop and expandable sections on mobile. Parent links remain clickable. More nested levels can be added the same way. Customise dropdown colours, width, corners and shadow in Appearance > Customize > Trade Portal Options > Header & Navigation. If Max Mega Menu controls the Primary location, configure its dropdowns in that plugin instead. The built-in fallback links are not editable menu items; assign a menu first.

Automatic releases and updates
------------------------------
Merge this workflow into main. A push to main starts the "Publish WordPress updates" GitHub Actions workflow; it builds two ZIPs with increasing package versions and publishes them together in a release. Check Actions and the release page if a run fails. Download the first release ZIPs and install them manually to bootstrap the updater. On the site, enable auto-updates for the theme and plugin; WordPress then checks periodically and installs future releases on its own schedule. Back up before enabling automatic installation. Updates from every push to main affect both components, so review changes before merging. A failed run can be retried from Actions; only the current main commit can be published. The first merge must trigger a push to main after this workflow is present. WordPress checks can be cached for up to an hour.
