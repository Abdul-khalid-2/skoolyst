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
| SK-CLEAN-013 | routes/web.php, resources/views/layouts/navigation.blade.php, app/Http/Controllers/ProfileController.php (0 byte), app/Http/Requests/ProfileUpdateRequest.php, resources/views/profile/* (4 files), tests/Feature/ProfileTest.php | 3 `/profile` routes + import hata diye, dead Breeze files hataye, navigation ke 2 links `user_profile.edit` par | ProfileController 86b1f20 (2025-12-05) se 0 byte tha, `route:list`/`route:cache` toot'te the. Asli profile `UserProfileController` (`/user_profile`) hai. Khalid ka faisla (2026-12-15). Account-delete feature ab nahi: chahiye to naya, security ke saath | grep: koi reference nahi; php -l ok; PC par `route:list` aur `view:cache` pass, server par `route:list` pass; sirf `php artisan test` verify nahi hua (wajah ab maloom: sqlite mein `ALTER TABLE ... MODIFY` MySQL ka syntax hai, master par pehle se)
| SK-CLEAN-014 | readseo.md, laravel-project-rules.md (repo root, hata diye) | 2 purani docs hataiin; `integrate_login_with_gmail.md` rakhi | readseo.md Sept 2026 ki purani SEO doc thi (/en aur mcq wali baatein badal chuki), laravel-project-rules.md generic Laravel 10/11 AI-rules thi jabke app Laravel 12 hai; asli record ab CLAUDE.md hai. Khalid ka faisla (2026-12-16) | grep: app/routes/config/resources/database/tests aur poore repo mein koi reference nahi; file git history mein rehti hai |
| SK-CLEAN-015 | .env.example | Optional keys `ADS_CACHE_TTL=30`, `ADS_TIMEOUT=20`, `SKOOLYST_EMAIL_TIMEOUT=30` add kiye | In teeno ke `env()` config/ads.php aur config/skoolyst_email.php mein hain par .env.example mein nahi the; values config ke asli defaults hain | grep se config mein teeno `env()` dekhe; file ka diff dekha; PC par verify nahi hua |
| SK-CLEAN-016 | resources/views/welcome.blade.php, resources/views/website/insights/index.blade.php (dono hata diye), app/Http/Controllers/Website/AboutController.php, routes/web.php | Do orphan views, web `AboutController::insights()` aur commented `/insights` route hataye; `AboutService::getInsightsPage()` rakha (API `/insights` use karti hai) | Dono views kahin render nahi hoti thin; SK-SEO-007 ka insights meta bekar tha. Khatra kam: wapas lana ho to `git revert` | grep: views aur web method ka koi reference nahi; php -l, route:list, view:cache verify nahi hua |
| SK-TEST-001 | tests/TestCase.php | Test se pehle DB sqlite :memory: ka guard | Cached config ki wajah se test ne asli DB mita diya tha | php -l ok; PC `php artisan test`: 37 pass (2026-12-17) |
| SK-TEST-002 | database/seeders/DemoSchoolsSeeder.php | 8 demo schools ka local-only seeder | Local par testing ke liye (sirf APP_ENV=local, duplicate nahi banta) | php -l ok; PC par seed verify nahi hua |
| SK-TEST-003 | database/migrations/2026_06_09_100000_change_admission_fees_to_string_on_schools_table.php, 2026_05_13_100004_convert_branch_school_type_values_to_gender_slugs.php | Raw MySQL `ALTER TABLE ... MODIFY` (up) ki jagah Laravel `->change()` | sqlite :memory: par migration ruk jati thi, is liye tests fail the. Khalid ka faisla B (2026-12-16). Jahan ye migrations chal chuki hain wahan dobara nahi chalengi | sandbox (PHP 8.3.6, sqlite) `php artisan test`: migrations chal gayin |
| SK-TEST-004 | database/migrations/2026_09_29_131004_drop_foreign_keys_before_module_removal.php | Sirf sqlite par `videos_shop_id_status_index` pehle hatao | sqlite index wala column nahi hata sakta. MySQL ka raasta waisa hi | sandbox `php artisan test` |
| SK-TEST-005 | tests/TestCase.php, tests/Feature/Auth/AuthenticationTest.php, tests/Feature/Auth/RegistrationTest.php | `withoutVite()`; redirect `website.home`; register test mein spam token aur gmail.com | Tests Breeze ke default the, app ke asli behaviour se alag. Register test ko DNS (internet) chahiye | sandbox: 16 pass; PC par register test bhi pass (37 pass total) |
| SK-TEST-006 | resources/views/website/layout/app.blade.php | Line 44 ka HTML comment (jis mein `@push("meta")` likha tha) Blade comment `{{-- --}}` bana diya | HTML comment ke andar bhi Blade directive compile hota hai, `@endpush` na hone se output buffer khula reh jata tha; login, register aur home ke 3 tests "risky" the | sandbox `php artisan test`: 19 pass, 0 risky; register test DNS na hone se wahan fail (PC par: 20 pass, 0 risky; ab 37 pass) |
| SK-SEC-001 | .gitignore | `*.sql` aur `.env.*` (sirf `!.env.example` chhor kar) ignore list mein daale; purani 3 .env lines in mein shamil | DB dump (users/sessions) public repo mein gaya tha; dobara na jaye. Sirf .gitignore se purani history/tracked file nahi hati: uske liye alag step (SK-SEC-002+) | `git check-ignore -v test.sql .env.production .env.example` se verify (neeche dekho)
| SK-SEC-002 | u523741012_skoolyst_real_backup.sql | `git rm --cached`: file git tracking se hata di (local file bachi rahegi) | DB dump (users/sessions) master par tracked tha. History mein (commit b87deac) abhi bhi hai: purge alag step, passwords badalne ke baad | `git ls-files \| grep sql` khaali; purge verify nahi hua
| SK-SEC-003 | database/seeders/RolePermissionSeeder.php | Super admin ka hardcoded `bcrypt('12345678')` hata diya; password `SEED_SUPER_ADMIN_PASSWORD` (.env) se, warna `Str::random(24)` jo seeding par console par ek baar dikhta hai | Kamzor, public repo mein dikhta password: seed hone par koi bhi super-admin ban sakta tha. NOTE: jis DB par pehle ye seeder chala wahan purana password abhi bhi chalega: wo badalna zaroori | php -l ok; PC par seed verify nahi hua. Purane server/live user ka password manually badlo
| SK-SEC-004 | .env.example (naya) | App ki asli env keys ki safe template (khaali/local values) | Naye setup ke liye; secrets git mein na jayen. Sirf wo keys jo config/app mein use hoti hain | `git check-ignore` se ignore nahi hoti; keys ko config se match kiya; PC par fresh `cp .env.example .env` + `php artisan key:generate` verify nahi hua
| SK-SEO-001 | lang/en/login.php, lang/ur/login.php (naye), resources/views/auth/login.blade.php | Login page ke 21 hardcoded English matn `__('login.xxx')` par; Urdu par sirf matn par `text-rtl` (about page jaisa), layout `dir` aur left/right nahi badle | /ur/login Urdu mein dikhana; Khalid ka faisla: layout same rahe | en/ur keys barabar (script se); php -l aur `/ur/login` PC par verify nahi hua
| SK-SEO-002 | app/Console/Commands/GenerateSitemap.php | Sitemap mein English URLs bina `/en` (naya `localizedLocation()`; `pathSuffix()` hata diya), `/how-it-works` ki jagah `/how_it_works` | Live: `/en/how-it-works` 404, `/about` aur `/en/about` dono 200 (duplicate); canonical/hreflang bina /en wale URL par jayenge | grep: purane `/{$locale}/` pattern nahi bache; `php artisan sitemap:generate` PC par pass: 46 URLs, `/en/` wale 0 (host http://localhost = local APP_URL)
| SK-SEO-003 | resources/views/website/layout/app.blade.php, resources/views/website/browse-schools/partials/seo-meta.blade.php, resources/views/website/school_profile.blade.php, resources/views/components/language-switcher.blade.php | `getLocalizedURL(..., [], true)` ka 4th param `true` hata diya: hreflang en/ur/x-default aur language switcher ab English ke liye bina `/en` URL dete hain. Canonical (`url()->current()`) nahi badla | `/en` majboor hone se hreflang/switcher aise URL par jate the jo sitemap/canonical ke khilaf the (hideDefaultLocaleInURL=true, English ka asli URL bina `/en`) | grep: koi forced `true` nahi bacha; PC par curl (127.0.0.1:8000, SK-SEO-006 ke baad): /, /about, /how_it_works, /compare, /videos, /all/schools, /insights/school-marketing, /ur/about par title/description/canonical = 1, hreflang = 3 |
| SK-SEO-004 | resources/views/components/language-switcher.blade.php | Switcher ke `getLocalizedURL` mein 4th param `true` wapas (SK-SEO-003 ka sirf switcher wala hissa ulta; hreflang wale 3 views bina `/en` hi rahe) | SK-SEO-003 ke baad ur se en badalna kaam nahi karta tha: `LocaleSessionRedirect` (bootstrap/app.php global + route group) bina-prefix URL par session ke locale `ur` par 302 redirect karta hai (mcamara v2.4.0 source se dekha). `/en/...` link session ko en kar deta hai. Asli hal seo-locale-redirect (step 2) mein, Khalid ke faisle ke saath | mcamara v2.4.0 source parha; browser mein en<->ur verify nahi hua; curl: /ur/about par hreflang = 3, canonical = 1 |
| SK-SEO-005 | bootstrap/app.php, resources/views/components/language-switcher.blade.php, resources/views/website/layout/footer.blade.php | `LocaleSessionRedirect` global middleware se hata diya aur alias `localeSessionRedirect` hata diya; alias `localizationRedirect` ab `LaravelLocalizationRedirectFilter` (mcamara v2.4.0 ka asli redirect: `/en/...` se bina `/en` par, library ka code 302 hai). Switcher mein forced `/en` dobara hata (SK-SEO-004 ulta). Footer About link `url('/about')` se `route('about')` | Duplicate `/en/...` URLs khatam karne ke liye (hideDefaultLocaleInURL=true); ab sirf URL locale tay karta hai, session ya Accept-Language se auto redirect nahi. Alias pehle ghalat class se juda tha | mcamara v2.4.0 source parha, grep se hardcoded links dekhe; PC par curl: /en, /en/about, /en/how_it_works, /en/login => 302 bina /en par; /about, /ur, /ur/about, /ur/how_it_works => 200; canonical aur hreflang theek; verify nahi hua: browser mein footer About link Urdu page par aur logout ke baad home English |
| SK-SEO-006 | resources/views/website/layout/app.blade.php, website/school_profile.blade.php, website/browse-schools/partials/seo-meta.blade.php, website/about, how_it_works, insights/{school-marketing,digital-transformation,school-community}, videos/show, errors/404, errors/410, app/Http/Controllers/Website/VideoWebsiteController.php, resources/views/auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php, resources/views/layouts/guest.blade.php, lang/en|ur/login.php, lang/en|ur/meta.php (naye) | (1) Layout ka hreflang `@unless($pageSetsOwnCanonical)` se bahar (hamesha ek jagah se); school_profile aur seo-meta partial ke apne duplicate hreflang hata diye. (2) about, how_it_works, insights x3, videos/show, errors/404, errors/410 ke `@php` mein `pageSetsOwnMeta` + `pageSetsOwnCanonical`; videos/index ke liye controller mein `pageSetsOwnMeta => true` (canonical flag pehle se tha). (3) Auth pages par unique title aur `noindex,follow`: login/register `@push('meta')` + `pageSetsOwnMeta` (canonical layout se), forgot-password/reset-password (standalone HTML; dono ka title ek jaisa tha) aur confirm-password/verify-email (guest layout, `$title` slot + noindex layout mein, ye layout sirf in do pages par use hota hai). Titles: lang/*/login.php `meta_title` aur lang/*/meta.php | Compare/videos par hreflang gayab tha (hreflang canonical ke `@unless` ke andar tha); about/how_it_works/insights/videos par layout ka generic aur page ka apna title/description/og dono nikalte the. Side effect (jaan-boojh kar): contact, testimonials/index aur announcement_show par pehle canonical flag ki wajah se hreflang nahi aata tha, ab aayega; errors/404 aur 410 par bhi hreflang aayega (inpar layout ka canonical band hai, noindex page par bekar). Auth pages ka description/og nahi: noindex hain. Auth titles ka Urdu matn mera likha hua hai, Khalid se review baqi | PC par `view:cache` pass; curl: /, /about, /how_it_works, /compare, /videos, /all/schools, /insights/school-marketing, /ur/about par title/description/canonical = 1, hreflang = 3 (compare aur videos par bhi); /login, /register, /ur/login, /forgot-password, /reset-password/abc par noindex = 1 aur unique title; verify nahi hua: /verify-email aur /confirm-password ka title/noindex (login ke baad), /compare par noindex baseline se tha (controller ki shart nahi dekhi), browser mein POST forms, `php artisan test` (sqlite MODIFY error) |
| SK-SEO-007 | resources/views/website/{privacy,terms,advertisements_list}.blade.php, website/profile/{show,edit}.blade.php | privacy, terms par `@push('meta')` se unique title/description/canonical/og (`$pageSetsOwnMeta` + `$pageSetsOwnCanonical`, hardcoded English jaise about page; `twitter:site` nahi dala); advertisements_list (event ke naam wala title) aur website/profile/show+edit par unique title + `noindex,follow` (canonical layout se) | In pages par layout ka homepage wala generic title/description aata tha; event list sitemap mein nahi, profile login ke baad ke pages hain | Blade @push/@endpush ginti dekhi; sandbox mein php nahi: `view:cache` aur curl PC par verify nahi hua; dashboard/profile/* (x-app-layout) ka noindex dekha nahi |
| SK-SEO-008 | public/robots.txt, public/llms.txt (naya) | robots.txt se 5 purane `/*/mcq/...` Disallow rules hataye; `llms.txt` naya (sirf repo se verify hui baatein: site ka naam, public routes, en/ur prefix, sitemap link; phone/email/social/counts nahi). Auth URLs par robots.txt mein Disallow nahi lagaya (faisla A: sirf `noindex,follow`, taake crawler tag dekh sake) | MCQs ab alag app (mcqs.skoolyst.com) hai; `llms.txt` pehle tha hi nahi (local `/llms.txt` 404) | `git diff` se verify (sirf 5 lines hati); PR #19 se master mein merge; server par pull hone ke baad live `/robots.txt` aur `/llms.txt` curl se verify nahi hua; server `APP_URL=https://skoolyst.com` (Khalid ne bataya) robots Sitemap host se mel khata hai |
| SK-SEC-005 | app/Policies/SchoolPolicy.php, SchoolController.php, StoreSchoolRequest.php, UpdateSchoolRequest.php, dashboard/schooles/show.blade.php, tests/Feature/SchoolPolicyTest.php | School policy: school-admin sirf apna school view/update; create/delete sirf super-admin; ghalat `route('schools')` ko `schools.index`; status/visibility sirf super-admin (UpdateSchoolRequest, schooles/edit.blade.php, enum compare theek) | IDOR: koi bhi school-admin kisi bhi school ko dekh/badal/delete kar sakta tha | sandbox `php artisan test`: 25 pass, 1 fail (register, DNS); PC `php artisan test`: 26 pass |
| SK-SEC-006 | app/Http/Controllers/BranchController.php, tests/Feature/BranchAccessTest.php | Branch ke saare 13 methods mein `Gate::authorize` (view/update, SchoolPolicy se, try/catch se pehle); `destroy` mein "sirf ek branch" check images mitane se pehle; images `website` disk se delete | School-admin doosre school ki branches/images dekh-badal-mita sakta tha; delete mana ho tab bhi image records ud jate the; files ghalat disk dekhne se server par reh jati thin | sandbox `php artisan test`: 31 pass, 1 fail (register, DNS); BranchAccessTest 6/6 pass, purane controller par 4 fail; PC `php artisan test`: 32 pass
| SK-SEC-007 | app/Policies/EventPolicy.php, EventController.php, routes/web.php, tests/Feature/EventAccessTest.php | Events par ownership check, branch usi school ki ho, `/api/schools/{school}/branches` par check | school-admin doosre school ke events dekh/badal/delete kar sakta tha | sandbox `php artisan test`: 36 pass, 1 fail (register, DNS); PC `php artisan test`: 37 pass |
| SK-SEC-008 | app/Http/Requests/UpdateSchoolRequest.php, app/Services/AdminSchoolService.php, dashboard/schooles/edit.blade.php, tests/Feature/SchoolWithoutUserTest.php | Jis school ka user nahi, uske liye `password` lazmi; `default123` fallback hata diya; edit blade mein `$user?->name` / `$user?->email` | Bina user wale school ka edit page 500 deta tha; bina password ke update `default123` wala school-admin bana deta tha | sandbox: SchoolWithoutUserTest 3/3 pass, purane code par 2 fail; PC par chalana baqi

## Open decisions (Khalid ke faisle)
- composer `phpoffice/phpspreadsheet` is app mein kahin use nahi hota (grep). PC par `composer remove phpoffice/phpspreadsheet` chalana hoga (lock file update ke liye).
- about / how_it_works / insights / advertisement-board ke matn mein MCQs/blog/shop ka zikr hai (content, code nahi).
- SQL dump ka purge plan (abhi sirf plan, kuch purge nahi hua): public git history mein dump (users/sessions, commit b87deac) ab bhi maujood hai. Tarteeb zaroori hai: (1) live admin/user passwords badalna, `superadmin@skoolyst.com` (purane seeder ka) samet; (2) live `sessions` table saaf karna; (3) phir `git filter-repo`; force push sirf Khalid ke saaf "ok" aur naye chhoti-expiry token ke baad. Is se pehle koi purge nahi.
- privacy/terms par personal email dikhta hai aur 'Last Updated' `now()` se banta hai (har din aaj ki tareekh): content ka faisla Khalid ka, abhi nahi chhede.

## Task checklist (2026-12-17)
Nishan: `[x]` ho gaya | `[ ]` baqi | `[~]` adha | ~~kata hua~~ = reject / nahi karna | `(deferred)` = Khalid ne abhi rok diya.
Agle IDs: SEC-009, TEST-007, CLEAN-017, SEO-009. Naye points (E: 8-12) Khalid ke kehne par maujooda points ke baad.

### A. Ho chuka
- [x] PR #13-#25 merge; PR #25 = SK-TEST-006 (layout `@push` fix)
- [x] 3 risky tests ki wajah mili aur theek hue
- [x] SK-SEC-001..004: `.gitignore`, SQL file tracking se hatai, seeder ka hardcoded password, `.env.example`
- [x] SK-SEO-001..008 aur SK-CLEAN-001..016 (Change log dekhein)
- [x] `feature/ad-engine-integration` ka jaiza mukammal (merge nahi karni, section B)
- [x] SK-SEC-005 (PR #26): `SchoolPolicy`, SchoolController par ownership, status/visibility sirf super-admin
- [x] SK-SEC-006 (PR #27): BranchController ke saare methods par `Gate::authorize`
- [x] SK-SEC-007 (PR #28): `EventPolicy`, events par ownership, `/api/schools/{school}/branches` par check
- [x] PC par `php artisan test`: 37 pass

### B. Reject / nahi karna
- ~~`feature/ad-engine-integration` ko master mein merge karna~~ (master ka ad system naya hai; merge se koi content nahi aata; branch GitHub par maujood rahe)
- ~~Blogs, products/shops, MCQs ka code is app mein wapas lana~~ (ye alag apps hain)
- ~~Server par `route:cache` / `config:cache` / `optimize`~~ (routes mein closures); local par bhi nahi
- ~~Server par `migrate` bina Khalid ke kehne ke~~ (pehle `--pretend`)
- ~~Server ke untracked folders (`public/website/school/`, `skoolyst-store/`) aur gitlinks chherna~~

### C. Baqi kaam (is order mein)
1. Security: ownership checks, method-by-method (har ek ke saath test)
   - [ ] AnnouncementController (SK-SEC-009)
   - [ ] ReviewController
   - [ ] UserController (school_id badalne ka rasta bhi dekhna)
   - [ ] VideoController aur VideoCategoryController (`Gate::authorize` ki lines abhi commented-out hain)
   - [ ] SchoolImageGalleryController (routes `routes/web.php` mein commented-out hain, abhi reachable nahi)
   - [ ] PageController
   - [ ] ContactInquiryController
   - [x] `AdminSchoolService.php:321`: school ka user bina password ke `default123` se banta hai (SK-SEC-008, sath mein edit page 500)
2. Security baqi
   - [~] Public forms: sirf `/schools/register` par `throttle:5,10` + `RejectSpamBots`; reviews, contact-inquiry, comments, testimonials par nahi
   - [ ] `{!! !!}` ki 48 jagahein review
   - [ ] `/ads-debug/{placement}` aur `/email-debug` (`routes/web.php:219,222`, TODO remove)
   - [~] Headers: `nosniff` aur `X-Frame-Options` maujood (`public/.htaccess`); CSP nahi
3. [ ] Speed: pehle naapo, phir theek karo
4. Cleanup
   - [ ] `phpoffice/phpspreadsheet` (`composer.json:17`, kahin use nahi)
   - [ ] `localeCookieRedirect` alias (`bootstrap/app.php:34`)
   - [ ] Typo `DashboardControlle` (file, class, `routes/web.php`)
   - [ ] `AdminTestimonialController.php` mein class ka naam `TestimonialController`
   - [ ] `layouts/app.blade.php:60`: HTML comment ke andar `@stack` (code mein maujood)
   - [ ] `dashboard/users/show.blade.php:320`: HTML comment ke andar `@if` (code mein maujood)
5. CLAUDE.md rows
   - [x] SEC-005/006/007 aur TEST-001/005/006 ka PC verify
   - [ ] CLEAN-016: `view:cache` / `route:list` verify baqi
6. [ ] Urdu localization: register, forgot/reset password, verify email, confirm password, `lang/ur/auth.php`, nav/footer (pehle sirf list)
7. [ ] Search Console data (Khalid tab mein paste karenge jab kaha jaye)

### D. Khalid ke karne ke / yaad dihani
- [ ] Naya GitHub token banana; chat mein paste hua purana revoke karna
- [ ] Live admin passwords badalna (superadmin samet), phir `sessions` saaf, phir history purge (commit `b87deac`) sirf Khalid ke "ok" se
- [ ] JSON-LD `sameAs` aur `twitter:site` links confirm
- [ ] privacy/terms: personal email aur `now()` wali "Last Updated"
- [ ] Verify baqi: noindex (advertisements_list, profile show/edit, verify-email, confirm-password), POST forms browser mein, server par `robots.txt`/`llms.txt` aur sitemap scheduler

### E. Naye points (maujooda points ke baad)
8. [ ] WhatsApp button ke clicks store karna (DB table: migration sirf Khalid ke kehne par; server par pehle `--pretend`)
9. [ ] School compare ka 500 error: pehle wajah dhoondna (code/log se), phir theek karna
10. [ ] Compare mein max 4 schools
11. [ ] https://skoolyst.com/compare ka UI behtar karna
12. [ ] (deferred) `publish_date` aur school-admin ka `active` karna: Khalid ka faisla abhi na chherna
