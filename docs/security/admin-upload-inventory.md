# Administrative upload inventory

This inventory maps active forms and their server rules. Pixel recommendations are composition guidance. Maximum dimensions apply only where specified. Unless listed otherwise, selecting a replacement is optional on edit and leaving the input empty preserves the current file.

| Admin module and field | Server admission and storage | Recommended dimensions |
| --- | --- | --- |
| Company Settings logo | `Branding\\Images` and `Uploads`. JPG, JPEG, PNG, GIF, 2 MB. Raster bounds below. Public branding. | 600 × 200, 3:1 |
| Company Settings favicon | Same services. ICO, JPG, PNG, GIF, 1 MB. Raster bounds below. ICO supports at most 64 valid PNG or uncompressed DIB frames up to 256 × 256 each. Public branding. | 64 × 64, 1:1 |
| Corporate Profile hero | `CorporateProfileController` and `PublicImageUploads`. JPG, JPEG, PNG, 2 MB and raster bounds. Public disk. | 1920 × 1080, 16:9 |
| Corporate Profile introduction | Same policy as Corporate Profile hero. | 1200 × 900, 4:3 |
| Corporate Profile team | Same policy as Corporate Profile hero. | 1600 × 900, 16:9 |
| Corporate Profile Careers | Same policy as Corporate Profile hero, reused on Careers. | 1600 × 1000, 8:5 |
| Corporate Profile repeatable milestone images | Same image policy as Corporate Profile hero. Up to 40 milestone rows. | 1080 × 648, 5:3, matching the 360 × 216 timeline image |
| Services cover | `ServiceController` and `PublicImageUploads`. JPG, JPEG, PNG, GIF, 2 MB and raster bounds. Public disk. The icon control selects a CSS icon class. | 1600 × 1000, 8:5 |
| Products logo, create and edit | `ProductController` and `PublicImageUploads`. JPG, JPEG, PNG, GIF, 2 MB and raster bounds. Required on create. Public disk. | 512 × 512, 1:1 |
| Partner logo, create and edit | `PartnerController`, `OrganisationLogoFiles` and `Branding\Images`. JPG, JPEG, PNG, GIF, 2 MB and raster bounds. Complete frame validation for GIF. Required on create. Public `partner_images` folder. | 600 × 300, 2:1 |
| Institution logo, create and edit | Same policy as Partner. Public `institution_logos` folder. Historical URLs require content validation. [SEC-05 remediation](institution-partner-logo-security.md) | 600 × 300, 2:1 |
| Client logo, create and edit | `ClientController`, `Clients\\FileStorage`, `Branding\\Images`. JPG, JPEG, PNG, 4 MB input and processed, raster bounds. Required on create. Physically private, served publicly only while published. | 600 × 300, 2:1 |
| Accomplishment image, create and edit | `AccomplishmentController` and `PublicImageUploads`. JPG, JPEG, PNG, 4 MB and raster bounds. Required on create. Public disk. | 1200 × 900, 4:3 |
| Employee portrait | `EmployeeController` and `PublicImageUploads`. JPG, JPEG, PNG, GIF, 2 MB and raster bounds. Public disk. | 800 × 1000, 4:5 |
| Own profile photo, both account layouts, and staff create/edit photo | `ProfileUpdateRequest`, `UserController`, `UserAccounts`. JPG, JPEG, PNG, GIF, WebP, 2 MB. Public disk, used in staff screens. Explicit removal supported. | 512 × 512, 1:1 |
| Insights featured image, create and edit | `InsightController`. JPG, JPEG, PNG, GIF, 2 MB. Public disk. Direct storage path may exist before publication. | 1600 × 900, 16:9 |
| Applicant admin resume replacement | `CareerApplicationController` and `ApplicantDocuments`. PDF, DOC, DOCX, 4 MB. DOCX limits below. Private staff retrieval. Public applications separately enforce 2 MB per field. | N/A |
| Applicant admin supporting document replacement | Same validators and 4 MB. PDF, DOC, DOCX, JPG, JPEG or PNG. Raster and DOCX bounds. Private staff retrieval. | N/A |
| Custom Pages conditional HTML | Page request and `CustomPageAssets`. UTF-8 HTML or HTM, 5 MB. Private storage with controlled page rendering and sandbox. | N/A |
| Custom Pages conditional ZIP | Same service. ZIP, 50 MB compressed, 100 MB expanded, at most 1,000 entries, 10 MB per entry, expansion at most 100:1 per entry. Filtered paths and types with an index.html entry. Private storage with controlled sandbox rendering. | N/A |
| Knowledge Centre category and article featured images | `CategoryRequest`, `ContentRequest` and `Knowledge\\Media`. JPG, JPEG, PNG, WebP, 5 MB and raster bounds. Private with eligibility-gated public access. Replacing an image demotes the previous featured asset to attachment. | 1600 × 900, 16:9 |
| Knowledge Centre article and FAQ documents | `ContentRequest`, `Knowledge\\Publishing` and `Media`. JPG, JPEG, PNG, WebP (5 MB each, raster bounds), PDF, TXT (10 MB each). Maximum five per submission and 30 MB combined. Added to existing attachments. Private by default with publication-gated delivery unless staff-restricted. | N/A |
| Global and per-page SEO images | `Seo\\AdminController` and SEO URL rules. Existing public URL or supported path only. Raster JPG/JPEG, PNG, WebP, GIF, AVIF and permitted first-party asset directories. No binary upload. | 1200 × 630, 1.91:1 for social sharing |
| Custom Forms file field builder | `Forms\\FieldSchema` and `Submissions`. One file per field, configurable PDF, TXT, JPG, JPEG, PNG, WebP, DOC, DOCX. Default PDF/2 MB; up to 10 MB per field, five and 20 MB per submission. Limited to authorised reviewers. Disabled builder preview. | N/A |

Raster bounds in this table are 6,000 px per side and 20 million pixels. Applicant DOCX requires a Word document and content-types declaration, at most 300 entries and 20 MB expanded, and excludes unsafe paths, links and selected executable extensions. Actual transport limits depend on PHP and hosting settings.

The registered Custom Pages rich-text picker uses existing public media and image URLs. Other active rich-text editors do not upload binary files. The unfinished Media Library has no registered admin routes. Legacy news views were not enabled. The lightweight account profile partial is active for the alternate profile layout, so it receives matching guidance. The Bootstrap file picker shows filenames. Client, company and other existing previews handle image data through DOM APIs, with no filename interpolation into HTML.

Institution and Partner upload guidance reflects their shared logo policy. The Phase 4A addendum records the historical document finding and the production acceptance gate. [Phase 4A addendum](../audits/PHASE-4A-FINDINGS-ADDENDUM.md)
