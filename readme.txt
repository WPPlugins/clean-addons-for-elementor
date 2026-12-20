=== Clean Addons for Elementor ===
Contributors: cleanaddons
Tags: elementor addons, elementor widgets, elementor
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Twenty widgets for Elementor, from tables, charts and pricing to galleries and post grids. Complete for free, light and accessible.

== Description ==

Clean Addons for Elementor adds twenty widgets to Elementor's panel, for the jobs most sites need: tables and charts, pricing and comparisons, timelines and steps, galleries and post grids, tabs, accordions, testimonials and more.

Each widget was compared, before release, with the best of the big addon packs and the leading plugin made for its job, and doesn't ship until it holds up against them.

See every widget live, in all three designs, at [cleanaddons.com](https://cleanaddons.com/).

= Why Clean Addons =

- **Complete in the free version.** Sorting and search in tables, a monthly/yearly switch in pricing tables, filters in galleries, numbered pages in post grids: they're here, free. A feature released free stays free.
- **Three designs per widget,** each in light and dark, in calm, flat colours with one accent. Pick one, then change any colour, font or spacing as usual in Elementor. Every setting has a reset button that puts it back.
- **Light.** A widget loads its styles and scripts only on the pages that use it, and a widget you switch off loads nothing at all. No front-end script needs jQuery.
- **Accessible.** Real headings, lists, tables and buttons, keyboard use throughout, visible focus, text for screen readers, and less motion for visitors who ask for it.
- **Respectful.** No account, no licence key, no ads, no tracking.

= The widgets =

**Text**

- **[Heading](https://cleanaddons.com/widgets/heading/):** A title with highlighted words, a small line above it, a description, a separator, an icon and a large word behind, in colour, gradient or outline.

**Buttons and boxes**

- **[Button](https://cleanaddons.com/widgets/button/):** A link that looks like a button, with an icon before or after its text, a second line, three sizes and calm hover effects.
- **[Info Box](https://cleanaddons.com/widgets/info-box/):** An icon, image or number with a title, a description and a link or button, above or beside, in a card that can link as a whole.

**Data and lists**

- **[Chart](https://cleanaddons.com/widgets/chart/):** Bar, line, area, pie, doughnut and radar charts from data you type, paste or import, with an accessible data table.
- **[Comparison Table](https://cleanaddons.com/widgets/comparison-table/):** Plans or products side by side, with checks and crosses per feature, a highlighted plan and a one-plan view on phones.
- **[Counter](https://cleanaddons.com/widgets/counter/):** A number that counts up when it comes into view, with an icon and a title, and the right number for everyone who can't watch it count.
- **[Pricing Table](https://cleanaddons.com/widgets/pricing-table/):** Several plans side by side, with a monthly/yearly switch, badges and aligned features on equal-height cards.
- **[Specs List](https://cleanaddons.com/widgets/specs-list/):** Specifications as grouped label and value rows, with units, icons and notes.
- **[Steps](https://cleanaddons.com/widgets/steps/):** A process in numbered steps, vertical or horizontal per screen size, with connector lines.
- **[Table](https://cleanaddons.com/widgets/table/):** Data tables edited like a spreadsheet: import, sorting, search, pagination and responsive layouts.
- **[Timeline](https://cleanaddons.com/widgets/timeline/):** A story in order: alternating, one-sided or horizontal per screen size, with images, icons and a colour per item.

**People and trust**

- **[Team Member](https://cleanaddons.com/widgets/team-member/):** The people behind a site, one or a whole team, with photos, roles, a few lines about each and their profile links.
- **[Testimonials](https://cleanaddons.com/widgets/testimonials/):** What customers say, as cards in a grid or a carousel, with photos, roles and star ratings.

**Interactive**

- **[Accordion and FAQ](https://cleanaddons.com/widgets/accordion/):** Questions and answers, or any sections, that open one at a time or together, with FAQ schema if you want it.
- **[Tabs](https://cleanaddons.com/widgets/tabs/):** Content in tabs, above or beside it, that becomes an accordion on phones.

**Media**

- **[Before/After](https://cleanaddons.com/widgets/before-after/):** Two images compared with a slider: drag, hover or click, horizontal or vertical, keyboard accessible.
- **[Document Viewer](https://cleanaddons.com/widgets/document-viewer/):** A PDF readable on the page, sharp on any screen, with pages, zoom and full screen, and a plain link when it can't be shown.
- **[Gallery](https://cleanaddons.com/widgets/gallery/):** Photos in a grid, masonry or justified rows, with filters, captions and a viewer that opens them full size.

**Posts**

- **[Post Grid](https://cleanaddons.com/widgets/post-grid/):** Your latest posts or pages as cards, with their image, category, date and a few lines, and numbered pages or a "Load more" button.

**Navigation**

- **[Table of Contents](https://cleanaddons.com/widgets/table-of-contents/):** A table of contents built from the page's headings: nested or flat, numbered, collapsible, with smooth scrolling and the current section highlighted.

= Switch off what you don't use =

In the Clean Addons menu of your dashboard, every widget can be switched on or off, alone or in bulk, with search and groups. A switched-off widget leaves Elementor's panel and loads no code.

= External services =

The plugin connects to no outside service by itself. Two features can, only when you choose them:

- **Document viewer, Office and Google files.** When a document viewer is set to show a Word, Excel or PowerPoint file, the visitor's browser loads Microsoft's Office viewer (view.officeapps.live.com), which receives the file's address to display it. When it's set to show a Google Docs, Sheets or Slides file, the browser loads it from Google (docs.google.com). PDFs are shown by the plugin itself and never leave your site. Microsoft: [terms](https://www.microsoft.com/servicesagreement), [privacy](https://privacy.microsoft.com/privacystatement). Google: [terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy).
- **Table, import from a link.** When you import a table from a link in the editor, such as a Google Sheets "Publish to the web" CSV link, your site downloads that address once. Nothing is sent but the request for that address, and nothing is fetched again afterwards.

= Third-party libraries =

Bundled, with their licences in the plugin:

- [Chart.js](https://www.chartjs.org/) 4.6.1 (MIT), for the chart widget.
- [PDF.js](https://mozilla.github.io/pdf.js/) 6.5.438 (Apache-2.0), Mozilla's PDF reader, for the document viewer. It comes with what it needs to show any PDF, each part with its licence beside it: fonts for PDFs that don't include theirs (Foxit, BSD-3; Liberation, GPL-2 with the font exception), character maps for Chinese, Japanese and Korean text (BSD-3), a colour profile (CC0), and three image decoders compiled to WebAssembly from OpenJPEG (BSD-2), JBIG2 (BSD-3) and qcms (MIT).

= Source code =

The settings screen's script is built from the source included in the plugin (`assets/admin/src`), with `npm ci && npm run build`. Chart.js and PDF.js ship as their authors publish them; PDF.js's source is at [mozilla/pdf.js](https://github.com/mozilla/pdf.js), and its decoders' at [pdf.js.openjpeg](https://github.com/mozilla/pdf.js.openjpeg), [pdf.js.jbig2](https://github.com/mozilla/pdf.js.jbig2) and [pdf.js.qcms](https://github.com/mozilla/pdf.js.qcms). Every other script and style ships as written.

== Installation ==

1. Install and activate Elementor (free).
2. In Plugins → Add New, search for Clean Addons for Elementor, then install and activate it.
3. Open a page in Elementor. The widgets are in the "Clean Addons" group of the panel.
4. Optional: switch off the widgets you don't need in the Clean Addons menu.

== Frequently Asked Questions ==

= Does it need Elementor Pro? =

No. The free Elementor plugin is all Clean Addons needs.

= Which versions does it work with? =

WordPress 6.9 or later, PHP 7.4 or later, and Elementor 3.30 or later, including Elementor 4.

= Will it slow my site down? =

Each widget loads its styles and scripts only on the pages that use it, and a switched-off widget loads nothing. Most widgets' files are a few kilobytes.

= Can I change the designs? =

Yes. Each widget comes in three designs, light or dark, with an accent colour you pick. After that, every colour, font, size and spacing is a normal Elementor setting, and Elementor's global colours and fonts are there in the pickers.

= Can I import my spreadsheet into a table? =

Yes. Paste cells or CSV, upload an Excel, CSV or JSON file, or use a Google Sheets "Publish to the web" CSV link. The data is copied into the table once.

= Does the document viewer stop people downloading my PDF? =

No. Hiding the download button only hides the button: anyone can still save a file their browser shows.

= Does it collect data or call outside services? =

It collects nothing. The only outside services are the two you can choose, listed under External services: Microsoft's and Google's viewers for Office and Google files, and a table import from a link.

= Is it translation-ready? =

Yes. Every text in the plugin can be translated.

== Screenshots ==

1. The widgets in Elementor's panel, in their own "Clean Addons" group.
2. A pricing table in its three designs, with the monthly/yearly switch.
3. A data table on a computer and on a phone, with search and sorting.
4. A chart, with the data table screen readers get.
5. A gallery with filters, and its full-size viewer.
6. A post grid with numbered pages.
7. Testimonials as a carousel, and team members as cards.
8. Tabs that turn into an accordion on phones.
9. A timeline, steps and a counter.
10. A document viewer showing a PDF on a phone.
11. The settings screen, where widgets are switched on or off.

== Changelog ==

= 1.0.0 =

- First release: twenty widgets, each in three designs, light and dark.
