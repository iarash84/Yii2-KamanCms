<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

/**
 * Renders the legacy Yii2 LinkPager markup (ul.pagination, prev/next, data-page)
 * so the public list pages keep the same CSS and DOM contract.
 */
final class PublicPagination
{
    private const MAX_BUTTON_COUNT = 10;

    public static function render(array $layout): string
    {
        $pagination = $layout['pagination'] ?? [];
        $pageCount = (int) ($pagination['pageCount'] ?? 1);
        if ($pageCount <= 1) {
            return '';
        }
        $current = max(1, min((int) ($pagination['page'] ?? 1), $pageCount));
        $path = (string) ($layout['path'] ?? '');
        $baseQuery = is_array($layout['query'] ?? null) ? $layout['query'] : [];
        $pageUrl = static function (int $page) use ($path, $baseQuery): string {
            $query = $baseQuery;
            $query['page'] = $page;
            return $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        };
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $begin = max(1, $current - intdiv(self::MAX_BUTTON_COUNT, 2));
        $end = $begin + self::MAX_BUTTON_COUNT - 1;
        if ($end >= $pageCount) {
            $end = $pageCount;
            $begin = max(1, $end - self::MAX_BUTTON_COUNT + 1);
        }

        $html = '<ul class="pagination">';
        if ($current > 1) {
            $html .= '<li class="prev"><a href="' . $escape($pageUrl($current - 1)) . '" data-page="' . ($current - 2) . '">«</a></li>';
        } else {
            $html .= '<li class="prev disabled"><span>«</span></li>';
        }
        for ($number = $begin; $number <= $end; $number++) {
            $active = $number === $current ? ' class="active"' : '';
            $html .= '<li' . $active . '><a href="' . $escape($pageUrl($number)) . '" data-page="' . ($number - 1) . '">' . $number . '</a></li>';
        }
        if ($current < $pageCount) {
            $html .= '<li class="next"><a href="' . $escape($pageUrl($current + 1)) . '" data-page="' . $current . '">»</a></li>';
        } else {
            $html .= '<li class="next disabled"><span>»</span></li>';
        }
        $html .= '</ul>';

        return $html;
    }
}
