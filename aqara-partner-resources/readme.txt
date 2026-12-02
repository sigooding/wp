=== Aqara Partner Resources ===
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later

Companion plugin for a B2B distributor portal. Adds a resource library, partner-only downloads,
firmware release notes, product spec fields, catalogue filters, side-by-side comparison and an
enquiry list, and editable FAQs for the Support page. Deliberately contains no pricing,
cart or checkout.

== Why a plugin and not the theme? ==
Content should survive a theme change. Resources, firmware notes and product fields live here;
the theme only styles them. The plugin also works with any theme (it falls back to neutral colours).

== Install ==
1. Plugins → Add New → Upload Plugin → choose the ZIP → Activate.
2. Resources → Help & Setup → "Create sample content" to see everything working.
3. Add [apr_resources] to your Downloads / Technical pages, [apr_firmware] to a Firmware page
   and [apr_faq] (or the theme's [aqara_faq]) to your Support page
   (Elementor: drag a Shortcode widget and paste the shortcode).
4. If /resources/, /firmware/ or /faqs/ shows a 404, go to Settings → Permalinks and click Save.

== Daily use ==
* Resources: upload a file (or paste an external link), set Resource type, tag the related product
  by its slug (e.g. hub-m3), choose Audience. "Partners only" = login required.
* Firmware: one post per release with version, date, type and notes.
* FAQs: one post per question (title = question, editor = answer), grouped by FAQ category
  and ordered by Page Attributes > Order.
* Products (WooCommerce): fill the "Partner portal details" box; this powers filters,
  comparison and the product page spec table. Leave prices blank.
* Partners: Users → Add New → Role "Trade Partner". That role can download partner-only files.

== Shortcodes ==
[apr_resources type="" product="" limit="12" filters="yes"]
[apr_firmware product=""]
[apr_faq category="" limit="0" group="yes" accordion="no" open_first="no"]
[apr_product_resources product=""]
[apr_compare]            (place on a page with slug "compare")
[apr_enquiry_list]

== Security notes ==
Partner-only files are served through a login-checked URL and the direct file link is never shown.
For strong protection, upload them to wp-content/uploads/partner-only/ and block that folder at the
web server level (instructions in Help & Setup). Test while logged out.

== Sample content ==
Everything created by "Create sample content" is prefixed SAMPLE and can be removed in one click.
Replace with official Aqara documents, release notes and product data before launch.

== Editable FAQs ==
FAQs are a separate content type so support answers survive a theme change.
* Add FAQs in the FAQs menu: title = question, editor = answer, FAQ category = group,
  Page Attributes > Order = position (lower first; ties fall back to newest).
* [aqara_faq] (theme) automatically uses published FAQs. [apr_faq] works on any page
  with category, limit, group, accordion, open_first, title, description, show_updated
  and schema options. FAQPage structured data is emitted by default for search engines.
* "Create sample content" adds 6 sample FAQs and 4 categories; "Remove sample content"
  removes them along with the other demo items.
* FAQs are public on purpose. Do not put partner-only instructions in them.

GitHub updates: while this plugin is active it checks published releases of the public sigooding/wp repository. On Plugins → Installed Plugins you can click "Enable auto-updates" in the Automatic Updates column or "Check for updates" in the plugin row, and newer packaged releases appear in Plugins and Dashboard → Updates. Uploading a newer ZIP manually via Plugins → Add New → Upload Plugin also updates the existing directory in place. Resource posts, firmware notes and product details live in the WordPress database and are preserved across updates; do not edit plugin PHP/CSS/JS files directly in the Plugin File Editor.
