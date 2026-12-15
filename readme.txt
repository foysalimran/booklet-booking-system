=== Booklet – Restaurant Table Booking Form ===
Contributors: ThemeAtelier, faysal61, shshakib2001
Tags: booking, reservation, restaurant, table booking, booking form
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple table booking form for restaurants and cafés. Guests send a request, you approve it, and they get a confirmation email.

== Description ==

Booklet adds a booking form to any page with the `[booklet-form]` shortcode.

How it works:

1. A guest fills in the form: date, time, number of guests, name, email and phone. Table and address are optional.
2. You get an email about the new booking request. The request is saved under **Bookings** in your dashboard.
3. You open the booking and click **Approve**. The guest gets an email confirming the date and time.

Features:

* Works with any theme. The form takes its fonts and button style from your theme and fits on phones.
* Uses the browser's own date and time pickers. No extra scripts are loaded.
* The stylesheet loads only on pages that show the form.
* Checks the details before saving: required fields, a valid email address, and a date and time that are not in the past. If something is missing, the guest sees what to fix and does not have to type everything again.
* Simple spam protection, without a captcha.
* Refreshing the page after sending does not create a second booking.
* The bookings list shows date, time, guests, phone, email and whether each booking is approved.
* Bookings are private. They are only shown in the dashboard, to Editors and Administrators.

== Installation ==

1. In your dashboard go to **Plugins → Add New**, search for “Booklet” and click **Install Now**, then **Activate**.
2. Add the `[booklet-form]` shortcode to a page. In the block editor, use a **Shortcode** block.
3. Optional: go to **Bookings → Settings** to change the form title and the email addresses.

== Frequently Asked Questions ==

= Where do I see bookings? =

Under **Bookings** in your dashboard. New requests say “Awaiting approval”.

= How do I confirm a booking? =

Open it and click **Approve**. The guest gets a confirmation email. If you change a detail, such as the time, before approving, the email shows the new details.

= I don't get the emails. =

Booklet sends email through WordPress. If your site does not send email reliably, install an SMTP plugin. Under **Bookings → Settings**, use a “Send emails from” address at your own domain; addresses at other domains often end up in spam.

= Who gets the new booking emails? =

The address under **Bookings → Settings → Send new booking requests to**. If it is empty, the site's admin email address is used.

= Can I put the form on more than one page? =

Yes. Use the shortcode on as many pages as you like. All bookings arrive in the same list.

= What happens to bookings when I delete the plugin? =

The settings are removed. The bookings stay in the database, so you do not lose your records by accident. Delete them under **Bookings** first if you no longer need them.

== Screenshots ==

1. The booking form.
2. The bookings list.
3. Bookings → Settings.

== Changelog ==

= 1.2.0 – December 14, 2026 =
* Fixed: The form appeared at the top of the page, above the rest of the content, instead of where the shortcode was placed.
* Fixed: PHP warnings when the settings had never been saved.
* Fixed: Approved bookings were published as public pages that anyone could open, showing the guest's details. Bookings are now private.
* Fixed: Changes to a booking's details in the dashboard were not saved.
* Fixed: The confirmation email was sent again every time an approved booking was updated. It is now sent once, when the booking is approved.
* Fixed: Refreshing the page after sending the form created a second booking.
* Fixed: The form's stylesheets and scripts loaded on every page of the site and every dashboard screen.
* Fixed: Translations did not work (the plugin used several text domains).
* Added: An email to you for each new booking request.
* Added: Status, date, time, guests, phone and email columns in the bookings list.
* Added: “Settings” and “Bookings” links on the Plugins screen.
* Added: A message after approving that tells you whether the confirmation email was sent.
* Improved: The form shows what to fix, keeps what the guest typed, and checks the email address and that the date is not in the past.
* Improved: New layout that follows your theme and works on phones. It uses the browser's own date and time pickers instead of jQuery UI and Wickedpicker.
* Improved: Simple spam protection.
* Improved: Settings moved to Bookings → Settings and explain each option.
* Improved: Only Editors and Administrators can see bookings.
* Changed: “Persion” is now “Guests”. Table and address are optional.
* Updated: Code updated to WordPress coding standards after a full Plugin Check review.
* Updated: Requires WordPress 5.8 and PHP 7.4. Tested with WordPress 7.2.

= 1.1.3 =
* Tested: WordPress 6.8.3 compatibility.
* Update: Improved some codebase.

= 1.1.1 =
* Compatible with WordPress 6.4.1.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
Important fixes: approved bookings are no longer public pages, the form shows where you put it, and edits to bookings are saved. Your bookings and settings are kept.
