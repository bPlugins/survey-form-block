/**
 * GENERATED FILE - do not edit.
 *
 * Written by scripts/sync-changelog.mjs from the "== Changelog ==" section of
 * readme.txt, which is the single source of truth. Edit readme.txt and run
 * `npm run sync:changelog` (or any build) to refresh this file.
 */

export const changelogs = [
	{
		"version": "1.4.2 – 10 December 2026",
		"type": "update",
		"list": [
			"<strong>Fixed:</strong> Response emails and chat messages go out only for surveys that exist on the site, under the survey's own name, and the hourly email limit now applies whether every response or only the first is emailed.",
			"<strong>Fixed:</strong> A response is recorded under a logged-in visitor only when it comes from a freshly loaded page, and the survey form, the editor and the admin screens each use their own security token.",
			"<strong>Fixed:</strong> The survey shortcode prints the entry's survey and nothing else, and the Surveys editor no longer locks the entry to a single block.",
			"<strong>Fixed:</strong> Deleting the plugin keeps surveys, responses and chat destinations while Survey Form Block Pro is installed, and deleting Pro keeps them while this plugin is installed.",
			"<strong>Fixed:</strong> A required badge whose wording has an apostrophe shows that wording again.",
			"<strong>Fixed:</strong> The Getting Started steps for the shortcode describe the real steps and the real shortcode, [survey-form-block id=\"…\"].",
			"<strong>Changed:</strong> Chat requests use WordPress's safe HTTP functions, and removing the plugin's tables uses a prepared query.",
			"<strong>Changed:</strong> The plugin's version is a fixed number, and the \"New\" chips in the admin menu are gone.",
			"<strong>Changed:</strong> The remaining option, transient and script names start with bpsvb. Values stored under the old names are still read, and code added to the old svb.* JavaScript hooks still runs.",
			"<strong>Changed:</strong> Survey sizes and colours written as calc(), clamp(), hsl() with degrees or color-mix() are accepted.",
			"<strong>Changed:</strong> Updated React Router to 7.18.7 and Immer to 11.2.14, and removed two unused packages.",
			"<strong>Removed:</strong> The empty English translation files.",
			"<strong>Changed:</strong> The readme lists both Discord addresses and the Send test and Detect my chat requests, and describes the Labels &amp; Dividers panel accurately."
		]
	},
	{
		"version": "1.4.1 – 8 December 2026",
		"type": "update",
		"list": [
			"<strong>Changed:</strong> Chat notifications have no limit on destinations. Every destination you switch on is sent to.",
			"<strong>Changed:</strong> The block settings show no locked controls. Where Survey Form Block Pro adds something to a panel - progress colours and thickness, button transition speed, animation timing, dashed and dotted dividers, question icons and the rest - the panel says so in one line.",
			"<strong>Changed:</strong> Nothing in this plugin checks for a licence. Pro features ship only in Survey Form Block Pro, a separate download.",
			"<strong>Changed:</strong> The Demo &amp; Help screen loads nothing from another site. Its images now ship with the plugin, each demo opens on the demo site in a new tab, and the Pricing and Feature Comparison tabs come with their plan data instead of fetching it.",
			"<strong>Changed:</strong> Messages about the Pro version now describe what it adds.",
			"<strong>Changed:</strong> Developer hooks and AJAX actions now start with bpsvb_. The svb_after_submission, svb_submission_rate_limit, svb_submission_rate_window and svb_client_ip names still work but are deprecated.",
			"<strong>Removed:</strong> The opt-in screen (Freemius Lite). The plugin no longer asks to share usage data after activation and sends none. Deleting the plugin removes what earlier versions stored for it.",
			"<strong>Changed:</strong> A font chosen in a survey's Typography settings loads from Google Fonts only after an administrator turns on the new **Load Google Fonts** switch under Survey Forms → Demo &amp; Help → Settings. It is off by default, and while it is off nothing is requested from Google.",
			"<strong>Fixed:</strong> The survey block's editor and front-end scripts now load their translations, and the text of the shared bPlugins components on the block and the Demo &amp; Help screen can be translated too.",
			"<strong>Changed:</strong> The admin menu badge and the notices use WordPress's script and style loader instead of printing their own.",
			"<strong>Changed:</strong> The source code of the compiled scripts is public at github.com/bPlugins/survey-form-block, with build instructions under Source code.",
			"<strong>Removed:</strong> The Black Friday banner and the plugin-row link that came with it.",
			"<strong>Fixed:</strong> Deleting the plugin with \"Delete data on uninstall\" switched on now removes everything it stored. Previously the cleanup did not run at all, and a later reinstall could believe its database tables still existed. Missing tables are now created again even when the stored schema version says they are current.",
			"<strong>Fixed:</strong> The survey shortcode escapes what it prints.",
			"<strong>Fixed:</strong> The plugin's scripts and data load only on its own admin screens instead of on every admin page.",
			"<strong>Fixed:</strong> A copy of the plugin without its compiled files, such as GitHub's source download, shows a notice saying how to get the built plugin instead of a PHP notice on every page.",
			"<strong>Changed:</strong> Script handles, the admin settings object and the block's JavaScript hooks start with bpsvb too. The survey block keeps its name, so saved surveys are unchanged.",
			"<strong>Fixed:</strong> Style values saved with a survey - colours, sizes, alignment and layout - are checked before they reach the page's CSS.",
			"<strong>Removed:</strong> The Our Plugins screen.",
			"<strong>Changed:</strong> Design panels that only Survey Form Block Pro fills no longer appear in the block settings; one line in the Layout panel says what Pro adds.",
			"<strong>Fixed:</strong> The Getting Started steps, the demo templates and the Pro feature list on Demo &amp; Help can be translated.",
			"<strong>Fixed:</strong> The Create a Survey button uses your site's admin address, so it works when WordPress is installed in a subfolder."
		]
	},
	{
		"version": "1.4.0 – 24 November 2026",
		"type": "update",
		"list": [
			"<strong>New:</strong> RSVP questions, for surveys that are really invitations. Pick \"RSVP (Going / Not going / Maybe)\" as a question type and visitors answer in one tap. You can rename the three answers or drop Maybe entirely; what gets stored stays the same either way, so renaming an answer or translating your site never splits the count.",
			"<strong>New:</strong> Guest numbers. Switch on \"Ask how many guests are coming\" and a counter appears for anyone who answers Going - and only for Going, so nobody is asked how many people they are bringing to an event they have just declined. Guests are stored in their own column, so they total up and export like any other answer.",
			"<strong>New:</strong> RSVPs are counted per person, not per reply. If your survey also asks for an email address, someone who answers twice is counted once and their newest answer is the one that stands. The Summary card then shows the number you actually need - the people going plus the guests they bring - leaving out the guests of anyone who later changed to Not going.",
			"<strong>New:</strong> The Event Registration pattern opens by asking whether you can make it, so a new registration form counts attendance from the moment you insert it.",
			"<strong>New (Pro):</strong> Seat limits. Give an RSVP question a capacity and the people going, plus their guests, count against it. When the seats run out you choose what happens: later bookings join a waiting list and are told so on the spot, or they are turned away with wording you write.",
			"<strong>New (Pro):</strong> The seat limit is enforced as the response is saved, not in the visitor's browser. It therefore holds on a page served from a cache, in a tab left open since this morning, and against anyone posting to your form directly - the three ways a browser-side limit is normally got around.",
			"<strong>New (Pro):</strong> An attendee list on the Summary. One line per person - their newest answer, their guests and the seats they take - with the people coming listed first, and a CSV to take to the door. It is deliberately not the Responses tab: that lists every reply, because a reply is a record, while this answers the other question, which is who is actually coming.",
			"<strong>New (Pro):</strong> Chat destinations can be narrowed to particular RSVP answers, so the catering channel hears about the people coming and the organiser hears about the cancellations, rather than both wading through the other's messages. Leave every answer unticked and that destination keeps hearing about everything, as before.",
			"<strong>Changed:</strong> The results Summary is held for five minutes at a time instead of being recalculated on every click. Storing, editing or deleting a response rebuilds it at once, so the numbers are never behind, and Refresh always re-reads. Most noticeable on a survey with thousands of responses - and an event form fills up far faster than a feedback form does.",
			"<strong>Fixed:</strong> A response longer than the database column could hold was cut short as it was saved, then read as empty on every screen, with no error shown anywhere. Over-long responses are now refused, with a message asking for the longest answers to be shortened.",
			"<strong>Fixed:</strong> Editing a chat destination quietly cleared any limit on which surveys it covered. Nothing in the screens can set that limit, so only a site that had set one in code was affected - but a destination meant for one survey would have started announcing every survey on the site.",
			"<strong>Fixed:</strong> The admin stylesheet asked Google Fonts for a typeface, so every admin page load reached out to Google. The compiled CSS already had it stripped; the source no longer asks for it either."
		]
	},
	{
		"version": "1.3.3 – 19 November 2026",
		"type": "fix",
		"list": [
			"<strong>Fixed:</strong> Phone questions showed an empty card on the Summary screen. The results code listed the wrong name for that field type, so phone answers fell through to a bare count with nothing underneath. They now list their answers like every other text question.",
			"<strong>Fixed:</strong> The plugin wrote a line to the site's debug log on every admin page load. That was a diagnostic left in by mistake in 1.3.1; it has been removed.",
			"<strong>Fixed:</strong> The completion bar counted a star rating that had been cleared back to zero as answered, so it could show every question complete while the form still refused to submit. It now uses the same rule as the required-field check."
		]
	},
	{
		"version": "1.3.2 – 19 November 2026",
		"type": "fix",
		"list": [
			"<strong>Fixed:</strong> The seasonal offer notice opened a page that could not complete a purchase. It now opens the checkout directly."
		]
	},
	{
		"version": "1.3.1 – 17 November 2026",
		"type": "update",
		"list": [
			"<strong>New:</strong> A seasonal offer notice on the plugin's own admin screens."
		]
	},
	{
		"version": "1.3.0 – 10 November 2026",
		"type": "update",
		"list": [
			"<strong>New:</strong> Send responses to Slack, Discord or Telegram. Add a destination under Survey Forms &rarr; Survey List, paste the webhook URL (or a Telegram bot token) and choose whether to hear about the first response or every one. Useful on the many hosts that cannot send email at all.",
			"<strong>New:</strong> Every destination has a Send test button, so you can watch a message arrive before relying on it, and each one reports what happened on its last attempt instead of only promising delivery.",
			"<strong>New:</strong> Telegram setup finds your chat for you. Add the bot to a group, send it a message, press Detect and pick the chat from a list, rather than calling the Bot API by hand to read an id out of the JSON.",
			"<strong>Fixed:</strong> A response email that could not be sent now says so. The result of sending was previously discarded, so on a site whose host cannot send mail the Survey List screen kept saying \"an email goes to ...\" while nothing ever arrived, with no warning anywhere.",
			"<strong>Changed:</strong> Chat messages do not carry the visitor's answers unless you switch that on for a destination. A survey can hold personal information and a chat channel is often read by more people than expected, so the default message names the survey and links to the response.",
			"<strong>Security:</strong> Answers cannot mention a whole channel. Text typed into a public survey is stripped of @everyone, @here and role mentions, and Discord is told to resolve no mentions at all, so nobody can use your form to notify an entire server.",
			"<strong>Security:</strong> Each service may only be contacted on its own address - hooks.slack.com, discord.com, api.telegram.org - over HTTPS, with redirects refused. A destination cannot be pointed anywhere else.",
			"<strong>Security:</strong> Webhook URLs and bot tokens are never sent back to the browser; the screen shows a masked description instead. They are deleted when the plugin is uninstalled whether or not you asked for your data to be removed.",
			"<strong>Improved:</strong> Notifications are sent after the response has been saved and acknowledged, not while the visitor waits, and are retried with a growing delay when a service is briefly unreachable. A slow webhook can no longer make the survey itself look broken."
		]
	},
	{
		"version": "1.2.0 – 8 November 2026",
		"type": "update",
		"list": [
			"<strong>Security (Pro):</strong> The bundled Freemius SDK is updated to 2.13.5, which fixes a stored cross-site scripting issue in admin notices.",
			"<strong>Security (Pro):</strong> Checking the licence status now requires the manage_options capability, like activating and deactivating already did.",
			"<strong>Fixed:</strong> A required NPS question rejected a score of 0, so the most critical answers could not be sent. An emptied checkbox group no longer counts as answered.",
			"<strong>Fixed:</strong> Date questions are now a native date picker and store the date as YYYY-MM-DD. The old month, day and year menus could save \"undefined March, undefined\", made the whole survey disappear when the month was cleared, listed August twice, and stopped at 2023 by default. Questions still set to that old 1990-2023 default now accept any date.",
			"<strong>Fixed:</strong> The range slider starts at its \"Starting value\" setting and records an answer only once the visitor moves or taps it. It used to start in the middle and show a number that was never submitted.",
			"<strong>Fixed:</strong> Visitor-facing text - the required-field message, NPS and opinion-scale labels and error messages - can now be translated.",
			"<strong>Fixed:</strong> Surveys now appear even when a performance plugin delays scripts until after the page has loaded.",
			"<strong>Fixed:</strong> A survey shown twice on one page no longer shares input ids and radio groups between the two copies.",
			"<strong>Changed:</strong> New questions start as \"Untitled question\" with an \"Option 1\" choice and no placeholder, instead of sample names.",
			"<strong>Fixed:</strong> Every survey built from the same block pattern shared one set of responses, because each pattern carried a fixed survey id. Patterns now get a fresh id each time they are inserted. Surveys you already built from a pattern keep their id and responses.",
			"<strong>Fixed:</strong> Duplicating a survey block, or pasting a copy into the same post, now gives the copy its own id, so it collects its own responses. Ids already saved in a post are never changed.",
			"<strong>Fixed:</strong> Opening a post that holds a survey no longer marks it as having unsaved changes.",
			"<strong>Fixed:</strong> The survey block no longer crashes on the Widgets screen.",
			"<strong>Changed:</strong> The free plugin no longer contains the Pro design presets. Pro themes, layouts, input and button styles, motion, progress styles, success presentations, the question card designer, the backdrop and question icons now ship only in Survey Form Block Pro. Nothing changes on screen: on a site without Pro, saved Pro choices still fall back to their closest free equivalent.",
			"<strong>Changed:</strong> The demos notice now appears only on the plugin's own screens and only to administrators, and stays dismissed once closed. It no longer appears on the main Dashboard.",
			"<strong>New:</strong> Response emails. By default you get one email when a survey receives its first response. On the Survey List screen you can switch to an email for every response (at most 30 an hour), turn emails off, and choose who receives them.",
			"<strong>New:</strong> Developers can use the svb_after_submission action, which fires after each stored response with its id, survey id, answers and survey name.",
			"<strong>New:</strong> Export a survey's responses to CSV from Survey Forms &rarr; Survey List, free. The file holds every response of that survey, not only the ones loaded on screen, opens correctly in Excel, keeps answers to questions you have since deleted, and defuses spreadsheet formulas typed into answers.",
			"<strong>New:</strong> A Summary view on the Survey List screen, free. It shows the survey's Net Promoter Score with its promoter, passive and detractor split, the average star rating and CSAT (the share of the top two ratings), averages for scales and sliders, a count per option for choices and switches, and the newest written answers. It is worked out from every stored response.",
			"<strong>New:</strong> The plugin now records each survey's questions and the post that holds it whenever that post is saved, so reports know each question's type. Surveys saved before this update are read from their post the first time their summary is opened.",
			"<strong>Security:</strong> Changing a survey's column labels now requires permission to edit the post that holds the survey. Until now any user who could write posts, such as a Contributor, could rename the columns of any survey on the site.",
			"<strong>New:</strong> A one-time request to review the plugin on WordPress.org, shown to administrators on the plugin's own screens once the site has collected 10 responses. Closing it or following it removes it for good.",
			"<strong>Changed:</strong> This page now lists the external services the plugin connects to and where its source code lives. The plugin's homepage link pointed at a page that does not exist and now points here."
		]
	},
	{
		"version": "1.1.1 – 29 September 2026",
		"type": "update",
		"list": [
			"<strong>Fixed:</strong> The opt-in screen was blank on free installs. That screen is drawn by a script shipped with the licensing SDK, and the script was missing from the plugin because the build folder was being excluded at every depth rather than only at the plugin root.",
			"<strong>New:</strong> A survey's shortcode can now be copied from the editor. Open a survey under Survey Forms &rarr; Surveys and it sits above the form, one click to copy, so you no longer have to go back to the list to fetch it.",
			"<strong>Improved:</strong> The ShortCode column on the Surveys screen now confirms the copy instead of only offering it, and copies through the clipboard API where the site allows it.",
			"<strong>Fixed:</strong> The ShortCode column's tooltip could sit on top of the button it belongs to, and on a neighbouring row's button. Another bPlugins plugin styles the same class name, so whichever stylesheet loaded last was deciding the position.",
			"<strong>Changed:</strong> Live demos now open from Demo &amp; Help &rarr; Demos rather than a separate menu item. They are hosted online, so nothing has to be created on your own site to view them.",
			"<strong>Improved:</strong> The Survey Responses screen now follows the Demo &amp; Help dashboard - same typeface, palette and card treatment, so the two screens read as one product."
		]
	},
	{
		"version": "1.1.0 – 27 September 2026",
		"type": "update",
		"list": [
			"<strong>New:</strong> Design tab in the block inspector, grouping Theme, Layout, Question Card, Input Style, Button, Progress, Effects, Backdrop, Success State and Labels &amp; Dividers.",
			"<strong>New:</strong> 11 survey themes — Classic, Modern Minimal, Soft Card and Clean Professional are free; Glassmorphism, Bold Gradient, Midnight Dark, Elegant, Neumorphic, Sunset Warm and Ocean Cool are Pro.",
			"<strong>New:</strong> Six survey layouts — Classic, Card and Minimal (free) plus Floating, Split and Full Width (Pro).",
			"<strong>New:</strong> Six input styles — Classic and Outlined (free) plus Filled, Underline, Rounded and Floating Label (Pro).",
			"<strong>New:</strong> Button design system with Classic, Filled and Outline (free) plus Gradient, Soft and Minimal (Pro), including custom label, width, alignment, radius and hover effects.",
			"<strong>New:</strong> Completion progress indicator — Linear (free) plus Gradient, Segmented, Circular and Step Dots (Pro).",
			"<strong>New:</strong> Entrance animations with stagger control, automatically disabled for visitors who prefer reduced motion.",
			"<strong>New:</strong> Redesigned success state with icons, headline, and inline / card / banner / replace presentations.",
			"<strong>New:</strong> Question icons, section divider styles and required-field marker options.",
			"<strong>New:</strong> Survey backdrop with gradient, image, readability overlay and glass blur (Pro).",
			"<strong>New:</strong> Block variations so the inserter offers ready-styled surveys.",
			"<strong>New:</strong> Responsive question spacing, max-width and a configurable column-stacking breakpoint.",
			"<strong>New:</strong> Demo &amp; Help dashboard with licence activation.",
			"<strong>Security:</strong> The endpoint that records a form's field labels now requires the edit_posts capability. It previously checked only a nonce, so any logged-in user could overwrite the field labels of any form on the site.",
			"<strong>Security:</strong> Submission payloads are now sanitised value by value instead of as one blob, and the submitter-supplied creator id is cast to an integer.",
			"<strong>Fixed:</strong> Multi-line answers no longer lose their line breaks, and answers containing quotation marks are no longer discarded on save.",
			"<strong>Fixed:</strong> A failed submission now shows an error instead of a thank-you message. Previously the response was ignored, so a rejected request looked like a success while the answer was lost.",
			"<strong>Fixed:</strong> Responses submitted from a cached page are no longer rejected. The public endpoint required a nonce that expires after 24 hours, so on sites with page caching real responses were being turned away; submissions are now protected by per-address rate limiting, which caching cannot invalidate.",
			"<strong>New:</strong> Submission throttling with the svb_submission_rate_limit, svb_submission_rate_window and svb_client_ip filters for sites behind a reverse proxy.",
			"<strong>Fixed:</strong> Switch / Toggle answers are stored as readable words instead of true and false, and each switch can now carry its own on and off wording (Yes/No, Agreed/Declined, and so on). Responses recorded earlier still display correctly.",
			"<strong>New:</strong> Responses can be edited and deleted from the Survey Responses screen, individually or several at once.",
			"<strong>New:</strong> Deleting a response now asks for confirmation in a styled dialog rather than a browser alert, with keyboard support and focus starting on Cancel.",
			"<strong>Fixed:</strong> After installing the plugin, Allow &amp; Continue and Skip on the opt-in screen now both land on Demo &amp; Help, on the free plan and the paid one alike. Two things were wrong: the licensing SDK was initialised from a file inside includes/, so it identified the plugin by that subdirectory and built every admin URL from it, and it was configured with a plain page menu while the plugin registers a post type menu.",
			"<strong>Changed:</strong> Survey Forms is now a single menu holding Surveys, Survey List, Demo &amp; Help and Account. Existing screen URLs are unchanged.",
			"<strong>New:</strong> Uninstall cleanup. Deleting the plugin can now remove its surveys, responses, tables and settings - but only if you switch it on first under Survey Forms → Demo &amp; Help → Settings. It is off by default, so deleting the plugin keeps your data unless you ask otherwise.",
			"<strong>New:</strong> The required-field marker is now configurable: choose an asterisk, a badge or nothing, set the badge wording, and pick its colour, under Design → Labels &amp; Dividers. The badge previously read a hard-coded, untranslatable \"Required\".",
			"<strong>New:</strong> Star Rating, Range Slider and Number questions can now be configured from the inspector - number of stars, and minimum, maximum, step and starting value. These were read by the form but had no control, so they could only be set by editing the block markup by hand.",
			"<strong>New:</strong> Surveys can now be saved in one place and reused - add one under Survey Forms &rarr; Surveys, copy its shortcode from the ShortCode column, and paste <code>[survey-form-block id=\"123\"]</code> into any page, post, widget or template. Surveys placed directly on a page are unaffected and keep working as before.",
			"<strong>New:</strong> A Refresh button on the Survey Responses screen pulls in responses that arrived after the page was opened, without losing the survey, search or sorting you were looking at.",
			"<strong>Improved:</strong> The Survey Responses screen has been redesigned - one rounded card instead of stacked strips, a heading that lines up with the table, icons on the row actions, dates split into day and time, a placeholder for unanswered questions, and clearer sorting and selection states.",
			"<strong>Fixed:</strong> The survey and per-page pickers had lost their dropdown arrow, so they looked like plain text fields.",
			"<strong>Improved:</strong> Field settings in the block inspector now use consistent labels and spacing, with Disable and Required grouped together.",
			"<strong>Fixed:</strong> A survey saved before a styling option existed no longer renders as a blank space.",
			"<strong>Fixed:</strong> An empty form id is no longer accepted, and uninstalling now removes the plugin tables correctly.",
			"<strong>Improved:</strong> The submissions screen was rebuilt without DataTables, jQuery and the Tailwind browser compiler - 485 KB of third-party assets replaced by 10 KB - and gained search, sorting, paging and a submitted-on column.",
			"<strong>Improved:</strong> Added database indexes on form id; both tables were scanned in full on every lookup, and on every post save.",
			"<strong>Improved:</strong> Plugin code is no longer loaded on front-end requests that do not need it, and the schema check no longer runs on every page load.",
			"<strong>Fixed:</strong> Radio groups now get a unique name — two radio questions, or two surveys on one page, no longer share a selection.",
			"<strong>Fixed:</strong> Number, phone, URL and date fields now inherit the same styling as text fields instead of raw browser chrome.",
			"<strong>Fixed:</strong> Inputs now have a visible focus ring; the previous rule removed the outline without replacing it.",
			"<strong>Fixed:</strong> Help tooltips no longer push a horizontal scrollbar onto narrow screens.",
			"<strong>Fixed:</strong> Multi-column rows now pack from the start with a real gutter instead of spreading to the edges, and fields in a row align to the top.",
			"<strong>Fixed:</strong> The toggle switch and star-rating badge no longer stack below their control.",
			"<strong>Fixed:</strong> \"Add New Field\" no longer submits the form in the editor.",
			"<strong>Fixed:</strong> Duplicate React keys in radio and dropdown option lists.",
			"<strong>Improved:</strong> Star rating redrawn as a crisp SVG with hover preview and keyboard focus states.",
			"<strong>Improved:</strong> Unanswered required fields are highlighted individually after a failed submit."
		]
	},
	{
		"version": "1.0.2 – 8 April 2026",
		"type": "fix",
		"list": [
			"<strong>Security:</strong> Logged-in users without admin rights could download all survey responses (CVE-2026-5626). Reading responses now requires the manage_options capability. Update if you run 1.0.1 or earlier."
		]
	},
	{
		"version": "1.0.1 – 25 April 2025",
		"type": "update",
		"list": [
			"Compatible with WordPress 6.8."
		]
	},
	{
		"version": "1.0.0 – 13 January 2025",
		"type": "update",
		"list": [
			"Initial Release."
		]
	}
];

export default changelogs;
