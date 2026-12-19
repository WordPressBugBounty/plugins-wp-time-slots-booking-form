=== WP Time Slots Booking Form ===
Contributors: codepeople
Donate link: https://wptimeslot.dwbooster.com/download
Tags: booking, booking calendar, appointment booking, time slots, reservation
Requires at least: 3.0.5
Tested up to: 7.2
Stable tag: 1.2.68
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Booking calendar & appointment form for time slots, with AI Slot Finder, Quick Start Wizard, GDPR controls, free AI replies & WP Abilities API / MCP.

== Description ==

**WP Time Slots Booking Form** is a powerful, easy-to-use **booking calendar** solution that enables you to create customized **booking forms** for **appointment booking** and **time slot reservations** on specific calendar dates. With its intuitive visual builder, you can design a responsive form featuring an interactive calendar where customers can easily select available time slots and complete their bookings.

Upon booking completion, notification emails are automatically sent to the administrator, ensuring you stay informed of every **calendar booking**. Additionally, a customizable confirmation email can be dispatched to the customer, enhancing their overall booking experience.

= ✨ NEW: Public AI Slot Finder & Form Pre-Fill (WordPress 7.0+) =

Help visitors find and pick the right appointment faster with an optional natural-language **AI Slot Finder** bar placed right above your public booking calendar:

* **Natural-Language Slot Search**: Visitors type preferences in plain language (for example, *"Friday afternoon next week"* or *"earliest morning slot for 2"*) or click quick suggestion chips.
* **Verified Real-Time Results & One-Click Form Pre-Fill**: Uses WordPress 7.0+'s native **AI Client** (`wp_ai_client_prompt()` via **Settings → Connectors**) strictly to parse search filters, then checks real-time availability deterministically in PHP so the AI can never invent open times or quote wrong prices. Clicking any suggested slot automatically sets the date, time slot, and quantity on the booking form below.
* **Read-Only & Zero Customer PII**: Never creates bookings, never sends emails, and never sends customer names, emails, phones, or existing booking records to an AI model. Visitors still complete your normal booking form, Cookie-less CAPTCHA, and GDPR checkbox.
* **Built-In Cost & Abuse Protection**: Off by default (admin-only per-calendar opt-in under **Edit Calendar → Step 2 → General Settings**), with same-origin checks, an off-screen honeypot, a 200-character query cap, hashed-IP rate limiting, short-lived intent caching, and an admin-configurable daily lookup cap under **General Settings → AI Agents & MCP**. Automatically stays hidden on WordPress < 7.0 or sites without an active AI Connector.

= 🤖 WordPress Abilities API & MCP Adapter Support =

Connect your booking calendars directly to AI agents (Claude, Cursor, ChatGPT, and WordPress AI workflows) using the native **WordPress Abilities API** (WordPress 6.9+) and the official **WordPress MCP Adapter** plugin—configured under **General Settings → AI Agents & MCP**:

* **7 Read-Only Abilities**: List accessible calendars, inspect calendar schedules and form fields, calculate real-time slot availability server-side, find the next open booking dates, search and paginate bookings, fetch full booking details, and retrieve booking statistics and occupancy reports.
* **5 Opt-In Write Abilities**: Create ready-to-embed booking calendars, create bookings with full server-side capacity validation, block specific time slots or full dates, update booking statuses (`Approved`, `Pending`, `Cancelled`, `Rejected`), and update payment statuses.
* **Privacy & Security by Default**: External MCP and REST exposure is disabled until an administrator explicitly opts in, with a separate two-step toggle for write abilities, per-calendar user access enforcement, and automatic PII redaction (emails, phone numbers, and IPs) enabled by default.
* **Zero-Overhead Backward Compatibility**: Safely skips ability registration on WordPress versions earlier than 6.9 while keeping the server-side availability engine available everywhere.

= 🚀 2-Minute Quick Start Wizard =

Get a working booking calendar live in minutes with the built-in **Quick Start Wizard** (**WP Time Slots Booking Form → Guided Setup**):

* **Ready-to-Use Presets**: Start from 1-on-1 Free Appointments, Paid Services, Group Classes / Workshops, or Timed Entry Tickets.
* **Automatic Schedule Generator**: Toggle your working days, set First/Last slot times, interval, and optional midday break with a live preview of daily time slots.
* **Smart WordPress Defaults**: New calendars automatically inherit your WordPress date format, start of week, and 12h/24h time format.
* **Email Test & One-Click Publish**: Verify email delivery inline, auto-create a Confirmation / Thank You page, and publish your booking form onto a new or existing page in one flow.

= 🔒 Built-In GDPR & Privacy Controls =

Manage customer data responsibly with dedicated privacy controls under **General Settings → GDPR & Privacy**:

* **IP Address Minimization**: Automatically anonymize visitor IP addresses using WordPress privacy functions, disable IP storage completely, or retroactively anonymize/clear previously stored IPs with one click.
* **Cookie-less Anti-Spam CAPTCHA**: Validate human submissions using short-lived, hashed server-side tokens instead of `PHPSESSID` or verification cookies—improving privacy compliance and keeping full-page caching intact.
* **WordPress Personal Data Export & Erasure**: Seamlessly integrates with WordPress core **Export Personal Data** and **Erase Personal Data** tools, plus dynamic **Privacy Policy Guide** text.
* **Automated Data Retention**: Schedule automatic daily cleanup to anonymize or permanently delete old booking records after a configurable number of days, while safely protecting bookings with upcoming appointments.
* **One-Click Booking Anonymization**: Anonymize individual customer records directly from the **Booking Orders** list while keeping booked time slots and calendar availability intact.
* **AI Reply Privacy**: Automatically redact customer emails, phone numbers, and IP addresses before sending booking text to the optional AI Reply Assistant—or block external AI transmission altogether.

= ✨ Free AI-Assisted Booking Replies (No API Key Required!) =

Save hours on customer communication! You can reply directly to any booking from the **Booking Orders** list using our built-in **AI Reply Assistant**—completely free, with **no API key or external account setup required**. Simply enter optional instructions (e.g., *"Confirm the booking for Tuesday at 10 AM and remind them to arrive 10 minutes early"*), click **Generate with AI**, review the automatically drafted reply in your customer's language, and send it with one click. Every sent reply is automatically logged inside the booking record for easy tracking.

= Who Is This Booking Calendar For? =

This versatile **booking calendar** system is ideal for a wide variety of businesses and services, including:

* **Medical & Healthcare**: Doctor consultations, dental visits, therapy sessions, and clinic scheduling
* **Education & Coaching**: Classroom reservations, tutoring, driving lessons, and personal coaching
* **Events & Entertainment**: Escape rooms, event ticket sales, tours, and studio rentals
* **Fitness & Wellness**: Gym classes, personal training, yoga studios, and spa appointments
* **Home & Professional Services**: Cleaning services, equipment rentals, legal consultations, and maintenance

It is perfect for any business that requires customers to select specific date-times or multiple time slots from a set of available options, making it an essential tool for streamlined **appointment booking**.

= Key Calendar & Availability Settings =

In the **booking calendar**, you can easily set up:

* **Available time slots** for each day of the week
* **Special time slots** on specific dates
* **Slot capacity** (the number of people who can book each time slot)
* **Multiple slot selection** (how many different time slots a customer can select in a single booking)
* Minimum and maximum available booking dates
* Holidays, blackout dates, or closed dates
* Custom price for each time slot
* Tiered pricing based on the number of selected slots
* Flexible group pricing (e.g., separate quantities and prices for Adults, Children, and Infants)
* Number of calendar months to display at once
* 10+ pre-built calendar design templates included, featuring both classic and modern views

= Core Plugin Features =

In addition to these **calendar booking** capabilities, the plugin includes:

* **NEW! Public AI Slot Finder & Form Pre-Fill (WP 7.0+)**: Opt-in natural-language slot search powered by WordPress AI Connectors with verified real-time results, one-click calendar pre-fill, and built-in rate/daily-cap cost protection
* **WordPress Abilities API & MCP Adapter Support**: 12 registered read and write abilities with a server-side availability calculator, opt-in MCP/REST controls, and automatic PII redaction
* **Quick Start Wizard**: Launch a complete booking form in 4 guided steps with presets, automatic schedule generation, email delivery check, and one-click publishing
* **GDPR & Privacy Controls**: IP anonymization, cookie-less CAPTCHA, automated data retention, one-click booking anonymization, AI PII redaction, and native WordPress data export/erasure support
* **AI-Assisted Email Replies**: Draft and send personalized replies to customer bookings directly from the dashboard using free, keyless AI
* **Visual Styles Editor**: Customize 10+ calendar templates with a sleek, modern aesthetic in just a few clicks
* A modern, mobile-friendly, and fully responsive booking form design
* A streamlined drag-and-drop visual form builder with a Start–End slot generator, one-click "Apply to working days", and optional acceptance/GDPR checkboxes
* Multi-language support for global accessibility
* Automated notification and confirmation emails
* Modern built-in anti-spam protection (Captcha) with difficulty presets and one-click code refresh to block unwanted submissions
* Automated email reports and CSV exports for data analysis
* A usage and statistics dashboard for booking insights
* A centralized **Booking Orders** management list with one-click status updates, email resending, anonymization, and direct replies
* A printable schedule list for offline reference
* A visual multi-view schedule calendar for viewing daily, weekly, and monthly bookings
* Native integration with **Gutenberg**, **Elementor**, and classic WordPress editors
* Support for add-ons, including the free iCal Export add-on

The plugin automatically manages the real-time availability of each time slot, allowing you to define a maximum capacity per slot and limit the maximum number of time slots a customer can select per booking.

You can optionally allow multiple customers to book the same time slot until its capacity is reached. Combined with multi-quantity pricing (such as Adults and Children), it works seamlessly for both 1-on-1 appointments and group ticket reservations.

= Features in Commercial Versions =

While the free version of the plugin is fully functional, the commercial versions offer advanced features and integrations, including:

* **Online Payment Integration**: Support for PayPal, Stripe, Skrill, Authorize.net, iDEAL (Mollie / TargetPay), SagePay, WorldPay, and Redsys.
* **SCA-Ready Payments**: Fully compliant with Strong Customer Authentication (SCA) and PSD2 regulations in the EU.
* **Two-Way iCal Synchronization**: Easily sync calendar events with [iCal Import](https://wptimeslot.dwbooster.com/blog/2018/12/20/ical-import/) and [iCal Export](https://wptimeslot.dwbooster.com/blog/2018/12/19/adding-google-iphone-outlook/).
* **Third-Party Integrations**: Seamless integration with Google Calendar API, Zoom.us Meetings, WooCommerce, Mailchimp, Salesforce, reCAPTCHA, Cloudflare Turnstile, and WebHooks/Zapier.
* **SMS Notifications & Reminders**: Automated SMS confirmations and appointment reminders via Twilio or Clickatell.
* **Automated Email Reminders**: Reduce no-shows with scheduled email reminders before appointments and follow-up messages afterward.
* **Advanced Form Builder**: Create rich forms with conditional logic, multi-page steps, file uploads, signature fields, and coupon codes.
* [**Additional Services & Items Fields**](https://wptimeslot.dwbooster.com/blog/2018/12/15/additional-services/): Let customers select extra add-on services that dynamically update the booking price.
* [**Status Update Emails**](https://wptimeslot.dwbooster.com/blog/2018/11/28/status-update-emails/): Automatically notify customers by email when their booking status is updated (e.g., Approved, Cancelled).

For a complete list of commercial features, please visit the [plugin download page](https://wptimeslot.dwbooster.com/download).


= External Services =

This plugin works completely offline/self-hosted by default and does not connect to any external service unless a site administrator explicitly opts in to one of the optional AI features below:

1. **WordPress AI Connectors (Optional Public AI Slot Finder — Off by Default)**: When a site administrator enables the **Public AI Slot Finder** on a specific calendar (requires WordPress 7.0+ and an active provider configured by the site owner under **Settings → Connectors**, such as OpenAI, Anthropic, or Google), submitting a search sends only the visitor's short scheduling preference (maximum 200 characters) along with the site's current local date/time/timezone and open weekdays through WordPress's native `wp_ai_client_prompt()` API to parse date/time filters. No customer PII (names, emails, phone numbers, IP addresses) and no existing booking records are sent. Data handling is governed by the Terms of Service and Privacy Policy of whichever AI provider the site owner configured under **Settings → Connectors**.
2. **Pollinations.ai (Optional Admin AI-Assisted Booking Replies — Off by Default)**: When a site administrator explicitly enables the **AI Reply Assistant** toggle inside the **Booking Orders → Reply** modal and clicks **Generate with AI**, the plugin sends the site name, the booking submission text (with customer email addresses, phone numbers, and IP addresses automatically redacted by default under **General Settings → GDPR & Privacy**), and the administrator's brief reply instructions to `https://text.pollinations.ai/` to draft a reply. Administrators can keep this feature disabled or block external AI transmission completely under **General Settings → GDPR & Privacy**. See [Pollinations.ai Terms of Service](https://pollinations.ai/terms) and [Privacy Policy](https://pollinations.ai/privacy).

== Installation ==

To install **WP Time Slots Booking Form**, follow these steps:

1. Download and unzip the **WP Time Slots Booking Form** plugin.
2. Upload the entire `wp-time-slots-booking-form/` directory to the `/wp-content/plugins/` directory.
3. Activate the **WP Time Slots Booking Form** plugin through the **Plugins** menu in WordPress.
4. Open **WP Time Slots Booking Form** in your WordPress admin menu and launch the **Quick Start Wizard** (*Guided Setup*) to configure your schedule, emails, and confirmation page in minutes—or fine-tune manually in the full editor.
5. Publish the booking form directly from the wizard or anytime using the **Publish Wizard**, the Gutenberg block, the Elementor widget, or the shortcode `[CP_TIME_SLOTS_BOOKING id="1"]`.


== Frequently Asked Questions ==

= Q: How does the Public AI Slot Finder & Form Pre-Fill work? =

A: On WordPress 7.0 or newer, configure an AI provider under **Settings → Connectors** (such as OpenAI, Anthropic, or Google), then open any calendar under **WP Time Slots Booking Form → Edit → Step 2 (General Settings)** and enable **Public AI Slot Finder & Form Pre-Fill**. Visitors can then type a scheduling preference (like *"Friday afternoon next week for 2"*) and click any verified result pill to pre-fill the date, time slot, and quantity directly on the booking form. You can adjust the daily lookup cap, per-IP rate limit, and intent cache TTL anytime under **General Settings → AI Agents & MCP**. On WordPress versions earlier than 7.0 or sites without a configured connector, the bar stays automatically hidden.

= Q: How do I connect my booking calendars to AI agents using the WordPress Abilities API and MCP Adapter? =

A: On WordPress 6.9 or newer, install and activate the official **WordPress MCP Adapter** plugin, then go to **WP Time Slots Booking Form → General Settings → AI Agents & MCP**. Enable **Expose Read-Only Abilities to MCP & REST** to let authorized AI agents inspect calendars, check real-time slot availability, search bookings, and view stats. You can optionally enable **Allow Write Abilities** to let agents create calendars, create bookings, block time slots, and update booking or payment statuses. All abilities respect WordPress user capabilities and per-calendar access permissions, and customer PII (emails, phone numbers, and IPs) is redacted by default.

= Q: Is there a fast way to set up my first booking calendar? =

A: Yes! Go to **WP Time Slots Booking Form** and click **Guided Setup** (or the welcome card on fresh installs) to launch the 4-step **Quick Start Wizard**. Choose a booking preset, generate your weekly time slots with a live preview, test your notification emails, and publish the form onto a page in about 2 minutes.

= Q: Does the plugin include GDPR & Privacy controls? =

A: Yes! Go to **WP Time Slots Booking Form → General Settings → GDPR & Privacy** to configure IP address anonymization or disable IP logging, enable cookie-less CAPTCHA verification, set automated data retention periods, and control PII redaction for the optional AI Reply Assistant. The plugin also integrates natively with WordPress's **Export Personal Data**, **Erase Personal Data**, and **Privacy Policy Guide** tools, lets you anonymize individual bookings in one click from the **Booking Orders** list, and allows adding acceptance/GDPR checkboxes directly inside any form via the Form Builder.

= Q: How does the AI-assisted reply feature work? Do I need an OpenAI API key? =

A: No API key or paid account is required! In the **Booking Orders** list, click the **Reply** link next to any booking to open the reply modal. You can type a manual message or enter brief instructions (for example, *"Confirm the appointment and ask them to bring their ID"*) and click **Generate with AI**. The assistant is opt-in, redacts customer emails, phone numbers, and IP addresses by default under **GDPR & Privacy**, and drafts a polite, context-aware email reply in the customer's language that you can edit and send immediately.

= Q: Where can I find the complete WP Time Slots Booking Form plugin documentation? =

A: The product page contains detailed documentation and support: [https://wptimeslot.dwbooster.com/support](https://wptimeslot.dwbooster.com/support)

= Q: How can I customize the calendar styles? =

A: You can use the built-in **Styles Editor** menu in the plugin settings, or check the complete custom CSS instructions on this page: [Customizing Styles](https://wptimeslot.dwbooster.com/blog/2018/11/02/customizing-styles/)

= Q: Can I display a frontend list of appointments? =

A: Yes, you can display a list of appointments on the frontend by placing the following shortcode on any page or post:

`[CP_TIME_SLOTS_BOOKING_LIST]`

For additional details, refer to this [FAQ Entry](https://wptimeslot.dwbooster.com/faq#q511) and our guide on [Grouped Frontend Lists](https://wptimeslot.dwbooster.com/blog/2018/11/21/grouped-frontend-lists/).

= Q: I'm not receiving the emails with the appointment data. =

A: First, make sure you are using a "From" email address that belongs to your website's domain (e.g., `info@yourdomain.com`), as this is the most common requirement enforced by web hosting providers.

If that doesn't resolve the issue, check whether your hosting provider requires custom SMTP authentication to send emails from WordPress. The plugin uses the standard WordPress mail delivery system (`wp_mail`), so any SMTP plugin configured on your WordPress site will work seamlessly with WP Time Slots Booking Form.

= Q: How can I change the styles of the dates based on the number of booked/available slots? =

A: You can set different colors or styles for calendar dates depending on the number of booked or remaining slots, allowing customers to see availability at a glance. This is especially useful for highlighting dates with limited availability.

Detailed instructions are available on this page: [Booked Date Colors](https://wptimeslot.dwbooster.com/blog/2019/05/10/booked-date-colors/)

= Q: Can I export the bookings to external calendars like Google Calendar, Apple Calendar, or Outlook? =

A: Yes, you can export bookings using the iCal Export add-on included in all versions of the plugin. The setup process is described in detail on this page: [Adding Google, iPhone, Outlook](https://wptimeslot.dwbooster.com/blog/2018/12/19/adding-google-iphone-outlook/)

= Q: I'm getting API errors while using the Zoom integration. =

A: Zoom retired legacy JWT apps in favor of OAuth apps. Please ensure that your Zoom integration is set to **OAuth** in the add-on settings, that you have entered your Zoom OAuth Client ID and Client Secret, and that you have clicked the authorization button to connect your account.

= Q: How can I align the form fields into multiple columns? =

A: The solution is described in the following FAQ entry: [Multi-Column Form Alignment](https://wptimeslot.dwbooster.com/faq#q66)

= Q: How can I add specific form fields to the notification email message? =

A: Please refer to this FAQ entry for the available field tags to customize your emails: [Email Customization Tags](https://wptimeslot.dwbooster.com/faq#q81)

= Q: How do I make the calendar 100% width / full-width responsive? =

A: Add the following CSS rule to make the WP Time Slots Booking Form calendar span 100% of its container width:

    #fbuilder .ui-datepicker-inline { max-width: none !important; }

You can paste this rule in the **WP Time Slots Booking Form >> General Settings >> Edit Styles** area.

= Q: What additional add-ons are available for this booking calendar plugin? =

The following is a list of add-ons available for the WP Time Slots Booking Form plugin. Some add-ons are included in the free version, while others are part of the commercial versions:

* **reCAPTCHA & Cloudflare Turnstile**: Protect your **booking forms** against spam bots.
* **Set Order of Payment Options**: Control the order in which payment options appear when multiple payment gateways are enabled.
* **Email Blacklist**: Prevent bookings from specific blacklisted email addresses or domains.
* **Dashboard Widget - Upcoming Appointments**: Add a widget to the WordPress dashboard displaying upcoming appointments for quick access.
* **Follow-Up Notifications for Bookings**: Automatically send follow-up emails after completed **appointment bookings**.
* **Clickatell & Twilio SMS**: Send SMS notifications and reminders to customers and admins after form submission.
* **Additional Booking Statuses**: Define custom statuses for your bookings for better workflow management.
* **Import Raw Bookings (CSV Format)**: Bulk import bookings in raw CSV format.
* **Signature Fields**: Convert form fields into digital "Signature" pads for customer sign-off.
* **File Uploads**: Allow users to upload files with their booking, automatically stored in the WordPress Media Library.
* **WebHook**: Send submitted booking data to external webhook URLs to connect with Zapier, Make, or custom APIs.
* **Authorize.net Server Integration Method**: Accept secure credit card payments via Authorize.net.
* **Automatically Cancel Pending Bookings**: Automatically cancel unpaid or pending bookings after a specified expiration time to free up slots.
* **Cancellation Link for Bookings**: Include a self-service cancellation link in customer confirmation emails.
* **Coupons / Discount Codes**: Offer promotional discount codes on bookings.
* **Deposit Payments**: Accept partial deposit payments as a fixed amount or a percentage of the total booking cost.
* **Double Opt-In Email Verification**: Require customers to verify their email address via a confirmation link to approve their booking.
* **Frontend List - Grouped by Date Add-on**: Display a public or private list of bookings grouped by date on the frontend.
* **Google Calendar API**: Two-way synchronization with Google Calendar.
* **iCal Export Add-on**: Export bookings as iCal feeds for external calendar applications.
* **iCal Automatic Import**: Automatically import iCal feeds from external calendars to block busy times.
* **Mailchimp**: Automatically subscribe customers to a Mailchimp mailing list upon booking.
* **iDEAL Mollie & TargetPay**: Accept iDEAL payments via Mollie or TargetPay.
* **PayPal Standard & PayPal Pro**: Accept PayPal and direct credit card payments on your website.
* **QRCode Image - Barcode**: Generate a unique QR code for each booking for fast check-in and ticket verification.
* **Redsys TPV**: Support for Redsys bank card payments (popular in Spain).
* **Reminder Notifications for Bookings**: Send automated email and SMS reminders prior to scheduled appointments.
* **Remove or Ignore Old Bookings**: Automatically clean up or ignore past bookings to keep your **booking form** fast.
* **SagePay & SagePayments Gateways**: Accept secure online payments via SagePay or SagePayments.
* **Salesforce**: Automatically create Salesforce leads from submitted booking forms.
* **Server-Side Price Verification**: Verify calculated booking prices on the server side for enhanced security.
* **Shared Availability Between Calendars**: Share time slot availability across multiple calendars to prevent double bookings.
* **Skrill Payments Integration**: Accept online payments via Skrill.
* **Status Modification Emails**: Automatically send customized emails whenever a booking status changes.
* **Schedule & Status Contents Customization**: Customize the details and status colors displayed on the admin schedule calendar.
* **Stripe**: Accept credit cards, Apple Pay, and Google Pay securely via Stripe.
* **Zoom.us Meetings Integration**: Automatically generate a unique Zoom meeting link and ID for booked time slots.
* **User Calendar Creation**: Automatically create and assign a dedicated booking calendar for each newly registered WordPress user.
* **WorldPay Payment Gateway**: Accept secure online payments via WorldPay.
* **WooCommerce Integration**: Connect your **booking forms** with WooCommerce products and checkout.
* **Waiting List**: Allow customers to join a waiting list when a time slot is fully booked.
* **Activity Logs**: Track administrative actions and changes made to bookings and settings.
* **Limit the Number of Appointments per User**: Set limits on the number of appointments a single user or email address can book within a given period.


== Other Notes ==

= The Troubleshooting Area =

Use the **General Settings >> Troubleshoot Area** if you encounter issues with special or non-Latin characters. In most cases, changing the character encoding to UTF-8 using the built-in option in the troubleshooting area will resolve the issue immediately.

You can also use this area to change the JavaScript loading method if a third-party caching or script-optimization plugin prevents the booking calendar from appearing on the public website.

== Screenshots ==

1. Classic booking form with quantity fields.
2. Modern booking form.
3. Schedule Calendar View.
4. Calendar configuration.
5. Usage / Stats area.
6. Bookings list.
7. Email reports.
8. Managing forms.
9. Publishing the form with the Gutenberg block editor.
10. AI Agents, MCP Adapter
11. GDPR & Privacy Controls
12. AI Assisted Reply
13. Quick Start Wizard

== Changelog ==

= 1.0.03 =
* First version published

= 1.0.04 =
* Improved CSV export character encoding

= 1.0.05 =
* Fixed issue in quantity management

= 1.0.06 =
* Fixed special dates editing bug
* Improved bookings schedule
* Redirect / confirmation page now supports booking parameters

= 1.0.07 =
* Fixed bug in availability editing

= 1.0.08 =
* Fixed bug in special dates editing

= 1.0.09 =
* Improved translations

= 1.0.10 =
* Fixed bug in form editing

= 1.0.11 =
* Support for booking statuses

= 1.0.12 =
* Better CSS customization options

= 1.0.14 =
* Clone calendar feature

= 1.0.15 =
* Removed use of cURL

= 1.0.16 =
* Integration with Elementor
* New visual calendar for the schedule view
* Feature for adding bookings from dashboard

= 1.0.17 =
* Removed min/max date restriction for admin bookings
* Fixed available dates definition bug

= 1.0.18 =
* Increased limit of max slots
* Improved language translations support

= 1.0.19 =
* New feature for min available date in hours
* Improved form builder styles
* Added SSL detection

= 1.0.20 =
* Fixed conflict with Visual Composer

= 1.0.21 =
* Fixed bug in special dates

= 1.0.22 =
* Improvements to user permissions section

= 1.0.23 =
* Date format fix

= 1.0.24 =
* Fixed compatibility issue with PHP 7.2+

= 1.0.25 =
* Fixed conflict with lazy loading feature of Jetpack

= 1.0.26 =
* Fixed conflict with Yoast SEO

= 1.0.27 =
* Fixed captcha bug

= 1.0.28 =
* Compatible with WordPress 5.2

= 1.0.29 =
* Added feature for adding custom colors to slots depending on booked spaces

= 1.0.30 =
* Language support improvements

= 1.0.31 =
* Date format improvements

= 1.0.32 =
* Fixed bug in iconv function

= 1.0.33 =
* Compatible with Google Translate

= 1.0.34 =
* Update for compatibility with WordPress 5.2

= 1.0.35 =
* iCal end time correction

= 1.0.36 =
* Code improvements

= 1.0.37 =
* Added nonce validation to settings options

= 1.0.38 =
* iCal link improvement

= 1.0.39 =
* Multiple code improvements

= 1.0.40 =
* Fix to captcha image and table encoding

= 1.0.41 =
* Update to reports

= 1.0.42 =
* Fixed bug in date filters

= 1.0.43 =
* Fixed bug in max date filter

= 1.0.44 =
* Fixed conflict with Autoptimize

= 1.0.45 =
* Fixed conflict with Elementor add-ons

= 1.0.46 =
* New dashboard list add-on

= 1.0.47 =
* New feature for using 12/24-hour format (military / non-military time)

= 1.0.48 =
* Fix to 12-hour time format

= 1.0.49 =
* Feature for highlighting specific dates

= 1.0.50 =
* Compatible with WordPress 5.3

= 1.0.53 =
* Fixed conflict with JavaScript minify plugins

= 1.0.54 =
* Fixed bug in exported CSV filenames

= 1.0.55 =
* New feature for handling capacity in booking form

= 1.0.56 =
* Fixed bug in reply-to email header

= 1.0.57 =
* Fixed bug in times pre-fill

= 1.0.58 =
* Fixed bugs in date formatting

= 1.0.59 =
* New tags for emails

= 1.0.60 =
* Fixed conflict with Bootstrap datepicker

= 1.0.61 =
* Improved translations

= 1.0.62 =
* Improved iCal add-on
* Better price number formatting for selected times

= 1.0.63 =
* Support for multiple lists on the same page

= 1.0.64 =
* Multiple improvements and bug fixes

= 1.0.65 =
* Interface improvements

= 1.0.66 =
* iCal export and .ics files improvements

= 1.0.67 =
* Fixed bug in invalid dates

= 1.0.68 =
* Fixed bug in working dates

= 1.0.69 =
* New hooks for conversion tracking and improved CSV

= 1.0.70 =
* Added new time intervals

= 1.0.71 =
* PHP 7.x compatibility update

= 1.0.72 =
* Fixed bug in price calculation

= 1.0.73 =
* Compatible with WordPress 5.4

= 1.0.74 =
* Improved translations
* Fixed optimization / cache conflicts

= 1.0.75 =
* Improvement to avoid conflicts with third-party themes

= 1.0.76 =
* Update for Gutenberg integration

= 1.0.77 =
* Fixed bug in max-date restriction

= 1.0.78 =
* Improved load speed
* Automatic compatibility with most script optimizers

= 1.0.79 =
* Better visualization speed

= 1.0.80 =
* New translations and language improvements

= 1.0.81 =
* Automatic translation of date format

= 1.0.82 =
* Fixed bug in min-date settings

= 1.0.83 =
* Added support for up to 4 different quantity fields, for example, for selecting different numbers of "Adults", "Children", and "Infants" for the booking

= 1.0.84 =
* Fixed bug in special dates

= 1.0.85 =
* Interface improvements, translations, and new quantity feature

= 1.0.86 =
* Multiple interface improvements

= 1.0.87 =
* Optimizations

= 1.0.88 =
* Fixed bug in slots selection

= 1.0.89 =
* New feature for supporting quantity 0 in first quantity field
* Improved multi-language support

= 1.0.90 =
* Fixed bug when no quantity is used

= 1.0.91 =
* Fixed calendar initialization bug

= 1.0.92 =
* Optional 0 quantity for first quantity fields

= 1.0.93 =
* Fix to the schedule CSV export

= 1.0.94 =
* Add multiple appointment times w/ price structure

= 1.0.95 =
* Removed console log debug line

= 1.0.96 =
* Fixed backward compatibility bug

= 1.0.97 =
* Compatible with WordPress 5.5

= 1.0.98 =
* Fixed bug in show used slots feature

= 1.0.99 =
* Translation and interface improvements

= 1.1.05 =
* Fixed bug related to the current selection

= 1.1.06 =
* Fixed availability verification bug

= 1.1.07 =
* jQuery compatibility update

= 1.1.08 =
* jQuery deprecated code update

= 1.1.09 =
* Add-ons update

= 1.1.10 =
* Fixed issue with multiple forms on the same page

= 1.1.11 =
* Improvements to min and max date settings

= 1.1.12 =
* Enhanced Max-date rule

= 1.1.14 =
* Fixed conflict with optimization plugins
* New tag %final_price_short% for the emails

= 1.1.15 =
* Improved time slot price calculation

= 1.1.16 =
* New design theme: Modern responsive with times aligned to the right side of the calendar

= 1.1.17 =
* Fix to min-date time formats

= 1.1.18 =
* Fixed bug related to the min date and max date features

= 1.1.19 =
* Non-military time settings: 12 / 24-hour formatting for %app_slot_N% tags

= 1.1.20 =
* Improvement for multiple calendars in the same booking form

= 1.1.21 =
* Fixed price calculation issues

= 1.1.22 =
* Compatibility update for WordPress 5.6

= 1.1.23 =
* Modern theme update

= 1.1.24 =
* Improved time slot selection behavior

= 1.1.25 =
* Better responsive layout for iPhone

= 1.1.26 =
* Calendar visualization improvements

= 1.1.27 =
* CSV Export update for special chars

= 1.1.28 =
* New calendar design theme

= 1.1.29 =
* Event management improved

= 1.1.30 =
* Improvement to the cost calculations

= 1.1.31 =
* Improved styles

= 1.1.32 =
* Schedule Calendar View improvements

= 1.1.33 =
* Compatibility with WordPress 5.7

= 1.1.34 =
* Option to ignore field validation in backend

= 1.1.35 =
* Improved script initialization

= 1.1.36 =
* New translations

= 1.1.37 =
* Fixed validation issue

= 1.1.38 =
* CSS fixes

= 1.1.39 =
* Visualization improvements

= 1.1.40 =
* PHP 8.x and language updates

= 1.1.41 =
* PHP 8.x compatibility fix

= 1.1.42 =
* CSS improvements

= 1.1.43 =
* Corrected styles

= 1.1.44 =
* Translation updates

= 1.1.45 =
* Support for additional translations

= 1.1.46 =
* Fixed conflict with some translations

= 1.1.47 =
* Improved email validation

= 1.1.48 =
* Translations update

= 1.1.49 =
* Better WPML integration

= 1.1.50 =
* Compatible with WordPress 5.8

= 1.1.51 =
* Schedule calendar update

= 1.1.52 =
* Accessibility improvements

= 1.1.53 =
* Min/max date settings defaults for admin

= 1.1.54 =
* Time selection interface improvement

= 1.1.55 =
* Events updated

= 1.1.56 =
* Fix to CSV export

= 1.1.57 =
* Fixed form setup conflict

= 1.1.58 =
* CSV/Excel Export feature update

= 1.1.59 =
* Support for new script events

= 1.1.60 =
* Translation updates

= 1.1.61 =
* New form layout

= 1.1.62 =
* Compatible with WordPress 5.9

= 1.1.63 =
* Multiple data sanitizations

= 1.1.64 =
* Code improvements

= 1.1.65 =
* Removal of code blocks no longer used

= 1.1.66 =
* CSV Export fix

= 1.1.67 =
* Database update

= 1.1.68 =
* iCal add-on update

= 1.1.69 =
* Misc improvements

= 1.1.70 =
* Compatible with WordPress 6.0

= 1.1.71 =
* Validation fix

= 1.1.72 =
* Fixed status update action

= 1.1.73 =
* Avoid conflict with 3rd-party calendar scripts

= 1.1.74 =
* Improved admin area

= 1.1.75 =
* Code improvements

= 1.1.76 =
* Fix to list shortcode

= 1.1.77 =
* Feedback panel update

= 1.1.78 =
* Better captcha

= 1.1.79 =
* Compatible with WP 6.1

= 1.1.80 =
* Language and interface updates

= 1.1.81 =
* PHP 8 updates

= 1.1.82 =
* Form builder updates

= 1.1.83 =
* Permissions adjustments

= 1.1.84 =
* PHP 8 update

= 1.1.85 =
* PHP 8 update

= 1.1.86 =
* iCal add-on update

= 1.1.87 =
* iCal export update

= 1.1.88 =
* Compatible with WordPress 6.2

= 1.1.89 =
* Fix to app field tags

= 1.1.90 =
* Price calculation update

= 1.1.91 =
* WP 6.2 update

= 1.1.92 =
* PHP 8 fix

= 1.1.93 =
* Export CSV fix

= 1.1.94 =
* Price calculation update

= 1.1.95 =
* Compatible with WordPress 6.3

= 1.1.96 =
* CSV fix

= 1.1.97 =
* Booking list improved

= 1.1.98 =
* Compatible with WordPress 6.4

= 1.1.99 =
* Fixed pagination

= 1.2.01 =
* Dashboard add-on update

= 1.2.02 =
* New tags supported

= 1.2.03 =
* Edition interface improved

= 1.2.04 =
* Reports update

= 1.2.05 =
* Tags updated

= 1.2.06 =
* Server-side price calculation

= 1.2.07 =
* Compatible with WP 6.5
* Updated server-side price calculation

= 1.2.08 =
* CSV Export fix

= 1.2.09 =
* CSV Export schedule fix

= 1.2.10 =
* Fixed Schedule Calendar View CSS

= 1.2.11 =
* Improved sanitization

= 1.2.12 =
* Fix to Schedule calendar data load

= 1.2.13 =
* New translations

= 1.2.15 =
* PHP 8 update

= 1.2.16 =
* Improved add-ons interface

= 1.2.17 =
* Improved messages list

= 1.2.18 =
* Internationalization

= 1.2.19 =
* Language updates

= 1.2.20 =
* Price calculation fix

= 1.2.21 =
* Typos / translation fixes

= 1.2.22 =
* Captcha update

= 1.2.23 =
* Fix JS conflict

= 1.2.24 =
* Translations and compatibility with older WP

= 1.2.25 =
* Compatible with WP 6.8

= 1.2.26 =
* WP 6.8 reload issue fix

= 1.2.27 =
* iCal export

= 1.2.28 =
* New add-ons and improved interface

= 1.2.29 =
* WP 6.8 fix

= 1.2.30 =
* Closing / previous output fix

= 1.2.31 =
* Admin actions improvements

= 1.2.32 =
* Documentation updates

= 1.2.33 =
* Cloudflare Turnstile add-on

= 1.2.34 =
* New visual styles editor

= 1.2.35 =
* Improvements to visual styles editor

= 1.2.36 =
* Better CSS customization

= 1.2.37 =
* Additional CSS Editor features

= 1.2.38 =
* Compatible with WP 6.9

= 1.2.39 =
* Fixed script conflict

= 1.2.40 =
* List shortcode restrictions for non-admins

= 1.2.41 =
* SiteGround Speed Optimizer compatibility

= 1.2.42 =
* New captcha and stats section

= 1.2.43 =
* Access rules update

= 1.2.44 =
* New modern admin messages list

= 1.2.45 =
* Send email feature fix

= 1.2.46 =
* Email diagnostic tool

= 1.2.47 =
* Additional sanitization

= 1.2.48 =
* New modern design theme

= 1.2.49 =
* Form builder improvements

= 1.2.50 =
* Compatible with WordPress 7.0

= 1.2.51 =
* Additional sanitization

= 1.2.52 =
* Code improvements

= 1.2.53 =
* Date time slots validation fix

= 1.2.54 =
* Compatible with WordPress 7.1

= 1.2.55 =
* Support for Waiting List add-on
* Support for Activity Logs add-on
* Improved publishing wizard

= 1.2.56 =
* New AI-assisted email reply feature in the Booking Orders list (free, no API key required)
* Interface and booking list action improvements

= 1.2.57 =
* Admin interface modernized

= 1.2.58 =
* Schedule calendar modernized

= 1.2.59 =
* Form builder modernized

= 1.2.60 =
* Added GDPR & Privacy controls (IP anonymization, cookie-less CAPTCHA, automated data retention, WP export/erasure, and booking anonymization)

= 1.2.61 =
* Added GDPR & Privacy controls (IP anonymization, cookie-less CAPTCHA, automated data retention, WP export/erasure, and booking anonymization) - fix included

= 1.2.62 =
* Improved iCal Export add-on settings handling and temporary email attachment cleanup. Thanks to Mike Reavey for reporting.

= 1.2.63 =
* Added a 4-step Quick Start Wizard, streamlined form builder & schedule controls, modernized public CAPTCHA styling, and consolidated admin CSS.

= 1.2.64 =
* Improved access validation when saving calendar settings. Thanks to Mike Reavey for reporting.

= 1.2.65 =
* iCal add-on fix

= 1.2.66 =
* Added WordPress Abilities API (WP 6.9+) and official WordPress MCP Adapter support with 12 read and write abilities (calendars, availability, bookings, stats, booking creation, slot blocking, and status/payment updates).
* Added a stateless server-side availability calculator matching all frontend slot, blackout, special date, min/max bound, and multi-quantity capacity rules.
* Added the General Settings → AI Agents & MCP tab with opt-in read/write exposure toggles, live status diagnostics, and default PII redaction.
* Hardened booking status update handling for safer programmatic access.

= 1.2.67 =
* Added the opt-in Public AI Slot Finder & Form Pre-Fill bar for WordPress 7.0+ using the native WordPress AI Client (`wp_ai_client_prompt()`) and Settings → Connectors.
* Added read-only REST endpoint (`wp-time-slots/v1/slot-finder`) backed by deterministic server-side availability checks, per-IP rate limiting, configurable daily lookup cap, intent caching, honeypot, and same-origin protection.
* Added native `preselectSlot()` pre-fill support in `37_fbuilder.fslots.js` to set date, time slot, and quantity automatically when visitors click a suggested slot pill.
* Added per-calendar AI Slot Finder controls in Calendar Editor → Step 2 and WordPress AI Client status & cost-protection controls in General Settings → AI Agents & MCP.
* Added Autoptimize, LiteSpeed Cache, and SiteGround Speed Optimizer script exclusions for `wpts-ai-slot-finder.js`.

= 1.2.68 =
* Improved access validation, per-calendar permission checks, and data handling across booking management and admin actions.

== Upgrade Notice ==

= 1.2.68 =
* Maintenance update improving access validation, permission checks, and data handling across admin booking management.

= 1.2.67 =
* Added the opt-in Public AI Slot Finder & Form Pre-Fill bar for WordPress 7.0+ using the native WordPress AI Client (`wp_ai_client_prompt()`) and Settings → Connectors.
* Added read-only REST endpoint (`wp-time-slots/v1/slot-finder`) backed by deterministic server-side availability checks, per-IP rate limiting, configurable daily lookup cap, intent caching, honeypot, and same-origin protection.
* Added native `preselectSlot()` pre-fill support in `37_fbuilder.fslots.js` to set date, time slot, and quantity automatically when visitors click a suggested slot pill.
* Added per-calendar AI Slot Finder controls in Calendar Editor → Step 2 and WordPress AI Client status & cost-protection controls in General Settings → AI Agents & MCP.
* Added Autoptimize, LiteSpeed Cache, and SiteGround Speed Optimizer script exclusions for `wpts-ai-slot-finder.js`.