# TechCloud — premium custom-theme preview

Updated 30 December 2026.

## WooCommerce purchase and bulk quote paths — 28 December

Every item in the local [shop preview](http://localhost:8129/shop/#tc-catalog) offers a bulk quote. Eligible products also offer direct checkout. The existing Product Manager controls which simple products are quote-only. Desktop and mobile checks covered purchase and quote paths, quantities and the prefilled Contact enquiry. The live Shop accepts equipment enquiries. HitPay merchant access, sandbox verification and approved product prices are pending. See the [WooCommerce setup](docs/WOOCOMMERCE-SETUP.md).

## Brand marquee in local review — 24 December

The [homepage](http://localhost:8129/#brands) and [Shop](http://localhost:8129/shop/#brands) previews now scroll through 14 brand logos. Visitors using reduced motion or browsing without JavaScript see the full grid. Both pages passed browser checks at 320, 390, 820 and 1440 px. The live site still displays the TechCloud company logo only in those branding areas.

## Live enquiries and site care — 23 December

TechCloud Content 0.3.1 was deployed with the equipment quote form, service selection, private notification status and editorial comment controls. Run `python3 scripts/check-public-enquiries.py` to check the public forms without submitting an enquiry. For a local restore drill, run `python3 scripts/check-recovery.py PATH_TO_ARCHIVE --restore` with a private backup.

## Restart after the brand logo update — 22 December

Start Colima if needed, then run `docker-compose up -d wordpress` from this repository. Reopen [homepage brands](http://localhost:8129/#brands) and [shop brands](http://localhost:8129/shop/#brands). The existing database and media are in the local Docker volumes `techcloud_database` and `techcloud_wordpress`. Keep both volumes when restarting.

The theme displays all 16 supplied brands after the homepage services and below the main shop catalogue. The heading is “Brands we work with”. [Logo sources](docs/BRAND-LOGOS.md) are recorded and the assets are bundled with the theme. The local browser check confirmed all 16 images loaded without horizontal page overflow on both pages at seven widths from 320 to 1440 px. Desktop, tablet and phone screenshots are in `~/Downloads/TechCloud - Brand Logos/`. This update is for local review only. No production or public preview changes were made.

## Shop review for the client — 22 December

The [eight-page shop preview](output/pdf/TechCloud%20Shop%20Preview.pdf) is ready to share. Pages 1–6 cover the customer experience on desktop and mobile. Pages 7–8 show staff how to update the catalogue and review a batch. The PDF, individual WhatsApp images and ZIP are also in `~/Downloads/TechCloud Shop Preview - 22 Dec 2026/`. Only the PDF is tracked in Git.

The sample services, prices and discounts illustrate the local build. The temporary products were removed after capture, leaving the original demo service. The confirmation screen shows a separate S$1 offline test order. The files have not been sent to the client. The WooCommerce changes remain local for review, separate from production and the expired static preview.

## Product Manager and B2B quotes — 21 December

The local [Product Manager](http://localhost:8129/wp-admin/edit.php?post_type=product&page=tc-manager) is mounted from `plugins/techcloud-commerce/` and activated in the existing Docker volume. It supports simple-product CSV updates, the quick editor, draft creation, price calculation, batch history and reversal. The shop now has a quotation list linked to Contact, quote-only mode and quantity discounts. The [operator guide](docs/PRODUCT-MANAGER.md) covers the template, examples, restart and local checks. Test fixtures were removed. Production and the public preview have not been updated with these features.

Before staging, obtain the approved products, prices, volume rules and fulfilment settings. Check scheduled jobs on the target host. The local review showed overdue WooCommerce maintenance and analytics jobs. No supplier feed, corporate pricing or live payments were connected.

## Restart after the WooCommerce redesign — 21 December

The local shop includes the redesigned catalogue, product, cart, one-page checkout, order confirmation and account screens. The catalogue supports search, sorting and remembered Grid/List views. Product enquiries prefill the Contact form. Buy now carries the selected quantity into checkout, and the Cart link shows the item count. The review uses the demo product and offline payment method. The WooCommerce changes are prepared for local review only.

After restarting the Mac, start Colima if needed, then run the following commands from this project and open the [local catalogue](http://localhost:8129/shop/#tc-catalog).

```sh
docker-compose up -d wordpress
docker-compose ps
```

The existing database and media persist in the named volumes `techcloud_database` and `techcloud_wordpress`. The local shop returned HTTP 200 before restart. The latest completed offline checkout was order 107. Existing browser checks covered search, grid/list selection, product enquiries, quantities, cart count updates and checkout across desktop, tablet and phone. Next input for launch is TechCloud’s approved catalogue, prices, fulfilment and payment settings. See the [WooCommerce handoff](docs/WOOCOMMERCE-SETUP.md).

## WooCommerce local preparation — 17 December

The exact production Terms plugin is checkpointed under `plugins/techcloud-terms/`. The [local WooCommerce shop](http://localhost:8129/shop/) uses the existing Shop route, a single virtual test product and an offline payment method. Test order 103 reached On hold for SGD 1.00. The production Shop continues to show the equipment enquiry placeholder. The [integration steps and local restart instructions](docs/WOOCOMMERCE-SETUP.md) include the [client launch checklist](output/pdf/TechCloud%20WooCommerce%20Launch%20Checklist.pdf).

## Terms of Service publication — 15 December

The existing production WordPress page 56 now publishes the supplied Terms dated 14 December 2026. The [web version](https://techcloud.sg/terms-and-conditions/) contains 41 sections in native editor blocks. The [document viewer](https://techcloud.sg/terms-and-conditions/?terms_view=document) serves 37 page images. Both use the standard theme width.

The live installation uses the standalone TechCloud Terms of Service plugin 1.0.1. It provides the reader template and assets. The previous page content, excerpt, title and template were backed up in page meta `_tc_terms_before_20261214`. The release ZIP, its exact source and the pre-change public snapshot are in `artifacts/terms-publication-20261215/`. The local review uses the theme template and `scripts/prepare-terms-review.php`.

Logged-out checks matched the rendered text to the source PDF extraction and all 37 public images to their local originals. At widths from 320 to 1600 px, Next, Previous, Go, Back and Forward kept zoom and changed pages in place. A direct page URL and paging with JavaScript disabled also passed.

## Author sitemap removal — 24 November

TechCloud Sitemap 1.0.0 is active on production. Its [plugin source](plugins/techcloud-sitemap/techcloud-sitemap.php) disables the WordPress users sitemap provider. The [live sitemap index](https://techcloud.sg/wp-sitemap.xml) now lists posts, pages and categories. The former `/wp-sitemap-users-1.xml` endpoint returns HTTP 404.

## Live indexing, case study drafts and client sitemap — 24 November

- In production WordPress, all four illustrative Case Studies were moved to Draft. The homepage and [Case Studies page](https://techcloud.sg/case-studies/) now display the existing announcement. All four former detail URLs returned HTTP 404 to logged-out visitors. The eight Blog articles remain published, including the separate Microsoft 365 article.
- Search engine indexing was enabled under Settings → Reading. After the RunCache purge, all 23 checked public pages returned HTTP 200 without a `noindex` meta tag or response header. The [WordPress XML sitemap](https://techcloud.sg/wp-sitemap.xml) and its four child sitemaps returned HTTP 200.
- The [client sitemap PDF](output/pdf/TechCloud%20Website%20Sitemap.pdf) links to the live pages and the XML sitemap. A matching copy and the client screenshots are in Downloads. The earlier local XML draft is superseded by the live WordPress sitemap.
- TechCloud's team will handle Google Search Console. The signed-in account could not access the domain or HTTPS URL-prefix property. Sitemap submission and Google's latest crawl are unverified. The public XML still lists Sample Page, Shop and the policy pages marked as drafts in their copy.
- These changes were made in the production WordPress database. The local fixture and static preview retain their earlier configuration. The pre-change case records and public verification are stored locally under `artifacts/case-studies-20261124/`.

## Git checkpoint — 18 November

- Saved the completed blog publication/case-study restoration notes, image-credit ledger, optional BCC implementation and checks, and latest SMTP/logging handoff. The live BCC is disabled; SMTP2GO connection and inbox delivery testing remain the next client step.
- PHP lint passed for all four changed PHP files. Preview links/assets, client-copy coverage, expiry behavior and navigation checks passed. The earlier contact integration checks and live log verification remain recorded below; this Git checkpoint sends no additional test email.
- Local TechCloud containers are stopped; preserve their volumes and ignored `.env`. To resume the local fixture site, run `docker-compose up -d wordpress`. Production content is newer than that local fixture database; do not restore the local database over production.
- Existing GitHub Pages automation runs on script changes and retains the expired 16 November review policy. A Git push does not deploy this WordPress source to `techcloud.sg`, import live articles, or install the third-party mail plugins. Backups, credentials, official plugin ZIPs and private verification artifacts remain ignored.

## SMTP preparation, BCC removal and verified email logging — 18 November

- User requested plugin installation, removal of their BCC, and working WordPress email logging. Installed and activated official **SMTP2GO 1.18.0** and **WP Mail Logging 1.17.1**. Live active plugins now total five; first-party theme/content code was unchanged in this step.
- Cleared **Enquiries → Email settings → BCC email** and verified “Settings saved.” A new private enquiry **53007** records **Notification BCC: —**. The earlier BCC record 53005 remains historical; future form notifications no longer include the removed address.
- Submitted exactly one new labelled form test, **TC-FORM-20261118-LOG**. Contact showed its success message, private enquiry 53007 showed **Accepted by mail transport**, and **WP Mail Logging → Email Log** showed one successful/no-error entry, log **#1**, to `hello@techcloud.sg`, subject `TechCloud website enquiry #53007`. Opened the log and verified the test body, preserved `Reply-To: website-test@example.com`, and no BCC header. “Successful” means no WordPress sending error, not confirmed inbox delivery.
- **SMTP2GO is installed but its sending switch remains OFF**, API key blank. Its settings form requires an API key before saving sender details or API logging; attempted preparation was not saved. The client must verify their sender domain in SMTP2GO, enter their API key, set sender `hello@techcloud.sg` / `TechCloud`, enable the plugin and its logging, save, then use Test and confirm receipt. The live sidebar entry is **SMTP2GO**, URL `https://techcloud.sg/wp-admin/admin.php?page=smtp2go-wordpress-plugin`. Do not claim SMTP2GO delivery is configured or verified.
- WordPress mail logging works independently now at `https://techcloud.sg/wp-admin/admin.php?page=wpml_plugin_log`. Access remains `manage_options`; remote image loading, host display and attachment display remain off. No additional SMTP plugin is needed. Source review confirms SMTP2GO retains the standard `wp_mail` hook used by the logger and throws send errors through PHPMailer; the future authenticated API path still needs a real test after client connection.
- Fresh pre-change full backup verified **1,032 file CRCs** and whole-archive CRC. Backup, official ZIPs and verification are in ignored `artifacts/smtp-logging-20261118/`. No Git commit/push, media generation or preview publication. Browser left on the verified Email Log. Inbox receipt remains unverified.

## Contact-form BCC and live test — 18 November

- Historical checkpoint; superseded by the SMTP/logging section above.
- **Delivery follow-up:** User reports the test did not arrive. Rechecked live record 53005: requested BCC and mail-transport acceptance remain recorded. The live Plugins page has three active plugins (migration, RunCache, TechCloud Content), with no SMTP mailer. DNS authorizes Microsoft 365 and SMTP2GO; this does not prove a hosting relay is configured. No project SSH/hosting connection is available, so requested the TechCloud SMTP2GO or RunCloud dashboard in Chrome to inspect delivery logs. Do not report delivery fixed or resend repeatedly before tracing the transport. Read-only findings: `artifacts/form-bcc-20261118/delivery-investigation.json`.
- User requested a live form test and their Gmail address as BCC. Deployed TechCloud Content 0.2.1, adding an administrator-only **Enquiries → Email settings** page for one optional BCC address. The requested address is saved in the live WordPress option `tc_enquiry_bcc`; it is not hardcoded in the public repository or exposed in the public form. Main recipient remains `hello@techcloud.sg`, and the submitter's Reply-To is preserved.
- Submitted exactly one labelled live test, reference **TC-FORM-20261118-BCC**, through the Contact page. The page displayed “Thank you. Your enquiry has been received.” Private enquiry **53005** records the expected test content, **Accepted by mail transport**, and the exact requested **Notification BCC**. This setting also applies to future contact-form notifications. Recipient inbox delivery is not independently verified; the connected Gmail account is a different mailbox.
- Fresh full backup passed 1,034 file CRCs and whole-archive CRC. Both live content-plugin files matched the pre-change repository source. Updated only the existing content plugin through the normal WordPress ZIP replacement, which reported success; theme, content and other plugin settings were preserved.
- Local integration checks intercepted all email and verified BCC headers, Reply-To, empty-BCC behavior, header-injection rejection, private storage, validation, nonce, spam/rate controls, duplicate handling and mail-failure retention. PHP lint and whitespace checks passed. Public Contact HTML contains the form without the BCC address. Local Docker was started for these checks and stopped afterward, preserving volumes.
- Ignored recovery/archive ZIPs, exact recipient, test details and verification are under `artifacts/form-bcc-20261118/`. Roll back the BCC setting by clearing it under Enquiries → Email settings. No Git commit/push or preview publication.

## Case Studies restored — 16 November

- User requested the separate Case Studies section back. This supersedes the unification below: https://techcloud.sg/case-studies/ and all four original detail URLs now return 200 without redirecting to Blog. Header and footer contain both Case studies and Blog, with the correct active header link. The homepage again displays two native `tc_case` cards and “View all case studies”.
- All four cases retain their illustrative-example disclosures and original content. The eight Blog posts, including the Microsoft outage article, remain unchanged with their eight different featured images and 6/2 pagination. No duplicate article was created.
- Deployed only `functions.php`, `footer.php` and `inc/blog.php` through a normal theme ZIP replacement, then purged RunCache. Fresh pre-change full backup passed 1,022 file CRCs and whole-archive CRC; all 36 live theme files matched local source before editing.
- Verified 19 public routes, archive/card links, both navigation destinations, single-page canonical URLs, unchanged content via before/after REST snapshots, and blog page-three 404. PHP lint and whitespace checks passed. Native Chrome checks covered desktop, tablet 820×1180, phone 390×844, the mobile Case studies menu link and a restored case detail page.
- Backup, pre-change theme, rollback ZIP and verification are under `artifacts/restore-cases-20261116/`. No additional image credits, post/settings/plugin changes, Git commit/push or static-preview regeneration. Existing noindex remains.

## Case studies and Blog unified — 15 November

- User clarified that case studies and the blog should be the same. The live site now uses **Blog** as the single shared section at https://techcloud.sg/blog/. Header and footer each have one Blog link; the homepage's existing article block queries the same native Posts and links to “View all articles”. The Microsoft email-continuity article is the first homepage card.
- `/case-studies/` redirects permanently to `/blog/`. The four old illustrative URLs redirect to matching current articles: connected workplace → office move, growing-team support → managed IT partner, network refresh → growing-team network, device rollout → device checklist. Old `tc_case` records remain unchanged in WordPress; new case studies should be authored as Posts, using the existing Case studies category when appropriate.
- This was a three-file theme change (`functions.php`, `footer.php`, `inc/blog.php`), deployed through the normal theme ZIP replacement. Fresh pre-change archive passed 1,008 file CRCs and the whole-archive CRC; all 36 live theme files matched local source before the edit. No content duplication, image generation, database migration, plugin change or indexing change.
- Public checks passed: all five redirects and destinations; single Blog link in both navigation areas across homepage, services, contact and articles; two homepage cards from the same feed; eight unchanged Posts and four unchanged legacy cases; article canonicals/active Blog navigation/related links; 6/2 pagination and page-three 404. PHP syntax and whitespace checks passed. Native Chrome confirmed desktop, phone 390×844 and tablet 820×1180 cards/navigation; mobile Blog menu opens `/blog/`.
- Backup, rollback theme ZIP, pre-change theme, API snapshots and public verification are retained under `artifacts/unify-blog-20261115/`. GitHub Pages preview and local fixture database were not regenerated; their older case-study section is not the current live state. No Git commit or push performed.

## Email continuity case study and unique blog images — 15 November

- Published native post **53000**: https://techcloud.sg/blog/microsoft-365-outage-temporary-email-continuity/. The user requested the latest Microsoft outage as the basis. The article cites the 12–13 November 2026 incident notices and explicitly separates verified incident information from a proposed temporary-email response; no completed client deployment or measured outcome is asserted.
- Generated three distinct editorial illustrations using Higgsfield GPT Image 2.6. Estimated and charged **8.25 credits** total (three at 2.75), within this task's **30-credit cap**. No retries or further jobs. Separate ledger: `docs/higgsfield-blog-budget-20261115.json`; the earlier homepage budget is unchanged.
- Featured images: new post 53000 → 52009; device-rollout post 52004 → 52010 (previously 51001); recovery-plan post 52006 → 52008 (previously 51000). All eight published blog posts now have different featured images. New media has descriptive alt text and AI-illustration provenance in its media description.
- A fresh full backup before this update passed all 992 file CRCs and whole-archive CRC. Used a one-post WXR import with the existing author; updated only two existing featured images through the editor. Importer is inactive again, and RunCache was purged. No theme, permalink, indexing, account or enquiry changes.
- Anonymous HTTP checks passed for all eight articles, canonical URLs, 6/2 pagination, page-three 404 and three distinct related links per article. Existing article copy and slugs matched the pre-change snapshot. Native Chrome checks covered desktop, phone 390×844 and tablet 820×1180; the previous-page link returned to `/blog/`.
- Private source HTML, import file, generation prompts/results, backup, before/after snapshots and verification: `artifacts/email-continuity-20261115/RESULT.md`. The public WordPress content is newer than the local fixture database and GitHub Pages preview; neither was regenerated. Existing noindex remains. The earlier wrapping question has no additional clarification; no typography changes were made.

## Live blog published — 15 November

- User supplied logged-in Chrome access and explicitly chose to publish all seven preview articles as new blog content. This supersedes the older sample-only restriction for this approved publication. The design-review disclaimer was removed; these are new articles, not recovered legacy posts.
- Live: https://techcloud.sg/blog/ and https://techcloud.sg/blog/page/2/. Seven native posts are published at `/blog/{post-slug}/`, including the supplied disaster-recovery slug. Six articles appear on page one and one on page two, with three Related Blogs on each article.
- Verified/downloaded a fresh full backup before changes (683 file CRCs and whole-archive CRC passed). Compared live theme with source, then deployed the nine expected blog/favicon file differences through a theme ZIP update. No unrelated theme edits differed. Used the official WXR importer for seven posts, five images and the Blog page; no full database restore. Importer is now inactive.
- Blog page is ID 50000, posts are 52000–52006, images are 51000–51004. Existing homepage ID 4 is retained. Posts permalink is `/blog/%postname%/`; page size is 6. Default Hello world post ID 1 is retained as draft. Users, existing pages and enquiries were preserved.
- Public HTTP checks passed for all seven articles, both pagination pages and the main site routes. Page three correctly returns 404. Approved content, featured-image presence, article canonicals and related-post exclusions passed. Desktop next/previous navigation and desktop/phone/tablet visual spot checks completed.
- The user then asked “why the text wrap”. Explained title wrapping and the deliberate main-heading break; an async question asking whether they mean cards, main heading or article is still unanswered. `5-Step` breaks at its hyphen at some widths; no typography edit has been made yet.
- Live HTML still has the existing `noindex, nofollow` setting. Anonymous site access is working now; no hosting security or indexing change was made in this session. Favicon assets were included in the reviewed theme; no separate Site Icon setting was changed.
- Detailed private backup, import and verification records: `artifacts/blog-live-20261115/RESULT.md`. Credentials/SQL/archive files remain ignored. No GitHub Pages publication or preview expiry renewal was performed. Local Docker was not running; it was not restarted or reseeded.

## Restart checkpoint — 14 November

- Before this documentation checkpoint, local `main` and `origin/main` both matched `6478eb1afa96a44d072c2f367620866c68820ad6`; the working tree was clean. Blog design, exported review pages and prepared white-background favicon are committed. This checkpoint introduces no design or production changes.
- The public blog listing was fetched today and byte-matched `preview/blog/index.html`. The local blog route/pagination/related-post checks and all 27 static-page checks passed. The full responsive review and 72-file publication verification from 13 November remain the latest comprehensive checks; they were not repeated today.
- Local WordPress and MariaDB are running at http://localhost:8129. Preserve the Docker volumes and ignored `.env`; do not reseed or restore the old migration archive.
- Resume in `/Users/jianwong/project/techcloud`: read this file and `docs/BLOG-DESIGN.md`, run `git status --short --branch` and `git pull --ff-only` on `main`. If Docker is stopped, run `colima start`; then `docker-compose up -d wordpress` to reopen the existing site. Review at http://localhost:8129/blog/.
- Next step: collect team design feedback and working live WordPress access. Live blog/fav-icon changes remain pending. Deploy the reviewed theme changes and configure the posts page/permalinks after checking the current live site; preserve real posts, users and enquiries. Never import the seven local sample articles or the whole local database to production.
- The original live admin password was rejected; obtain the new account/access from the team rather than retrying it. Credentials and SQL/`.wpress` backups remain local and ignored by Git.
- The current review policy is still `2026-11-16T03:30:00Z`; no expiry change was made for this restart. The user's last request about sharing concerned a simple viewing message without availability wording. Recheck the actual preview before sharing later.
- Detailed implementation/migration notes: `docs/BLOG-DESIGN.md`. Local private evidence/backups: `artifacts/blog-20261113/`, `artifacts/favicon-20261111/`, and `artifacts/migration-20261110/`.

## Shareable blog review — 13 November

- User requested a shareable view. Blog review was published through the existing GitHub Pages workflow from `main`; this does not deploy to techcloud.sg.
- Listing: https://jianwongdesign.github.io/techcloud/blog/
- Article: https://jianwongdesign.github.io/techcloud/blog/disaster-recovery-planning-5-step-emergency-plan-for-smes/
- Review access renewed until **16 November 2026, 11:30 am Singapore/Malaysia** (`2026-11-16T03:30:00Z`). Policy and all 27 inline page guards were regenerated together. Sample posts remain explicitly labelled.
- Published commit `34b9a77` via successful Pages run https://github.com/jianwongdesign/techcloud/actions/runs/43357845212. All 72 published HTML/assets returned HTTP 200 and byte-matched the reviewed export. Private evidence: `artifacts/blog-20261113/public-verification.json`. Static links/assets, client copy, expiry and navigation checks passed. Production migration remains deferred until working backend access is supplied.

## Blog design checkpoint — 13 November

- User requested Git-first blog design, with live migration deferred until the team provides access. Work is on `feature/blog-design`; production was not changed.
- Native `/blog/` listing and `/blog/{post-slug}/` single templates are built, with six-post numbered pagination, three Related Blogs and a footer Blog link. No search/filter UI, share/category sidebar, Learn More label, All Resources button or extra article CTA banner.
- Local preview: http://localhost:8129/blog/. Seven labelled sample articles demonstrate pagination and related content; these must not be imported to production. Existing imagery is reused. The legacy article slug is a design fixture, not recovered legacy copy.
- PHP syntax, seven article routes, pagination, related links and all 27 exported HTML pages passed checks. Desktop, phone 390×844 and tablet 820×1180 layouts were visually inspected in Chrome. The GitHub Pages expiry deadline remains unchanged.
- Reproduction, scope, validation and later migration steps: `docs/BLOG-DESIGN.md`. Later deploy the reviewed theme diff and configure the posts page/permalinks; preserve live content/users and do not restore the local database.
- Prior favicon request is prepared in local source/export: blue mark on white, with `assets/site-icon-white.png` for WordPress Site Icon. Live application remains pending. The saved original password was rejected on 11 November; do not retry it. Obtain working access from the team.
- Local database backup before blog setup: ignored `artifacts/blog-20261113/before-blog.sql`.

## Current state

- Repository: https://github.com/jianwongdesign/techcloud — public; blog review is merged from `feature/blog-design` into `main` for Pages publication.
- Review preview: https://jianwongdesign.github.io/techcloud/ — GitHub Pages, static export of the local WordPress rendering.
- Local WordPress: http://localhost:8129 — isolated Docker project `techcloud`.
- Local CMS: http://localhost:8129/wp-admin/ — user `techcloud-admin`, random password in ignored `.env`.
- **Imported to www.techcloud.sg on 10 November 2026.** All-in-One WP Migration reported success; source administrator login and saved permalinks were verified then. Protection/indexing observations below are historical and must be rechecked for later deployment.

## Final client review check — 10 November

- Fresh Edge check of all 17 intended routes passed with expected headings. Phone 390×844 homepage/menu/Contact and tablet 820×1180 Contact/footer/map spot checks passed; desktop Contact layout inspected. No new test email sent.
- Admin access, indexing restriction and enquiry #76 mail-transport acceptance reconfirmed. HTTP/non-www redirect to HTTPS www; anonymous www still returns hosting Basic-auth 401. Actual inbox delivery remains unverified.
- Four case studies remain explicitly illustrative; three policies remain labelled drafts; Shop destination still needs client confirmation. Drafted a client migration/review message only, without sending it.
- Private details: `artifacts/migration-20261110/FINAL-REVIEW.md`. No website code/settings changed. This is a review-ready migration, not a public-launch signoff.

## Live contact form test — 10 November

- User requested a real form test. Empty-submit validation passed; one clearly labelled test `TC-FORM-20261110-A` returned “Thank you. Your enquiry has been received.”.
- Verified private enquiry ID 76 in WordPress with correct message/details and notification status **Accepted by mail transport**. Contact email is `hello@techcloud.sg`. Test record retained for review.
- Submission/storage/mail handoff passed through logged-in Edge; recipient inbox delivery and a separate logged-out visitor test remain unverified. No code/settings changed. Private evidence: `artifacts/migration-20261110/FORM-TEST-RESULT.md`.

## Import completed — 10 November

- User explicitly requested the import after preparation. First exported/downloaded the destination backup `www-techcloud-sg-20261110-083429-usra7xen0a4i.wpress` (16,845,403 bytes); whole-archive and all 445 file CRCs passed. Private copies are in Downloads and `artifacts/migration-20261110/destination-before-import/`.
- Imported the verified `techcloud-wordpress-20261110.wpress` through All-in-One WP Migration in Edge. WordPress displayed “Your site has been imported successfully!”.
- Successfully signed in as the migrated `techcloud-admin` using the existing ignored `.env` password; saved permalinks and observed “Permalink structure updated.”. The user requested and was given this WordPress login in chat. This does not identify the separate hosting HTTP Basic credentials.
- Browser checks passed for homepage, Services overview, all five service pages, Case Studies archive and Contact. Desktop homepage shows the restored theme/media; Contact and relevant service pages expose the enquiry fields. TechCloud Content 0.2.0 and All-in-One WP Migration remain active.
- Reading settings confirmed the intended homepage and `Discourage search engines from indexing this site` checked. Unauthenticated public HTTP requests return 401 with Basic realm “Authorization Required”; logged-in Edge can view the site. These existing protections were not removed, so this is not an unrestricted public launch.
- A subsequent real form test passed submission, private storage and mail-transport acceptance (see checkpoint above); recipient inbox delivery is still unverified. A new full responsive/device audit and editor walkthrough remain outstanding. Existing draft policies, illustrative cases, Shop placeholder and default content remain for launch review.
- Detailed private result: `artifacts/migration-20261110/IMPORT-RESULT.md`, copied into the Downloads migration folder. No source design change or GitHub deployment was performed.

## Migration preparation — 10 November (historical pre-import checkpoint)

- Started the existing Colima/Docker site without reseeding; installed All-in-One WP Migration 7.113 locally and exported the actual WordPress source using its standard file-export workflow.
- Private deliverable: `~/Downloads/TechCloud WordPress Migration - 2026-11-10/techcloud-wordpress-20261110.wpress` (4,025,428 bytes). Import notes, SHA-256 checksum and verification report accompany it. Working backups/manifests are under ignored `artifacts/migration-20261110/`; never commit these database-bearing files.
- Verified whole-archive CRC and all 37 file CRCs. All 32 theme/content-plugin files byte-match the source, including hero video and all assets. Navigation, motion, services and client-brief checks passed. No restore rehearsal or target rendering/mail test yet.
- Edge destination: WordPress 7.1.4, Twenty Twenty-Five, one published page and default Hello world post/comment. Migration plugin is active; Import screen shows a 256 MB host upload limit. No import was started and no destination backup was taken.
- Export includes source users, 13 published pages (including Sample Page), four illustrative case studies and no enquiries. Spam, revisions and inactive plugins/themes are excluded. Source retains `blog_public=0`; static-preview expiry is not included.
- Before later import, take/download a current destination backup and plan login continuity: a full import replaces destination users with source users. Source credentials remain in the ignored `.env`. Follow the private `IMPORT-NOTES.md` for import and launch checks, including draft policies/case studies/shop, default content, mail, responsive QA and indexing.
- Local site remains running at port 8129. No GitHub Pages deployment or preview renewal was performed. Earlier untouched-production statements below are historical.

## Restart checkpoint — 9 November

- Before this documentation checkpoint, local `main` and `origin/main` both matched `8d181edb3abf52ad866db053bfdb2293f41d5d22`; the working tree was clean. All site changes are committed and pushed.
- Latest visual changes are the compact homepage enquiry form and restrained menu, FAQ and return-arrow transitions (`6419dd5`). Client-brief copy remains preserved. Their earlier validation and publication evidence is recorded below; no new design edits or browser audit were performed for this restart.
- The public preview was checked today and displays the expiry page. Its policy deadline is still `2026-11-05T10:36:19Z`. This checkpoint does not extend access.
- Resume in `/Users/jianwong/project/techcloud`, read this file and `README.md`, then inspect `git status --short --branch`. Start Docker and run `docker-compose up -d wordpress` to resume the existing local site at http://localhost:8129. Use `./scripts/local-up.sh` for documented setup if needed. Keep existing Docker volumes and the ignored `.env`; database state and credentials are local, not stored in Git.
- Theme: `theme/techcloud`; content plugin: `plugins/techcloud-content`; committed static export: `preview`. Export from the local WordPress render using `python3 scripts/export-preview.py` after future changes, then run the documented checks before pushing.
- No unfinished source edits or pending deployment at this checkpoint. Await the next requested change. Renew preview access only when requested, updating policy and all inline guards together. Production `techcloud.sg` remains untouched.

## Preview reactivated — 2 November

At the user's request, renewed the existing preview URL for three days, ending **5 November 2026 at 6:36:19 pm Singapore/Malaysia time** (`2026-11-05T10:36:19Z`). Updated the shared policy and all 18 inline page guards; retained the existing content, assets and expiry mechanism. This supersedes the historical deadlines below. Production is untouched.

Verified publication `78ea853` through successful Pages run https://github.com/jianwongdesign/techcloud/actions/runs/41430192868. All 18 public HTML pages, CSS, JavaScript and hero video returned HTTP 200 and byte-matched the restored export.

## Agreed scope

Custom WordPress theme only; no Elementor or other page builder. Native blocks edit page content. Home; Services overview and five individual child pages; Contact; Case Studies archive/detail; configurable Shop button. User said the Shop may be `/shop/` or a separate shop subdomain, to be supplied later. Empty setting opens a deliberate placeholder page.

## Implementation

Theme: `theme/techcloud`. Tiny first-party content plugin: `plugins/techcloud-content` for portable case studies and private enquiries. Only this plugin is active locally. Core editor, excerpts, featured images and revisions are supported. Business details and Shop destination are in Appearance → Customize → TechCloud business details. Primary navigation is editable through Appearance → Menus.

Five services follow the existing public website: managed IT, end-user support, IT staffing, project management, installation/infrastructure. Logo is the existing asset. The visual direction uses blue-grey neutrals, navy surfaces and logo-blue actions, self-hosted Manrope with 720–750 heading weights and 500 body weight, and full-colour imagery.

The latest revision replaces the small service tiles with a compact dark selector beside one large image and summary. Clicking or using arrow/Home/End keys selects a service; Explore service opens its detail page. The selector stacks above the image on mobile. Without JavaScript its real links go directly to the detail pages. Featured images override the existing illustrative fallback assets; full capabilities remain on the detail pages.

The middle of Home is also redesigned following the supplied screenshot: the business story has a large headline beside the workplace photo, with three benefits underneath, without the previous enclosing box. The case-study feature uses a different network image and blue-grey text panel. Process steps have stronger headings and separate top rules. The native content remains editable and the illustrative-case disclosure remains visible.

The original three Higgsfield Kling 3.0 Turbo clips cost 22.5 credits. A stronger hero replacement adds 9 credits, bringing the charged total to **31.5 of the authorized 40 credits**, with **8.5 remaining**; no paid retries. The hero now uses `hero-motion.mp4`: a visible camera move through server infrastructure, silent 1280×720 H.264, 5.54 seconds, 1.64 MB, with a half-second loop dissolve and matching WebP poster. Only this video plays; service imagery remains colour stills. The hero loads when its video area is visible and respects reduced motion/data saver; manual pause persists across scrolling. The three original clips remain in the repository. See `docs/higgsfield-budget.json`, `docs/content-sources.md`, and `scripts/prepare-hero-video.py`.

`rich.css` extends the brand styles and also loads in the native editor. `scripts/refine-v2.php` is local-only and idempotent; the previous content is saved in `_tc_content_before_v2`. It has already run locally. `local-up.sh` applies both seed and refinement for fresh installations.

Four case studies are explicitly labelled **illustrative, not client results**. Replace or remove them before production. Contact includes a first-party enquiry form with name, email, optional company/phone, service selection and message. WordPress saves private administrator-only enquiries and attempts notification to the configured business email. Validation, nonce, honeypot, duplicate handling and rate limiting are included. Email delivery on hosting is not yet verified. The static preview explicitly does not send messages and strips submission fields/tokens.

## Homepage enquiry spacing and interaction polish — 1 November

Home's consultation heading and introduction now sit above a single compact, centred form panel instead of an empty side column. Fields use three columns on wide desktops, two on tablets and one on phones; the privacy note and submit action align along the bottom on desktop. Client copy is unchanged.

Mobile navigation now transitions in both directions with a small fade/translation, including the hamburger icon. Closed mobile links are inert, Escape restores focus, and desktop links remain usable after resizing. The floating return arrow fades in/out without scroll handlers and is removed from keyboard navigation while hidden. FAQ answers expand/collapse gently in browsers supporting intrinsic-size transitions and remain functional elsewhere. Form focus colours transition briefly. Existing reserved-height service crossfades and visibility-aware hero playback remain; reduced-motion preferences disable transitions.

Chrome desktop and 390px phone inspection confirmed the form layout, mobile menu, FAQ content and return arrow. Navigation behavior, service interaction, hero motion, all 18 exported pages and all 272 client-copy items pass their checks. No media generation, content/SEO changes or production edits. The fixed preview expiry remains 2 November at 11:30:14 am Singapore/Malaysia time.

Published revision `6419dd5`: https://github.com/jianwongdesign/techcloud/actions/runs/41220094399 succeeded. All 18 public HTML pages plus the updated CSS and JavaScript returned HTTP 200 and byte-matched the export.

## Client content brief — 31 October

Layout follow-up: the four brief service heroes now pair title and introduction on desktop; their scope headings sit above individual capability rows, each grouping its introduction beside the detailed features. Photos use a fixed crop instead of stretching with long copy. Home's five benefits use aligned rows, consultation form headings are smaller, and related-service links align consistently. Phone layouts stack the same content. `refine-brief-layout.php` is local-only, idempotent, and preserves pre-layout blocks in `_tc_before_brief_layout`; fresh setup runs it after the content import.

Verified wide desktop, 820px tablet and 320px phone layouts in Chrome, including the long infrastructure title, scope rows, benefits and consultation form. All 18 exported pages retain identical visible text after normalizing markup whitespace. Client brief (272 items), export, PHP syntax, service/motion behavior, expiry and whitespace checks pass; the layout detector has no findings. The original preview expiry is unchanged. Production remains untouched.

Layout revision `0a53f9a` is published: https://github.com/jianwongdesign/techcloud/actions/runs/41147044822 succeeded. All 18 public HTML pages and the revised stylesheet returned HTTP 200 and byte-matched the committed export.

Applied all five drafts in the supplied FPD x TechCloud brief to Home and the Managed IT, End User Support, IT Staffing and Installation/Infrastructure pages. Service selector and overview summaries now match. Native editable content includes full scopes, FAQs and consultation forms; search titles/descriptions and short service labels are editable in a new page meta box. Existing routes remain; brief internal links are mapped to them. The Managed IT description was a placeholder, so a scope-based description is supplied. Minor source typos are corrected. Unsupported client-logo, testimonial and blog placeholders are not displayed. The document has no replacement for case studies or the Project Management detail page, so these remain. Source DOCX and pre-change database backup remain local/ignored.

`apply-client-brief.php` is local-only and idempotent, with original page fields in `_tc_before_client_brief`. Fresh local setup runs it after prior migrations. `check-client-brief.py` verifies 272 source headings/copy items, all five SEO descriptions, FAQ dropdown counts and five non-sending forms. Preview links/assets, services, motion, expiry and backend contact checks pass; no email was sent. Mobile Home at 390px and the service hero at 320px inspected; desktop service layout, FAQ expansion and consultation columns inspected at 1440px. The first desktop FAQ grid issue was fixed to a compact single-column list. No media credits spent. The fixed expiry is unchanged. The desktop Home hero was also visually verified at 1440px. Revision `3761afc` is published: https://github.com/jianwongdesign/techcloud/actions/runs/41087507425 succeeded. All 18 public HTML pages and updated CSS returned HTTP 200 and byte-matched the export. Production remains untouched.

## Three-day preview expiry — 30 October

Fixed expiry: `2026-11-02T03:30:14Z` (2 November, 11:30:14 am Singapore/Malaysia time), stored in `preview-policy.json`. Inline guard on all routes checks first load and returning/open tabs, pauses video and replaces the body with a review-expired contact screen. Scheduled Pages checks run every 15 minutes; expired builds omit all original assets and replace all 18 HTML routes. GitHub scheduling is best-effort; browser checks use the visitor clock. Public repository/history and downloaded copies remain accessible. Local WordPress is unchanged. Boundary and browser-event simulations pass, including rebuilding an active artifact into an expired one without leftover media. Published revision `b923591`: https://github.com/jianwongdesign/techcloud/actions/runs/40998901605 succeeded. All 18 public pages returned HTTP 200 and matched the export with the fixed deadline. Production remains untouched.

## Cloud favicon — 30 October

Added a transparent square SVG favicon displaying only the original TechCloud cloud-and-dots symbol, without the wordmark. The SVG embeds the existing logo asset and clips the lettering, preserving the original artwork and colours. WordPress supplies it when no custom Site Icon is set; the static exporter adds a versioned icon link on all 18 pages. Local WordPress output and all exported icon links verified; preview checks pass. Revision `5ba2ed3` is published: Pages run https://github.com/jianwongdesign/techcloud/actions/runs/40995547829 succeeded. All 18 public HTML documents and the favicon returned HTTP 200 and byte-matched the export. Production remains untouched.

## Footer credit and policy links — 30 October

Removed the footer text “Back to top” while keeping the floating arrow. Added linked “Designed by AdCendes” credit and Terms & Conditions, Privacy Policy and Cookies. Three native editable policy drafts are created by the local-only, idempotent `scripts/add-policy-pages.php`; existing published policies are preserved. The new pages explain the review preview and flag unconfirmed production privacy details. Cookies is an information page, not a preference manager. Desktop and 390px footer layout confirmed; all 18 exported HTML documents pass link/asset/heading/preview checks. The mobile Privacy Policy link opens the correct draft page. Published revision `2a467dc`: https://github.com/jianwongdesign/techcloud/actions/runs/40993264215 succeeded. All 18 public HTML documents and the revised CSS returned HTTP 200 and byte-matched the export. Production remains untouched.

## Sticky header, return arrow and share restrictions — 30 October

Added a full-width sticky header shell, anchor offsets and adjusted desktop sticky Contact details below the header. A floating accessible arrow appears after the first viewport and links to the top with reduced-motion support. Preview exports alone load `scripts/preview-guard.js` and selection/drag CSS; content copy, context menu and drag actions are prevented while editable fields are exempt. These are casual deterrents, not DRM. Verified the sticky header at the footer on desktop and 390px mobile, mobile return-to-top and menu opening. Export, motion/service checks, copy-event/form exemptions and WordPress exclusion checks pass. Published revision `dfa04d3`: https://github.com/jianwongdesign/techcloud/actions/runs/40989893512 succeeded. All 15 public HTML documents and the three updated CSS/JS files returned HTTP 200 and matched the export. Production remains untouched.

## Mobile strip, process timeline and video controls — 30 October

Removed the visible hero play/pause control at the user’s request and its unused styles/handlers. Background playback still respects reduced motion, data saver, off-screen and hidden-tab states. Removed the mobile space previously reserved for the control. Mobile intro copy spans the full row above three aligned icon columns. Process steps connect with a vertical line and three markers; desktop layout remains unchanged. Chrome at 390px confirms all three timeline markers, aligned benefits and the hero without a control. Export, service interactions, motion checks and whitespace validation pass. Revision `d5b4dcd` is published; Pages run https://github.com/jianwongdesign/techcloud/actions/runs/40980459683 succeeded. The public homepage, CSS and JavaScript returned HTTP 200 and matched the export. Production remains untouched.

## White footer logo — 30 October

Replaced the plain-text footer wordmark with the original transparent TechCloud logo, rendered white using a footer-only CSS filter. It retains its proportions at 180px desktop and 160px mobile; the header logo retains its original colours. All 15 exported documents pass preview checks, and the white logo was visually confirmed on desktop and at 390px in Chrome. Revision `3123c08` is published; Pages run https://github.com/jianwongdesign/techcloud/actions/runs/40980031292 succeeded. All 15 public HTML documents and the footer CSS returned HTTP 200 and byte-matched the export. Production remains untouched.

## Services, cases and motion refinement — 30 October

Five service detail pages now explain their scope, suitable situations, preparation details and FAQs, with colour stills and related service links. The overview retains the selector and adds a practical guide. `scripts/refine-services-cases.php` is local-only and runs once through `local-up.sh`; previous page/case content is retained in `_tc_before_expanded_content`.

Home shows two compact case cards and a view-all link. The archive has four distinct illustrative scenarios in a two-column grid, consistent photo proportions and 24px gaps, stacking on phones. Each detail page includes proposed scope and handover considerations. Native case Order controls their sequence. Existing imagery is reused; no credits spent.

Service selection crossfades in overlapping grid cells that reserve the tallest panel. Inactive panels are inert and hidden from accessibility APIs immediately. Nearby stills preload once unless data saver is enabled. Video playback avoids redundant play calls; manual pause, reduced motion and visibility behavior remain. Button hover no longer moves the control, and mobile navigation has a short opening transition.

The Contact email, phone and address use CSS sticky positioning on desktops above 1100px with viewport height at least 600px. They stop at the form boundary. Phones, tablets and short desktop windows use normal flow. The user also requested a shorter mobile hero: its copy and actions now sit directly over the video with a dark overlay, replacing the separate text and video stack. At 320px the hero is approximately 536px tall, including the pause control.

Local validation: all 15 exported HTML documents pass link, asset, heading and preview-boundary checks; PHP syntax and service/motion behavior checks pass. Desktop sticky contact behavior was confirmed at successive scroll positions. Desktop case rows and service detail content, 820px service scope/planning and case grid, and 320px mobile hero, menu, selector, case cards and Contact flow were inspected. Rapid keyboard selection keeps only one accessible active panel and the longest mobile service title fits without moving the section below. The layout detector reports no findings.

Revision `a34ce05` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40921249723 succeeded. All 14 public pages and the updated CSS/JS returned HTTP 200 and byte-matched the committed preview. Chrome confirmed the published homepage at 390px with the text and buttons over the playing hero video. Production remains untouched.

## Repeated contact banner removal — 30 October

Removed the “Let’s make IT one less thing to worry about” banner from all pages, as requested from the screenshot. The footer enquiry/call buttons, email and map remain. The legacy `techcloud_cta` shortcode returns empty so saved native blocks do not display a raw shortcode; its unused Customizer controls are removed. Every exported HTML document matches the previous revision after removing only that banner. PHP syntax, export and whitespace checks pass. Revision `ded08ce` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40917777861 succeeded. All 11 public pages returned HTTP 200 and byte-matched the export, with no contact-banner markup. Chrome confirms the homepage FAQ leads directly to the footer.

## Colour alignment — 30 October

Replaced the green/olive tint in surfaces, overlays, secondary text, button states, focus rings and Contact form with blue-grey neutrals. The original logo blue `#33398d` now carries actions; the contact banner uses the same `#253763` navy as the footer. Native editor palette and static review notice also match. Photography retains full colour.

This is colour-only: all layout/type declarations and every exported main section were checked against the preceding revision and are unchanged. Desktop and 320px phone views were inspected. Body/action contrast exceeds 4.5:1 and field/focus contrast exceeds 3:1 for checked pairs. Export and whitespace checks pass. Revision `c2269b1` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40916363590 succeeded. All 11 public pages and the updated CSS returned HTTP 200 and byte-matched the committed export. Production remains untouched.

## Footer and Contact revision — 30 October

The broad editorial redesign from `d037796` was reverted at the user's request. The hero, service selector, business story, case-study feature, process, FAQ and page content are restored to `318b9d2` (the design published as `9c4596e`). New visual changes are confined to a deep-blue footer with enquiry/call/email links, the existing office address and a Google map, plus the Contact form. All 11 non-contact exported main sections and the restored templates byte-match that baseline; the baseline CSS is preserved before scoped footer/form rules.

`restore-v3.php` restores saved `_tc_before_v3` content and retains the discarded revision in `_tc_reverted_v3`. `refine-contact.php` adds the form shortcodes with a `_tc_before_contact_form` backup. Both are local-only and idempotent; `local-up.sh` applies them after V2. The superseded V3 migration is removed.

Local checks pass for form validation, spam controls, duplicate handling, private storage, anonymous-access rejection and retention after mail failure. Tests intercept mail and clean their own test records. Static preview submission was checked in Chrome: required fields validate and the confirmation explicitly says no message was sent. Footer map displays Cititech Industrial Building. Desktop, 820px tablet, 390px and 320px phone layouts were inspected. Export, PHP syntax, service/motion checks and layout detector pass. Revision `a5387b2` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40915288825 succeeded. All 11 public pages and the revised CSS/JS returned HTTP 200 and byte-matched the export. Chrome confirmed the restored dark hero on the published preview.

Before production, exclude Contact and submission responses from full-page caching, configure mail transport and verify inbox delivery on the target hosting. Review enquiry retention and access with the client. No production changes or media credits used.

## Verification completed

- Previous preview revision `9c4596e` was published: https://github.com/jianwongdesign/techcloud/actions/runs/40909598799 succeeded. All 11 public pages and the revised CSS returned HTTP 200 and byte-matched the committed export. The published desktop homepage confirms the case-study heading and description grouped on the left with clean wrapping. Production remains untouched.

- Text arrangement and phone adaptation: the case-study introduction is now one left-aligned stack, with natural heading wrapping and a 65ch paragraph measure. At phone widths, headings scale down, key body text is 16px, section/card padding is reduced, text-link tap areas are at least 44px high, and the navigation scrolls inside short viewports. Reviewed in Chrome responsive emulation at 320px and 390px portrait, plus 667×375 and 667×320 landscape. The mobile menu opens and its Shop link remains reachable by scrolling; service selection opens the correct infrastructure detail page and the long heading fits. Desktop and 820px tablet introduction layout were also inspected. Export checks, layout detector and diff whitespace checks pass. Physical iOS/Android touch testing remains part of release QA.

- Previous preview revision `d5c14db` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40907820382 succeeded. All 11 public pages and the revised CSS/JavaScript returned HTTP 200 and byte-matched the committed export. Chrome confirmed the published service selector, open business story, three-column benefits and dark case-study feature with the distinct network image. Production remains untouched.

- Current selector and middle-section redesign: reviewed in Chrome at desktop, 820px tablet, 390px mobile and 320px narrow mobile. The long infrastructure title fits. Mouse selection and arrow-key selection update the image, summary and detail destination; the selected infrastructure button opens its correct detail page. Business story, benefits, contrasting case study and process stack cleanly on mobile. PHP syntax, export validation, motion checks, service interaction checks and diff whitespace checks pass. The layout detector returned no findings. No media was generated; the credit ledger is unchanged.

- Compact services revision: desktop, 820px tablet, 390px mobile and 320px narrow mobile were reviewed in Chrome. All five services and the contact link are present, thumbnail sizes match, and the long infrastructure title fits. Local PHP, export and layout checks pass. No generation credits spent.
- Previous preview revision `953e345` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40904621416 succeeded. All 11 public pages and the stylesheet returned HTTP 200 and matched the committed export. The published homepage confirms the compact two-row grid and reduced section spacing; its new contact tile opens Contact. The unchanged hero MP4 also byte-matches the local source. Production remains untouched.

- Services redesign: reviewed in Chrome at desktop, 820px tablet and 390px mobile, including the long infrastructure title. All five services retain their detail links, descriptions and three capabilities. The layout detector returned no findings; PHP syntax, export checks and diff whitespace checks pass. No media was generated and the credit ledger is unchanged.
- Previous preview revision `88690da` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40902934549 succeeded. All 11 public pages and the revised stylesheet returned HTTP 200 and matched the committed export. The published homepage service rows were visually confirmed, and clicking Managed IT opened its correct detail page. Production remains untouched.

- Stronger-hero and card-proportion revision: local PHP syntax, all 12 exported documents, motion behavior checks and `git diff --check` pass. The final layout detector returned no findings. The rendered hero plays with visible camera movement and readable text. Card layouts were reviewed at desktop, 820px tablet and mobile; the final tablet confirmation shows matching photo proportions without the infrastructure card's previous stretched image/blank space.
- Revision `62832fe` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40900342471 succeeded. All 11 public pages, the revised CSS, new hero MP4 and poster returned HTTP 200 and byte-matched the committed export. Chrome confirmed playback on the published hero and the centred infrastructure card with a consistent image crop on desktop. This was the preceding review preview; production remains untouched.
- Current colour-media correction: PHP syntax, motion behavior checks and all 12 exported documents pass. Export checks now enforce exactly one video on the homepage and none on the other pages. Desktop, 820px tablet and 390px mobile hero placement verified in Chrome, along with hero playback, pause/resume and full-colour service stills.
- Colour-media commit `f4a7d9c` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40896755325 succeeded. All 11 public pages, the revised CSS/JS and hero MP4 returned HTTP 200 and byte-matched the export. Published Chrome state confirms hero playback and still images for all three illustrated services. The user explicitly confirmed video only in the hero and still service images.

- Type detector returned no findings. Checked text/surface colour pairs exceed 4.5:1; the focus-ring colour against the main surface exceeds 3:1.
- Monochrome typography reviewed in Chrome at desktop, 820px tablet and 390px mobile, including the long infrastructure service title. Bold headings, 16px section body copy, warmer panels and monochrome media render without observed overlap or clipping.
- Monochrome edition commit `1f0b1ca` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40895407895 completed successfully. All 11 public pages and the revised stylesheet returned HTTP 200 and byte-matched the export after deployment; the published desktop hero was also verified in Chrome.
- Theme activated and seeded successfully on local WordPress 7.0.2 / PHP 8.3.
- PHP syntax checks passed for theme, plugin, and seed.
- All 11 published review URLs returned HTTP 200.
- Export checker passed all 12 HTML documents including the 404: internal links, assets, anchors, one H1, alt attributes, noindex/review labels, and no leaked localhost/WordPress backend URLs.
- Richer layout reviewed in Chrome at desktop, 820px tablet and 390px mobile. Mobile navigation opens; service detail text wraps correctly. Video playback and pause controls verified in-browser; no console messages observed during review.
- `node scripts/check-motion.mjs` passes lazy loading, pause persistence, off-screen/tab visibility, reduced-motion, data-saver and explicit-play checks. Media inspection confirms silent H.264 video. The design detector reported no deterministic issues in the revised components.
- Server-side checks confirmed native block content and page excerpts, case-study editor support, and both `/shop/` and absolute external Shop URL formats.
- Richer edition commit `6a07cd9` is published: https://github.com/jianwongdesign/techcloud/actions/runs/40857394947 completed successfully. All 11 public pages, all three MP4s, the revised stylesheet and JavaScript returned HTTP 200 and byte-matched the committed export. Published hero and service-video playback also verified in Chrome.
- `.env` is ignored and absent from tracked files.

## Remaining review and release work

Client review of visual direction and copy; approved case-study details; final shop destination and business details; native editor walkthrough on the target CMS; agreed WordPress staging deployment and content migration; final device/accessibility QA, production SEO/indexing, and launch authorization.

Local seed is guarded against non-local execution and repeat overwrites. README documents setup/export. When network sandboxing restricts Python, the exporter accepts `TC_FETCH_DIR` with cached pages/cases JSON and fetched HTML, allowing an offline export after approved curl downloads. No secrets are included in the exported preview.
