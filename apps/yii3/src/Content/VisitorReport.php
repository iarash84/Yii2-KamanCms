<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Yiisoft\Db\Connection\ConnectionInterface;

/** Same visitor dashboard aggregation contract as Yii2 VisitorReport, without personal data. */
final class VisitorReport
{
    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    public function dashboard(int $days = 30): array
    {
        $days = max(7, min(90, $days));
        $today = gmdate('Y-m-d');
        $start = gmdate('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $previousStart = gmdate('Y-m-d', strtotime('-' . (($days * 2) - 1) . ' days'));
        $previousEnd = gmdate('Y-m-d', strtotime('-' . $days . ' days'));

        $totals = $this->totals($start, $today);
        $previous = $this->totals($previousStart, $previousEnd);
        $totals['inquiries'] = $this->inquiryCount($start, $today);
        $previous['inquiries'] = $this->inquiryCount($previousStart, $previousEnd);
        $totals['inquiry_rate'] = $totals['visitors'] > 0
            ? round(($totals['inquiries'] / $totals['visitors']) * 100, 1)
            : 0.0;
        $daily = $this->db->createCommand(
            'SELECT visit_date, page_views, visitors FROM {{%visitor_daily}} '
            . "WHERE visit_date BETWEEN :start AND :today ORDER BY visit_date ASC",
            [':start' => $start, ':today' => $today],
        )->queryAll();
        $countries = $this->db->createCommand(
            'SELECT country_code, SUM(page_views) AS page_views, SUM(visitors) AS visitors '
            . 'FROM {{%visitor_country_daily}} WHERE visit_date BETWEEN :start AND :today '
            . 'GROUP BY country_code ORDER BY page_views DESC LIMIT 8',
            [':start' => $start, ':today' => $today],
        )->queryAll();
        $pages = $this->db->createCommand(
            'SELECT path, SUM(page_views) AS page_views, SUM(visitors) AS visitors '
            . 'FROM {{%visitor_page_daily}} WHERE visit_date BETWEEN :start AND :today '
            . 'GROUP BY path ORDER BY page_views DESC LIMIT 8',
            [':start' => $start, ':today' => $today],
        )->queryAll();

        return [
            'days' => $days,
            'totals' => $totals,
            'trend' => [
                'page_views' => $this->trend($totals['page_views'], $previous['page_views']),
                'visitors' => $this->trend($totals['visitors'], $previous['visitors']),
                'inquiries' => $this->trend($totals['inquiries'], $previous['inquiries']),
            ],
            'daily' => $daily,
            'countries' => $countries,
            'pages' => $pages,
        ];
    }

    private function totals(string $start, string $end): array
    {
        $row = $this->db->createCommand(
            'SELECT COALESCE(SUM(page_views), 0) AS page_views, COALESCE(SUM(visitors), 0) AS visitors '
            . 'FROM {{%visitor_daily}} WHERE visit_date BETWEEN :start AND :end',
            [':start' => $start, ':end' => $end],
        )->queryOne();
        return ['page_views' => (int) ($row['page_views'] ?? 0), 'visitors' => (int) ($row['visitors'] ?? 0)];
    }

    private function inquiryCount(string $start, string $end): int
    {
        $count = 0;
        foreach (['contact_submission', 'order_submission'] as $table) {
            $row = $this->db->createCommand(
                'SELECT COUNT(*) AS total FROM {{%' . $table . '}} WHERE created_at BETWEEN :start AND :end',
                [':start' => $start . ' 00:00:00', ':end' => $end . ' 23:59:59'],
            )->queryOne();
            $count += (int) ($row['total'] ?? 0);
        }
        return $count;
    }

    private function trend(int|float $current, int|float $previous): float
    {
        if ((int) $previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }
}
