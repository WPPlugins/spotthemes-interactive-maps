=== SpotThemes Interactive Maps ===
Contributors: spotthemes
Tags: interactive map, world map, clickable map, map pins, locations
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean clickable world map with pins, popups and zoom. Fast on phones, no API key, no tracking.

== Description ==

Live demo: [spotthemes.com/maps](https://spotthemes.com/maps/)

Show where you are, where you ship, or where your partners work, on a clean clickable world map.

= What the free plugin does =

* Drop pins by clicking the map, by searching a place, or by typing latitude and longitude.
* Each pin opens a popup with a title, text (images allowed) and a link. Pins can have their own size and color.
* Popups open on hover, tap and keyboard focus. Press Esc to close.
* Zoom with the + and − buttons, pinch on phones, or Ctrl + scroll on desktop.
* Works inside tabs and accordions. No layout shift while the map loads.
* One small script (no jQuery). The map file loads only when the map scrolls into view.
* Visitors without JavaScript see a plain list of your places.
* No Google Maps, no API key, no tracking.
* Block ("Interactive map") and shortcode: `[spotthemes_map id="123"]`.
* Use the built-in Geist font or your theme's font.

= Pro =

SpotThemes Interactive Maps Pro is a separate add-on. It adds:

* Colored countries with their own popups, and a card layout with a headline and a numbers row.
* The United States map and country region maps: UK, Europe, Canada, Germany, France, Spain, Australia, India and Brazil, with drilldown from the world map.
* A heat map that shades countries by your numbers, with a top list.
* A store locator: search, distance search in km or miles, "Near me", open now, opening hours and directions links.
* A region detail panel, a dot matrix style, pin labels, group filters and pin grouping for busy maps.
* CSV import and Google Sheets sync (the sheet is read again on save and twice a day).
* Your own SVG map, for floor plans, campuses or sales regions.
* Dark and Auto styles, and an Elementor widget.

Pro is a separate add-on with yearly plans, sold on [spotthemes.com/maps](https://spotthemes.com/maps/). This free plugin is complete on its own and does not need it.

== Installation ==

1. Install and activate the plugin.
2. Go to Maps → Add map. Click the map or use "Find a place" to add pins, fill in each popup, then Publish.
3. Add the "Interactive map" block to any page, or paste the shortcode shown on the map screen.

== Frequently Asked Questions ==

= Does it need a Google Maps API key? =
No. The map shapes ship inside the plugin, so there is no key and no map bill.

= Does it work on phones? =
Yes. Visitors pinch to zoom and tap pins to open popups.

= Does it work inside tabs, accordions and page builders? =
Yes. The map measures itself again when it becomes visible, so it draws correctly inside hidden tabs.

= Does it work without JavaScript? =
Visitors without JavaScript see a plain list of your places and links.

= Does it slow down my site? =
The script is small and loads only on pages with a map. The map file loads when the map scrolls into view.

= Can I use my theme's font? =
Yes. Maps → Settings → Font → "Use my theme font".

= Is the US states map included? =
The free plugin has the world map. The US states map and the country region maps are in Pro.

= How do I get help? =
If something breaks, email support@spotthemes.com.

== Screenshots ==

1. World map with pins and an open popup.
2. The same map on a phone.
3. The map builder: click the map to add a pin, or find a place by name or coordinates.
4. The block in the editor.

== External services ==

The map builder has an optional "Find a place" box. Only when you type a place and press Find, the text you typed is sent from your browser to OpenStreetMap Nominatim (https://nominatim.openstreetmap.org) to look up its latitude and longitude. Like any web request, it also carries your IP address and your browser's language. Nothing is sent on page views, and visitors never contact this service.
Nominatim usage policy: https://operations.osmfoundation.org/policies/nominatim/
OpenStreetMap Foundation privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

The "Live demo", "Get Pro" and "See live demo" links on this plugin's own screens are plain links to spotthemes.com. Nothing is loaded from that site and nothing is sent to it unless you click them.

== Credits ==

Map shapes: Natural Earth (public domain), via world-atlas (ISC license, see assets/maps/LICENSE-world-atlas.txt).
Fonts: Geist and Geist Mono (SIL Open Font License 1.1, see assets/fonts/OFL.txt).

== Changelog ==

= 1.0.2 =
* Zoomed-in maps stay sharp (the map was drawn once and stretched before).

= 1.0.1 =
* Moved add-on-only code out of this plugin. Smaller files, countries named for screen readers.

= 1.0.0 =
* First release.
