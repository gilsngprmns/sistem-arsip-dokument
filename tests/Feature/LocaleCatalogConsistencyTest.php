<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleCatalogConsistencyTest extends TestCase
{
    public function test_backend_locale_catalogs_have_matching_keys(): void
    {
        foreach (['auth', 'passwords', 'pagination', 'validation', 'messages'] as $file) {
            $indonesian = require base_path("lang/id/{$file}.php");
            $english = require base_path("lang/en/{$file}.php");

            $indonesianKeys = $this->leafKeys($indonesian);
            $englishKeys = $this->leafKeys($english);

            // Laravel's English starter catalog contains a documentation-only example key.
            if ($file === 'validation') {
                $englishKeys = array_values(array_diff($englishKeys, ['custom.attribute-name.rule-name']));
            }

            $this->assertEqualsCanonicalizing($indonesianKeys, $englishKeys, "Mismatched {$file} translation keys.");
        }
    }

    private function leafKeys(array $catalog, string $prefix = ''): array
    {
        $keys = [];
        foreach ($catalog as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $keys = [...$keys, ...$this->leafKeys($value, $path)];
            } else {
                $keys[] = $path;
            }
        }

        return $keys;
    }
}
