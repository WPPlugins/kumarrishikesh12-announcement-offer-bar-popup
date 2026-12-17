=== Kumarrishikesh12 Announcement Offer Bar & Popup ===
Contributors: Kumarrishikesh12
Tags: announcement bar, scrolling text, offer, popup, ticker
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 3.0.4
Requires PHP: 7.4
License: GPLv2 or later

Announcement bar at the top of your site plus a popup offer banner with countdown, coupon code, templates and scheduling.

== Description ==

Adds a scrolling text bar above your site header, for example:

> 🔥 Active Offer — Limited Time Only!

* Change the offer text any time from **Offer Bar** in the left sidebar (one offer per line).
* Make the whole bar clickable to any page / offer link, with an optional button.
* Pick background / text colours, scroll speed, sticky top, close button, and mobile on/off.
* Choose where it shows: all pages, only selected pages, or all pages except selected pages.
* Pauses on hover. Untick "Show offer bar" to hide it when the offer ends.
* Shortcode `[kumarrishikesh12_offer_bar]` to place it manually in a header template or WPBakery header.
* Bar designs: 58 ready-made bar designs (Black Friday, Flash Sale, Christmas, Diwali, Eid, Holi, Free Shipping, Welcome 10% Off, Last Chance, Free Delivery and more) on the Header Offer Bar Text tab, with search and category filters — every design shows a live, scrolling preview of the bar itself, like the design gallery in Runline. Pick one, it fills the offer text, colours, label, separator, style, speed, countdown and coupon code, edit anything, and save. Or start from scratch with a plain dark bar and build your own.
* Popup Templates tab: 12 pre-built popup templates (Festival Gold, Mega Flash Sale, Clean Offer, Luxury Black & Gold, Christmas Sale, Black Friday, New Year Sale, Valentine's Day, Eid Sale, Rakhi Special, Independence Day, Chhath Pooja Special) — pick one, edit the badge, title, text, button and footer line, set the delay and how often it shows, and preview it live.
* Countdown timer in the popup — switch it On and set the offer end date/time; visitors see a live “Offer ends in 2 days 04:12:33” countdown.
* Coupon code in the popup — type a code like DIWALI50 and visitors copy it with one tap.
* Free-shipping progress in the header bar (needs WooCommerce) — shows “You're ₹500 away from FREE shipping” with a progress bar from the visitor's cart total.
* Schedule tab — a table of scheduled offers. Each offer has its own template or banner image, start and end date/time, and status (Active / Scheduled / Ended / Disabled). When one offer ends its popup disappears and the next scheduled offer's popup goes live automatically. Edit or delete any schedule. The header offer bar is separate and is not affected by schedules — it keeps working with its own settings from the Header Offer Bar Text tab.
* Don't show again for 10 minutes — after closing the popup, it stays hidden for 10 minutes instead of showing again on every page.
* Import / Export saved designs — download all your saved popup designs as a .json file, or import designs from another site without overwriting the ones you have.
* Custom Popup / Banner tab: upload a banner image that shows as the popup, with a title, text, coupon code and footer line. Save your designs by name in “My Saved Custom Designs” and reuse them later.
* Show on Mobile Device checkbox on the Offer Bar, Popup Templates and Custom Popup / Banner tabs — each controlled separately.

== Installation ==

1. Upload the `kumarrishikesh12-announcement-offer-bar-popup` folder to `/wp-content/plugins/`, or upload the zip in Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Go to Offer Bar in the left sidebar, type your offer, Save Changes.

== Frequently Asked Questions ==

= The bar does not show on my theme =
Your theme may not call `wp_body_open()`. Add the shortcode `[kumarrishikesh12_offer_bar]` at the top of your header, or ask your theme author to add `wp_body_open()` after `<body>`.

= The bar does not show on one page =
Check Offer Bar in the left sidebar → "Show on". If it is set to "Only these pages" or "All pages except these", tick / untick that page accordingly.

= How do I change the offer? =
Offer Bar in the left sidebar → edit "Offer text" → Save Changes. No need to re-upload the plugin.

= How do I hide it when the offer ends? =
Offer Bar in the left sidebar → untick "Show offer bar" → Save Changes.

= How do the bar designs work? =
On the Header Offer Bar Text tab, pick one of the 58 ready-made bar designs at the top — Black Friday, Flash Sale, Christmas, Diwali, Eid, Holi, Free Shipping, Welcome 10% Off and more — or pick the Start from scratch card for a plain dark bar to build on. Use the search box or the category filters (Sales, Holidays, Shop, News, Minimal, Coupons) to find one, and watch the live preview above the gallery. Clicking a design fills the offer text, link, button, colours, fixed label, separator, display style and speed below; edit anything you like, then Save Changes. Your other choices (which pages it shows on, sticky, close button, mobile, free shipping) stay exactly as they are.

= How does the popup work? =
Only the Schedule tab puts a popup on the site. Go to Offer Bar → Popup Templates, pick a template, edit the text, set the delay and how often it shows, and save it as a template. Or go to Custom Popup / Banner, upload a banner image and add a title, text and coupon code, and save it as a design. Then go to the Schedule tab, add an offer, pick your saved template or design, and set the start and end date/time — the popup goes live when the scheduled offer starts and disappears when it ends. With no scheduled offer live, no popup shows at all. The header offer bar is separate and keeps working with its own settings.

== Screenshots ==

1. Announcement bar and scheduled popup on your storefront — scrolling offer bar on top, popup only while your offer is live.
2. 58 ready-made bar designs for sales, festivals, shop, news, minimal and coupons — one click to apply.
3. 12 popup templates for festivals, sales and luxury offers, with countdown and coupon code.
4. Custom banner popup — use your own banner image with title, text and coupon code.
5. Schedule your offers — popups show only while a scheduled offer is live, with repeat options.

== Changelog ==

= 3.0.4 =
* Tested up to WordPress 7.2. No code changed.

= 3.0.3 =
* Plugin Check reported two EscapeOutput errors for the bar offers HTML on the Header Offer Bar Text tab (the live preview strip and the design cards). The HTML is already escaped inside rishii_bar_offers_html() — every value goes through esc_attr() / esc_html() — so the checker could not see that; the two echoes now carry the same phpcs:ignore comment already used elsewhere in the plugin for this false positive. No output changed.

= 3.0.2 =
* Renamed the internal prefix from "hot_" to "rishii_" (functions, settings, constants and CSS classes), as requested in the WordPress.org review — "hot" is only 3 characters and the prefix must be more than 4. A one-time migration copies the old "hot_" settings to the new names, so existing sites keep their settings. The shortcode stays [kumarrishikesh12_offer_bar] and the plugin name and slug are unchanged.
* The bar designs data on the Header Offer Bar Text tab is now attached to the admin script with wp_add_inline_script() instead of a printed <script> tag.

= 3.0.1 =
* Renamed to "Kumarrishikesh12 Announcement Offer Bar & Popup" (new slug kumarrishikesh12-announcement-offer-bar-popup, 45 characters), as requested in the WordPress.org review — the previous name stacked overlapping feature terms and repeated "Bar", and its slug was 67 characters, over the 50-character limit. No code changed.

= 3.0.0 =
* Renamed to "Kumarrishikesh12 – Announcement Bar, News Line Marquee & Popup Offer Bar" (new slug kumarrishikesh12-announcement-offer-bar-popup), as requested in the WordPress.org review.
* The Custom Popup / Banner tab no longer accepts custom HTML, CSS or JavaScript — it is banner images only now. Saved code designs are ignored, and the design import only accepts banner-image designs. The same popup looks can be built from the 12 templates on the Popup Templates tab instead.
* Banner popup widths are set with CSS variables on the popup box now, instead of a printed <style> tag.
* Shortcode is now [kumarrishikesh12_offer_bar] ([offer_bar] and [offer_ticker] are removed).
* Nothing else changed: the bar with its 58 designs, the popup templates, the schedules, the countdown and the coupon all work exactly as before.

= 2.5.1 =
* Readme only: the FAQ said 48 bar designs — there are 58 (plus the Start from scratch card). No code changed.

= 2.5.0 =
* Start from scratch: the first card in the gallery is now a blank card, like Runline's — a dashed box with a + and "Start from scratch / Simple dark bar". Pick it and the form fills with a plain dark bar to build on: your own text, your own colours.
* 10 more bar designs (58 in total): Last Chance (with a 1-day countdown), End of Season Sale, Pre-Order Now, Gift Cards, Live Now, New Video, Minimal Purple, Minimal Teal, Free Delivery (code FREESHIP) and Buy 2 Get 1 Free (code B2G1).
* Nothing else changed: the countdown, coupon, popup tabs and Schedule tab all work exactly as before.

= 2.4.1 =
* Fixed: the bar design gallery blew out to about 4500px wide — one huge card per row, with horizontal scrolling. The preview track holds the text twice (a seamless loop), so a card's content is far wider than a card should be, and the grid's 1fr columns would not shrink below it. The grid now uses minmax(0, 1fr) and the cards use min-width: 0, so the grid fits the page at 3 compact columns, like Runline's design grid.
* The cards are compact now, like Runline's: the live bar preview is the card's picture on top, with the design name and description underneath it, instead of the name above a full-width preview.
* Nothing else changed: the countdown, coupon, popup tabs and Schedule tab all work exactly as before.

= 2.4.0 =
* Offers on the bar: a countdown timer and a coupon code with a Copy button, like Runline's timer and coupon designs. The countdown counts down to the end date you set ("Ends in 2d 03:04:05", ticking every second) and hides itself once the offer ends; the coupon shows the code with a Copy button that copies it and says "Copied". Both sit fixed on the right of the bar while the text scrolls, like the label on the left, and they clear the close button when it is shown.
* Two designs now carry a countdown (Flash Sale — 1 day, Mega Sale — 2 days) and all eight Coupons designs carry their coupon code (WELCOME10, SAVE15, EXTRA20, STUDENT15, FIRST200, FESTIVE25, LOYALTY500, REFER300), so picking one fills the countdown or the coupon for you. The gallery cards and the live preview strip show the countdown ticking and the coupon chip too.
* Nothing else changed: the popup tabs, the Schedule tab and the shortcode all work exactly as before.

= 2.3.0 =
* Scroll speed now defaults to 10 seconds per loop, for the bar and for all 48 designs (was 30). Existing sites that already saved a speed keep their saved value until they change it or pick a design.
* The bar designs are live previews now, like Runline's gallery: every card shows the bar itself — label, all the messages joined with the design's separator, in the design's colours — scrolling in a seamless loop when the design scrolls, still when it is static. The fixed label stays put on the left while the text scrolls underneath it, exactly as on the site.
* The live preview strip above the gallery is a seamless loop too, and its label now stays put while the text scrolls.
* Nothing else changed: the popup tabs, the Schedule tab and the shortcode all work exactly as before.

= 2.2.0 =
* Bar designs grow from 12 to 48, in a new includes/bar-designs.php file: 8 each in Sales, Holidays, Shop, News, Minimal and a new Coupons category (Welcome 10% Off, Extra 15% Off, Student Discount, First Order, Festive Coupon, Loyalty Reward, Refer & Earn and more), plus a search box over the gallery.
* Fixed label: a small badge on the left of the bar, like “BLACK FRIDAY”, with its own text and colours. In Scrolling mode it stays put while the text scrolls underneath it; in Static mode it sits at the start of the centred line. Leave it empty for no label. Every design sets its own label.
* Separator between messages: choose ✦, •, ★, |, — or · — the character shown between your offer lines in the bar (was always ✦ before, so existing bars look the same).
* Live preview strip above the gallery, showing the bar exactly as the current form values would render it — label, text, colours, separator, and scrolling when Scrolling mode is picked. It updates as you type or pick a design.
* Nothing else changed: the popup tabs, the Schedule tab and the shortcode all work exactly as before.

= 2.1.0 =
* Bar designs on the Header Offer Bar Text tab: 12 ready-made designs (Black Friday, Flash Sale, Clearance, Christmas, New Year, Valentine's Day, Diwali, Free Shipping, New Collection, Breaking News, Minimal Light, Minimal Dark) in a grid with category filters (All, Sales, Holidays, Shop, News, Minimal). Clicking a design fills the offer text, link, button, colours, display style and speed — edit anything, then Save Changes. The picked design is highlighted when the saved values match it, and editing any field by hand clears the highlight. Nothing else changed: the popup tabs, the Schedule tab, the front-end bar and the shortcode all work exactly as before.

= 2.0.4 =
* Only the Schedule tab puts a popup on the site now. The Popup Templates and Custom Popup / Banner tabs only create and save templates and designs — nothing from them displays on the site by itself. The “Show popup” switch added in 2.0.3 is removed again, and the code that showed the default custom popup (or the selected template) with no schedule live is gone. With no scheduled offer live, no popup shows at all. The header offer bar is unchanged — it is separate and keeps working with its own Enabled switch.

= 2.0.3 =
* Fixed: the popup had no off switch — with no scheduled offer live, the default custom popup kept showing even after every setting on the other tabs was turned off, because the custom code bypassed the popup's on/off setting entirely. The “Show popup” switch is back on the Popup Templates tab (first row) and now gates the whole popup when no schedule is live: turn it off and nothing shows. Scheduled offers are not affected — they have their own Activate / Deactivate. The switch defaults to on, so existing sites keep showing their popup as before. The Custom Popup / Banner tab also notes where the switch lives.

= 2.0.2 =
* Renamed the plugin folder, main file and text domain to kumarrishikesh12-announcement-offer-bar-popup to match the slug assigned by WordPress.org. Settings, shortcode, saved templates and schedules are unchanged.
* Includes all 2.0.1 fixes (gmdate, translator comments, sanitized Schedule inputs, wp_safe_redirect, readme tags and short description).

= 2.0.1 =
* Fixed all 21 date() errors from Plugin Check by using gmdate() instead, and added translator comments for the two "Template saved" notices.
* Sanitized the Schedule form inputs (start/end dates, repeat mode and days, banner image URL/link) and switched all admin redirects to wp_safe_redirect().
* Readme: reduced tags to 5 and shortened the short description to under 150 characters.

= 2.0 =
* Fixed: uninstalling the plugin now removes all 7 stored options — schedules, saved templates and the two notice options were left in the database before.
* Readme: corrected the template count to 12 ready-made templates, fixed the mobile-checkbox line to use the current tab names, and rewrote the popup FAQ to match the current tabs (the "Show popup" and "Show custom popup" toggles no longer exist).
* Tested up to WordPress 7.1.

= 1.8.21 =
* Duplicate: every saved item can now be copied in one click. The Schedule table has a Duplicate button (the copy opens in the Edit form so you can set new dates), and both Saved templates tables (Popup Templates and Custom Popup / Banner) have a Make Duplicate button (the copy opens for editing). Copies are named "(copy)" and the original is never changed.
* Recurring offers: the Schedule form has a Repeat setting — Do not repeat (one time only), Every week, or Alternate weeks (every other week) — plus a Days multi-select (Monday–Sunday). The offer runs on the picked days between the start and end dates, at the same time each day, and the popup countdown counts down to the end of today's occurrence, not the end of the whole period. The table shows the repeat under the offer name (e.g. "Repeats every week: Fri").

= 1.8.20 =
* Schedule audit: a second hardcoded-date hole in the same path. A saved code design's own JavaScript runs after the popup HTML and could set its own countdown end — a hardcoded date, or the default script pushing a past end 3 days ahead, which on a cached page served after the offer ended would show the ended offer again. A live schedule now also appends a small script after the design's JS that re-asserts the schedule end, so the timer popup.js reads is always the schedule end. Every schedule branch (saved code design, saved template, banner, pre-built) was re-checked: all count down to the schedule end with no baked-in date leaking through.

= 1.8.19 =
* Schedule tab: the Status column is now headed "Current Status" and each status shows as a coloured pill — Active limegreen, Scheduled skyblue, Ended lightgrey, Disabled grey.
* Fixed: a scheduled offer using a saved code design counted down to the date baked into the design's own HTML (e.g. 2026-11-30T23:59) instead of the schedule's end. A live schedule's end now rewrites the design's countdown end, so a 30-minute offer counts down 30 minutes. Saved-template, banner and pre-built schedules already used the schedule end.

= 1.8.18 =
* Schedule tab: new "Activate / Deactivate Offer" column next to Status. An Active offer shows a red Deactivate button, a Scheduled offer a yellow Hold button (puts it on hold so it never goes live), an Ended offer a grey Reactivate button (opens the Edit form to set a new date and time), and a Disabled offer a green Activate button to switch it back on.

= 1.8.17 =
* Custom Popup / Banner tab: the Banner image section now has Title, Title Below Text, Coupon code and Button Below Text fields below Mobile width. A banner popup shows them in that order around the image — title, text, image, countdown, coupon with Copy button, footer — on the live popup, in the Schedule preview and in the saved-design preview. The banner's own coupon wins over the Popup Templates tab coupon; leaving it empty keeps the old behaviour. Saved banner designs store these fields, and editing one loads them back into the form.

= 1.8.16 =
* Custom Popup / Banner tab: editing a saved design now fills the Template Name box with that design's name and the button reads "Update Template"; saving updates the same design. The default custom code is now the template-look code in the user's own formatting.
* A site that still has the original plain custom code saved (never customized) now shows the new template-look code in the fields instead — customized code is left untouched.

= 1.8.15 =
* Fixed the coupon showing twice on template popups: the countdown and coupon are now only added when the custom code does not already show its own, so a template-style code design shows its coupon once. Banner image popups still show the coupon below the image, as before. The same fix applies to the live custom popup when no schedule is active.
* Schedule tab: a schedule whose saved template or design was deleted now shows "Deleted custom design" / "Deleted saved template" in the table, and Preview explains it was deleted and how to save it again. Ended schedules whose template still exists preview normally.

= 1.8.14 =
* Schedule tab: a Preview button in the All Schedules table shows the popup exactly as it will look when that schedule goes live — saved template, saved custom design, pre-built template or banner image — with the schedule's end as the countdown end. The popup builder is now shared between the front end and the preview, so the preview always matches the live popup.

= 1.8.13 =
* The default custom code on the Custom Popup / Banner tab now looks like the template popup: badge, title, text, Shop Now button, countdown, coupon with Copy button and footer (Clean Offer style, Diwali text). The JavaScript keeps the countdown end live by moving it 3 days ahead whenever it is missing or past.

= 1.8.12 =
* Fixed: the coupon Copy button did nothing in the admin previews. The copy code only loaded on the front end, so the previews had no handler. The admin now has its own copy handler (clipboard API with fallback, "Copied" feedback) for the saved-template preview, the custom popup preview and the template cards.

= 1.8.11 =
* Schedule tab: the Offer type choice (Offer template / Banner image) is removed — every schedule is now an Offer template. Banner images are still schedulable through a saved custom design. Older Banner image schedules keep showing their image until they are edited.

= 1.8.10 =
* The popup close (X) button now takes the same colour as the selected template's Shop Now button, so it stays visible on dark templates (gold on Festival Gold, pink on Valentine's Day). Applies to the saved-template preview, the custom popup preview and the live popup.

= 1.8.9 =
* Schedule tab: the Template dropdown now lists only your saved templates — saved popup templates from the Popup Templates tab and saved custom designs from the Custom Popup / Banner tab. Pre-built templates are no longer offered there; older schedules using one keep working and still show it when edited. A scheduled saved template uses its own title, text, button and coupon; the schedule end is still the countdown end.

= 1.8.8 =
* Repackaged only — no code changes from 1.8.7. The first 1.8.7 zip was built flat (files at the zip root) and installed as a second copy, which fatals on activation; this zip contains the kumarrishikesh12-announcement-offer-bar-popup/ folder like all previous releases.

= 1.8.7 =
* Custom Popup / Banner: new Save Template button below Template Name — the name must be filled before saving; a Saved templates table below the form lists saved designs with Edit, Delete and Preview.

= 1.8.6 =
* Custom Popup / Banner tab always opens with "Custom code" selected, and the Banner image fields always reset to their defaults (empty image/link/alt, 480 px / 320 px, show on mobile). Editing or loading a saved design still shows that design's own values.
* "Save this design" is now labelled "Template Name".

= 1.8.5 =
* Custom Popup / Banner tab is shorter now: the "My Saved Custom Designs" and "Import / Export designs" sections are removed (saved designs can still be picked in the Schedule tab).
* The Preview popup and Save Changes buttons now sit beside the "Custom code" heading (and beside "Banner image" when that type is picked), on the same line.

= 1.8.4 =
* The "Create Your Custom Template" card is locked for now (lock icon, "Coming soon") — it cannot be clicked.
* "Custom Popup Offer Banner" tab renamed to "Custom Popup / Banner"; its intro line and the "Show custom popup" toggle are removed — a custom popup now shows whenever it has code or a banner image.
* Custom tab alerts now have a cross button and hide after 5 seconds.
* Picking "Custom code" now shows only the HTML / CSS / JS fields, and picking "Banner image" shows only the Banner image section — switching instantly, no save needed.

= 1.8.3 =
* Popup Templates tab intro is now one highlighted line; the scheduled-offers and editing info notices are removed.
* The Template Name box clears itself after Save Template and after Update Template Changes (the saved template keeps its name).
* Success alerts now have a cross button and hide themselves after 5 seconds.

= 1.8.2 =
* While editing a saved template the button now reads "Update Template Changes" instead of "Save Template".
* Festival Gold is always the default selected template on the Popup Templates tab, including after a refresh (editing a saved template still shows that template selected).
* After Save Template / Update Template Changes the page comes back fresh to the clean Popup Templates tab, with the table updated.

= 1.8.1 =
* Default templates now reset automatically on refresh — the Badge and Footer boxes always start empty, so every template shows its original badge and footer. The Templates Reset button is removed (no longer needed).
* Removed the "Save This Code in Custom Popup Design for Schedule" button and its note from the Popup Templates tab.

= 1.8.0 =
* Save customized popup templates: give a template a name and click Save Template — it is stored in a Saved templates table below with Template Name, Badge, Created, Edit, Delete and Preview. Saving again with the same name updates it.
* New "Templates Reset" button — clears the Badge and Footer text boxes, restoring each template's original badge and footer. Click Save Template to keep the reset.

= 1.7.9 =
* Removed the separate "Live preview — selected template" section — the template grid cards are the preview now. Typing in any box (badge, title, text, button, coupon, footer, countdown) updates all 12 template cards live, without saving.
* Added a dotted "Create Your Custom Template" card at the end of the template grid, linking to the Custom Popup Offer Banner tab.

= 1.7.8 =
* Added a "Badge text" box above Popup title — the small pill at the top of the popup. Leave it empty to use the selected template's own badge text (Festival Sale, Rakhi Special, Independence Day, and so on).
* Added a "Footer text" box below Coupon code — the small line at the bottom of the popup. Leave it empty to use the selected template's own line.
* Added a 12th template: Chhath Pooja Special (sunrise orange & gold).

= 1.7.7 =
* The Popup Templates tab now shows all 11 templates in a grid — 3 per row (2 on narrower screens, 1 on phones) — with each card showing the real popup design. The picked template gets a blue highlight border.

= 1.7.6 =
* Renamed the "Popup Offer Banner" tab to "Popup Templates".
* Removed the "Show popup" on/off row from the Popup Templates tab (the popup is driven by schedules and the Custom Popup tab now) — the saved setting is kept as it was, so nothing changes on the site.
* Removed the "Selected template code" HTML / CSS / JavaScript section from the Popup Templates tab.
* Moved the Countdown timer, Offer ends and Coupon code settings to directly below Button link.

= 1.7.5 =
* Added a "Remove image" button next to "Upload image" on the Custom Popup Offer Banner tab. It clears the banner image and its preview (click Save Changes to make it permanent); the button only shows while an image is set.

= 1.7.4 =
* Fixed: the header offer bar is completely separate from the Schedule tab. It now keeps showing by its own settings from the Header Offer Bar Text tab, even when no scheduled offer is live. Only the popup is driven by schedules.

= 1.7.3 =
* Renamed the button on the Popup Offer Banner tab to "Save This Code in Custom Popup Design for Schedule".

= 1.7.2 =
* Moved the "Use this code in Custom Popup" button on the Popup Offer Banner tab to the top, next to Save Changes, with a bold note that the custom popup design has to be saved before it can be used in the Schedule section. The button now always points at the template currently picked above.

= 1.7.1 =
* The Schedule page no longer duplicates the popup title, text and button — those come from the Popup Offer Banner tab for pre-built templates.
* The Schedule template dropdown now also lists your saved custom designs from the Custom Popup Offer Banner tab, so a saved custom design can be scheduled just like a pre-built template. To make one, use "Use this code in Custom Popup" on the Popup Offer Banner tab and save it as a design first.

= 1.7.0 =
* Rebuilt scheduling as a table of multiple scheduled offers (Schedule tab): each offer has its own template or banner image, start and end date/time, and status (Active / Scheduled / Ended / Disabled), with Edit and Delete. When one offer ends, the next scheduled offer goes live automatically.
* Fixed: an ended offer no longer shows "Offer ended" on every refresh. When the countdown ends, the popup closes itself and its coupon code disappears; on the server the popup is not shown at all once the offer has ended.
* Added "Don't show again for 10 minutes after closing" as a popup frequency option.

= 1.6.0 =
* Countdown timer in the popup (On/Off radio + offer end date/time, live ticking "Offer ends in 2 days 04:12:33").
* Coupon code in the popup with a one-click Copy button.
* Free-shipping progress bar in the header bar for WooCommerce sites (threshold + currency, progress from the cart total).
* Schedule tab — start and end date/time for the bar and popup.
* 6 new ready-made templates: Black Friday, New Year Sale, Valentine's Day, Eid Sale, Rakhi Special, Independence Day (11 templates in total).
* Import / Export saved designs as .json (export downloads all designs; import adds them with new ids, never overwriting existing ones).

= 1.5.6 =
* Changed the plugin author credit to Kumarrishikesh12 (https://kumarrishikesh12.com) with Email Support: kumarrishikesh12@gmail.com.

= 1.5.5 =
* Redesigned all 5 pre-built popup templates to look like professional sale offers: Festival Gold (Diwali & festival season sale), Mega Flash Sale, Clean Offer, Luxury Black & Gold, and Christmas Sale. Each now has a sale badge pill, a stronger headline, a clear call-to-action button with arrow, and a small "limited time" footer note, with gradient backgrounds and softer shadows. The copied template code was updated to match.

= 1.5.4 =
* Added Desktop width and Mobile width settings for the banner image popup (Custom Popup Offer Banner, Banner image section). Desktop 200-1000 px (default 480), Mobile 200-800 px (default 320). The sizes are stored per saved design too, and the admin Preview shows them.

= 1.5.3 =
* Fixed: the popup closed when clicking anywhere outside it (and on Escape). Now the popup stays open until the user clicks the X (close) button. Removed the "Close when clicking outside the popup" option. Same fix applied to the admin preview and to the copied template code.

= 1.5.2 =
* Added an Edit button before Load / Reuse in My Saved Custom Designs. Edit loads the design and Save Changes overwrites that same saved design (same name). Load / Reuse loads a copy — saving will NOT overwrite the original; type a new name in "Save this design" to store it as a new design.

= 1.5.1 =
* Added a Preview button after Delete in My Saved Custom Designs — one click shows that saved design as a popup, using its own HTML / CSS / JavaScript or banner image.

= 1.5.0 =
* Renamed the first tab to Header Offer Bar Text (tabs are now Header Offer Bar Text | Popup Offer Banner | Custom Popup Offer Banner).
* Added a separate Show on Mobile Device checkbox to the Popup Offer Banner and Custom Popup Offer Banner tabs (the Offer Bar tab already had one).
* Fixed a save bug in the Custom tab: after clicking "Use this code in Custom Popup" and saving, WordPress redirected back with the template parameter still in the URL, so the page re-loaded the original template code over your edits and the preview showed the old design. Template / saved-design loading now skips the just-saved page load.
* Added My Saved Custom Designs in the Custom tab: type a name and click Save Changes to store a design, then Load / Reuse it later or Delete it — no need to make it again.

= 1.4.1 =
* Fixed template readability: title and text now have explicit colours per template, so they are readable on dark backgrounds (Diwali Gold and Elegant Black & Gold titles were almost invisible before).
* Added Selected Template Code below the popup preview: HTML, CSS and JavaScript for the selected template, each with a Copy button, and a "Use this code in Custom Popup" button that loads the code into the Custom tab so you can edit colours, fonts and sizes yourself.

= 1.4.0 =
* Added Popup Offer Banner tab: 5 pre-built templates (HTML + CSS + JS), editable title / text / button, delay, frequency (once per visit / daily / every load), close on overlay click, and live preview.
* Added Custom Popup Offer Banner tab: custom popup with HTML + CSS + JavaScript and a preview button, or upload a banner image (Media Library) with a link — custom popup takes priority over the template popup when enabled.

= 1.3.1 =
* Moved to a top-level Offer Bar menu in the main left sidebar (megaphone icon), instead of hiding under Settings. Default link is now https://kumarrishikesh12.com.

= 1.3.0 =
* Removed all site-specific defaults and mentions — no pre-filled link, generic offer text, ready for WordPress.org. Added page visibility: show on all pages, only selected pages, or all pages except selected pages.

= 1.2.3 =
* Renamed to Top Header Offer Text Scroll Bar (was Header Offer Bar) — same plugin, same settings. Settings menu stays short as Offer Bar so it is easy to find.

= 1.2.2 =
* Renamed to Header Offer Bar (was Header Offer Ticker) — same plugin, same settings. Settings page is now Offer Bar in the sidebar. Shortcode [offer_bar] added; [offer_ticker] still works.

= 1.2.1 =
* Fixed Scrolling mode: text now starts fully off-screen on the right (translateX 100vw) and exits fully off-screen on the left (translateX -100%), instead of starting cut off on the left. Single copy only, no duplicated segment.

= 1.2.0 =
* Defaults are generic (no site-specific text or link), ready for any WordPress site.

= 1.1.0 =
* Added Static centred mode (yellow bar, text in the middle) alongside Scrolling mode. Default is now Static, yellow #ffc107 with black text.

= 1.0.0 =
* First release: scrolling offer bar, Settings page, link + button, colours, speed, sticky, close button, mobile toggle, [offer_ticker] shortcode.
