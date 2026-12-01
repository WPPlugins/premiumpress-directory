=== PremiumPress Directory – Business Listings, Maps & Reviews ===
Contributors: premiumpressthemes
Tags: directory, business directory, listings, map, reviews
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build a local business directory with search, maps, reviews, opening hours and front-end submissions. Works with any theme.

== Description ==

PremiumPress Directory turns any WordPress site into a local business directory. Add listings yourself or let businesses submit their own, and give visitors a search with a map, distances and reviews.

It works with any theme, block or classic, and looks at home in both: it uses your theme's fonts and colours instead of bringing its own.

= What you get, free =

* **Listings** with categories, tags and locations, photos, contact details, address and opening hours ("Open now" is worked out for you).
* **Business details**: price range, payment methods, parking, accessibility, Wi-Fi, appointments and languages spoken.
* **Search** by keyword, category, location, or distance from a place or the visitor's own location, with a results map and a sort menu (nearest, newest, name, highest rated).
* **Maps** on every listing with a "Get directions" link, and a drag-the-pin location picker for admins and on the "Add a listing" form. Maps use OpenStreetMap, so there is no API key to set up. They stay off until you turn them on in Settings, because the map images load from OpenStreetMap's servers.
* **Front-end submission**: members add and edit their own listings, with moderation, photo uploads and an optional terms checkbox.
* **My listings**: members see their listings' status, and can edit, renew or delete them. Their saved favourites appear here too.
* **Star reviews**, with the average shown on the listing. Listing owners can post one public reply under each review, and the reviewer is told by email.
* **Favourites**, **Report this listing** (with a Reports screen for admins) and a **contact-the-owner** form.
* **Email notifications** for new submissions, approvals, rejections and expiry.
* **Listing expiry** with renewal reminders, and a **Featured** flag that lists items first.
* **Spam protection** on every public form, with no puzzles and no third-party services.
* **Google-friendly listing pages** with LocalBusiness structured data (address, map position, opening hours, ratings).
* **Import and export**: download every listing as a CSV file, edit it in a spreadsheet and import it back, or bring in listings from any CSV file, with photos fetched from their web addresses.
* **Switch from another plugin**: copy your listings from Directorist, GeoDirectory or Business Directory Plugin, with their categories, contact details, map position, opening hours, photos and reviews.
* **Setup wizard and sample content**: six example listings with photos and real map positions, removable in one click.
* **Blocks** for search, listing grids, the submission form and My listings, plus matching shortcodes for classic sites.
* **Lightweight**: nothing loads on pages that don't use it. The map library is bundled; no code comes from outside servers.

= Need more? =

The plugin is complete on its own. When you want more, the **PremiumPress Directory theme** adds ready-made homepage designs, paid and featured listing packages with payment gateways, unlimited custom fields, Country › City › Area locations, search filters and saved-search alerts, Google Maps and Mapbox, member messaging and dashboards, and an AI site generator.

It stores listings exactly the way this plugin does. Activate the theme and your listings, reviews and favourites are already there, with nothing to import. [See the Directory theme](https://www.premiumpress.com/wordpress-directory-theme/).

== Installation ==

1. Install the plugin from **Plugins › Add New** and activate it.
2. The setup wizard opens. Choose a few basics, add the sample content if you like, and you're done.
3. Your directory, "Add a listing" and "My listings" pages are created for you. Add them to your site's menu.

To let visitors create accounts and submit listings, turn on **Settings › General › Anyone can register**.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. It is tested with block themes (such as Twenty Twenty-Five) and classic themes (such as Astra). Listing pages use your theme's header, footer, fonts and colours. On block themes the plugin adds a "Single Listing" template, which you can edit in the Site Editor.

= Do I need a Google Maps API key? =

No. Maps use OpenStreetMap, which needs no key.

= Can visitors submit listings? =

Yes, once they have an account. Put the "Add a listing" page in your menu. With moderation on (the default), new listings wait for your approval.

= Can I move my listings from another directory plugin? =

Yes. Go to **Directory › Import / Export**. If listings from Directorist, GeoDirectory or Business Directory Plugin are on your site, a "Switch from another plugin" section appears with a button for each. Your listings are copied with their categories, contact details, map position, opening hours, photos and reviews. The other plugin's data is left as it is, and each listing is copied only once. It works whether the other plugin is still active or switched off.

= Can I import listings from a spreadsheet? =

Yes. Save the spreadsheet as CSV and import it from **Directory › Import / Export**. Only a "Title" (or "Name") column is needed; the screen lists every column you can use. To update listings in bulk, export them first, edit the file and import it back. With **Settings › Address lookup** on, imported listings that have an address but no map position get one afterwards, one address a second as the lookup service asks.

= How do I remove the sample listings? =

Go to **Directory › Settings** and press **Remove sample content**. It removes the samples, their photos, and any categories they added that you haven't used.

= Can I change how listings look? =

Yes. Copy any file from the plugin's `templates` folder into a `premiumpress` folder in your theme and edit it there.

= What happens to my listings if I deactivate the plugin? =

They stay in your database. Deleting the plugin removes only its settings, never your listings. A PremiumPress theme can use them directly.

= Is it translation-ready? =

Yes. All text uses the `premiumpress-directory` text domain, and translations are managed on translate.wordpress.org.

== External services ==

The plugin uses these services only as described here.

**OpenStreetMap map tiles**: OFF by default. If a site owner turns on **Settings › Maps**, the map images on listing, search, "Add a listing" and admin screens are loaded by the visitor's browser from `tile.openstreetmap.org`. The request includes the visitor's IP address and the part of the map being viewed. No listing data is sent. [OpenStreetMap Foundation privacy policy](https://osmfoundation.org/wiki/Privacy_Policy), [tile usage policy](https://operations.osmfoundation.org/policies/tiles/). Busy sites can switch to another tile provider with the `premiumpress_map_tiles` filter.

**OpenStreetMap Nominatim (address lookup)**: OFF by default. If a site owner turns on **Settings › Address lookup**, a listing's address, or a place a visitor types into the search, is sent from your server to `nominatim.openstreetmap.org` to find its map position. Results are cached. [Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/), [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

**OpenStreetMap directions**: the "Get directions" link opens `openstreetmap.org` in a new tab when a visitor clicks it. Nothing is sent until then.

**Photos in an imported CSV file**: only when a site owner imports a CSV file that lists image web addresses, your server downloads those images from the addresses in that file. Nothing is sent to them apart from the normal request for the image.

== Privacy ==

* **Contact form**: messages are emailed to the listing's owner and are not stored.
* **Reviews and reports**: saved as WordPress comments, so the usual comment tools apply.
* **Owner replies**: saved as a WordPress comment under the review. The reviewer gets one email when a reply is first posted, if email notifications are on.
* **Favourites**: stored in the member's user profile.
* **Spam protection**: uses a hidden field and a timestamp, with no cookies or tracking.
* **"Use my location"**: runs in the visitor's browser, which asks their permission first. Only the coordinates go into the search address.

== Credits ==

* [Leaflet](https://leafletjs.com/) 1.9.4 (BSD 2-Clause), bundled for maps. Its licence is in `assets/vendor/leaflet/LICENSE`.
* The sample photos in `assets/sample/` were made for this plugin and are released under the same licence as the plugin (GPLv2 or later).

== Screenshots ==

1. Search with a map, distances and a sort menu.
2. A listing page: photos, details, contact, opening hours, map and reviews.
3. The "Add a listing" form.
4. My listings.
5. The setup wizard.
6. Editing a listing in the admin, with the drag-the-pin map.

== Changelog ==

= 1.0.1 =
* New: listing owners can reply to reviews. The reply shows under the review, and the reviewer is told by email.
* New: Import / Export screen. Export your listings as a CSV file, edit them in a spreadsheet and import them back, or import listings from any CSV file.
* New: copy your listings from Directorist, GeoDirectory or Business Directory Plugin.
* New: a drag-the-pin map on the "Add a listing" form, when maps are on.
* Improved: the opening hours on the "Add a listing" form now fit neatly on every screen size.
* Improved: the review and contact forms link to your privacy policy, when you have one.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
Owner replies to reviews, CSV import and export, and copying listings from Directorist, GeoDirectory or Business Directory Plugin.

= 1.0.0 =
First release.
