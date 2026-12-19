<div class="dropdown">
    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        {{ strtoupper($currentLocale) }}
    </button>
    <ul class="dropdown-menu">
        @foreach($locales as $localeCode => $properties)
            @if($localeCode !== $currentLocale)
                {{-- [SK-SEO-005 | 2026-12-15] Session redirect nahi raha, is liye English link bina /en (SK-SEO-004 ulta) --}}
                <li>
                    <a class="dropdown-item" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, []) }}">
                        {{ $properties['native'] }}
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</div>