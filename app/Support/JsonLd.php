<?php

namespace App\Support;

// [SK-SEC-018 | 2026-12-19] JSON-LD (<script type="application/ld+json">) ke liye wahid encoder.
// JSON_UNESCAPED_SLASHES ke saath `</script>` wali value script se bahar nikal sakti thi;
// JSON_HEX_TAG `<` aur `>` ko \u003C / \u003E bana deta hai, to script band nahi ho sakta.
class JsonLd
{
    public static function encode(mixed $data): string
    {
        // [SK-SEC-018 | 2026-12-19] kharab UTF-8 par page 500 na ho (pehle json_encode false deta tha): bytes badal kar chhor do
        $json = json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return $json === false ? '{}' : $json;
    }
}
