<?php

namespace Tests\Feature\Localization;

use Tests\TestCase;

class TranslationsExhaustiveTest extends TestCase
{
    public function test_ar_and_en_messages_have_identical_keys(): void
    {
        $this->assertIdenticalKeys('messages.php');
    }

    public function test_ar_and_en_enums_have_identical_keys(): void
    {
        $this->assertIdenticalKeys('enums.php');
    }

    public function test_ar_and_en_http_have_identical_keys(): void
    {
        $this->assertIdenticalKeys('http.php');
    }

    public function test_ar_and_en_validation_have_identical_keys(): void
    {
        $this->assertIdenticalKeys('validation.php');
    }

    public function test_every_ar_message_is_translated(): void
    {
        $ar = $this->flatten(require base_path('lang/ar/messages.php'));

        foreach ($ar as $key) {
            $value = __('messages.'.$key, [], 'ar');
            $this->assertNotSame('messages.'.$key, $value, "Missing ar: messages.$key");
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $value,
                "Not Arabic: messages.$key = $value");
        }
    }

    public function test_every_en_message_is_translated(): void
    {
        $en = $this->flatten(require base_path('lang/en/messages.php'));

        foreach ($en as $key) {
            $value = __('messages.'.$key, [], 'en');
            $this->assertNotSame('messages.'.$key, $value, "Missing en: messages.$key");
            $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $value,
                "Arabic in en: messages.$key = $value");
        }
    }

    public function test_every_ar_enum_is_arabic(): void
    {
        $enums = require base_path('lang/ar/enums.php');

        foreach ($this->flatten($enums) as $key) {
            $value = __('enums.'.$key, [], 'ar');
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $value,
                "enums.$key not Arabic: $value");
        }
    }

    private function assertIdenticalKeys(string $file): void
    {
        $ar = $this->flatten(require base_path('lang/ar/'.$file));
        $en = $this->flatten(require base_path('lang/en/'.$file));

        $this->assertEmpty(array_diff($ar, $en), 'Keys only in ar: '.json_encode(array_values(array_diff($ar, $en))));
        $this->assertEmpty(array_diff($en, $ar), 'Keys only in en: '.json_encode(array_values(array_diff($en, $ar))));
    }

    /**
     * @param  array<mixed>  $arr
     * @return list<string>
     */
    private function flatten(array $arr, string $prefix = ''): array
    {
        $out = [];

        foreach ($arr as $k => $v) {
            $key = $prefix ? "$prefix.$k" : (string) $k;

            if (is_array($v)) {
                $out = array_merge($out, $this->flatten($v, $key));
            } else {
                $out[] = $key;
            }
        }

        return $out;
    }
}
