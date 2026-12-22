=== Reviews for Google My Business ===
Contributors: fanny8p
Tags: google reviews, testimonials, google my business, reviews, social proof
Requires at least: 6.8
Tested up to: 7.2
Stable tag: 1.3.0
Requires PHP: 8.0
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display Google My Business reviews on your website for free. Improve credibility with full customization, categories, and flexible shortcode.

== Description ==

**The only WordPress plugin that gives you unlimited access to 100 Google reviews - Completely free!**

Unlike other plugins that limit you to 5-10 reviews or hide features behind paywalls, Reviews for Google My Business is 100% free forever with no premium upsells.

**Before you start**

Follow the guide in the plugin's "Documentation" tab to give the plugin access to your reviews: about 20 minutes of work. Google must also approve your API access request, which takes up to 14 days, and your Business Profile must have been verified for more than 60 days. A checklist ticks itself as you progress, and a ready-to-use prompt lets an AI assistant that can act in your browser do the Google Cloud steps with you.

= Why choose this plugin? =

* **Display up to 100 reviews** - No artificial limits, no premium versions
* **100% Free Forever** - All features included, no hidden costs
* **Beautiful Modern Slider** - Responsive design with smooth animations
* **Category System** - Organize reviews by service type (Training, Coaching, Design, etc.)
* **Advanced Customization** - Colors, borders, stars, layouts - fully customizable
* **OAuth 2.0 Security** - Enterprise-grade secure authentication
* **Accessible** - Usable with a keyboard and a screen reader
* **No External Dependencies** - Reviews stored locally on your server
* **Lightning Fast** - Reviews are displayed from your database: a page view never calls Google

= Key features =

**Display & Layout:**

* Saved widgets: each one has its own reviews, layout and style, and its own shortcode
* Five layouts: grid, masonry, slider, list and a Google rating badge
* Columns on desktop and on mobile, "Show more" button
* Beautiful card design with customizable colors
* Author photos (automatically downloaded and stored locally)
* "Read more" button for long reviews
* Average rating summary with total review count, optionally with the Google logo (same look as the badge)

**Organization:**

* Category system to organize reviews by topic
* Filter reviews by one or multiple categories
* Custom job titles for each reviewer
* Flexible shortcode with powerful parameters

**Customization:**

* Customize all colors (cards, stars, text, accents)
* One corner radius setting for cards, windows and buttons
* Responsive design for all devices
* No coding required - widget editor with a live preview (desktop and mobile)

**Performance & Security:**

* OAuth 2.0 secure authentication
* Automatic synchronization (once a day by default), no Google request during page views
* Reviews stored in WordPress database
* Encrypted API credentials
* GDPR compliant (no visitor data sent to Google)
* Optimized database queries for large review sets

= Simple shortcode usage =

Create a widget in **Google Reviews → Widgets**, choose its reviews, layout and style while watching the live preview, then copy its shortcode (for example `[wgmbr_reviews id="12"]`) and paste the shortcode in your pages, posts or widgets directly in the text editor.
The shortcode will automatically transform into visible content on your site! You can place it anywhere: in a page, a post, or even in a widget area depending on your theme.

= Full customization =

Each widget has its own style, set in the **Style** tab of the widget editor:

* Card background colors
* Star colors
* Text colors
* Accent color (slider arrows and dots, badge and window buttons, initials of reviewers without a photo)
* "Show more" button color
* Corner radius (cards, windows and buttons)

= Enterprise-grade security =

* OAuth 2.0 authentication (industry standard)
* Encrypted credential storage
* WordPress nonce verification on every action that changes something (the public "Show more" button only reads reviews: its request is signed instead, so it keeps working on cached pages)
* CSRF protection with state parameters
* Input sanitization and output escaping
* Prepared SQL statements
* OAuth with PKCE, Client Secret and tokens encrypted with libsodium
* Reviews never exposed in the REST API
* Reviews and widgets can only be managed by administrators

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

= Automatic Installation (Recommended) =

1. Go to **Plugins → Add New** in your WordPress admin
2. Search for "Reviews for Google My Business"
3. Click **Install Now** and then **Activate**
4. Go to **Google Reviews → Configuration**
5. Open the **Documentation** tab and follow the guide (about 20 minutes, plus Google's approval of your access request: up to 14 days)

= Manual Installation =

1. Download the plugin zip file
2. Go to **Plugins → Add New → Upload Plugin**
3. Upload the zip file and click **Install Now**
4. Click **Activate Plugin**
5. Go to **Google Reviews → Configuration**

= Configuration (One-Time Setup) =

**Prerequisites:** a Business Profile verified for more than 60 days, showing your website, and the Google account that owns or manages it.

**Step 1: Google Cloud (free) - detailed guide in the plugin**

1. Create a project at https://console.cloud.google.com and note its Project number
2. Request API access right away with the "Application for Basic API Access" form (https://support.google.com/business/contact/api_default): Google answers within 14 days
3. Configure the consent screen and publish the app (an app left in "Testing" mode is disconnected every 7 days)
4. Create an OAuth client (Web application) with the redirect URI shown in the plugin
5. Once approved, enable the My Business Account Management API, My Business Business Information API and Google My Business API

**Step 2: Connect the Plugin**

1. Enter your Client ID and Client Secret
2. Click "Connect with Google"
3. Authorize the plugin
4. Select your business location
5. Click "Test reviews retrieval" to import your reviews

**Step 3: Display Reviews**

1. Add the shortcode `[wgmbr_reviews]` to any page or post (it shows the default widget)
2. Customize it, or create other widgets, in **Google Reviews → Widgets**
3. Done! Your reviews are now live

**Documentation:** Available in the plugin under "Documentation" tab

== Frequently Asked Questions ==

= Is this plugin really 100% free? =

**Yes!** Unlike other plugins, there is NO premium version, NO feature limitations, and NO hidden fees. All 100 reviews and all features are completely free forever. We believe in true open-source software.

= Why do you offer 100 reviews for free when competitors charge for this? =

Because we believe Google My Business reviews belong to YOU, not to plugin developers. We built this plugin to give small businesses the tools they need without artificial paywalls.

= How many reviews can I display? =

You can display up to 100 Google My Business reviews. This is the maximum the plugin supports, and it's completely free. Choose how many in the **Number of reviews** field of a widget, or use the `limit` parameter of the shortcode (e.g., `limit="20"`).

= Do I need coding skills? =

No! The plugin includes a visual widget editor with a live preview. The initial setup requires creating a Google Cloud project: the plugin provides a step-by-step guide, a checklist that ticks itself and tells you what is missing, and a ready-to-use prompt for an AI assistant.

= Why do I need to create a Google Cloud project? =

Google requires OAuth 2.0 credentials to access their APIs. This is a security requirement from Google, not the plugin. The good news: Google Cloud is free for this usage, and the setup takes about 20 minutes with our guide, plus Google's approval.

= How long does Google take to approve the access? =

Up to 14 days. Send the access request right after creating your Google Cloud project (step 2 of the guide) and do the other steps while waiting. The setup checklist tells you when access is granted: a quota of 0 requests per minute means "not approved yet".

= I get an error 406 or 403 when returning from Google. What can I do? =

The firewall of your hosting (often ModSecurity) probably blocked the return to your site. Copy the full address of the error page, go back to **Google Reviews → Configuration**, open "Error 406 or 403 when returning from Google?" and paste it within 10 minutes. Never share this address publicly: it contains a temporary access code.

= Can an AI assistant do the Google setup for me? =

Yes, if your assistant can act in your browser (through a browser extension). The Documentation tab contains a prompt already filled in with your website and redirect URI: copy it and give it to the assistant. You sign in to Google yourself and approve each form before it is sent; the Client Secret is never pasted in the conversation.

= Are reviews updated automatically? =

Yes! The plugin synchronizes your reviews in the background once a day by default (twice a day, daily, weekly or off, in **Configuration → Automatic synchronization**). New and edited reviews are imported, and reviews deleted on Google are removed. You can also synchronize manually at any time. The automatic synchronization uses WP-Cron, which runs when your site receives visits: on a site with very little traffic, a real server cron calling wp-cron.php makes it punctual.

= Can I filter reviews by category? =

Yes! You can create custom categories (e.g., "Training", "Coaching", "Design") and assign reviews to them. Then choose the categories in the **Content** tab of a widget, or filter them in the shortcode: `[wgmbr_reviews category="training"]`

= Can I display reviews in random order? =

Yes! Choose "Random" in the **Order** field of a widget's Content tab, or add the `order` parameter to the shortcode: `[wgmbr_reviews order="random"]`. Reviews are shuffled on every page load. The default is `order="recent"` (newest first).

= Can I customize the design? =

Absolutely! Open a widget in **Google Reviews → Widgets** and use its **Style** tab:

* Card background color
* Star color
* Text colors
* Accent color
* "Show more" button color
* Corner radius (cards, windows and buttons)

The preview shows every change instantly, on desktop and on mobile. Each widget has its own style.

= Will this work with my theme? =

Yes! The plugin uses clean, modern CSS that works with any WordPress theme. The design is fully responsive (mobile, tablet, desktop).

= Does this affect my site's loading speed? =

No! Reviews are stored in your WordPress database and a page view never calls Google. The slider script (Swiper.js) is only loaded when the Slider layout is used.

= What happens if I have only one review? =

The plugin automatically adapts! In the Slider layout, a single review is displayed on its own, without arrows or dots. From two reviews, the slider is active. The other layouts work with any number of reviews.

= Can I display reviews on multiple pages? =

Yes! Use the shortcode on as many pages as you want, and create as many widgets as you need: a slider on the home page, a badge in the footer, a list of the "Training" reviews on the training page… Several widgets can share the same page.

= Is this GDPR compliant? =

Yes! The plugin does NOT send any visitor, customer, or user data to Google. Only YOUR business reviews are fetched and stored locally on your server.

= Can I translate the plugin? =

Yes! Translations are managed on translate.wordpress.org: anyone can contribute to their language at https://translate.wordpress.org/projects/wp-plugins/reviews-for-google-my-business/

= What if I need help? =

Check the **Documentation** tab in the plugin for detailed guides. For issues, visit our GitHub repository or WordPress.org support forum.

= And regarding Google quota limits? =

Visitors never trigger a request to Google: reviews are displayed from your database. Google is only called during a synchronization (once a day by default), with a few requests each time, far below the 300 requests per minute granted to approved projects.

== Changelog ==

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
