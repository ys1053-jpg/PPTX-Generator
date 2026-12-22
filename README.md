# PowerPoint Generator (REDCap external module) — v0.1.0, draft

Fills a PowerPoint template with one record's data, like the DOCX Generator does for Word.

**Status: draft, not yet tested inside REDCap.** The template-filling code (`PptxFiller.php`)
has been tested on its own. The REDCap side (`PptxGenerator.php`, `generate.php`) needs testing
on a development REDCap server and review by your REDCap administrators before production use.

## Making a template
1. In PowerPoint, type field names in curly braces wherever data should go, e.g. `{ptfnamescp}`.
   Works in text boxes, titles, tables and speaker notes.
2. Choice fields (radio, dropdown, yes/no) print their labels, e.g. "Now & Yearly".
   Checkbox fields print the checked options joined with commas.
3. A blank field prints nothing. A name that is not a field in the project is left as typed,
   which makes typos easy to spot.
4. Tip: type each placeholder in one go. If PowerPoint splits it internally (spell-check, editing),
   the module still fills it, but the whole line then takes the formatting of its first word.

## What it does not do (yet)
- No conditional sections or repeated rows (the DOCX Generator's `{#field}...{/field}`).
- Line breaks inside a field's value become spaces.
- Classic (non-longitudinal) projects; in longitudinal projects the first non-empty value is used.
- No images.

## Installing (REDCap administrator)
1. Copy the folder `pptx_generator_v0.1.0` into REDCap's `modules/` directory.
2. Control Center > External Modules > enable "PowerPoint Generator".
3. In the project: External Modules > enable > Configure > upload the .pptx template.
4. A "Generate PowerPoint" link appears in the project's left menu.

## Who can use it
Users need data export rights for at least one instrument. Users in a Data Access Group
only see their group's records. Each download is written to the module's log.

## Files
- `config.json` — module name, settings (template upload), menu link
- `PptxGenerator.php` — reads user rights, record list and record values from REDCap
- `PptxFiller.php` — fills placeholders in the .pptx (no REDCap code; testable alone)
- `generate.php` — the page behind the menu link: record list, then the download
