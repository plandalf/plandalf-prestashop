<?php

/**
 * @author Plandalf
 * @copyright 2026 Plandalf
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

final class PlandalfElement
{
    public const DEFAULTS = ['host' => 'admin.plandalf.dev', 'mode' => 'live', 'every' => '0'];
    public const EMPTY_ROW = ['kind' => 'button', 'slug' => '', 'label' => 'Buy now', 'place' => 'home', 'open' => 'modal', 'show' => 'inline', 'size' => '', 'timer' => '', 'override' => '', 'product' => ''];
    public const OPTIONS = [
        'kind' => ['button' => 'Buy button', 'checkout' => 'Checkout on the page', 'timer' => 'Deadline timer'],
        'place' => ['home' => 'Home page, in the main content', 'product' => 'Product page, below the buy area', 'footer' => 'Above the footer links', 'cms' => 'Page text, wherever you paste the tag'],
        'open' => ['modal' => 'Centred box', 'slideout' => 'Panel from the side', 'bottom' => 'Sheet from the bottom', 'fullscreen' => 'Full screen'],
        'show' => ['inline' => 'In the page', 'bar' => 'Floating bar', 'banner' => 'Strip at the top of the page'],
        'override' => ['' => 'Use shop setting', 'live' => 'Live', 'test' => 'Test'],
        'mode' => ['live' => 'Live', 'test' => 'Test'],
        'every' => ['0' => 'No', '1' => 'Yes'],
    ];

    /** @param mixed $host */
    public static function validHost($host): bool
    {
        return is_string($host) && strlen($host) <= 253
            && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+plandalf\.dev\z/i', $host);
    }

    /** @param mixed $value */
    public static function slug($value): string
    {
        $value = is_string($value) ? trim($value) : '';
        if (filter_var($value, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $value)) {
            $path = rtrim((string) parse_url($value, PHP_URL_PATH), '/');
            $value = substr($path, strrpos($path, '/') + 1);
        }

        return preg_match('/\A[a-zA-Z0-9_-]+\z/', $value) ? $value : '';
    }

    /** @param array<mixed> $fields */
    public static function error(array $fields): string
    {
        foreach ($fields as $key => $value) {
            if (!is_string($value) || (isset(self::OPTIONS[$key]) && !isset(self::OPTIONS[$key][$value]))) {
                return 'Choose an option from the list.';
            }
        }
        if (isset($fields['host'])) {
            return self::validHost($fields['host']) ? '' : 'Enter a host such as admin.plandalf.dev without a protocol, port or path.';
        }
        if (self::slug($fields['slug']) === '' || ($fields['timer'] !== '' && self::slug($fields['timer']) === '')) {
            return 'Enter a slug using letters, numbers, hyphens or underscores, or paste a Checkout link.';
        }
        if ($fields['kind'] === 'button' && trim($fields['label']) === '') {
            return 'Enter button text.';
        }
        if (!preg_match('/\A(?:[1-9][0-9]{0,9})?\z/', $fields['product'])) {
            return 'Enter a product ID such as 12, or leave it blank for every product.';
        }

        return '';
    }

    /** @param array<string> $row */
    public static function render(array $row, string $mode): string
    {
        if (empty($row['enabled']) || self::error($row)) {
            return '';
        }
        $slug = self::slug($row['slug']);
        $mode = $row['override'] ?: $mode;
        if ($row['kind'] === 'timer') {
            $attrs = ['promo' => $slug, 'frame' => $row['show']];
        } elseif ($row['kind'] === 'checkout') {
            $attrs = ['mount' => $slug, 'mode' => $mode];
        } else {
            $attrs = ['present' => $slug, 'mode' => $mode, 'frame' => $row['open'], 'size' => $row['size'], 'apply-promo' => self::slug($row['timer'])];
        }
        $html = '';
        foreach ($attrs as $key => $value) {
            if ($value !== '') {
                $html .= ' data-plandalf-' . $key . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            }
        }
        if ($row['kind'] === 'button') {
            $html = '<button type="button" class="btn btn-primary"' . $html . '>' . htmlspecialchars($row['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</button>';
        } else {
            $html = '<div' . $html . '></div>';
        }
        // These two places span the whole page, so keep to the theme's content width. A floating timer needs no room.
        if (in_array($row['place'], ['home', 'footer'], true) && ($row['kind'] !== 'timer' || $row['show'] === 'inline')) {
            return '<div class="container my-3' . ($row['kind'] === 'button' ? ' text-center text-xs-center' : '') . '">' . $html . '</div>';
        }

        return $html;
    }
}
