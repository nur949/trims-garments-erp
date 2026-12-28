<?php

namespace App\Services;

use App\Models\Document;

/** Which permission module a document type belongs to. */
class DocumentPolicyMap
{
    public static function module(string $type): string
    {
        $info = Document::meta($type);

        return match (true) {
            $info['export'] => 'exports',
            $info['side'] === 'purchase' => 'purchases',
            default => 'sales',
        };
    }
}
