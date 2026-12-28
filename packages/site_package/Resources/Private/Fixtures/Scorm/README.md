# LMS3 in the Desiderio lab

Run from the lab root after Composer installation. Use the seven page IDs printed by
the first seed in the translation command. These IDs are from the development lab.

```sh
node packages/site_package/Build/Diagrams/Scorm/build.mjs
ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --feature=scorm
ddev typo3 extension:setup -e lms3scormplayer
ddev typo3 sitepackage:desiderio-navigation --apply
ddev typo3 sitepackage:seed-developer-tools --feature=scorm
ddev typo3 sitepackage:films:seed --film=scorm
ddev typo3 sitepackage:content:translate --site=505 --pages=12179,12180,12181,12182,12199,12200,12201 --fail-on-missing
ddev typo3 cache:flush
npx playwright test scorm.spec.js
```

Each course page owns one package record and one player. The feature seed imports
the ZIP into fileadmin and sets the package UID in the player FlexForm. Keep the
package name stable when replacing its ZIP. Use a new filename for each version
because LMS3 extracts each package only once per UID and filename in public/scorm.
Only use trusted, publicly redistributable packages. Their scripts run on the site origin.

The family lesson is in German. Rebuild it from this directory after editing the
source, then update the filename in the family page YAML.

```sh
(cd family && zip -X ../family-v2.zip imsmanifest.xml index.html course.css course.js)
```

The two English packages demonstrate SCORM 1.2 bookmarking and SCORM 2004 scoring.
All six packages contain one SCO. LMS3 launches the first SCO and leaves navigation to
the course. See [course credits](../../../../THIRD_PARTY_NOTICES.md#scorm-courses)
and the [player manual](https://docs.typo3.org/p/lms3/lms3scormplayer/main/en-us/).

### Reopening the English samples

LMS3 restores the bookmark and suspend data at launch. Both v2 packages read that
data before setting the attempt status. A finished course reports completion again.
A submitted quiz reports its saved score and pass or fail result without recording
another set of interactions. Existing bookmarks keep their format.

Use the bundled `procrastination-resume-test-scorm12-v2.zip` and
`snack-safety-scorm2004-v2.zip` directly. Both include the corrected JavaScript.
For future edits, start from these archives and keep `imsmanifest.xml` at the
archive root. To update an existing installation, run the SCORM feature seed
above with `--dry-run` first. The two file references should change on the
existing package records.

## Medien im Alltag

These three original German courses have no external dependencies. Each package includes
six situations with feedback on every option, a score, a review and a printable handout.
The learner can resume at the question, feedback or result screen. The suggested durations
include time to discuss the handout.

| ZIP | Audience | Practice task |
|---|---|---|
| klassenchat-v1.zip | Ages 12–15 | Respond to a class chat, verify a voice message and support a classmate |
| eltern-v1.zip | Parents of children aged 9–12 | Agree on boundaries for the first week with a smartphone |
| unterricht-v1.zip | Teachers of grades 6–8 | Run a 15-minute source evaluation activity |

Edit the corresponding JSON in `medien/` to update a course. Each option pairs an answer
with its explanation. The correct answer index starts at zero.

The fictional sponsor is explicitly labelled as an example. Edit `medien/sponsor.js`
for the label and sponsor name, and replace `medien/sponsor.svg` with the approved logo.
The logo is decorative because the name is rendered as text. Set `sponsor` to `null`
to hide this area. Run `python3 medien/build.py` from this directory to rebuild the three
ZIPs. When publishing a replacement, bump the filename suffix in the builder and in the
corresponding page YAML files. The course index is at `/de/extensions/scorm/#medien`.
