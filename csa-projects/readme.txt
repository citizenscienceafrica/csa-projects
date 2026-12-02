=== CSA Projects ===
Contributors: citizenscienceafrica
Requires at least: 6.4
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later

The Africa Citizen Science Project Platform for citizenscienceafrica.org: a directory of citizen-science projects that people in Africa can join.

== Description ==

* Public submission form, no account needed. Every entry waits for a moderator.
* Directory with search, filters (country, topic, status, tasks, participation language, technology needed, difficulty, scale, lead organisation based in Africa) and sorting. Server-rendered, so each view has its own URL and works with page caching.
* Project pages built around the theme's single template.
* Projects without an image show an illustration for their first topic (18 original illustrations in assets/topics, in the site's colours).
* One-off seed import from the European Citizen Science Platform (citizenscience.eu): projects that list an African country, have an organisation based in Africa, are mapped in Africa, or are global. Text-only matches are saved as pending by default.
* Open export in PPSR Core terms: /wp-json/csa-projects/v1/projects (JSON) and ?format=csv.
* Interface in English, French, Kiswahili and Ikirundi, with its own switcher (?csap_lang=fr|sw|rn). Kiswahili and Ikirundi are drafts for review by native speakers; admin screens are in English and French.
* "Directory moderator" role for people who review submissions without being administrators.

== Shortcodes ==

[csap_directory per_page="24"]  The directory.
[csap_submit]                   The submission form.
[csap_language]                 The language switcher (added automatically above the first block).

Activation creates "Africa Citizen Science Project Platform" (/citizen-science-project-platform/) and its child "Add your project" (/citizen-science-project-platform/add-your-project/) unless pages already exist at those addresses.

== Privacy ==

The submitter's name and email are stored privately, used only for moderation emails, and never shown or exported. The network address is used only as a salted hash for an hourly limit and is not stored with the project. Uploaded images are re-encoded as JPEG at most 1600 px wide, which removes embedded metadata such as location.

== Uninstall ==

Deleting the plugin removes its settings and the moderator role. Projects and images stay; delete them first from the Projects list if wanted.

== Changelog ==

= 1.1.0 =
* Topic illustrations replace the initial letter on cards of projects without an image.

= 1.0.0 =
* First release.
