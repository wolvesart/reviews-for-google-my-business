=== Reviews for Google My Business ===
Contributors: fanny8p
Tags: google reviews, testimonials, google my business, reviews, social proof
Requires at least: 6.8
Tested up to: 7.2
Stable tag: 1.3.1
Requires PHP: 8.0
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display your Google reviews on your website: up to 100 reviews, five layouts, categories and a visual editor. Free, with no premium version.

== Description ==

Reviews for Google My Business imports the reviews of your Google Business Profile and displays them on your site with a shortcode. Everything is free: there is no premium version.

= What you get =

* **Up to 100 reviews**, synchronized automatically (once a day by default)
* **Five layouts**: grid, masonry, slider, list and a Google rating badge
* **Widgets**: each one has its own reviews, layout, style and shortcode
* **Visual editor** with a live preview on desktop and mobile: colors, corner radius, columns
* **Categories and job titles** to sort your reviews and show the right ones on each page
* **Fast**: reviews and photos are stored on your server, a page view never calls Google
* **Private**: no visitor data is sent to Google
* **Accessible**: usable with a keyboard and a screen reader

= Before you start =

The plugin reads your reviews through the official Google API, which requires a one-time setup:

* your Business Profile must have been verified for more than 60 days;
* you create a free Google Cloud project (about 20 minutes with the guide included in the plugin);
* Google approves your API access request, which takes up to 14 days.

The **Documentation** tab of the plugin guides you step by step, with a checklist that ticks itself as you progress and a ready-to-use prompt for an AI assistant that can act in your browser.

= How it works =

1. Connect your Google account in **Google Reviews → Configuration**.
2. Create a widget in **Google Reviews → Widgets**: choose its reviews, layout and style while watching the preview.
3. Paste its shortcode, for example `[wgmbr_reviews id="12"]`, in any page, post or widget area.

= Security =

* OAuth 2.0 with PKCE; Client Secret and tokens encrypted with libsodium
* Reviews and widgets can only be managed by administrators, and are not exposed in the REST API
* Nonce and capability checks on every action that changes something; the public "Show more" request is signed instead, so it keeps working on cached pages

== External Services ==

This plugin connects to Google APIs to authenticate and retrieve your Google Business Profile reviews. **Important:** You maintain full control and no visitor data is sent to Google.

= Google OAuth 2.0 Authentication =

**Service:** Google OAuth 2.0 Authorization Server
**Domain:** accounts.google.com
**Purpose:** Secure authentication to access your Google Business Profile
**When used:** When you click "Connect with Google" in settings
**Data sent:** Client ID, redirect URI, requested permissions
**Privacy:** No personal or visitor data is transmitted

**Service:** Google OAuth 2.0 Token Server
**Domain:** oauth2.googleapis.com
**Purpose:** Exchange authorization codes for access tokens, refresh them, and revoke access
**When used:** After authorization, for token refresh, when you click "Revoke access" and when you uninstall the plugin
**Data sent:** Authorization code or refresh token, Client ID, Client Secret, redirect URI

Google Terms of Service: https://policies.google.com/terms
Google Privacy Policy: https://policies.google.com/privacy

= Google My Business APIs =

**Service:** Google My Business Account Management API
**Domain:** mybusinessaccountmanagement.googleapis.com
**Purpose:** Retrieve your Google Business Profile accounts
**When used:** During setup, when clicking "Refresh list"
**Data sent:** Access token only

**Service:** Google My Business Business Information API
**Domain:** mybusinessbusinessinformation.googleapis.com
**Purpose:** Retrieve the list of your business locations (name and title only), then the Google Maps link and the "Write a review" link of the selected location (used by the badge)
**When used:** During setup and when clicking "Refresh list"; the links at the next synchronization after a change of location, or when opening the Widgets page if they are missing
**Data sent:** Access token, Account ID, Location ID

**Service:** Google My Business API (v4)
**Domain:** mybusiness.googleapis.com
**Purpose:** Retrieve the reviews of your business location, its average rating and total review count
**When used:** At each synchronization: automatic (once a day by default, configurable) or when you click "Test reviews retrieval"
**Data sent:** Access token, Account ID, Location ID

**Service:** Google user content (reviewer profile photos)
**Domain:** googleusercontent.com, ggpht.com
**Purpose:** Download the reviewers' profile photos once, to store them on your server, in the `uploads/gmb-reviews` folder (no hotlinking)
**When used:** In the background after a synchronization, for new or changed photos
**Data sent:** None (plain image download)

**Scopes used:**

* `business.manage` - Permission to manage business information

Google My Business API Terms: https://developers.google.com/my-business/content/terms-of-service
Google APIs Terms: https://developers.google.com/terms

= Privacy & Security Notes =

* All communication uses secure HTTPS
* Reviews are downloaded and stored locally (no hotlinking)
* NO visitor, customer, or user data is sent to Google
* Only authentication tokens and business identifiers are transmitted
* You can revoke access anytime from plugin settings
* API credentials encrypted in WordPress database

By using this plugin, you agree to comply with Google's Terms of Service and Privacy Policy.

== Installation ==

1. Install and activate the plugin from **Plugins → Add New** (search for "Reviews for Google My Business"), or upload its zip file.
2. Open **Google Reviews → Configuration**, then the **Documentation** tab, and follow the guide for the Google Cloud part (summary below).
3. Enter your Client ID and Client Secret, click "Connect with Google", select your business location and click "Test reviews retrieval" to import your reviews.
4. Add `[wgmbr_reviews]` to any page or post: it shows the default widget. Customize it, or create other widgets, in **Google Reviews → Widgets**.

= Google Cloud setup in short =

**Prerequisites:** a Business Profile verified for more than 60 days, showing your website, and the Google account that owns or manages it.

1. Create a project at https://console.cloud.google.com and note its Project number
2. Request API access right away with the "Application for Basic API Access" form (https://support.google.com/business/contact/api_default): Google answers within 14 days
3. Configure the consent screen and publish the app (an app left in "Testing" mode is disconnected every 7 days)
4. Create an OAuth client (Web application) with the redirect URI shown in the plugin
5. Once approved, enable the My Business Account Management API, My Business Business Information API and Google My Business API

== Frequently Asked Questions ==

= Is this plugin really free? =

Yes. There is no premium version and no limited feature: the 100 reviews and every layout are included.

= How many reviews can I display? =

Up to 100. Choose how many in the **Number of reviews** field of a widget, or with the `limit` parameter of the shortcode (e.g. `limit="20"`).

= Why do I need a Google Cloud project, and how long does it take? =

Google only gives access to reviews through its API, which requires OAuth 2.0 credentials. Google Cloud is free for this usage. The setup takes about 20 minutes with the guide, and no coding. Google then approves your access request within 14 days: send it right after creating the project and do the other steps while waiting. The setup checklist tells you when access is granted (a quota of 0 requests per minute means "not approved yet").

= Can an AI assistant do the Google setup for me? =

Yes, if your assistant can act in your browser (through a browser extension). The Documentation tab contains a prompt already filled in with your website and redirect URI. You sign in to Google yourself and approve each form before it is sent; the Client Secret is never pasted in the conversation.

= I get an error 406 or 403 when returning from Google. What can I do? =

The firewall of your hosting (often ModSecurity) probably blocked the return to your site. Copy the full address of the error page, go back to **Google Reviews → Configuration**, open "Error 406 or 403 when returning from Google?" and paste it within 10 minutes. Never share this address publicly: it contains a temporary access code.

= Are reviews updated automatically? =

Yes. Reviews are synchronized in the background once a day by default (twice a day, daily, weekly or off, in **Configuration → Automatic synchronization**). New and edited reviews are imported, and reviews deleted on Google are removed. The synchronization uses WP-Cron, which runs when your site receives visits: on a site with very little traffic, a real server cron calling wp-cron.php makes it punctual.

= Does it slow down my site or use my Google quota? =

No. Reviews are displayed from your database: visitors never trigger a request to Google. Google is only called during a synchronization, far below the 300 requests per minute granted to approved projects. The slider script (Swiper.js) is only loaded when the Slider layout is used.

= Can I filter reviews by category or change their order? =

Yes. Create categories (e.g. "Training", "Design"), assign them to your reviews, then choose them in the **Content** tab of a widget or in the shortcode: `[wgmbr_reviews category="training"]`. The order is newest first by default; choose "Random" in the widget, or `order="random"`, to shuffle the reviews on every page load.

= Can I customize the design? =

Yes, in the **Style** tab of each widget: card background, stars, text and accent colors, "Show more" button color and corner radius. The preview shows every change instantly, on desktop and on mobile. The plugin works with any theme and is responsive.

= Can I display reviews on multiple pages? =

Yes. Create as many widgets as you need (a slider on the home page, a badge in the footer, the "Training" reviews on the training page…) and use their shortcodes wherever you want. Several widgets can share the same page.

= Is this GDPR compliant? =

The plugin does not send any visitor, customer or user data to Google. Only your business reviews are fetched and stored on your server.

= Can I translate the plugin? =

Yes. Translations are managed on translate.wordpress.org: https://translate.wordpress.org/projects/wp-plugins/reviews-for-google-my-business/

= Where can I get help? =

Check the **Documentation** tab of the plugin first. For issues, use the WordPress.org support forum or the GitHub repository.

== Screenshots ==

1. Reviews: every imported Google review, with its job title and its categories.
2. Categories: group reviews and filter them in a widget.
3. Configuration: Google connection, location, automatic synchronization and setup checklist.
4. Widgets: each widget has its own content, layout, style and shortcode.
5. Widget editor: choose a layout (grid, masonry, slider, list or badge) with a live preview.

== Changelog ==

= 1.3.1 =

**Bug Fixes:**

* When Google refuses the Client ID or the Client Secret, the plugin now says so and explains how to fix it, instead of reporting an expired connection. The setup checklist and the Documentation tab point to the credentials step.
* Quotation marks are no longer displayed as `&quot;` in the connection error message.
* The Client Secret field asks the browser not to fill in a saved password, which could replace the secret when saving the credentials.

= 1.3.0 =

**New Features:**

* Widgets: create as many widgets as you want in the new Widgets page. Each widget has its own reviews (number, categories, order), layout and style, and its own shortcode `[wgmbr_reviews id="…"]`.
* Widget editor with a live preview of the real widget, on desktop and on mobile.
* Three new layouts: Grid, List and Badge. The badge shows your Google rating; on click it opens the reviews in a window (with a "Leave a review" button) or your Google profile.
* Number of columns on desktop (1 to 4) and on mobile (1 or 2) for the grid, masonry and slider; number of reviews visible before the "Show more" button.
* Several widgets can share a page: each slider and each "Show more" button works on its own.
* The badge window loads 6 reviews at a time, with a "Show more" button for the next ones.
* Option to show the Google logo in front of the rating summary, with the look of the badge.
* The corner radius setting now also applies to the review windows and the buttons: 0 squares everything, and the badge window follows the curve of its cards.
* Automatic synchronization: reviews are now synchronized in the background (twice a day, daily or weekly, daily by default) using WP-Cron. Configure it in Google Reviews → Configuration → Automatic synchronization.
* Reviews deleted on Google are now removed from your site; edited reviews are updated. Job titles and categories you assigned are kept.
* The last and next synchronizations are shown on the Configuration and Reviews pages. If an automatic synchronization fails, the site administrator receives an email (at most one per hour, and the same error is not sent again for a week).

**Security:**

* Widgets can only be created, edited or deleted by administrators.
* Reviews and review categories are no longer exposed in the WordPress REST API, and all their capabilities now require `manage_options`: authors and editors can no longer create, edit or delete reviews.
* Client secret and OAuth tokens are now encrypted with libsodium (authenticated encryption). Existing values are migrated automatically on the next admin page load.
* The client secret is now decrypted only when talking to Google, never on regular page loads.
* OAuth now uses PKCE (RFC 7636) and a per-user state; the deprecated `plus.business.manage` scope was removed.
* "Revoke access" now also revokes the authorization at Google, and so does uninstalling the plugin.
* The "Show more" button can no longer be used to read reviews outside of the categories and the limit of its widget: the shortcode attributes it sends are signed.
* The selected location must be one of the locations returned by Google.
* The error log no longer stores review content, and nothing is kept in the database anymore.
* Reviewer photos are only downloaded from Google image hosts, with a size limit and protection against requests to internal addresses.
* Hardened: the review edit endpoint only accepts reviews, the shortcode `limit` is capped at 100, token requests have a timeout.

**Improvements:**

* Widgets have their own menu entry: Google Reviews → Widgets.
* The editor only shows the settings that apply to the chosen layout (for example no "Show more" color for the slider), and the accent color explains what it changes for each layout.
* Star ratings are shown as icons in the reviews list of the admin.
* The admin menu uses the star of the new WordPress icon library (WordPress 7.2 and later; the previous icon is kept on older versions).
* Harmonized text sizes in the review cards (review, name and job title).
* The "Leave a review" button of the badge window appears as soon as the link of your Google profile is known; the Widgets page fetches it if needed.
* Faster synchronization: reviews unchanged on Google are skipped without any database write.
* Reviewer photos are downloaded in small batches in the background, so large review sets no longer risk a timeout. A photo changed on Google is refreshed.
* The rating summary now shows Google's own average rating and review count (identical to your Business Profile, including ratings left without a comment).
* Credentials that cannot be decrypted (for example after copying the database to another site) are now reported as missing instead of "configured".

**Guided setup:**

* New setup checklist (Configuration and Documentation tabs) that ticks itself: credentials, Google connection, API access approved, APIs enabled, location, reviews imported, automatic synchronization.
* New fallback when the firewall of your hosting (ModSecurity) blocks the return from Google with an error 406 or 403: paste the address of the error page in the Configuration tab to complete the connection.
* A failed Google connection now shows the reason in the Configuration tab.
* Google errors are now explained: an API not enabled (with a direct link to enable it), access not approved yet (quota of 0), expired connection, Google account without access to the profile.
* Rewritten Documentation: prerequisites (profile verified for 60+ days, website, project number), access request first since Google takes up to 14 days, app publication to avoid a disconnection every 7 days, the three APIs to enable, up-to-date troubleshooting.
* Ready-to-use prompt for an AI assistant that can act in the browser, filled in with your website and redirect URI, with a Copy button.
* Readme: removed the Schema.org claim (the plugin does not output structured data), documented the Google My Business API (v4) and photo downloads in External Services.

**Accessibility:**

* The review popup is now a real dialog for screen readers: keyboard focus moves into it, stays inside while it is open (Tab / Shift+Tab), and returns to the "Read more" button when it closes (Escape, close button or overlay).
* "Read more" buttons tell screen reader users whose review they open.
* Star ratings are announced as text ("Rated 4.8 out of 5") instead of a series of images.
* Slider arrows are now real buttons, reachable with the keyboard and labelled "Previous review" / "Next review". Slides and pagination dots are labelled, and the visible review is announced when the slide changes.
* After "Show more" (Masonry layout), keyboard focus moves to the first newly loaded review.
* Visible focus outline on all interactive elements, and no slide or popup animation for visitors who enabled "reduce motion" in their system.
* Reviewer photos are now decorative (the name is written right next to them), so screen readers no longer read each name twice.

**Performance:**

* Reviewer photos are stored in WebP with their dimensions, scripts load deferred, and the review window reuses the card instead of duplicating every review in the page.
* The next "Show more" batch is only preloaded when the button is about to be used, instead of on every page view.
* No review query for a badge that opens the Google profile, and no needless counting for the slider.
* Credentials, tokens and the location list are no longer loaded on every page of the site, only where they are used.

**Bug Fixes:**

* Fixed: reviewer initials with an accent (e.g. "Élodie") were displayed as a broken character.
* Fixed: the "API not authenticated" setup message was visible to visitors when no review was available; it is now shown to administrators only.
* Fixed: reviews with an unspecified rating lowered the local average.
* Fixed: refreshing the location list did not clear its cache on sites using a persistent object cache (Redis, Memcached).
* Fixed: the photo of a deleted review stayed on the server (the cleanup looked for a JPG file, photos are stored in WebP).
* Fixed: no confirmation was displayed after saving the credentials, the location or the synchronization frequency, or after connecting or revoking the Google account.
* Fixed: accounts with more than 100 locations only showed the first 100.
* Fixed: a failed automatic synchronization could send two emails, and one more at each new attempt.
* Synchronization now reads up to 50 pages of reviews (10 before); beyond that, reviews deleted on Google are not removed from the site.

**Compatibility:**

* Your shortcodes keep working: `[wgmbr_reviews]` without id displays the default widget, created from your current layout and colors. The `limit`, `category`, `order` and `show_summary` attributes still apply and take precedence over the widget.
* The Shortcode and Customization tabs are replaced by the Widgets page (Google Reviews → Widgets).

= 1.1.2 - 2026-07-27 =

**Bug Fixes:**

* Fixed: Admin styles and scripts not loading on the Configuration and Categories pages on translated (non-English) sites. The page hook suffixes are now captured from WordPress instead of being hardcoded from the translated parent menu title.

= 1.1.1 - 2026-07-21 =

**Bug Fixes:**

* Fixed: "Read more" button missing on truncated reviews in the Slider layout (reviews were measured before the slider sized its slides)
* Fixed: "Read more" button now appears and disappears correctly when resizing the window or switching breakpoints

= 1.1.0 - 2026-07-18 =

**New Features:**

* Added: Masonry grid layout as an alternative to the slider (selectable in Customization → Layout)
* Added: Live preview panel in the Customization tab (layout and style changes are previewed instantly)
* Added: Layout-specific style options — Navigation color (formerly Accent color) shows for the Slider layout, "Show more" button color for Masonry
* Added: Random sort mode

**Improvements:**

* Improved: Color fields redesigned as compact picker pills (swatch + editable hex value)

**Performance:**

* Improved: Swiper (JS + CSS) now loads only when the Slider layout is active
* Improved: Masonry grid is pure CSS (multi-column) — no JavaScript layout library
* Improved: Masonry layout only fetches the first 9 reviews on page load, the rest on demand
* Improved: The next Masonry batch is prefetched in the background, so "Show more" feels instant
* Improved: Review parsing now reads the WordPress term cache instead of running one SQL query per review

**Bug Fixes:**

* Fixed: Hide the left navigation arrow when there are no previous slides
* Fixed: Saving a card border radius of 8px was ignored (default value mismatch)

= 1.0.7 - 2025-12-22 =

**Bug Fixes:**

* Fixed: Job titles are now preserved when syncing reviews from API

**Performance:**

* Improved: Slider performance on mobile devices with many reviews
* Added: Lazy loading for review images

**Improvements:**

* Improved: Modal scrollbar visibility and styling for better user experience
* Improved: Modal close button positioning with sticky behavior

= 1.0.6 - 2025-12-12 =

**Improvements:**

* Improved: Improved bullets pagination to ensure correct rendering even with a large number of slides loaded.
* Improved: Disabled loop on slider for better user control
* Added : Information about Google Quotas usage in tab Documentation

= 1.0.5 - 2025-11-27 =

**Bug Fixes:**

* Fixed: Slider not displaying due to missing Swiper CSS import
* Fixed: Improved original text extraction from Google translated reviews (now handles both translation formats)

**Improvements:**

* Improved: Disabled autoplay on slider for better user control
* Improved: Added Swiper CSS to frontend styles for proper slider rendering

= 1.0.4 - 2025-11-21 =

**New Features:**

* Added: French translation (fr_FR)

**Improvements:**

* Improved: Slider now works correctly with only 2 reviews (displays 1 slide at a time with loop enabled)
* Improved: Reviews table now has horizontal scroll on screens smaller than 1200px
* Improved: Documentation code follows WordPress i18n best practices (URLs moved out of translatable strings)
* Fixed: Navigation and grab functionality now work properly with 2 reviews on all devices

= 1.0.3 - 2025-01-19 =

**Documentation:**

* Improved: Simplified plugin title for better clarity
* Improved: More professional tone (reduced excessive capitalization)
* Added: "Before start" section with setup prerequisites and Google validation timeline
* Improved: Better user expectations about initial configuration requirements

= 1.0.2 - 2025-01-19 =

* Updated: README short description to comply with 150 character limit

= 1.0.1 - 2025-01-19 =

**Bug Fixes:**

* Fixed: Slider layout broken when displaying 1-2 reviews (now uses static layout with proper centering)
* Fixed: Shortcode generator showing incorrect prefix (`gmb_reviews` instead of `wgmbr_reviews`)
* Fixed: Missing frontend JavaScript file (app.js was not enqueued, preventing slider from working)
* Fixed: Review card width issues in slider mode

**Improvements:**

* Changed: Increased default review limit from 50 to 100
* Changed: Slider automatically adapts - static layout for 1-2 reviews, slider for 3+ reviews
* Improved: Better responsive design for small review counts

**Documentation:**

* Removed emojis from README for better WordPress.org compliance
* Updated all documentation to reflect 100 review limit
* Improved professional appearance and formatting

= 1.0.0 - 2025-01-19 =

**Initial Release - Built for the Community**

**New Features:**

* Display up to 100 Google My Business reviews
* Beautiful modern slider with smooth animations
* Category system for review organization
* Advanced color customization panel
* OAuth 2.0 secure authentication
* Flexible shortcode with multiple parameters
* Automatic review synchronization
* Local storage (no hotlinking)
* Responsive design for all devices
* SEO-optimized markup
* Translation-ready (EN, FR included)

**Security:**

* WordPress.org compliance: All functions prefixed with `wgmbr_`
* Enhanced data sanitization and validation
* OAuth 2.0 with CSRF protection (state parameter)
* Encrypted credential storage
* Prepared SQL statements
* Input/output escaping

**Performance:**

* Smart 1-hour caching system
* Optimized database queries for 100+ reviews
* Lazy loading for images
* Minified assets (CSS/JS)
* CDN-ready

**Developer Features:**

* Clean, documented code
* WordPress coding standards compliant
* Laravel Mix build system
* Source files included (src/)
* GitHub repository available

**Bug Fixes:**

* Fixed slider layout for 1-2 reviews (now uses static layout)
* Fixed shortcode prefix in generator (`wgmbr_reviews` instead of `gmb_reviews`)
* Fixed missing app.js enqueue (JavaScript now loads correctly)
* Fixed review card width in slider mode

== Upgrade Notice ==

= 1.3.1 =
Clearer error message when Google refuses the Client ID or the Client Secret, and protection of the secret field against browser autofill.

= 1.3.0 =
Major update: saved widgets with five layouts and a live preview, automatic synchronization of your reviews, stronger security (REST API closed, libsodium encryption, OAuth PKCE) and full keyboard and screen reader support. Your current shortcodes keep working. Recommended for all users.

= 1.1.2 =
Fixes broken admin styling on the Configuration and Categories pages for sites running WordPress in a language other than English.

= 1.1.1 =
Fixes the "Read more" button not showing on truncated reviews in the Slider layout.

= 1.1.0 =
New Masonry grid layout with AJAX "Show more" button, live preview in the Customization tab, and faster frontend: the slider library now loads only when the Slider layout is active.

= 1.0.7 =
Major performance improvements for mobile devices with many reviews. Lazy loading now enabled, reducing memory usage. Job titles preserved when syncing.

= 1.0.6 =
Improved bullets pagination to ensure correct rendering and disabled loop on slider for better user control. Added information about Google Quotas usage.

= 1.0.4 =
Added French translation, improved slider behavior with 2 reviews, and added horizontal scroll for tables on small screens.

= 1.0.3 =
Documentation improvements: More professional tone and better user expectations. Added setup prerequisites information. No functional changes.

= 1.0.2 =
README update: Short description adjusted to meet WordPress.org 150 character limit. No functional changes.

= 1.0.1 =
Important bug fixes: Resolves slider layout issues with 1-2 reviews, fixes missing JavaScript enqueue, and corrects shortcode generator. Default limit increased to 100 reviews. Update recommended.

= 1.0.0 =
Initial release. Welcome to the most generous Google Reviews plugin for WordPress! Display up to 100 reviews, 100% free, forever.
