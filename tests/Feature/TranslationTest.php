<?php

namespace Tests\Feature;

use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_every_text_has_an_english_one(): void
    {
        exec('node '.escapeshellarg(base_path('tools/words.mjs')).' --missing', $missing, $code);
        $this->assertSame([], $missing, 'Add these to lang/en.json');
        $this->assertSame(0, $code);
    }

    public function test_placeholders_match(): void
    {
        foreach (json_decode(file_get_contents(lang_path('en.json')), true) as $ar => $en) {
            preg_match_all('/\{\w+\}|:[a-z]+/', $ar, $a);
            preg_match_all('/\{\w+\}|:[a-z]+/', $en, $b);
            $this->assertEqualsCanonicalizing($a[0], array_unique($b[0]), $ar);
        }
    }

    public function test_english_pages_have_no_arabic_left_except_names(): void
    {
        $this->snapshot();
        $this->withSession(['locale' => 'en']);
        foreach (['/programs', '/board', '/board/study-zone', '/reports', '/families'] as $url) {
            $html = $this->actingAs($this->user('director'))->get($url)->getContent();
            $text = strip_tags(preg_replace('#<script.*?</script>#s', '', $html));
            $text = str_replace(['العربية', 'حداد', 'سمير'], '', $text);
            $this->assertDoesNotMatchRegularExpression('/[\x{0621}-\x{064A}]/u', $text, $url);
        }
    }
}
