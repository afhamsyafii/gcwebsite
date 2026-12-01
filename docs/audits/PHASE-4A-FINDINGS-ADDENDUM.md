# Phase 4A findings addendum

## SEC-05 · Institution creation allows documents in public storage

**P2 / High. Open.** `InstitutionController::store` accepts JPG, JPEG, PNG, PDF, DOC and DOCX up to 4 MB, then uses the public disk under `institutions_files`. The update action accepts JPG, JPEG, PNG and GIF up to 2 MB. The shared template previously described both controls as image-only. The Apache and Laravel legacy Client rules apply to `clients_files` only. About Us filters imagery, while direct public asset availability depends on the deployed storage symlink, aliases and caches.

The owner approved logo management changes to Clients only. This revision provides accurate Institution create and edit warnings and retains their admission policy. Determine the intended audience for historical Institution uploads, inventory aliases and stored references on approved systems, then review a separate containment and reconciliation change. Tracked source establishes the write path and potential exposure. The deployed hosting and existing Institution files were outside this review.

`SEC-02` and the Client portion of `DB-02` have code and fixture coverage in draft PR #26. The actual hosting containment and operational rehearsal, including `OPS-01`, remain release gates. [Client security runbook](../security/client-file-security.md)
