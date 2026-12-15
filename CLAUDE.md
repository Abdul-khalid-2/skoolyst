# Skoolyst School Directory (Laravel) - CLAUDE.md

## Project at a glance
- Laravel app: school directory + school videos. Branch `master` (live), `main` = sirf backup.
- Blogs, MCQs, Store ab alag apps hain (blog./mcqs./store.skoolyst.com). Is app mein unka code nahi rehna.
- Dusre apps (skoolyst-ads, skoolyst-blogs, skoolyst-documentation, skoolyst_mcqs, social, socialstaging, teachers-resume, skoolyst-store) ko is repo ke kaam mein mat chhedna.
- Purani migrations delete nahi karni; naya DB badlaav sirf Khalid ke kehne par.

## Working rules for Claude
- Har kaam nayi branch par (master ki taaza copy se), main/master par seedha commit nahi. Push tab hi jab Khalid token de.
- Har change par Roman Urdu comment: `[SK-<PREFIX>-NNN | YYYY-MM-DD]` (SEC, PERF, SEO, AGT, TEST, CLEAN). ID kabhi dohrao nahi.
- Commented-out code nahi; purana code hata do (git history mein hai). Koi maloomat apni taraf se mat gharo.
- Naya package sirf wajah ke saath poochkar.

## Change log
| ID | File | Kya badla | Kyun | Verify |
|----|------|-----------|------|--------|
| SK-CLEAN-001 | app/Http/Controllers/CouponUsageController.php, CouponApplicableController.php | Hata diye (khaali stubs) | Shop module alag app hai, koi route/reference nahi | grep: koi reference nahi; php -l ok |
| SK-CLEAN-002 | resources/views/website/layout/app.blade.php | `window.assetBaseUrl` script hata diya | Sirf product-modal.js ke liye tha | grep: koi use nahi; Blade compile test verify nahi hua |
| SK-CLEAN-003 | resources/views/dashboard/index.blade.php | File hata di | Purana static Products/Orders template, kisi view()/route se use nahi | grep: koi reference nahi |
| SK-CLEAN-004 | resources/views/dashboard/videos/dashboard.blade.php | File hata di | `$shops` use karti thi, kahin render nahi hoti | grep: koi reference nahi |
| SK-CLEAN-005 | resources/views/website/school_profile_bk.blade.php | File hata di | Backup copy, koi reference nahi | grep: koi reference nahi |
| SK-CLEAN-006 | app/Enums/InstructionMedium.php | File hata di | Product attribute ke liye tha, kahin use nahi | grep: koi reference nahi |
| SK-CLEAN-007 | app/Models/StudyMaterial.php | `subject_id`, `test_type_id` fillable se hataye | MCQ subject/topic module alag app; DB columns abhi nahi chhede | grep: koi use nahi; php -l ok |
| SK-CLEAN-008 | routes/web.php, DashboardControlle.php, User.php, RolePermissionSeeder.php | `shop-owner` role ka zikr hata diya | Shop module alag app; purani DB role row abhi nahi chhedi | php -l ok; PC par `php artisan test` verify nahi hua |
| SK-CLEAN-009 | app/Http/Middleware/SetNoindexRobotsForAuxiliaryUrls.php, bootstrap/app.php | Middleware ka naam MCQ se badal kar Auxiliary kiya | Kaam sirf video URLs ka hai, naam ghalat tha | php -l ok |
| SK-CLEAN-010 | routes/web.php | Blog/Shop/Quiz ke 410 routes ek chhoti list mein, purane comments aur unused route names hataye | Purane indexed URLs 410 dete rahenge; route names kisi view mein use nahi | php -l ok; `curl.exe -I` verify nahi hua |
| SK-CLEAN-011 | repo root: count, name, mcqs_count, estimated_time_minutes, response.html, reference_book, reference_page (0 byte); default.php, default.php.old.php (Hostinger default page, 2 copies); book_page_1.txt, book_page_2.txt, database_semema.txt, data-structure-file.html | 13 tracked faltu files hata di | 0-byte files shell redirect ki ghalti se bani thin; baqi purane notes/dumps (books/MCQ module jo ab alag app hai). Secrets check: sirf placeholders, asli secret nahi | grep: kisi code/route/config mein file ke taur par reference nahi (sirf column ke naam migrations mein); history mein wapas mil sakti hain
| SK-CLEAN-012 | public/website/blog (17 files), public/website/products (20), public/website/shop (8) | ~12 MB tracked images hata di; Open decisions se is faisle ki line bhi hata di | Khalid ka faisla (2026-12-15): blog/shop/products ab is project ka hisa nahi. Khatra: purane dump mein 3 product rows `https://skoolyst.com/website/products/...` URL rakhti hain, agar store app ye URLs use karti hai to deploy ke baad toot sakti hain | Code mein koi reference nahi (grep). Deploy se pehle `curl.exe -I` se store ki images check karo; verify nahi hua. Wapas lana ho: `git revert <is commit>`
| SK-CLEAN-013 | routes/web.php, resources/views/layoutsd/navigation.blade.php, app/Http/Controllers/ProfileController.php (0 byte), app/Http/Requests/ProfileUpdateRequest.php, resources/views/profile/* (4 files), tests/Feature/ProfileTest.php | 3 `/profile` routes + import hata diye, dead Breeze files hataye, navigation ke 2 links `user_profile.edit` par | ProfileController 86b1f20 (2025-12-05) se 0 byte tha, `route:list`/`route:cache` toot'te the. Asli profile `UserProfileController` (`/user_profile`) hai. Khalid ka faisla (2026-12-15). Account-delete feature ab nahi: chahiye to naya, security ke saath | grep: koi reference nahi; php -l ok; PC par `php artisan route:list`, `view:cache`, `php artisan test` verify nahi hua
| SK-TEST-002 | database/seeders/DemoSchoolsSeeder.php | 8 demo schools ka local-only seeder | Local par testing ke liye (sirf APP_ENV=local, duplicate nahi banta) | php -l ok; PC par seed verify nahi hua |
| SK-SEC-001 | .gitignore | `*.sql` aur `.env.*` (sirf `!.env.example` chhor kar) ignore list mein daale; purani 3 .env lines in mein shamil | DB dump (users/sessions) public repo mein gaya tha; dobara na jaye. Sirf .gitignore se purani history/tracked file nahi hati: uske liye alag step (SK-SEC-002+) | `git check-ignore -v test.sql .env.production .env.example` se verify (neeche dekho)
| SK-SEC-002 | u523741012_skoolyst_real_backup.sql | `git rm --cached`: file git tracking se hata di (local file bachi rahegi) | DB dump (users/sessions) master par tracked tha. History mein (commit b87deac) abhi bhi hai: purge alag step, passwords badalne ke baad | `git ls-files \| grep sql` khaali; purge verify nahi hua
| SK-SEC-003 | database/seeders/RolePermissionSeeder.php | Super admin ka hardcoded `bcrypt('12345678')` hata diya; password `SEED_SUPER_ADMIN_PASSWORD` (.env) se, warna `Str::random(24)` jo seeding par console par ek baar dikhta hai | Kamzor, public repo mein dikhta password: seed hone par koi bhi super-admin ban sakta tha. NOTE: jis DB par pehle ye seeder chala wahan purana password abhi bhi chalega: wo badalna zaroori | php -l ok; PC par seed verify nahi hua. Purane server/live user ka password manually badlo
| SK-SEC-004 | .env.example (naya) | App ki asli env keys ki safe template (khaali/local values) | Naye setup ke liye; secrets git mein na jayen. Sirf wo keys jo config/app mein use hoti hain | `git check-ignore` se ignore nahi hoti; keys ko config se match kiya; PC par fresh `cp .env.example .env` + `php artisan key:generate` verify nahi hua
| SK-SEO-001 | lang/en/login.php, lang/ur/login.php (naye), resources/views/auth/login.blade.php | Login page ke 21 hardcoded English matn `__('login.xxx')` par; Urdu par sirf matn par `text-rtl` (about page jaisa), layout `dir` aur left/right nahi badle | /ur/login Urdu mein dikhana; Khalid ka faisla: layout same rahe | en/ur keys barabar (script se); php -l aur `/ur/login` PC par verify nahi hua
| SK-SEO-002 | app/Console/Commands/GenerateSitemap.php | Sitemap mein English URLs bina `/en` (naya `localizedLocation()`; `pathSuffix()` hata diya), `/how-it-works` ki jagah `/how_it_works` | Live: `/en/how-it-works` 404, `/about` aur `/en/about` dono 200 (duplicate); canonical/hreflang bina /en wale URL par jayenge | grep: purane `/{$locale}/` pattern nahi bache; php -l aur `php artisan sitemap:generate` PC par verify nahi hua

## Open decisions (Khalid ke faisle)
- composer `phpoffice/phpspreadsheet` is app mein kahin use nahi hota (grep). PC par `composer remove phpoffice/phpspreadsheet` chalana hoga (lock file update ke liye).
- about / how_it_works / insights / advertisement-board ke matn mein MCQs/blog/shop ka zikr hai (content, code nahi).
