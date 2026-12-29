# Oudgoud theme

Oudgoud is the site-specific block theme for Scouting Jan van Hoof Groep. It
has no build step or runtime dependencies: deploy the tracked theme directory
as-is.

## Source of truth

Git owns `theme.json`, templates, template-part structure, patterns, styles,
scripts, fixed contact details, and social links. Page, post, and Navigation
content remain in WordPress. `parts/header.html` deliberately references the
site's `wp_navigation` record with ID `4`.

Do not customize Header or Footer in the Site Editor. A saved `wp_template_part`
record overrides the corresponding file and makes later Git changes appear to
do nothing. Use the Navigation screen for menu items and edit the part files for
fixed header or footer changes.

## Where behavior lives

- `functions.php` registers theme features and conditionally owned assets.
- `images/favicon-*.png` and `images/apple-touch-icon.png` are the theme's
  fallback icons. Setting a Site Icon in WordPress automatically replaces them.
- `style.css` contains global layout and saved-content compatibility styles;
  component styles live in `css/`.
- The Core Archives block with class `news-date-selector` replaces pagination
  below the main news feed and remains available on monthly archive pages.
- `js/header-navigation.js` owns header scrolling, the mobile overlay, submenu
  toggles, the hidden mobile action copy, and search reset behavior.
- `js/landing-page-editor.js` seeds a landing introduction only for a new page
  or a transition to the landing template. It must never reinsert content an
  editor deliberately removed.
- `js/wide-image-compatibility.js` works around WordPress 7.1 clearing Image
  crop settings when wide/full alignment mounts. Its comment contains the
  regression test required before removal.
- `patterns/` contains the only reusable theme-owned block markup.

The mobile Navigation breakpoint is `599px`. Header actions remain in their
server-rendered desktop position. JavaScript creates a hidden copy inside
WordPress's native overlay, so initialization never moves visible controls.
Crossing back to the desktop breakpoint closes an open overlay. Keep the
server-rendered group as the single source of contact content. The mobile
header reserves separate grid columns for the logo and menu control so neither
depends on JavaScript or the other's rendered width. The same CSS dimensions
position the mobile overlay and its close control; do not reintroduce runtime
geometry measurement. Header hover styles are enabled only after non-touch
pointer input, preventing a cursor retained over a contact action from painting
its hover state during a page reload.

## Contact Form 7 dialogs

Select text or a Button block and click **Link**. Search for `formulier` or
the form title. Choose **Formulier: Lid worden (dialoogvenster)** or the
corresponding result for another published form. Leave **Open in new tab**
off. Preview the page to try the dialog. Escape or **Sluiten** closes it.

The link stores the form's Contact Form 7 hash, so renaming it keeps the
link working. If you replace the form, select the new one in the link picker.

### Multi-step forms

In the Contact Form 7 form template, wrap the steps in one `.cf7-steps` div.
Give each direct child div the class `cf7-step`, a short `data-step-title`
for navigation and an `h2` for the section heading. Put a single
`[submit "Verzenden"]` on its own line after the steps or inside the last step.

With two or more steps, the progress bar shows the current position. Visitors
can skip ahead or go back without losing entries. A red exclamation mark
identifies steps with errors. Only the final step submits the form.
Without JavaScript, the embedded form displays all sections together.

## Block widths

Choose **None** for the standard text column (1100px maximum). For an image
that extends up to 64px on either side, choose **Wide width** (1228px maximum).
Text blocks omit this option. On the default page template, text blocks also
omit **Full width**. Existing wide and full-width text stays in the standard
column on these pages. Images can still reach the edges with **Full width**.
On smaller screens, normal and wide blocks keep 16px on either side.
Left- and right-aligned images allow text to wrap. A callout starts below them.

Keep the editor toolbar labels and public layout in sync through
`settings.layout` in `theme.json`. Check both at the same canvas width,
allowing for the editor sidebar.

## Releases and checks

Production asset URLs use the `Version` value in `style.css`. Increase it for
every release that changes CSS, JavaScript, fonts, or images.

From the DDEV project root, run:

```sh
ddev wp theme status oudgoud
ddev exec php -l public_html/wp-content/themes/oudgoud/functions.php
```

Repeat PHP linting for every changed PHP pattern. From this theme directory,
run `node --check` for every changed JavaScript file, validate `theme.json`, and
run `git diff --check`.

Smoke-test the home page, a normal page, `/nieuws/`, a single post, search, and
404 output. At 375px, 720px, and 1440px verify the menu, nested submenus, search,
scroll-aware header, keyboard focus, and reduced motion. Editor changes also
require a page-editor check.
