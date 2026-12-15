=== Portale Funebre Necrologi ===
Contributors: digitaliasrl
Tags: obituaries, condolences, funeral, memorials, necrologi
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display and manage Memora obituaries directly from your WordPress website.

== Description ==

Display and manage Memora obituaries directly from your WordPress website.

== External services ==

This plugin connects to Memora to retrieve and display obituary data, ceremony information, images, statistics, and condolence settings configured for the connected account. It sends the configured client ID and API key when the site requests obituary lists, single obituary data, or statistics.

When a visitor submits a condolence message, the plugin sends the submitted form data to Memora, including the obituary slug, selected delivery type, first name, last name, email address, phone number, and message text, plus the answers to any additional fields the site administrator adds to the condolence form. The plugin also creates optional WhatsApp share/contact links using WhatsApp URLs when WhatsApp condolences or sharing are enabled for an obituary.

Memora is provided by Digitalia Srl. Service information and terms: https://portalefunebre.com/ . Privacy Policy: https://digitalia.srl/dichiarazione-sulla-privacy-ue/ .

WhatsApp is provided by WhatsApp LLC/Meta. Terms: https://www.whatsapp.com/legal/terms-of-service . Privacy Policy: https://www.whatsapp.com/legal/privacy-policy .

When the IndexNow option is enabled (default) and the site allows search engines to index it, the plugin notifies IndexNow when an obituary is published, updated or removed. It sends the site host, the site's IndexNow key and the list of the affected obituary URLs to https://api.indexnow.org/indexnow , which shares them with the participating search engines (such as Microsoft Bing). No visitor data is sent. IndexNow terms: https://www.indexnow.org/terms . Microsoft Privacy Statement: https://privacy.microsoft.com/privacystatement . The option can be disabled in the plugin settings (SEO tab).

== Installation ==

1. Upload the plugin directly, or install it from the WordPress plugin's page.
2. Activate the plugin within the 'Plugin' page in WordPress.
3. Use the plugin by the menu in the WordPress backend admin.

== Frequently Asked Questions ==

= How Does Portale Funebre Necrologi Work? =

It offers an API Interface for linking Memora directly to your website.

= Where can i get in touch to receive support? =

To receive support, contact us at [support@portalefunebre.com](mailto:support@portalefunebre.com).

== Changelog ==

= 1.0 =
* First plugin version.
* PortaleFunebre API integration
* Stats displaying
* Single and List Obits display
* Add various display settings

= 1.0.1 =
* Fixed facebook sharing

= 1.0.2 =
* Improved vertical layout image on facebook share
* Added option to open in a new tab for the main image on the single obituary

= 1.0.5 =
* Added support for obituaries sorting on obituaries list
* SEO compliant H1 for single obituary title
* GoogleMap now forced to use italian as language
* Using italian format for date in the Obituaries page

= 1.1.0 =
* SEO: obituaries, lists and slider are rendered server side, so search engines read names, texts and links directly in the HTML
* SEO: each obituary has its own title, meta description, canonical URL, Open Graph tags and structured data (Person and funeral Event)
* SEO: Yoast SEO integration (meta, breadcrumbs, schema graph and an obituaries sitemap in the Yoast sitemap index); WordPress core sitemaps are used when Yoast is not active
* SEO: real 404 status for missing obituaries and temporary 503 status when the portal cannot be reached
* SEO: periodic update check that refreshes page caches and notifies IndexNow when obituaries change
* Sharing: share buttons now share the obituary URL directly, which has its own Open Graph tags with the compact photo preview; old /pf-share/ links permanently redirect to the obituary
* New SEO settings tab with search result preview
* Obituaries admin page rebuilt as a standard WordPress list table (search, views, sorting, pagination)
* New obituary detail page in the admin: all portal data, received condolences, and per-obituary SEO settings (SEO title, meta description, focus keyphrase with analysis, noindex, canonical URL, social title, description and image)
* Local cache of portal data, with a backup copy used when the portal does not respond
* Advanced condolence form editor

= 1.1.1 =
* Sharing: with Yoast SEO active, the obituary photo is now the only Open Graph image, so WhatsApp no longer shows the image of the page hosting the obituary
* Condolence form editor: new compact settings for the submit button, with colors for normal, hover, pressed and focus states, border, spacing, text style, hover effect, transition and shadow
* Condolence form editor: removed the "Buttons text" color from the Colors section (still applied by the quick color combinations)

= 1.1.2 =
* Portal data is now checked every minute and only the obituaries modified since the last check are downloaded and refreshed (requires the updated portal; with an older portal the full list is compared and only the changed obituaries are refreshed)
* Removed the "data refresh interval" setting: cached data no longer expires every few minutes, it is refreshed when the obituary changes on the portal (every 5 minutes if WP-Cron is not running)
* Removed obituaries are detected even when the portal response is incremental; a portal error message is no longer mistaken for an empty obituary list
* Sharing: on single obituaries the Avada theme Open Graph tags are removed, so Facebook no longer shows the page builder code as the description

= 1.1.3 =
* Obituary list, slider and single obituary check the portal for changes right after the page has loaded: new obituaries are added, modified ones are updated and removed ones disappear without reloading the page, even when the page comes from a page cache (caching plugins, Cloudflare)
* The portal is queried at most once every 15 seconds for the list and for each obituary, whatever the number of visitors; page cache purge, social images and IndexNow run after the response has been sent
* Modified obituaries are tracked with Unix timestamps taken from the portal clock, so a different time zone, daylight saving time or a wrong clock on either server no longer delays or skips updates
* WP-Cron now runs the check every 15 minutes only as a safety net for sitemaps and IndexNow
* Public read requests no longer require the nonce, so pages served from an old page cache can still refresh their data
* The ceremony map and the donations box can appear or disappear when the obituary is updated

= 1.1.4 =
* Sharing: sharper obituary photo on Facebook, WhatsApp and other social networks; the image is now 640px high (it was 300px wide), small photos are enlarged and photos wider than 590px are cropped equally on both sides
* Sharing: higher image quality, with the file size kept under the WhatsApp limit by reducing the dimensions of very heavy images

= 1.1.5 =
* New: automatic thank-you email to people who leave a condolence, sent with the WordPress mail function once the portal confirms the message. Three templates, simple message editor with headings, placeholders, colors, backgrounds, fonts, optional image, sender settings, live preview and test email
* Condolence form: anti-spam protection with a hidden honeypot field and a limit of submissions per IP address
* Condolence form: when the page comes from a page cache with an expired security token, a new token is requested and the message is sent anyway; network errors now show the error message
* Fixed a fatal error on PHP 7.4
* Fixed the old /ofadmin login link, which redirected to the WordPress dashboard instead of the portal login
* API credentials are now correctly encoded in portal requests
