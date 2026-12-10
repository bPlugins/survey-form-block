=== Survey Form Block ===
Contributors: bplugins, abuhayat, asaduzzamansuzan
Donate link: https://www.buymeacoffee.com/abuhayat
Tags: survey, nps, feedback, rsvp, event registration
Requires at least: 6.5
Tested up to: 7.2
Stable tag: 1.4.2
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Surveys, feedback and event RSVPs in the block editor. NPS, CSAT, head counts and CSV export. Responses stay in your WordPress database.

== Description ==

Ask your customers how likely they are to recommend you and how satisfied they are, then see the answer as a number. Survey Form Block builds the survey in the block editor and works out your **Net Promoter Score** and **CSAT** from every response, on your own site.

There is no third-party survey service and no account to create. Responses are stored in your WordPress database. Nothing leaves your site unless you ask for it: the response emails you choose to receive, and, if you set one up, a notification to Slack, Discord or Telegram — which carries the answers themselves only when you switch that on.


= What you can measure =

- **Net Promoter Score (NPS)**: the 0–10 "How likely are you to recommend us?" question. The Summary shows your score, from −100 to +100, and how many people are promoters (9–10), passives (7–8) and detractors (0–6).
- **Customer satisfaction (CSAT)**: a star rating with 3 to 10 stars. The Summary shows the average rating and CSAT, the share of people who chose one of the top two ratings.
- **Opinion scales and sliders**: a 1–10 opinion scale, or a range slider with your own minimum and maximum, summarised as an average. Sliders also show the lowest and highest answer.
- **The reasons behind the score**: follow up with a text or paragraph question. The Summary shows the newest answers, and the Survey List keeps all of them.
- **Who is coming**: an RSVP question answered Going, Not going or Maybe, with an optional guest count. The Summary counts it once per person rather than once per response, so somebody who replies twice from the same email address is one attendee who changed their mind — and it shows the expected head count, the people going plus the guests they bring.


= See the results =

- **Summary**: one card per question, with the NPS, average rating and CSAT, scale averages, a bar for every option of a choice or switch question, and the newest written answers. It is worked out from every stored response.
- **Responses**: search, sort and page through answers under **Survey Forms &rarr; Survey List**, correct a response in place, and delete one or several at a time.
- **CSV export**: download every response of a survey as a file that opens correctly in Excel. Spreadsheet formulas typed into answers are defused.
- **Response emails**: by default you get one email when a survey receives its first response. You can switch to an email for every response (at most 30 an hour), choose who receives them, or turn them off. If an email cannot be sent, the screen says so rather than leaving you to wonder.
- **Slack, Discord and Telegram**: have responses announced in a chat channel instead of, or as well as, by email. No mail server is involved, so this works on the many hosts that cannot send email at all. Add as many destinations as you like. Every destination has a **Send test** button and reports what happened on its last attempt, and the message carries the answers only if you switch that on.


= Ask anything else =

Text, paragraph, email (with a format check), number (with minimum, maximum and step), phone, website, date (a native date picker with optional earliest and latest dates), dropdown, radio buttons, checkboxes, on/off switches, RSVP and section dividers. Any question can be required. Questions can sit side by side in columns (full, two thirds, half, one third, one quarter) and stack on phones.


= Start from a template =

Six ready-made surveys come as block patterns, under **Survey Forms** in the pattern inserter: Customer Satisfaction & NPS, Product Feedback & Feature Request, Event Registration, Job Application, Website Usability & Bug Report, and Employee Onboarding Check-in. Every survey you insert from a pattern gets its own responses.


= Design =

The **Design** tab groups every visual control in one place, with a live preview in the editor that matches the frontend.

- **Theme Presets**: One-click survey styling. Free themes: **Classic**, **Modern Minimal**, **Soft Card** and **Clean Professional**. Applying a theme updates colors, borders and button styling while leaving your questions, wording and typography untouched — and every value stays editable afterwards in the Style tab.
- **Survey Layouts**: **Classic**, **Card** (each question in its own card) and **Minimal** (roomy spacing with hairline separators).
- **Input Styles**: **Classic** and **Outlined**, with a corner-radius control and a visible focus ring.
- **Submit Button**: Custom label plus **Classic**, **Filled** and **Outline** styles, with width, alignment, corner radius and a lift hover effect.
- **Progress Indicator**: An optional linear bar showing how many questions have been answered.
- **Motion**: A subtle fade-in for questions, automatically disabled for visitors who prefer reduced motion.
- **Success State**: Icon, headline and inline or card presentation for your thank-you message.
- **Labels & Dividers**: Required-field marker style, wording and colour, help-icon colour, and section dividers: a solid line or none, its colour and thickness, and the section heading and description colours.
- **Responsive**: Per-device question spacing, a max-width control, and a configurable breakpoint for stacking multi-column questions.
- **Block Variations**: The inserter offers ready-styled starting points so a new survey looks designed from the first click.


= Reusable surveys =

**Survey Forms &rarr; Surveys** is for surveys you want in more than one place. Each entry holds a single survey and gets its own shortcode, shown in the ShortCode column — click it to copy, then paste it into any page, post or widget, or call `do_shortcode()` from a template.

Because every copy points at the same survey, editing it once updates all of them, and every copy writes to the same set of responses.

Dropping the Survey Form Block straight onto a page still works exactly as before — the Surveys screen is an addition, not a replacement.


= Pro =

Survey Form Block Pro is a separate download from bPlugins. It adds an advanced design toolkit, and the event tools around the RSVP question. This plugin is complete on its own: nothing in it is locked, limited or time-limited, and it holds no licence check. To see plans and prices, open **Survey Forms &rarr; Demo & Help** after installing the free plugin and choose **Pricing**.

**Running an event**

- **Capacity**: give an RSVP question a number of seats. People going, and the guests they bring, count towards it.
- **Waiting list**: once the seats are gone, later bookings join a waiting list and are told so, or you can refuse them outright with wording of your own. The check runs as the response is saved rather than in the browser, so it holds even on a page your visitors see from a cache.
- **Attendee list**: one line per person — their newest answer, their guests and the seats they take — with the people coming first, and a CSV to take to the door.
- **Notifications by answer**: send a chat destination only the answers it cares about, so whoever watches the head count and whoever watches the cancellations are not each reading the other's messages.

**Design**

- 7 premium themes: **Glassmorphism**, **Bold Gradient**, **Midnight Dark**, **Elegant**, **Neumorphic**, **Sunset Warm** and **Ocean Cool**
- **Floating**, **Split** and **Full-Width** survey layouts
- Question card designer — background or gradient, border, radius, shadow, padding and hover states
- **Filled**, **Underline**, **Rounded** and **Floating Label** input styles, plus focus color, field background and placeholder color
- **Gradient**, **Soft** and **Minimal** button styles with scale, glow and slide-fill hovers, hover colours and transition speed
- Slide, scale and reveal entrance animations, with their duration and stagger
- **Gradient**, **Segmented**, **Circular** and **Step-Dot** progress indicators, and progress colours and thickness
- Survey backdrop: gradient, image, readability overlay and glass blur
- Banner and full-replace success states with pop, scale and slide animations
- An icon on each question, from thirty
- Dashed, dotted and gradient section dividers

A survey designed with Pro still works without it: its saved Pro choices are kept, and it is drawn with the closest free equivalent instead of breaking.


= How to use =

1. Install and activate the plugin.
2. In the block editor, add the **Survey Form Block**, or pick a ready-made survey from the **Survey Forms** patterns.
3. Edit the questions in the block and style them from the right-hand sidebar — the **General**, **Design** and **Style** tabs.
4. Publish the page. Responses appear under **Survey Forms &rarr; Survey List**; choose **Summary** there for the NPS, CSAT and totals.
5. To use the same survey in several places, add it under **Survey Forms &rarr; Surveys** instead and paste its shortcode wherever you need it.

* For installation help click on Installation Tab


#### - Did you like this plugin? Dislike it? Have a feature request? [Please share your feedback with us](mailto:support@bplugins.com 'Send feedback')


### ⭐ Check out the Parent Plugin of this plugin-

🔥 **[b Blocks](https://bblockswp.com/)** – Best gutenberg blocks collections for WordPress.


### ⭐ Check out our other WordPress Plugins-

🔥 **[Html5 Audio Player](https://bplugins.com/products/html5-audio-player)** – Best audio player plugin for WordPress.

🔥 **[Html5 Video Player](https://bplugins.com/products/html5-video-player)** – Best video player plugin for WordPress.

🔥 **[PDF Poster](https://bplugins.com/products/pdf-poster)** – A fully-featured PDF Viewer Plugin for WordPress.

🔥 **[Document Embedder](https://bplugins.com/products/document-embedder)** – Best WordPress Document Embeder Plugin.

🔥 **[3D Viewer](https://bplugins.com/products/3d-viewer)** – Display interactive 3D models on the webs.

🔥 **[Advanced Post Block](https://bplugins.com/products/advanced-post-block/)** – Best Post Display Plugin for WordPress.



== Installation ==

= From Gutenberg Editor: =
1. Go to the WordPress Block/Gutenberg Editor
2. Search For **Survey Form Block**
3. Click on the **Survey Form Block** to add the block

= Download & Upload: =
1. Download the **Survey Form Block** plugin (*.zip file*)
2. In your admin area, go to the Plugins menu and click on **Add New**
3. Click on **Upload Plugin** and choose the **`survey-form-block.zip`** file and click on **Install Now**
4. Activate the plugin and Enjoy!

= Manually: =
1. Download and upload the **Survey Form Block** plugin to the **`/wp-content/plugins/`** directory
2. Activate the plugin through the Plugins menu in WordPress


== Frequently Asked Questions ==

= Is Survey Form Block free? =

Yes. The survey block, every question type, the results summary with NPS and CSAT, CSV export and response emails are all free. A Pro version adds the event tools around an RSVP question - seat limits, a waiting list and an attendee list - plus advanced themes, layouts, input styles, motion and progress indicators.

= How is the Net Promoter Score calculated? =

People who answer 9 or 10 are promoters, 7 or 8 passives, and 0 to 6 detractors. NPS is the percentage of promoters minus the percentage of detractors, rounded, so it runs from −100 to +100. Only people who answered the question are counted.

= What does CSAT mean here? =

The share of people who answered a star rating question with one of the top two ratings — 4 or 5 on a five-star question. The average rating is shown next to it.

= How does an RSVP question count replies? =

Once per person, not once per reply. If the survey also asks for an email address, somebody who answers twice is counted once and their newest answer is the one that stands - so a guest who says Going and later switches to Not going leaves the head count, taking any guests they had added with them.

The expected head count is the people going plus the guests they bring. The Summary card says how many people that was and how many replies it came from, because this is the one card whose numbers deliberately will not match the row count on the Responses tab - that tab lists every reply, because a reply is a record.

Without an Email question there is nothing to recognise somebody by, so every reply is counted as its own person and the card says so. Add one and repeat replies merge from then on.

= What counts as a seat? (Pro) =

Each person going, plus every guest they bring. Somebody answering Going with two guests takes three seats.

Not going and Maybe take none, and are always accepted however full the event - there is no reason to turn away a cancellation. Anyone on the waiting list takes none either, so the list can grow past the limit without the seat count going with it.

Because replies are counted per person, lowering your guest count gives seats back. Somebody who booked four guests and comes back to book one frees three, rather than taking one more.

= What happens to a seat limit if Pro is removed? (Pro) =

This plugin has no seat limits, so without Pro the number stays in the question and is not enforced. Nothing is deleted.

Bookings past the limit are then accepted and stored as Going rather than quietly put on a waiting list nobody is watching, and anyone already on the waiting list stays visible on the Summary. Chat destinations that were narrowed to particular RSVP answers go back to hearing about every response - a notification that stops arriving is how a booking gets missed.

= Where are responses stored? Is anything sent elsewhere? =

In two tables in your WordPress database. Nothing a visitor submits is ever sent to bPlugins. Response emails go out through your site's own email setup. If you set up a Slack, Discord or Telegram notification yourself, a message goes to that service — naming the survey and the time, and including the answers only if you switch that on for that destination. Each response holds the answers, the time, the survey it belongs to, and the respondent's user ID if they were logged in. IP addresses are not stored with responses; to limit flooding, a hash of the address is kept for one minute. See **External services** below for what the plugin itself connects to.

= Can I export responses? =

Yes, free. Under **Survey Forms &rarr; Survey List**, pick a survey and choose **Export CSV**. The file holds every response of that survey.

= Will I get an email when someone answers? =

By default, one email when a survey receives its first response, sent to the site's admin email address. On the Survey List screen, under **Notifications**, you can switch to an email for every response (at most 30 an hour), send them to other addresses, or turn them off.

If your host cannot send email — which is common, and usually invisible — the same screen will now tell you that the last one failed, and why. You can also skip email entirely and have responses announced in Slack, Discord or Telegram instead; that needs no mail server.

= How do I send responses to Slack, Discord or Telegram? =

Go to **Survey Forms &rarr; Survey List &rarr; Notifications** and connect a service. Slack and Discord need a webhook URL you copy from them; Telegram needs a bot token from @BotFather, and the plugin will find your chat id for you once you have messaged the bot. Press **Send test** to watch a message arrive before you rely on it.

Choose whether to hear about a survey's first response or every one, and whether the message carries the answers. Answers are left out by default: a survey can hold personal information, and a chat channel is often read by more people than you expect.

= How do you stop spam? =

Submissions are limited per IP address: by default 20 a minute from a freshly loaded page and 10 a minute from a cached one. Developers can change this with the `bpsvb_submission_rate_limit` and `bpsvb_submission_rate_window` filters (the older `svb_` names still work for now). There is no CAPTCHA built in.

= Will my existing surveys change after updating? =

No. Existing surveys keep the exact styling they were saved with — they load on the Classic theme, which reproduces the previous look. New design options are opt-in.

= Can I show the same survey in more than one place? =

Yes. Go to **Survey Forms &rarr; Surveys** and add one there instead of building it straight onto a page. Each entry holds a single survey and gets its own shortcode, shown in the ShortCode column of the list — click it to copy. Paste `[survey-form-block id="123"]` into any page, post, widget, or into a theme template with `do_shortcode()`, and the survey appears there. Every copy writes to the same set of responses, and editing the survey once updates all of them.

= Do I have to use the shortcode? =

No. Dropping the Survey Form Block straight onto a page works exactly as it always has, and surveys built that way are untouched by this. The Surveys screen is there for when you want one survey in several places.

= What happens to my responses if I delete the plugin? =

Nothing - they are kept. Deleting the plugin leaves your surveys, responses and tables in place unless you opt in first, under **Survey Forms → Demo & Help → Settings**. That switch is off by default and asks you to type DELETE before it turns on.

= Does it work with any WordPress theme? =

Yes, it will work with any standard WordPress theme.

= Can I still fine-tune colors after applying a theme? =

Yes. A theme writes its palette into the normal Style controls, so every color, border and padding stays editable afterwards.

= Does it work with page caching? =

Yes. Submissions are not tied to a nonce that expires, so a visitor landing on a cached page can still respond. Flooding is limited per IP address instead, and the thresholds are filterable.

= Where can I get support? =

You can post your questions on the [support forum here](https://wordpress.org/support/plugin/survey-form-block/)


== External services ==

Surveys, responses and settings stay on your own server, and response emails go out through your site's own email setup. The plugin can connect to the services below. Each one is contacted only after the action described for it, and none of them is contacted when the plugin is simply installed and active.

= Chat notifications: Slack (hooks.slack.com), Discord (discord.com and discordapp.com) and Telegram (api.telegram.org) =
Posts a message to Slack, Discord or Telegram when a survey receives a response. No destination exists until you create one under **Survey Forms → Survey List → Notifications** and give the plugin a webhook URL or bot token yourself, and you can remove it at any time. The plugin sends to no other address.

* **When:** Only while a destination you set up is switched on, each time a survey receives a response. Also when an administrator clicks **Send test** on a destination, which posts one sample message to it, and, for Telegram, **Detect my chat**, which asks api.telegram.org for the chats your bot has seen so the chat can be picked. Your server sends every request; your visitors' browsers never contact these services.
* **Data sent:** Your site's name, the survey's name, the date and time, and a link to your admin responses screen. The visitor's answers are included only if you switch on "Include the answers in the message" for that destination; it is off by default. A test message carries the same fields with sample text. Detect my chat sends your bot token, which is how Telegram identifies the bot.
* **Terms of service:** Slack https://slack.com/terms-of-service, Discord https://discord.com/terms, Telegram https://telegram.org/tos
* **Privacy policy:** Slack https://slack.com/trust/privacy/privacy-policy, Discord https://discord.com/privacy, Telegram https://telegram.org/privacy

= Google Fonts (fonts.googleapis.com and fonts.gstatic.com) =
Off by default. Fonts load from Google only after an administrator turns on **Load Google Fonts** in **Survey Forms → Demo & Help → Settings**, and only for a survey that has a font chosen in its Typography settings. While it is off, nothing is requested from Google, and a chosen font shows only if the theme or the visitor's device has it. Survey Form Block Pro, a separate download, loads chosen fonts without this setting.

* **When:** Only while Load Google Fonts is on, when a page that shows such a survey is opened, in the editor and on your site.
* **Data sent:** The browser of the person viewing the page requests the font from Google, which receives the font name, their IP address, their browser details and the site's address as the referrer.
* **Terms of service:** https://developers.google.com/fonts/terms
* **Privacy policy:** https://policies.google.com/privacy

= Demo site (bblockswp.com) =
Shows example surveys. **Survey Forms → Demo & Help → Demos** lists them, and each one opens on bblockswp.com, run by bPlugins, in a new browser tab. The screen itself loads nothing from there.

* **When:** Only when you click a demo.
* **Data sent:** Your browser opens the page, so the site receives your IP address, your browser details and your site's address as the referrer. Nothing else from your site is sent.
* **Terms of service:** https://bplugins.com/terms-of-service/
* **Privacy policy:** https://bplugins.com/privacy-policy/

= Freemius checkout (checkout.freemius.com) =
Processes the purchase when you buy Survey Form Block Pro. The buy buttons on the **Pricing** and **Feature Comparison** tabs open the checkout in a new browser tab. The plugin loads no Freemius script for this.

* **When:** Only when you click a buy button.
* **Data sent:** The plan, number of sites and billing cycle you chose, and what you type into the checkout, which goes directly to Freemius. Freemius also receives your IP address, your browser details and your site's address as the referrer.
* **Terms of service:** https://freemius.com/terms/
* **Privacy policy:** https://freemius.com/privacy/

== Source code ==

The JavaScript and CSS in `build/` are compiled. Their human-readable source is public, along with everything needed to build it:

* **This plugin, this version:** [github.com/bPlugins/survey-form-block, tag 1.4.2](https://github.com/bPlugins/survey-form-block/tree/1.4.2) - `src/` holds the source of the block (`src/index.js`, `src/view.js`), the responses screen (`src/admin/`) and the Demo & Help screen (`src/bplugins-admin/`).
* **Shared components that `src` imports:** [github.com/bPlugins/bpl-tools](https://github.com/bPlugins/bpl-tools), version [2.2.0](https://github.com/bPlugins/bpl-tools/tree/v2.2.0)

To build it yourself, with Node.js 18 or later:

1. Clone [survey-form-block](https://github.com/bPlugins/survey-form-block) and [bpl-tools](https://github.com/bPlugins/bpl-tools) into the same folder, so they sit side by side (for example both in `wp-content/plugins/`). Check each out at the version named above: `git -C survey-form-block checkout 1.4.2` and `git -C bpl-tools checkout v<version>`.
2. In the `bpl-tools` folder run `npm install --legacy-peer-deps`. Its files resolve their own imports from its `node_modules`, and one of its dependencies still names React 17 as a peer.
3. In the `survey-form-block` folder run `npm install`, then `npm run build`. `npm start` rebuilds as you edit.

The compiled files land in `build/`, the same files this plugin ships.

== Screenshots ==

1. Customer satisfaction survey with a star rating, a 0-10 Net Promoter Score scored into detractors, passives and promoters, and a completion bar
2. An RSVP question on an event invitation: Going, Not going or Maybe in one tap, with a guest counter that appears only for the people who are coming
3. The head count on the Summary - the people going plus the guests they bring, each answer counted once per person, and the seats left on a full event
4. The attendee list, one line per person with their guests and the seats they take, the people coming first and a CSV to take to the door (Pro)
5. The Summary: Net Promoter Score, CSAT and average rating across every stored response, with a breakdown of each question
6. Responses sent straight to Slack, Discord or Telegram, with a test button and the result of the last delivery
7. Every response in one place, searchable and sortable, with one-click CSV export
8. Building a survey in the block editor, with the click-to-copy shortcode above it
9. Event registration split into numbered sections, with radio, checkbox, date and switch questions
10. Product feedback form combining an opinion scale, a range slider and multiple choice
11. Surveys saved once and reused anywhere: each gets a click-to-copy shortcode



== Changelog ==

= 1.4.2 - 10 December, 2026 =
* Fixed: Response emails and chat messages go out only for surveys that exist on the site, under the survey's own name, and the hourly email limit now applies whether every response or only the first is emailed;
* Fixed: A response is recorded under a logged-in visitor only when it comes from a freshly loaded page, and the survey form, the editor and the admin screens each use their own security token;
* Fixed: The survey shortcode prints the entry's survey and nothing else, and the Surveys editor no longer locks the entry to a single block;
* Fixed: Deleting the plugin keeps surveys, responses and chat destinations while Survey Form Block Pro is installed, and deleting Pro keeps them while this plugin is installed;
* Fixed: A required badge whose wording has an apostrophe shows that wording again;
* Fixed: The Getting Started steps for the shortcode describe the real steps and the real shortcode, [survey-form-block id="…"];
* Changed: Chat requests use WordPress's safe HTTP functions, and removing the plugin's tables uses a prepared query;
* Changed: The plugin's version is a fixed number, and the "New" chips in the admin menu are gone;
* Changed: The remaining option, transient and script names start with bpsvb. Values stored under the old names are still read, and code added to the old svb.* JavaScript hooks still runs;
* Changed: Survey sizes and colours written as calc(), clamp(), hsl() with degrees or color-mix() are accepted;
* Changed: Updated React Router to 7.18.7 and Immer to 11.2.14, and removed two unused packages;
* Removed: The empty English translation files;
* Changed: The readme lists both Discord addresses and the Send test and Detect my chat requests, and describes the Labels & Dividers panel accurately;

= 1.4.1 - 8 December, 2026 =
* Changed: Chat notifications have no limit on destinations. Every destination you switch on is sent to;
* Changed: The block settings show no locked controls. Where Survey Form Block Pro adds something to a panel - progress colours and thickness, button transition speed, animation timing, dashed and dotted dividers, question icons and the rest - the panel says so in one line;
* Changed: Nothing in this plugin checks for a licence. Pro features ship only in Survey Form Block Pro, a separate download;
* Changed: The Demo & Help screen loads nothing from another site. Its images now ship with the plugin, each demo opens on the demo site in a new tab, and the Pricing and Feature Comparison tabs come with their plan data instead of fetching it;
* Changed: Messages about the Pro version now describe what it adds;
* Changed: Developer hooks and AJAX actions now start with bpsvb_. The svb_after_submission, svb_submission_rate_limit, svb_submission_rate_window and svb_client_ip names still work but are deprecated;
* Removed: The opt-in screen (Freemius Lite). The plugin no longer asks to share usage data after activation and sends none. Deleting the plugin removes what earlier versions stored for it;
* Changed: A font chosen in a survey's Typography settings loads from Google Fonts only after an administrator turns on the new **Load Google Fonts** switch under Survey Forms → Demo & Help → Settings. It is off by default, and while it is off nothing is requested from Google;
* Fixed: The survey block's editor and front-end scripts now load their translations, and the text of the shared bPlugins components on the block and the Demo & Help screen can be translated too;
* Changed: The admin menu badge and the notices use WordPress's script and style loader instead of printing their own;
* Changed: The source code of the compiled scripts is public at github.com/bPlugins/survey-form-block, with build instructions under Source code;
* Removed: The Black Friday banner and the plugin-row link that came with it;
* Fixed: Deleting the plugin with "Delete data on uninstall" switched on now removes everything it stored. Previously the cleanup did not run at all, and a later reinstall could believe its database tables still existed. Missing tables are now created again even when the stored schema version says they are current;
* Fixed: The survey shortcode escapes what it prints;
* Fixed: The plugin's scripts and data load only on its own admin screens instead of on every admin page;
* Fixed: A copy of the plugin without its compiled files, such as GitHub's source download, shows a notice saying how to get the built plugin instead of a PHP notice on every page;
* Changed: Script handles, the admin settings object and the block's JavaScript hooks start with bpsvb too. The survey block keeps its name, so saved surveys are unchanged;
* Fixed: Style values saved with a survey - colours, sizes, alignment and layout - are checked before they reach the page's CSS;
* Removed: The Our Plugins screen;
* Changed: Design panels that only Survey Form Block Pro fills no longer appear in the block settings; one line in the Layout panel says what Pro adds;
* Fixed: The Getting Started steps, the demo templates and the Pro feature list on Demo & Help can be translated;
* Fixed: The Create a Survey button uses your site's admin address, so it works when WordPress is installed in a subfolder;

= 1.4.0 - 24 November, 2026 =
* New: RSVP questions, for surveys that are really invitations. Pick "RSVP (Going / Not going / Maybe)" as a question type and visitors answer in one tap. You can rename the three answers or drop Maybe entirely; what gets stored stays the same either way, so renaming an answer or translating your site never splits the count;
* New: Guest numbers. Switch on "Ask how many guests are coming" and a counter appears for anyone who answers Going - and only for Going, so nobody is asked how many people they are bringing to an event they have just declined. Guests are stored in their own column, so they total up and export like any other answer;
* New: RSVPs are counted per person, not per reply. If your survey also asks for an email address, someone who answers twice is counted once and their newest answer is the one that stands. The Summary card then shows the number you actually need - the people going plus the guests they bring - leaving out the guests of anyone who later changed to Not going;
* New: The Event Registration pattern opens by asking whether you can make it, so a new registration form counts attendance from the moment you insert it;
* New (Pro): Seat limits. Give an RSVP question a capacity and the people going, plus their guests, count against it. When the seats run out you choose what happens: later bookings join a waiting list and are told so on the spot, or they are turned away with wording you write;
* New (Pro): The seat limit is enforced as the response is saved, not in the visitor's browser. It therefore holds on a page served from a cache, in a tab left open since this morning, and against anyone posting to your form directly - the three ways a browser-side limit is normally got around;
* New (Pro): An attendee list on the Summary. One line per person - their newest answer, their guests and the seats they take - with the people coming listed first, and a CSV to take to the door. It is deliberately not the Responses tab: that lists every reply, because a reply is a record, while this answers the other question, which is who is actually coming;
* New (Pro): Chat destinations can be narrowed to particular RSVP answers, so the catering channel hears about the people coming and the organiser hears about the cancellations, rather than both wading through the other's messages. Leave every answer unticked and that destination keeps hearing about everything, as before;
* Changed: The results Summary is held for five minutes at a time instead of being recalculated on every click. Storing, editing or deleting a response rebuilds it at once, so the numbers are never behind, and Refresh always re-reads. Most noticeable on a survey with thousands of responses - and an event form fills up far faster than a feedback form does;
* Fixed: A response longer than the database column could hold was cut short as it was saved, then read as empty on every screen, with no error shown anywhere. Over-long responses are now refused, with a message asking for the longest answers to be shortened;
* Fixed: Editing a chat destination quietly cleared any limit on which surveys it covered. Nothing in the screens can set that limit, so only a site that had set one in code was affected - but a destination meant for one survey would have started announcing every survey on the site;
* Fixed: The admin stylesheet asked Google Fonts for a typeface, so every admin page load reached out to Google. The compiled CSS already had it stripped; the source no longer asks for it either;

= 1.3.3 - 19 November, 2026 =
* Fixed: Phone questions showed an empty card on the Summary screen. The results code listed the wrong name for that field type, so phone answers fell through to a bare count with nothing underneath. They now list their answers like every other text question;
* Fixed: The plugin wrote a line to the site's debug log on every admin page load. That was a diagnostic left in by mistake in 1.3.1; it has been removed;
* Fixed: The completion bar counted a star rating that had been cleared back to zero as answered, so it could show every question complete while the form still refused to submit. It now uses the same rule as the required-field check;

= 1.3.2 - 19 November, 2026 =
* Fixed: The seasonal offer notice opened a page that could not complete a purchase. It now opens the checkout directly;

= 1.3.1 - 17 November, 2026 =
* New: A seasonal offer notice on the plugin's own admin screens;

= 1.3.0 - 10 November, 2026 =
* New: Send responses to Slack, Discord or Telegram. Add a destination under Survey Forms &rarr; Survey List, paste the webhook URL (or a Telegram bot token) and choose whether to hear about the first response or every one. Useful on the many hosts that cannot send email at all;
* New: Every destination has a Send test button, so you can watch a message arrive before relying on it, and each one reports what happened on its last attempt instead of only promising delivery;
* New: Telegram setup finds your chat for you. Add the bot to a group, send it a message, press Detect and pick the chat from a list, rather than calling the Bot API by hand to read an id out of the JSON;
* Fixed: A response email that could not be sent now says so. The result of sending was previously discarded, so on a site whose host cannot send mail the Survey List screen kept saying "an email goes to ..." while nothing ever arrived, with no warning anywhere;
* Changed: Chat messages do not carry the visitor's answers unless you switch that on for a destination. A survey can hold personal information and a chat channel is often read by more people than expected, so the default message names the survey and links to the response;
* Security: Answers cannot mention a whole channel. Text typed into a public survey is stripped of @everyone, @here and role mentions, and Discord is told to resolve no mentions at all, so nobody can use your form to notify an entire server;
* Security: Each service may only be contacted on its own address - hooks.slack.com, discord.com, api.telegram.org - over HTTPS, with redirects refused. A destination cannot be pointed anywhere else;
* Security: Webhook URLs and bot tokens are never sent back to the browser; the screen shows a masked description instead. They are deleted when the plugin is uninstalled whether or not you asked for your data to be removed;
* Improved: Notifications are sent after the response has been saved and acknowledged, not while the visitor waits, and are retried with a growing delay when a service is briefly unreachable. A slow webhook can no longer make the survey itself look broken;

= 1.2.0 - 8 November, 2026 =
* Security (Pro): The bundled Freemius SDK is updated to 2.13.5, which fixes a stored cross-site scripting issue in admin notices;
* Security (Pro): Checking the licence status now requires the manage_options capability, like activating and deactivating already did;
* Fixed: A required NPS question rejected a score of 0, so the most critical answers could not be sent. An emptied checkbox group no longer counts as answered;
* Fixed: Date questions are now a native date picker and store the date as YYYY-MM-DD. The old month, day and year menus could save "undefined March, undefined", made the whole survey disappear when the month was cleared, listed August twice, and stopped at 2023 by default. Questions still set to that old 1990-2023 default now accept any date;
* Fixed: The range slider starts at its "Starting value" setting and records an answer only once the visitor moves or taps it. It used to start in the middle and show a number that was never submitted;
* Fixed: Visitor-facing text - the required-field message, NPS and opinion-scale labels and error messages - can now be translated;
* Fixed: Surveys now appear even when a performance plugin delays scripts until after the page has loaded;
* Fixed: A survey shown twice on one page no longer shares input ids and radio groups between the two copies;
* Changed: New questions start as "Untitled question" with an "Option 1" choice and no placeholder, instead of sample names;
* Fixed: Every survey built from the same block pattern shared one set of responses, because each pattern carried a fixed survey id. Patterns now get a fresh id each time they are inserted. Surveys you already built from a pattern keep their id and responses;
* Fixed: Duplicating a survey block, or pasting a copy into the same post, now gives the copy its own id, so it collects its own responses. Ids already saved in a post are never changed;
* Fixed: Opening a post that holds a survey no longer marks it as having unsaved changes;
* Fixed: The survey block no longer crashes on the Widgets screen;
* Changed: The free plugin no longer contains the Pro design presets. Pro themes, layouts, input and button styles, motion, progress styles, success presentations, the question card designer, the backdrop and question icons now ship only in Survey Form Block Pro. Nothing changes on screen: on a site without Pro, saved Pro choices still fall back to their closest free equivalent;
* Changed: The demos notice now appears only on the plugin's own screens and only to administrators, and stays dismissed once closed. It no longer appears on the main Dashboard;
* New: Response emails. By default you get one email when a survey receives its first response. On the Survey List screen you can switch to an email for every response (at most 30 an hour), turn emails off, and choose who receives them;
* New: Developers can use the svb_after_submission action, which fires after each stored response with its id, survey id, answers and survey name;
* New: Export a survey's responses to CSV from Survey Forms &rarr; Survey List, free. The file holds every response of that survey, not only the ones loaded on screen, opens correctly in Excel, keeps answers to questions you have since deleted, and defuses spreadsheet formulas typed into answers;
* New: A Summary view on the Survey List screen, free. It shows the survey's Net Promoter Score with its promoter, passive and detractor split, the average star rating and CSAT (the share of the top two ratings), averages for scales and sliders, a count per option for choices and switches, and the newest written answers. It is worked out from every stored response;
* New: The plugin now records each survey's questions and the post that holds it whenever that post is saved, so reports know each question's type. Surveys saved before this update are read from their post the first time their summary is opened;
* Security: Changing a survey's column labels now requires permission to edit the post that holds the survey. Until now any user who could write posts, such as a Contributor, could rename the columns of any survey on the site;
* New: A one-time request to review the plugin on WordPress.org, shown to administrators on the plugin's own screens once the site has collected 10 responses. Closing it or following it removes it for good;
* Changed: This page now lists the external services the plugin connects to and where its source code lives. The plugin's homepage link pointed at a page that does not exist and now points here;

= 1.1.1 - 29 September, 2026 =
* Fixed: The opt-in screen was blank on free installs. That screen is drawn by a script shipped with the licensing SDK, and the script was missing from the plugin because the build folder was being excluded at every depth rather than only at the plugin root;
* New: A survey's shortcode can now be copied from the editor. Open a survey under Survey Forms &rarr; Surveys and it sits above the form, one click to copy, so you no longer have to go back to the list to fetch it;
* Improved: The ShortCode column on the Surveys screen now confirms the copy instead of only offering it, and copies through the clipboard API where the site allows it;
* Fixed: The ShortCode column's tooltip could sit on top of the button it belongs to, and on a neighbouring row's button. Another bPlugins plugin styles the same class name, so whichever stylesheet loaded last was deciding the position;
* Changed: Live demos now open from Demo & Help &rarr; Demos rather than a separate menu item. They are hosted online, so nothing has to be created on your own site to view them;
* Improved: The Survey Responses screen now follows the Demo & Help dashboard - same typeface, palette and card treatment, so the two screens read as one product;

= 1.1.0 - 27 September, 2026 =
* New: Design tab in the block inspector, grouping Theme, Layout, Question Card, Input Style, Button, Progress, Effects, Backdrop, Success State and Labels & Dividers;
* New: 11 survey themes — Classic, Modern Minimal, Soft Card and Clean Professional are free; Glassmorphism, Bold Gradient, Midnight Dark, Elegant, Neumorphic, Sunset Warm and Ocean Cool are Pro;
* New: Six survey layouts — Classic, Card and Minimal (free) plus Floating, Split and Full Width (Pro);
* New: Six input styles — Classic and Outlined (free) plus Filled, Underline, Rounded and Floating Label (Pro);
* New: Button design system with Classic, Filled and Outline (free) plus Gradient, Soft and Minimal (Pro), including custom label, width, alignment, radius and hover effects;
* New: Completion progress indicator — Linear (free) plus Gradient, Segmented, Circular and Step Dots (Pro);
* New: Entrance animations with stagger control, automatically disabled for visitors who prefer reduced motion;
* New: Redesigned success state with icons, headline, and inline / card / banner / replace presentations;
* New: Question icons, section divider styles and required-field marker options;
* New: Survey backdrop with gradient, image, readability overlay and glass blur (Pro);
* New: Block variations so the inserter offers ready-styled surveys;
* New: Responsive question spacing, max-width and a configurable column-stacking breakpoint;
* New: Demo & Help dashboard with licence activation;
* Security: The endpoint that records a form's field labels now requires the edit_posts capability. It previously checked only a nonce, so any logged-in user could overwrite the field labels of any form on the site;
* Security: Submission payloads are now sanitised value by value instead of as one blob, and the submitter-supplied creator id is cast to an integer;
* Fixed: Multi-line answers no longer lose their line breaks, and answers containing quotation marks are no longer discarded on save;
* Fixed: A failed submission now shows an error instead of a thank-you message. Previously the response was ignored, so a rejected request looked like a success while the answer was lost;
* Fixed: Responses submitted from a cached page are no longer rejected. The public endpoint required a nonce that expires after 24 hours, so on sites with page caching real responses were being turned away; submissions are now protected by per-address rate limiting, which caching cannot invalidate;
* New: Submission throttling with the svb_submission_rate_limit, svb_submission_rate_window and svb_client_ip filters for sites behind a reverse proxy;
* Fixed: Switch / Toggle answers are stored as readable words instead of true and false, and each switch can now carry its own on and off wording (Yes/No, Agreed/Declined, and so on). Responses recorded earlier still display correctly;
* New: Responses can be edited and deleted from the Survey Responses screen, individually or several at once;
* New: Deleting a response now asks for confirmation in a styled dialog rather than a browser alert, with keyboard support and focus starting on Cancel;
* Fixed: After installing the plugin, Allow & Continue and Skip on the opt-in screen now both land on Demo & Help, on the free plan and the paid one alike. Two things were wrong: the licensing SDK was initialised from a file inside includes/, so it identified the plugin by that subdirectory and built every admin URL from it, and it was configured with a plain page menu while the plugin registers a post type menu;
* Changed: Survey Forms is now a single menu holding Surveys, Survey List, Demo & Help and Account. Existing screen URLs are unchanged;
* New: Uninstall cleanup. Deleting the plugin can now remove its surveys, responses, tables and settings - but only if you switch it on first under Survey Forms → Demo & Help → Settings. It is off by default, so deleting the plugin keeps your data unless you ask otherwise;
* New: The required-field marker is now configurable: choose an asterisk, a badge or nothing, set the badge wording, and pick its colour, under Design → Labels & Dividers. The badge previously read a hard-coded, untranslatable "Required";
* New: Star Rating, Range Slider and Number questions can now be configured from the inspector - number of stars, and minimum, maximum, step and starting value. These were read by the form but had no control, so they could only be set by editing the block markup by hand;
* New: Surveys can now be saved in one place and reused - add one under Survey Forms &rarr; Surveys, copy its shortcode from the ShortCode column, and paste `[survey-form-block id="123"]` into any page, post, widget or template. Surveys placed directly on a page are unaffected and keep working as before;
* New: A Refresh button on the Survey Responses screen pulls in responses that arrived after the page was opened, without losing the survey, search or sorting you were looking at;
* Improved: The Survey Responses screen has been redesigned - one rounded card instead of stacked strips, a heading that lines up with the table, icons on the row actions, dates split into day and time, a placeholder for unanswered questions, and clearer sorting and selection states;
* Fixed: The survey and per-page pickers had lost their dropdown arrow, so they looked like plain text fields;
* Improved: Field settings in the block inspector now use consistent labels and spacing, with Disable and Required grouped together;
* Fixed: A survey saved before a styling option existed no longer renders as a blank space;
* Fixed: An empty form id is no longer accepted, and uninstalling now removes the plugin tables correctly;
* Improved: The submissions screen was rebuilt without DataTables, jQuery and the Tailwind browser compiler - 485 KB of third-party assets replaced by 10 KB - and gained search, sorting, paging and a submitted-on column;
* Improved: Added database indexes on form id; both tables were scanned in full on every lookup, and on every post save;
* Improved: Plugin code is no longer loaded on front-end requests that do not need it, and the schema check no longer runs on every page load;
* Fixed: Radio groups now get a unique name — two radio questions, or two surveys on one page, no longer share a selection;
* Fixed: Number, phone, URL and date fields now inherit the same styling as text fields instead of raw browser chrome;
* Fixed: Inputs now have a visible focus ring; the previous rule removed the outline without replacing it;
* Fixed: Help tooltips no longer push a horizontal scrollbar onto narrow screens;
* Fixed: Multi-column rows now pack from the start with a real gutter instead of spreading to the edges, and fields in a row align to the top;
* Fixed: The toggle switch and star-rating badge no longer stack below their control;
* Fixed: "Add New Field" no longer submits the form in the editor;
* Fixed: Duplicate React keys in radio and dropdown option lists;
* Improved: Star rating redrawn as a crisp SVG with hover preview and keyboard focus states;
* Improved: Unanswered required fields are highlighted individually after a failed submit;

= 1.0.2 - 8 April, 2026 =
* Security: Logged-in users without admin rights could download all survey responses (CVE-2026-5626). Reading responses now requires the manage_options capability. Update if you run 1.0.1 or earlier;

= 1.0.1 - 25 April, 2025 =
* Compatible with WordPress 6.8;

= 1.0.0 -  13 Jan, 2025 =
* Initial Release


== Upgrade Notice ==

= 1.4.2 =
* Notifications go out only for surveys that exist on the site, the shortcode prints only the survey, and deleting either the free plugin or Pro no longer removes data the other still uses;

= 1.4.1 =
* Unlimited chat destinations, and the Demo & Help screen no longer loads anything from other sites. Developer hooks are renamed to bpsvb_ (the old names still work). Fixes data removal on uninstall;

= 1.4.0 =
* Adds an RSVP question. Visitors answer Going, Not going or Maybe with an optional guest count, and the Summary counts it once per person rather than once per reply. Pro adds seat limits with a waiting list and an attendee list. Existing surveys are unaffected;

= 1.3.0 =
* Responses can now go to Slack, Discord or Telegram, which works on the many hosts that cannot send email. A response email that fails to send also says so instead of failing silently. The admin screens no longer load a font from Google;

= 1.2.0 =
* Security fixes. A required NPS question now accepts a score of 0, and each survey built from a pattern or a duplicate gets its own responses. New and free: a results summary with NPS and CSAT, CSV export and response emails;

= 1.1.0 =
* Adds a full visual design system — themes, layouts, input styles, buttons, motion and progress indicators — plus a number of layout and accessibility fixes. Existing surveys are unaffected;

= 1.0.2 - 8 April, 2026 =
* Wordfence problem has been solved;

= 1.0.1 - 25 April, 2025 =
* Compatible with WordPress 6.8;

= 1.0.0 -  13 Jan, 2025 =
* Initial Release
