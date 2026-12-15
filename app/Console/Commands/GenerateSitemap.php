<?php

namespace App\Console\Commands;

use App\Enums\ActiveStatus;
use App\Enums\SchoolVisibility;
use App\Models\Announcement;
use App\Models\School;
use App\Models\Video;
use App\Models\VideoCategory;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate the sitemap.xml file for the website';

    public function handle(): int
    {
        $this->info('Generating sitemap...');

        $base = rtrim((string) (config('app.url') ?: 'https://www.skoolyst.com'), '/');
        $locales = array_keys(config('laravellocalization.supportedLocales', ['en' => []]));

        $sitemap = Sitemap::create();

        $staticPrefixPaths = [
            '/'                                  => 1.0,
            '/all/schools'                       => 0.9,
            '/compare'                           => 0.7,
            '/videos'                            => 0.7,
            '/testimonials'                      => 0.6,
            // [SK-SEO-002 | 2026-12-15] Asli route '/how_it_works' hai; '/how-it-works' live par 404 deta tha.
            '/how_it_works'                      => 0.6,
            '/about'                             => 0.6,
            '/contact'                           => 0.5,
            '/insights/digital-transformation'   => 0.6,
            '/insights/school-community'         => 0.6,
            '/insights/school-marketing'         => 0.6,
        ];

        foreach ($locales as $locale) {
            foreach ($staticPrefixPaths as $path => $priority) {
                $sitemap->add(
                    // [SK-SEO-002 | 2026-12-15] Default locale (en) ke URL bina /en ke: hreflang/canonical se match.
                    $this->makeUrl($this->localizedLocation($base, $locale, $path), null, $priority)
                );
            }
        }

        // City landing pages — high-intent SEO URLs for "schools in Karachi" etc.
        $cities = School::query()
            ->where('status', ActiveStatus::Active)
            ->where('visibility', SchoolVisibility::Public)
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        foreach ($locales as $locale) {
            foreach ($cities as $city) {
                $sitemap->add(
                    $this->makeUrl(
                        $this->localizedLocation($base, $locale, '/all/schools?location='.rawurlencode($city)),
                        null,
                        0.75
                    )
                );
            }
        }

        // Individual school profile pages
        $schools = School::query()
            ->where('status', ActiveStatus::Active)
            ->where('visibility', SchoolVisibility::Public)
            ->get(['uuid', 'slug', 'updated_at']);

        foreach ($locales as $locale) {
            foreach ($schools as $school) {
                $identifier = $school->slug ?? $school->uuid;
                $sitemap->add(
                    $this->makeUrl(
                        $this->localizedLocation($base, $locale, "/school/profile/{$identifier}"),
                        $school->updated_at,
                        0.8
                    )
                );
            }
        }

        $categories = VideoCategory::query()
            ->where('status', 'active')
            ->withCount([
                'videos' => function ($q) {
                    $q->published()->approved();
                },
            ])
            ->having('videos_count', '>', 0)
            ->get(['id', 'slug', 'updated_at']);

        foreach ($locales as $locale) {
            foreach ($categories as $category) {
                $sitemap->add(
                    $this->makeUrl($this->localizedLocation($base, $locale, "/videos/category/{$category->slug}"), $category->updated_at)
                );
            }
        }

        $videos = Video::query()
            ->published()
            ->approved()
            ->get(['slug', 'updated_at']);

        foreach ($locales as $locale) {
            foreach ($videos as $video) {
                $sitemap->add(
                    $this->makeUrl($this->localizedLocation($base, $locale, "/videos/{$video->slug}"), $video->updated_at)
                );
            }
        }

        // Published school announcements
        $announcements = Announcement::query()
            ->published()
            ->get(['uuid', 'updated_at']);

        foreach ($locales as $locale) {
            foreach ($announcements as $announcement) {
                $sitemap->add(
                    $this->makeUrl(
                        $this->localizedLocation($base, $locale, "/announcement/{$announcement->uuid}"),
                        $announcement->updated_at,
                        0.5
                    )
                );
            }
        }

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('✅ Sitemap generated successfully at public/sitemap.xml');

        return self::SUCCESS;
    }

    // [SK-SEO-002 | 2026-12-15] Pehle sab URLs /{locale}/... the (en bhi), jabke hideDefaultLocaleInURL=true par
    // asli English URL bina /en ke hai. Ab default locale bina prefix, baqi (ur) /ur/... ke saath.
    private function localizedLocation(string $base, string $locale, string $path): string
    {
        $path = ($path === '/' || $path === '') ? '' : '/'.ltrim($path, '/');

        $hidePrefix = config('laravellocalization.hideDefaultLocaleInURL', false)
            && $locale === config('app.locale');

        if ($hidePrefix) {
            return $path === '' ? $base.'/' : $base.$path;
        }

        return "{$base}/{$locale}{$path}";
    }

    private function makeUrl(string $location, $lastMod = null, float $priority = 0.6): Url
    {
        $u = Url::create($location)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
            ->setPriority($priority);

        if ($lastMod) {
            $u->setLastModificationDate($lastMod);
        }

        return $u;
    }
}
