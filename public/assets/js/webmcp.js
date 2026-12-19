// [SK-SEO-009 | 2026-12-19] WebMCP: browser ke andar chalne wale AI agents ko `search_schools` tool deta hai.
// Sirf parha jata hai (read-only): wohi public /search JSON endpoint jo homepage search istemal karta hai. Koi login/write nahi.
(function () {
    'use strict';

    var script = document.currentScript;
    var searchUrl = script && script.getAttribute('data-search-url');

    if (!searchUrl || !('modelContext' in navigator) || typeof navigator.modelContext.registerTool !== 'function') {
        return;
    }

    var MAX_RESULTS = 10;

    navigator.modelContext.registerTool({
        name: 'search_schools',
        description: 'Search SKOOLYST for schools in Pakistan. Filter by free text, city, school type, ownership and curriculum. Returns up to ' + MAX_RESULTS + ' matching schools with name, city, curriculum, rating and profile URL.',
        inputSchema: {
            type: 'object',
            properties: {
                search: { type: 'string', maxLength: 200, description: 'Free text: school name, area, or description keywords' },
                location: { type: 'string', maxLength: 120, description: 'City, for example Karachi' },
                type: { type: 'string', maxLength: 50, description: 'School type, for example Boys, Girls, Co-education' },
                ownership: { type: 'string', maxLength: 50, description: 'Ownership, for example Private or Public' },
                curriculum: { type: 'string', maxLength: 50, description: 'Curriculum name, for example Cambridge' }
            }
        },
        annotations: { readOnlyHint: true },
        execute: async function (args) {
            var params = new URLSearchParams();
            ['search', 'location', 'type', 'ownership', 'curriculum'].forEach(function (key) {
                if (args && typeof args[key] === 'string' && args[key].trim() !== '') {
                    params.set(key, args[key].trim());
                }
            });

            var response = await fetch(searchUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!response.ok) {
                return { content: [{ type: 'text', text: 'School search failed (HTTP ' + response.status + ').' }], isError: true };
            }

            var data = await response.json();
            var schools = (data.schools || []).slice(0, MAX_RESULTS).map(function (school) {
                return {
                    name: school.name,
                    city: school.location,
                    curriculum: school.curriculum,
                    type: school.type,
                    rating: school.rating,
                    review_count: school.review_count,
                    profile_url: school.profile_url
                };
            });

            return { content: [{ type: 'text', text: JSON.stringify({ count: schools.length, schools: schools }) }] };
        }
    });
})();
