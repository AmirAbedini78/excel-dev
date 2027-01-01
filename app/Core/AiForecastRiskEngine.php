<?php
/**
 * Deterministic Jalali complete-month forecast, risk, and findings.
 * Ports engine/forecast_risk.py complete-month rules into PHP so the shell
 * works with an empty worker URL and without a live model.
 * The model must not invent findings. Generating findings never creates proposals.
 */
final class AiForecastRiskEngine
{
    public const VERSION = 'forecast-risk-anomaly-v1-php';

    /**
     * @return list<array{0:string,1:array<string,mixed>,2:string}>
     */
    public static function collectToolPlan(): array
    {
        return [
            ['trial_balance', [], 'trial'],
            ['document_analytics', ['kind' => 'sales', 'period' => 'rolling_jalali_months', 'months' => 12, 'status_scope' => 'confirmed', 'group_by' => 'jalali_month', 'limit' => 18], 'sales_months'],
            ['document_analytics', ['kind' => 'purchases', 'period' => 'rolling_jalali_months', 'months' => 12, 'status_scope' => 'confirmed', 'group_by' => 'jalali_month', 'limit' => 18], 'purchase_months'],
            ['document_analytics', ['kind' => 'sales', 'period' => 'previous_jalali_month', 'status_scope' => 'confirmed', 'group_by' => 'party', 'limit' => 5], 'sales_parties'],
            ['document_analytics', ['kind' => 'purchases', 'period' => 'previous_jalali_month', 'status_scope' => 'confirmed', 'group_by' => 'party', 'limit' => 5], 'purchase_parties'],
            ['document_analytics', ['kind' => 'sales', 'period' => 'all', 'status_scope' => 'all', 'group_by' => 'status', 'limit' => 10], 'sales_all'],
            ['document_analytics', ['kind' => 'sales', 'period' => 'all', 'status_scope' => 'confirmed', 'group_by' => 'none', 'limit' => 5], 'sales_confirmed'],
            ['document_analytics', ['kind' => 'purchases', 'period' => 'all', 'status_scope' => 'all', 'group_by' => 'status', 'limit' => 10], 'purchases_all'],
            ['document_analytics', ['kind' => 'purchases', 'period' => 'all', 'status_scope' => 'confirmed', 'group_by' => 'none', 'limit' => 5], 'purchases_confirmed'],
        ];
    }

    /**
     * Generate grounded findings from SoR reads. Never writes proposals, GL, stock, or cash.
     *
     * @return array<string, mixed>
     */
    public static function generate(): array
    {
        InProcessKernel::context();
        Tenant::requirePermission('ai.use');

        $jalaliToday = Jalali::today();
        $currentMonth = self::currentMonth($jalaliToday);
        $monthComplete = self::isJalaliMonthComplete($jalaliToday);
        $results = [];
        $used = [];
        $datasetErrors = [];
        foreach (self::collectToolPlan() as [$name, $args, $key]) {
            try {
                $payload = InProcessKernel::readTool($name, $args);
                $results[$key] = $payload['result'] ?? null;
                $used[] = $name;
            } catch (Throwable $e) {
                $results[$key] = null;
                $datasetErrors[$key] = $e->getMessage();
            }
        }

        $metrics = self::buildMetrics($results, $jalaliToday);
        $findings = self::buildFindings($metrics);
        $priority = self::canonicalPriority($findings, [], 6);
        $rows = [];
        foreach ($findings as $finding) {
            $rows[] = self::presentFinding($finding);
        }

        return [
            'ok' => true,
            'mutation' => false,
            'llm_round' => false,
            'proposal_created' => false,
            'execute' => false,
            'provider' => 'deterministic',
            'model' => 'none',
            'mode' => 'forecast_risk_anomaly',
            'version' => self::VERSION,
            'tools_used' => array_values(array_unique($used)),
            'dataset_errors' => $datasetErrors,
            'jalali_today' => $jalaliToday,
            'jalali_today_display' => Jalali::faDigits($jalaliToday),
            'current_jalali_month' => $currentMonth,
            'current_jalali_month_display' => Jalali::faDigits($currentMonth),
            'current_month_complete' => $monthComplete,
            'training_excludes_current_month' => true,
            'incomplete_current_month_used_as_training' => false,
            'forecast_target_month' => $metrics['forecast_target_month'],
            'forecast_target_month_display' => Jalali::faDigits((string) $metrics['forecast_target_month']),
            'forecast_metrics' => $metrics,
            'findings' => $rows,
            'finding_count' => count($rows),
            'priority_findings' => $priority,
            'findings_empty' => $rows === [],
            'findings_empty_message' => $rows === [] ? 'یافته قطعی فعالی نیست.' : '',
            'severity_labels' => [
                'critical' => 'بحرانی',
                'warning' => 'هشدار',
                'info' => 'اطلاعات',
            ],
            'note' => 'یافته‌ها قطعی و grounded هستند. مدل یافته جدید نمی‌سازد. ماه جاری ناقص وارد آموزش پیش‌بینی نمی‌شود. تولید یافته پیشنهاد اجرا نمی‌سازد.',
        ];
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<string, mixed>
     */
    public static function buildMetrics(array $results, string $jalaliToday): array
    {
        $target = self::currentMonth($jalaliToday);
        $sales = self::monthSeries($results['sales_months'] ?? null, $jalaliToday);
        $purchases = self::monthSeries($results['purchase_months'] ?? null, $jalaliToday);

        return [
            'jalali_today' => $jalaliToday,
            'forecast_target_month' => $target,
            'current_month_complete' => self::isJalaliMonthComplete($jalaliToday),
            'training_excludes_current_month' => true,
            'sales_series' => $sales,
            'purchase_series' => $purchases,
            'sales_forecast' => self::linearForecast($sales, $target),
            'purchase_forecast' => self::linearForecast($purchases, $target),
            'sales_volatility_cv' => self::cv($sales),
            'purchase_volatility_cv' => self::cv($purchases),
            'sales_latest_anomaly' => self::robustLatestAnomaly($sales),
            'purchase_latest_anomaly' => self::robustLatestAnomaly($purchases),
            'customer_concentration' => self::concentration($results['sales_parties'] ?? null),
            'vendor_concentration' => self::concentration($results['purchase_parties'] ?? null),
            'sales_draft_exposure' => self::draftExposure($results['sales_all'] ?? null, $results['sales_confirmed'] ?? null),
            'purchase_draft_exposure' => self::draftExposure($results['purchases_all'] ?? null, $results['purchases_confirmed'] ?? null),
            'trial' => self::trialMetrics(self::rows($results['trial'] ?? null)),
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return list<array<string, mixed>>
     */
    public static function buildFindings(array $metrics): array
    {
        $f = [];
        foreach ([['sales', 'فروش'], ['purchase', 'خرید']] as [$prefix, $label]) {
            $fc = (array) ($metrics[$prefix.'_forecast'] ?? []);
            if (! empty($fc['available'])) {
                $f[] = [
                    'id' => $prefix.'_forecast',
                    'severity' => 'info',
                    'category' => 'forecast',
                    'title' => 'پیش‌بینی ماه کامل جاری برای '.$label,
                    'evidence' => $fc,
                ];
                if (($fc['confidence'] ?? '') === 'low') {
                    $f[] = [
                        'id' => $prefix.'_forecast_low_confidence',
                        'severity' => 'info',
                        'category' => 'forecast_quality',
                        'title' => 'اعتماد پیش‌بینی '.$label.' پایین است',
                        'evidence' => [
                            'observations' => $fc['observations'] ?? 0,
                            'mae' => $fc['mae'] ?? null,
                            'r2' => $fc['r2'] ?? null,
                        ],
                    ];
                }
            } else {
                $f[] = [
                    'id' => $prefix.'_forecast_insufficient',
                    'severity' => 'info',
                    'category' => 'forecast_quality',
                    'title' => 'داده کافی برای پیش‌بینی '.$label.' وجود ندارد',
                    'evidence' => [
                        'observations' => $fc['observations'] ?? 0,
                        'reason' => $fc['reason'] ?? 'حداقل سه ماه کامل دارای داده لازم است.',
                    ],
                ];
            }
        }

        foreach ([['sales', 'فروش', 'sales_series'], ['purchase', 'خرید', 'purchase_series']] as [$prefix, $label, $key]) {
            $series = (array) ($metrics[$key] ?? []);
            if (count($series) >= 2) {
                $prev = $series[count($series) - 2];
                $latest = $series[count($series) - 1];
                $pct = self::pctChange((float) $prev['net_total'], (float) $latest['net_total']);
                $f[] = [
                    'id' => $prefix.'_latest_month_shift',
                    'severity' => self::shiftSeverity($pct),
                    'category' => 'trend_risk',
                    'title' => 'تغییر '.$label.' در آخرین ماه کامل',
                    'evidence' => [
                        'previous_month' => $prev['key'],
                        'previous_total' => $prev['net_total'],
                        'latest_month' => $latest['key'],
                        'latest_total' => $latest['net_total'],
                        'change_percent' => $pct,
                    ],
                ];
            }
        }

        foreach ([['sales', 'فروش', 'sales_latest_anomaly'], ['purchase', 'خرید', 'purchase_latest_anomaly']] as [$prefix, $label, $key]) {
            $an = (array) ($metrics[$key] ?? []);
            if (! empty($an['available']) && ! empty($an['flagged'])) {
                $f[] = [
                    'id' => $prefix.'_robust_anomaly',
                    'severity' => 'warning',
                    'category' => 'anomaly_candidate',
                    'title' => 'کاندید ناهنجاری در '.$label.' آخرین ماه کامل',
                    'evidence' => $an,
                ];
            }
        }

        foreach ([['sales', 'فروش', 'sales_volatility_cv'], ['purchase', 'خرید', 'purchase_volatility_cv']] as [$prefix, $label, $key]) {
            $cv = $metrics[$key] ?? null;
            if ($cv !== null && (float) $cv >= 0.35) {
                $f[] = [
                    'id' => $prefix.'_high_volatility',
                    'severity' => (float) $cv >= 0.60 ? 'critical' : 'warning',
                    'category' => 'volatility',
                    'title' => 'نوسان ماهانه '.$label.' بالاست',
                    'evidence' => ['coefficient_of_variation' => (float) $cv],
                ];
            }
        }

        $c = (array) ($metrics['customer_concentration'] ?? []);
        $cs = $c['share_percent'] ?? null;
        if ($cs !== null) {
            $f[] = [
                'id' => 'customer_concentration_risk',
                'severity' => (float) $cs >= 70 ? 'critical' : ((float) $cs >= 50 ? 'warning' : 'info'),
                'category' => 'concentration',
                'title' => 'تمرکز فروش روی مشتری برتر',
                'evidence' => $c,
            ];
        }
        $v = (array) ($metrics['vendor_concentration'] ?? []);
        $vs = $v['share_percent'] ?? null;
        if ($vs !== null) {
            $f[] = [
                'id' => 'vendor_concentration_risk',
                'severity' => (float) $vs >= 80 ? 'critical' : ((float) $vs >= 60 ? 'warning' : 'info'),
                'category' => 'concentration',
                'title' => 'تمرکز خرید روی تأمین‌کننده برتر',
                'evidence' => $v,
            ];
        }

        foreach ([['sales', 'فروش', 'sales_draft_exposure'], ['purchase', 'خرید', 'purchase_draft_exposure']] as [$prefix, $label, $key]) {
            $d = (array) ($metrics[$key] ?? []);
            if ((int) ($d['document_count'] ?? 0) > 0 || (float) ($d['net_total'] ?? 0) > 0.01) {
                $sh = $d['share_percent'] ?? null;
                $f[] = [
                    'id' => $prefix.'_draft_exposure_risk',
                    'severity' => ($sh !== null && (float) $sh >= 20) ? 'warning' : 'info',
                    'category' => 'pipeline',
                    'title' => 'مواجهه با اسناد '.$label.' غیرقطعی',
                    'evidence' => $d,
                ];
            }
        }

        $t = (array) ($metrics['trial'] ?? []);
        $f[] = [
            'id' => 'trial_integrity',
            'severity' => empty($t['balanced']) ? 'critical' : 'info',
            'category' => 'integrity',
            'title' => 'کنترل تراز ثبت‌های قطعی',
            'evidence' => $t,
        ];

        return $f;
    }

    public static function currentMonth(string $jalaliToday): string
    {
        $text = Jalali::enDigits(trim($jalaliToday));
        if (! preg_match('/^(\d{4})\/(\d{2})/', $text, $m)) {
            throw new RuntimeException('jalali_today_required');
        }
        $key = sprintf('%04d/%02d', (int) $m[1], (int) $m[2]);
        self::monthIndex($key);

        return $key;
    }

    public static function isJalaliMonthComplete(string $jalaliToday): bool
    {
        $text = Jalali::enDigits(trim($jalaliToday));
        if (! preg_match('/^(\d{4})\/(\d{2})\/(\d{2})$/', $text, $m)) {
            return false;
        }
        $y = (int) $m[1];
        $mo = (int) $m[2];
        $d = (int) $m[3];

        return $d >= Jalali::monthLength($y, $mo);
    }

    public static function monthIndex(string $key): int
    {
        if (! preg_match('/^(\d{4})\/(\d{2})$/', trim($key), $m)) {
            throw new RuntimeException('jalali_month_key_invalid');
        }
        $y = (int) $m[1];
        $mo = (int) $m[2];
        if ($mo < 1 || $mo > 12) {
            throw new RuntimeException('jalali_month_invalid');
        }

        return $y * 12 + ($mo - 1);
    }

    /**
     * Complete Jalali months only. The current (possibly incomplete) month is never a training point.
     *
     * @return list<array{key:string,index:int,document_count:int,net_total:float}>
     */
    public static function monthSeries(mixed $result, string $jalaliToday): array
    {
        $currentIdx = self::monthIndex(self::currentMonth($jalaliToday));
        $out = [];
        foreach (self::rows($result) as $g) {
            $key = trim((string) ($g['key'] ?? $g['label'] ?? ''));
            try {
                $idx = self::monthIndex($key);
            } catch (Throwable) {
                continue;
            }
            if ($idx >= $currentIdx) {
                continue;
            }
            $out[] = [
                'key' => $key,
                'index' => $idx,
                'document_count' => (int) ($g['document_count'] ?? 0),
                'net_total' => (float) ($g['net_total'] ?? 0),
            ];
        }
        usort($out, static fn (array $a, array $b): int => $a['index'] <=> $b['index']);

        return array_slice($out, -12);
    }

    /**
     * @param  list<array<string, mixed>>  $series
     * @return array<string, mixed>
     */
    public static function linearForecast(array $series, string $targetKey): array
    {
        if (count($series) < 3) {
            return [
                'available' => false,
                'reason' => 'حداقل سه ماه کامل دارای داده لازم است.',
                'observations' => count($series),
                'target_month' => $targetKey,
            ];
        }
        $xs = [];
        $ys = [];
        $base = (int) $series[0]['index'];
        foreach ($series as $row) {
            $xs[] = (float) ((int) $row['index'] - $base);
            $ys[] = (float) $row['net_total'];
        }
        $n = count($series);
        $xbar = array_sum($xs) / $n;
        $ybar = array_sum($ys) / $n;
        $denom = 0.0;
        $numer = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $denom += ($xs[$i] - $xbar) ** 2;
            $numer += ($xs[$i] - $xbar) * ($ys[$i] - $ybar);
        }
        $slope = $denom <= 1e-12 ? 0.0 : $numer / $denom;
        $intercept = $ybar - $slope * $xbar;
        $tx = (float) (self::monthIndex($targetKey) - $base);
        $forecast = max(0.0, $intercept + $slope * $tx);
        $residuals = [];
        $ssRes = 0.0;
        $ssTot = 0.0;
        $maeSum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $fitted = $intercept + $slope * $xs[$i];
            $residual = $ys[$i] - $fitted;
            $residuals[] = $residual;
            $maeSum += abs($residual);
            $ssRes += $residual * $residual;
            $ssTot += ($ys[$i] - $ybar) ** 2;
        }
        $mae = $maeSum / $n;
        $r2 = $ssTot <= 1e-12 ? null : max(-1.0, min(1.0, 1.0 - $ssRes / $ssTot));
        $scale = max(abs($forecast), abs($ybar), 1.0);
        $residualRatio = $mae / $scale;
        if ($n >= 6 && $residualRatio <= 0.15 && ($r2 === null || $r2 >= 0.55)) {
            $confidence = 'high';
            $margin = max($mae * 1.5, $forecast * 0.08);
        } elseif ($n >= 4 && $residualRatio <= 0.30 && ($r2 === null || $r2 >= 0.20)) {
            $confidence = 'medium';
            $margin = max($mae * 1.75, $forecast * 0.12);
        } else {
            $confidence = 'low';
            $margin = max($mae * 2.0, $forecast * 0.20);
        }
        $last = (float) $series[$n - 1]['net_total'];
        $change = abs($last) <= 0.01 ? null : ($forecast - $last) / abs($last) * 100.0;

        return [
            'available' => true,
            'method' => 'deterministic_linear_trend',
            'target_month' => $targetKey,
            'observations' => $n,
            'history_start' => $series[0]['key'],
            'history_end' => $series[$n - 1]['key'],
            'forecast' => $forecast,
            'range_low' => max(0.0, $forecast - $margin),
            'range_high' => max(0.0, $forecast + $margin),
            'range_semantics' => 'approximate_error_band_not_confidence_interval',
            'slope_per_month' => $slope,
            'mae' => $mae,
            'r2' => $r2,
            'confidence' => $confidence,
            'change_from_latest_complete_percent' => $change,
        ];
    }

    /**
     * @param  array<string, mixed>  $finding
     * @return array<string, mixed>
     */
    public static function presentFinding(array $finding): array
    {
        $severity = (string) ($finding['severity'] ?? 'info');
        $labels = ['critical' => 'بحرانی', 'warning' => 'هشدار', 'info' => 'اطلاعات'];

        return [
            'id' => (string) ($finding['id'] ?? ''),
            'severity' => $severity,
            'severity_label' => $labels[$severity] ?? 'اطلاعات',
            'category' => (string) ($finding['category'] ?? ''),
            'title' => (string) ($finding['title'] ?? ''),
            'body' => self::findingLine($finding),
            'evidence' => (array) ($finding['evidence'] ?? []),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $findings
     * @param  list<string>  $selected
     * @return list<string>
     */
    public static function canonicalPriority(array $findings, array $selected, int $limit = 6): array
    {
        $by = [];
        foreach ($findings as $finding) {
            $id = (string) ($finding['id'] ?? '');
            if ($id !== '') {
                $by[$id] = $finding;
            }
        }
        $selected = array_values(array_filter($selected, static fn (string $id): bool => isset($by[$id])));
        $out = [];
        foreach (['critical', 'warning', 'info'] as $sev) {
            $tier = [];
            foreach ($selected as $id) {
                if (($by[$id]['severity'] ?? '') === $sev) {
                    $tier[] = $id;
                }
            }
            foreach ($findings as $finding) {
                $id = (string) ($finding['id'] ?? '');
                if (($finding['severity'] ?? '') === $sev && ! in_array($id, $tier, true)) {
                    $tier[] = $id;
                }
            }
            foreach ($tier as $fid) {
                if (! in_array($fid, $out, true)) {
                    $out[] = $fid;
                }
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(mixed $result): array
    {
        if (! is_array($result)) {
            return [];
        }
        if ($result !== [] && array_is_list($result)) {
            return array_values(array_filter($result, 'is_array'));
        }
        foreach (['rows', 'groups', 'items', 'results', 'data'] as $key) {
            $v = $result[$key] ?? null;
            if (is_array($v)) {
                return array_values(array_filter($v, 'is_array'));
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private static function summary(mixed $result): array
    {
        if (is_array($result) && isset($result['summary']) && is_array($result['summary'])) {
            return $result['summary'];
        }

        return [];
    }

    private static function pctChange(float $previous, float $current): ?float
    {
        if (abs($previous) <= 0.01) {
            return null;
        }

        return ($current - $previous) / abs($previous) * 100.0;
    }

    /**
     * @param  list<array<string, mixed>>  $series
     */
    private static function cv(array $series): ?float
    {
        $vals = array_map(static fn (array $row): float => (float) $row['net_total'], $series);
        if (count($vals) < 3) {
            return null;
        }
        $mean = array_sum($vals) / count($vals);
        if (abs($mean) <= 0.01) {
            return null;
        }
        $acc = 0.0;
        foreach ($vals as $v) {
            $acc += ($v - $mean) ** 2;
        }

        return sqrt($acc / count($vals)) / abs($mean);
    }

    /**
     * @param  list<array<string, mixed>>  $series
     * @return array<string, mixed>
     */
    private static function robustLatestAnomaly(array $series): array
    {
        if (count($series) < 4) {
            return ['available' => false, 'reason' => 'حداقل چهار ماه کامل برای MAD anomaly لازم است.'];
        }
        $latest = (float) $series[count($series) - 1]['net_total'];
        $base = [];
        for ($i = 0; $i < count($series) - 1; $i++) {
            $base[] = (float) $series[$i]['net_total'];
        }
        $med = self::median($base);
        $dev = [];
        foreach ($base as $x) {
            $dev[] = abs($x - $med);
        }
        $mad = self::median($dev);
        if ($mad <= 0.01) {
            $pct = abs($med) <= 0.01 ? null : ($latest - $med) / abs($med) * 100.0;

            return [
                'available' => true,
                'method' => 'median_deviation_fallback',
                'latest_month' => $series[count($series) - 1]['key'],
                'latest' => $latest,
                'baseline_median' => $med,
                'score' => null,
                'deviation_percent' => $pct,
                'flagged' => $pct !== null && abs($pct) >= 40.0,
            ];
        }
        $score = 0.6745 * ($latest - $med) / $mad;

        return [
            'available' => true,
            'method' => 'robust_mad',
            'latest_month' => $series[count($series) - 1]['key'],
            'latest' => $latest,
            'baseline_median' => $med,
            'score' => $score,
            'deviation_percent' => null,
            'flagged' => abs($score) >= 3.5,
        ];
    }

    /**
     * @param  list<float>  $vals
     */
    private static function median(array $vals): float
    {
        sort($vals, SORT_NUMERIC);
        $n = count($vals);
        if ($n === 0) {
            return 0.0;
        }
        $mid = intdiv($n, 2);
        if ($n % 2 === 1) {
            return (float) $vals[$mid];
        }

        return ((float) $vals[$mid - 1] + (float) $vals[$mid]) / 2.0;
    }

    private static function share(float $part, float $total): ?float
    {
        if (abs($total) <= 0.01) {
            return null;
        }

        return $part / abs($total) * 100.0;
    }

    /**
     * @return array<string, mixed>
     */
    private static function concentration(mixed $result): array
    {
        $total = (float) (self::summary($result)['net_total'] ?? 0);
        $groups = self::rows($result);
        $top = $groups[0] ?? null;
        $topTotal = (float) (($top['net_total'] ?? 0));

        return [
            'total' => $total,
            'top_party' => $top ? (string) ($top['label'] ?? '') : '',
            'top_total' => $topTotal,
            'share_percent' => self::share($topTotal, $total),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function draftExposure(mixed $allResult, mixed $confirmedResult): array
    {
        $a = self::summary($allResult);
        $c = self::summary($confirmedResult);
        $docs = max(0, (int) ($a['document_count'] ?? 0) - (int) ($c['document_count'] ?? 0));
        $amount = max(0.0, (float) ($a['net_total'] ?? 0) - (float) ($c['net_total'] ?? 0));

        return [
            'document_count' => $docs,
            'net_total' => $amount,
            'share_percent' => self::share($amount, (float) ($a['net_total'] ?? 0)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function trialMetrics(array $rows): array
    {
        $debit = 0.0;
        $credit = 0.0;
        foreach ($rows as $row) {
            $debit += (float) ($row['debit'] ?? 0);
            $credit += (float) ($row['credit'] ?? 0);
        }
        $diff = $debit - $credit;

        return [
            'total_debit' => $debit,
            'total_credit' => $credit,
            'difference' => $diff,
            'balanced' => abs($diff) <= 0.01,
        ];
    }

    private static function shiftSeverity(?float $pct): string
    {
        if ($pct === null) {
            return 'info';
        }
        $a = abs($pct);
        if ($a >= 50) {
            return 'critical';
        }
        if ($a >= 30) {
            return 'warning';
        }

        return 'info';
    }

    /**
     * @param  array<string, mixed>  $finding
     */
    private static function findingLine(array $finding): string
    {
        $e = (array) ($finding['evidence'] ?? []);
        $fid = (string) ($finding['id'] ?? '');
        $badge = match ((string) ($finding['severity'] ?? '')) {
            'critical' => 'بحرانی',
            'warning' => 'هشدار',
            default => 'اطلاعات',
        };
        if ($fid === 'sales_forecast' || $fid === 'purchase_forecast') {
            $label = str_starts_with($fid, 'sales') ? 'فروش' : 'خرید';
            $target = Jalali::faDigits((string) ($e['target_month'] ?? ''));
            $conf = ['high' => 'بالا', 'medium' => 'متوسط', 'low' => 'پایین'][(string) ($e['confidence'] ?? '')] ?? 'نامشخص';

            return '['.$badge.'] پیش‌بینی '.$label.' ماه کامل '.$target.': '.self::fmtMoney($e['forecast'] ?? 0)
                .'؛ دامنه تقریبی '.self::fmtMoney($e['range_low'] ?? 0).' تا '.self::fmtMoney($e['range_high'] ?? 0)
                .'؛ اعتماد '.$conf.' با '.Jalali::faDigits((string) ($e['observations'] ?? 0)).' ماه کامل.';
        }
        if (str_ends_with($fid, '_forecast_low_confidence')) {
            return '['.$badge.'] '.($finding['title'] ?? '').'؛ تاریخچه/خطای مدل اجازه اعتماد بالاتر نمی‌دهد.';
        }
        if (str_ends_with($fid, '_forecast_insufficient')) {
            return '['.$badge.'] '.($finding['title'] ?? '').'؛ ماه‌های کامل: '.Jalali::faDigits((string) ($e['observations'] ?? 0)).'.';
        }
        if (str_ends_with($fid, '_latest_month_shift')) {
            $label = str_starts_with($fid, 'sales') ? 'فروش' : 'خرید';

            return '['.$badge.'] '.$label.' قطعی '.Jalali::faDigits((string) ($e['previous_month'] ?? '')).' → '
                .Jalali::faDigits((string) ($e['latest_month'] ?? '')).': '
                .self::fmtMoney($e['previous_total'] ?? 0).' → '.self::fmtMoney($e['latest_total'] ?? 0)
                .'؛ تغییر '.self::fmtPct($e['change_percent'] ?? null).'.';
        }
        if (str_ends_with($fid, '_robust_anomaly')) {
            $label = str_starts_with($fid, 'sales') ? 'فروش' : 'خرید';
            $score = $e['score'] ?? null;
            $extra = $score !== null ? '؛ MAD score='.number_format((float) $score, 2, '.', '') : '';

            return '['.$badge.'] کاندید ناهنجاری '.$label.' در '.Jalali::faDigits((string) ($e['latest_month'] ?? '')).$extra.'.';
        }
        if (str_ends_with($fid, '_high_volatility')) {
            return '['.$badge.'] '.($finding['title'] ?? '').'؛ CV='.number_format((float) ($e['coefficient_of_variation'] ?? 0) * 100, 1, '.', '').'٪.';
        }
        if ($fid === 'customer_concentration_risk') {
            return '['.$badge.'] تمرکز مشتری: '.($e['top_party'] ?? '').' سهم '.number_format((float) ($e['share_percent'] ?? 0), 1, '.', '').'٪ دارد.';
        }
        if ($fid === 'vendor_concentration_risk') {
            return '['.$badge.'] تمرکز تأمین‌کننده: '.($e['top_party'] ?? '').' سهم '.number_format((float) ($e['share_percent'] ?? 0), 1, '.', '').'٪ دارد.';
        }
        if (str_ends_with($fid, '_draft_exposure_risk')) {
            $label = str_starts_with($fid, 'sales') ? 'فروش' : 'خرید';
            $sh = $e['share_percent'] ?? null;
            $suffix = $sh !== null ? '؛ سهم '.number_format((float) $sh, 1, '.', '').'٪' : '';

            return '['.$badge.'] '.Jalali::faDigits((string) ($e['document_count'] ?? 0)).' سند '.$label.' غیرقطعی به مبلغ '
                .self::fmtMoney($e['net_total'] ?? 0).$suffix.'.';
        }
        if ($fid === 'trial_integrity') {
            return '['.$badge.'] تراز قطعی: بدهکار '.self::fmtMoney($e['total_debit'] ?? 0)
                .'، بستانکار '.self::fmtMoney($e['total_credit'] ?? 0)
                .'، اختلاف '.self::fmtMoney($e['difference'] ?? 0).'.';
        }

        return '['.$badge.'] '.($finding['title'] ?? '').'.';
    }

    private static function fmtMoney(mixed $v): string
    {
        return Jalali::faDigits(number_format((int) round((float) $v), 0, '.', ',')).' ریال';
    }

    private static function fmtPct(mixed $v): string
    {
        if ($v === null) {
            return 'ناموجود';
        }

        return Jalali::faDigits(sprintf('%+.1f', (float) $v)).'٪';
    }
}
