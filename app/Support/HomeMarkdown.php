<?php

namespace App\Support;

// [SK-SEO-009 | 2026-12-19] Homepage ka Markdown roop (Accept: text/markdown par): HTML se bohat kam tokens, AI agents ke liye
class HomeMarkdown
{
    /**
     * @param  iterable<array<string, mixed>>  $schools  HomeService::formatSchoolData() ki rows
     * @param  iterable<string>  $cities
     * @param  iterable<object>  $curriculums  har ek par `name`
     */
    public static function render(iterable $schools, iterable $cities, iterable $curriculums): string
    {
        $lines = [
            '# Find & Compare the Best Schools in Pakistan | SKOOLYST',
            '',
            '> SKOOLYST Pakistan helps parents discover, compare, and connect with schools across Pakistan. Search by name, city, curriculum, school type and ownership. Available in English and Urdu.',
            '',
            '## Search',
            '- Search page (JSON): '.route('search.schools').'?search={text}&location={city}&curriculum={name}',
            '- Browse all schools: '.route('browseSchools.index'),
            '- Compare schools: '.url('/compare'),
            '',
        ];

        $cityList = collect($cities)->filter()->values();
        if ($cityList->isNotEmpty()) {
            $lines[] = '## Cities with listed schools';
            $lines[] = $cityList->implode(', ');
            $lines[] = '';
        }

        $curriculumNames = collect($curriculums)->map(fn ($c) => $c->name ?? null)->filter()->values();
        if ($curriculumNames->isNotEmpty()) {
            $lines[] = '## Curriculums';
            $lines[] = $curriculumNames->implode(', ');
            $lines[] = '';
        }

        $lines[] = '## Recently listed schools';
        $count = 0;
        foreach ($schools as $school) {
            $name = (string) ($school['name'] ?? '');
            $url = (string) ($school['profile_url'] ?? '');
            if ($name === '' || $url === '') {
                continue;
            }

            $details = array_filter([
                $school['location'] ?? null,
                $school['curriculum'] ?? null,
                ! empty($school['rating']) ? 'rating '.$school['rating'].' ('.(int) ($school['review_count'] ?? 0).' reviews)' : null,
            ]);

            $lines[] = '- ['.str_replace(['[', ']'], '', $name).']('.$url.')'.($details ? ': '.implode(', ', $details) : '');
            $count++;
        }
        if ($count === 0) {
            $lines[] = '- No schools listed yet.';
        }

        array_push(
            $lines,
            '',
            '## More',
            '- About: '.url('/about'),
            '- How it works: '.url('/how_it_works'),
            '- Contact: '.url('/contact'),
            '- llms.txt: '.url('/llms.txt'),
            '- Sitemap: '.url('/sitemap.xml'),
            '',
        );

        return implode("\n", $lines);
    }
}
