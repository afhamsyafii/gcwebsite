# Corporate Profile administration

The **Corporate Profile** entry under **Website Configuration** manages the editorial About Us content. **Company Profile & Branding** still owns the legal company name, public brand and identity assets. Accomplishments, Partners, Institutions and Employees keep their existing admin modules.

## Author and review

1. Add approved copy under **Introduction**. Put the second part of the hero heading on a new line to give it the stronger visual emphasis. The hero, company, team and careers photo fields accept approved JPEG or PNG images up to 2 MB. Write alternative text for each uploaded image. Preserve a copy of the approved original outside the site.
2. Enter approved **Vision** and **Mission** statements independently. Leaving one blank creates a single panel. Leaving both blank hides the purpose section.
3. Use **Add value** or **Add milestone** to insert rows. The add button moves focus to the new title. Use **Display order** to move a value earlier or later. Milestones sort by the known date first and by display order within a date. Enter `YYYY`, `YYYY-MM` or `YYYY-MM-DD` according to verified precision. **Show on About Us** controls visibility. **Remove on save** deletes a row from the profile. If the editor reaches the row limit, save removals before adding new rows.
4. **Save and publish profile** updates the public page in one transaction. **Preview saved profile** opens the saved state and its visibility settings with a preview banner. It neither includes unsaved form edits nor changes publication. The preview requires view permission and is marked private and noindex.
5. The existing corporate film is optional and off initially. Enable it only after the owner approves the source and supplies a complete, reviewed Malay caption track. Visitors open the film from the Company photograph under **Who we are**. The existing Digital@GC signage is used when a Company photograph is unavailable. Paste plain WebVTT timing blocks in the caption field. Use the optional transcript for the spoken content and meaningful audio or visual description. The player prefers a smaller WebM copy of the repository film and retains the original MP4 as a fallback. Confirm playback, captions, keyboard controls and the transcript on staging. Verify that the host serves film byte-range requests with HTTP 206 Partial Content.

For example, the captions field accepts this structure. The actual timing and copy must be verified against the film.

```text
WEBVTT

00:00:00.000 --> 00:00:02.000
[Approved caption text]
```

## Employee profiles

The directory keeps employee records separate from staff login accounts. Create a profile using the person’s approved name and designation. Add a short biography and optional portrait. Use **Display order** to place it within its group. New profiles are hidden by default. Select **Show this profile on About Us** to make the profile visible and select **Place this profile in the leadership group** only when that designation is approved. To publish a professional link, supply a valid HTTPS LinkedIn profile and enable its explicit approval checkbox. Historic social URLs remain admin-only.

New uploads use public media storage. Upload only a portrait approved for public use, including when the directory entry is hidden. Remove private metadata from the image before upload. Hiding a profile removes it from the rendered directory. Earlier public image URLs, cached responses and downloaded copies may remain available. Remove or revoke historical media only after reviewed inventory and access-control work. Replacement, removal and profile deletion retain existing files for this purpose.

A stale save or stale employee deletion returns HTTP 409 and asks the editor to reload. Reapply intended changes after reviewing the saved version. Replaced files are retained. Failed saves remove only new, unreferenced staged files when cleanup can be verified.

## Permissions

`corporate_profile.view` permits the editor’s read-only view and saved preview. `corporate_profile.update` permits saving and publishing. Grant both explicitly to authorised editors. Neither permission is added to existing role assignments or the default Administrator or Editor templates. An active Super Admin can administer the module and assign specific grants through the established RBAC workflow. The Employee module uses its existing `employees.*` capabilities and rechecks sessions and permissions under the mutation lock.

## Migration and rollback

1. Review current employee publish status, portrait consent, existing files and administrator permissions. Back up the database and media separately under the release runbook.
2. Apply the normal additive migration with `php artisan migrate --force` only in the authorised release environment. The singleton `corporate_profiles` row is created on the first save. Its two bounded JSON collections are part of the same record and optimistic version. The migration adds employee biography and visibility fields, and keeps previously displayed employee rows public. It leaves existing IDs, paths, social columns and relationships intact. Existing LinkedIn URLs start without public opt-in.
3. Run the reviewed `php artisan rbac:install` procedure to register the new definitions. It leaves existing role assignments as they are. Confirm staged grants and the preview before granting editor access.
4. With no configured profile, the public page displays the Company Details identity and the existing Digital@GC signage, plus the configured pre-existing directory and partner records. It has no default official vision, mission, values or milestones. The previous repo photo and film originals remain available.
5. A code rollback to the old About Us implementation can expose profiles or links that the new permissions and visibility rules hide. Restrict public access to About Us during any such rollback until an authorised privacy review is complete. Preserve a database snapshot and export profile data before a schema rollback. The migration’s down operation removes only the new profile table, index and employee columns. This drops the new editorial content, visibility and approval metadata. It does not delete existing employee rows or public media. Prefer leaving the additive schema in place while stabilising or rolling forward.

About Us shows at most 24 recognitions and 60 visible employee profiles. Both partner groups can be browsed independently in pages of 24. The profile editor supports 16 values and 40 milestones. If more rows or image uploads are required, review the site’s publishing and request-size limits with the owner.
