# Phase 4A findings addendum

## SEC-05 · Institution creation allows documents in public storage

**P2 / High. Code remediation implemented in Phase 4B.1b. Production containment pending.** The baseline Institution create path permitted JPG, JPEG, PNG, PDF, DOC and DOCX up to 4 MB in public `institutions_files`. Update used a separate raster-only policy in `institution_images`. Phase 4B.1b standardises raster-only admission, stores new Institution logos in `institution_logos` and sends both historical directories through application byte validation ahead of Apache static delivery. A read-only inventory reports historical files and unsafe references.

Confirm live origin routing, alternate aliases and CDN containment, reconcile historical bytes under reviewed private handling and complete OPS-01 before release. [Institution and Partner logo security runbook](../security/institution-partner-logo-security.md)

`SEC-02` and the Client portion of `DB-02` have code and fixture coverage in draft PR #26. The actual hosting containment and operational rehearsal, including `OPS-01`, remain release gates. [Client security runbook](../security/client-file-security.md)
