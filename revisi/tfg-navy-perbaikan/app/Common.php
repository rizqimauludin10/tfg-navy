<?php

/**
 * Fungsi bantu global aplikasi TFG.
 */

if (!function_exists('js_value')) {
    /**
     * Ubah nilai PHP jadi literal JavaScript yang aman ditaruh di dalam <script>.
     */
    function js_value($value): string
    {
        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}

if (!function_exists('js_attr')) {
    /**
     * Sama seperti js_value(), tapi untuk atribut HTML, misal onclick="fn(<?= js_attr($nama) ?>)".
     */
    function js_attr($value): string
    {
        return htmlspecialchars(js_value($value), ENT_QUOTES, 'UTF-8');
    }
}
