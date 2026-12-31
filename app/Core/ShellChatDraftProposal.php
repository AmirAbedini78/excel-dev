<?php
/**
 * Grounded sales / voucher draft proposals from shell chat (no live LLM).
 * Ambiguous input does not insert ai_action_proposals.
 */
final class ShellChatDraftProposal
{
    public static function isCandidate(string $message): bool
    {
        return self::isSalesInvoiceCreateRequest($message) || self::isReceiptVoucherActionCandidate($message);
    }

    public static function isSalesInvoiceCreateRequest(string $prompt): bool
    {
        $p = self::norm($prompt);
        $hasInvoice = str_contains($p, 'فاکتور') || str_contains($p, 'invoice');
        $hasSales = str_contains($p, 'فروش') || str_contains($p, 'sales')
            || str_contains($p, 'مشتری') || str_contains($p, 'customer');
        $hasAction = str_contains($p, 'بساز') || str_contains($p, 'ایجاد') || str_contains($p, 'آماده')
            || str_contains($p, 'پیش نویس') || str_contains($p, 'پیش‌نویس') || str_contains($p, 'draft')
            || str_contains($p, 'create');
        $purchaseOnly = str_contains($p, 'فاکتور خرید') || str_contains($p, 'purchase invoice');

        return $hasInvoice && $hasSales && $hasAction && ! $purchaseOnly;
    }

    public static function isReceiptVoucherActionCandidate(string $prompt): bool
    {
        $p = self::norm($prompt);
        if ($p === '' || str_contains($p, 'فاکتور') || str_contains($p, 'invoice')) {
            return false;
        }
        $hasReceipt = str_contains($p, 'دریافت') || str_contains($p, 'وصول') || str_contains($p, 'receipt');
        $hasCondition = str_contains($p, 'اگر بدهکار') || str_contains($p, 'در صورت بدهکار');
        $hasProposal = str_contains($p, 'پیشنهاد') || str_contains($p, 'پیش نویس')
            || str_contains($p, 'پیش‌نویس') || str_contains($p, 'آماده کن') || str_contains($p, 'prepare');
        $hasLedger = str_contains($p, 'مانده') || str_contains($p, 'گردش');

        return $hasReceipt && $hasCondition && $hasProposal && $hasLedger;
    }

    /**
     * @return array{status:string,proposal_id?:int,tool?:string,reply?:string,error?:string,reason?:string}
     */
    public static function attempt(int $wid, int $cid, int $excelUserId, int $jobId, string $message): array
    {
        if (! Tenant::can('ai.use')) {
            return ['status' => 'blocked', 'error' => 'permission_denied', 'reply' => 'مجوز ai.use برای پیشنهاد لازم است.'];
        }
        if (self::isSalesInvoiceCreateRequest($message)) {
            return self::attemptSalesInvoice($wid, $cid, $excelUserId, $jobId, $message);
        }
        if (self::isReceiptVoucherActionCandidate($message)) {
            return self::attemptReceiptVoucher($wid, $cid, $excelUserId, $jobId, $message);
        }

        return ['status' => 'not_applicable'];
    }

    /**
     * @return array{status:string,proposal_id?:int,tool?:string,reply?:string,error?:string,reason?:string}
     */
    private static function attemptSalesInvoice(int $wid, int $cid, int $excelUserId, int $jobId, string $message): array
    {
        if (! Tenant::can('accounting.sales.manage')) {
            return ['status' => 'blocked', 'error' => 'permission_denied'];
        }
        $spec = self::parseSalesSpec($message);
        if ($spec === null) {
            return [
                'status' => 'ambiguous',
                'reason' => 'parse_failed',
                'reply' => 'برای پیش‌نویس فاکتور فروش، مشتری در گیومه و حداقل یک قلم «تعداد + کالا + با قیمت واحد … ریال» در همان خط لازم است. پیشنهادی ساخته نشد.',
            ];
        }
        $party = self::resolveUnique(AiToolRegistry::readScoped($wid, $cid, 'search_parties', ['query' => $spec['party_query']]), $spec['party_query'], ['name', 'code', 'national_id', 'mobile']);
        if ($party['status'] !== 'ok') {
            return ['status' => 'ambiguous', 'reason' => 'party_'.$party['status'], 'reply' => $party['message']];
        }
        $partyRow = $party['row'];
        if (in_array((string) ($partyRow['party_type'] ?? ''), ['supplier'], true)) {
            return ['status' => 'ambiguous', 'reason' => 'party_supplier', 'reply' => 'طرف حساب تأمین‌کننده است؛ پیشنهاد فاکتور فروش ساخته نشد.'];
        }
        $lines = [];
        foreach ($spec['lines'] as $index => $line) {
            $item = self::resolveUnique(AiToolRegistry::readScoped($wid, $cid, 'search_items', ['query' => $line['item_query']]), $line['item_query'], ['name', 'code', 'barcode']);
            if ($item['status'] !== 'ok') {
                $msg = 'ردیف '.($index + 1).': '.$item['message'];

                return ['status' => 'ambiguous', 'reason' => 'item_'.$item['status'], 'reply' => $msg];
            }
            $row = [
                'item_id' => (int) $item['row']['id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'description' => (string) ($item['row']['name'] ?? $line['item_query']),
            ];
            if ($line['tax_percent'] !== null) {
                $row['tax_percent'] = $line['tax_percent'];
            }
            $lines[] = $row;
        }
        $args = ['party_id' => (int) $partyRow['id'], 'lines' => $lines, 'document_date' => Jalali::todayGregorian()];
        $key = self::idempotencyKey('sales', $jobId, $wid, $cid, $args);
        $id = AiToolRegistry::storeProposal($wid, $cid, $jobId, 'create_sales_invoice_draft', $args, '', $key);
        $name = (string) ($partyRow['name'] ?? $spec['party_query']);

        return [
            'status' => 'proposed',
            'proposal_id' => $id,
            'tool' => 'create_sales_invoice_draft',
            'reply' => "پیشنهاد پیش‌نویس فاکتور فروش #{$id} برای {$name} در صندوق /ai-proposals ثبت شد. تأیید اجرا نیست.",
        ];
    }

    /**
     * @return array{status:string,proposal_id?:int,tool?:string,reply?:string,error?:string,reason?:string}
     */
    private static function attemptReceiptVoucher(int $wid, int $cid, int $excelUserId, int $jobId, string $message): array
    {
        if (! Tenant::can('accounting.vouchers.manage')) {
            return ['status' => 'blocked', 'error' => 'permission_denied'];
        }
        try {
            $spec = self::parseReceiptActionSpec($message);
        } catch (RuntimeException $e) {
            return ['status' => 'ambiguous', 'reason' => $e->getMessage(), 'reply' => 'درخواست رسید grounded کامل نیست؛ پیشنهاد سند ساخته نشد.'];
        }
        $party = self::resolveUnique(AiToolRegistry::readScoped($wid, $cid, 'search_parties', ['query' => $spec['party_query']]), $spec['party_query'], ['name', 'code', 'national_id', 'mobile']);
        if ($party['status'] !== 'ok') {
            return ['status' => 'ambiguous', 'reason' => 'party_'.$party['status'], 'reply' => $party['message']];
        }
        $partyId = (int) $party['row']['id'];
        $partyName = (string) ($party['row']['name'] ?? $spec['party_query']);
        $ledger = AiToolRegistry::readScoped($wid, $cid, 'party_ledger', ['party_id' => $partyId]);
        $balance = (float) ($ledger['balance'] ?? 0);
        if ($balance <= 0) {
            return [
                'status' => 'ambiguous',
                'reason' => 'not_debtor',
                'reply' => "مانده {$partyName} بدهکار نیست؛ پیشنهاد سند ساخته نشد.",
            ];
        }
        $amount = (int) $spec['amount_rial'];
        if ($amount > $balance + 0.01) {
            return ['status' => 'ambiguous', 'reason' => 'amount_exceeds_balance', 'reply' => 'مبلغ از مانده بدهکار بیشتر است؛ پیشنهاد ساخته نشد.'];
        }
        $trial = AiToolRegistry::readScoped($wid, $cid, 'trial_balance', []);
        $trialRows = is_array($trial) && array_is_list($trial) ? $trial : [];
        $debit = self::resolveUnique($trialRows, $spec['debit_account_query'], ['code', 'name']);
        if ($debit['status'] !== 'ok') {
            return ['status' => 'ambiguous', 'reason' => 'debit_'.$debit['status'], 'reply' => 'حساب بدهکار: '.$debit['message']];
        }
        $credit = self::resolveUnique($trialRows, $spec['credit_account_query'], ['code', 'name']);
        if ($credit['status'] !== 'ok') {
            return ['status' => 'ambiguous', 'reason' => 'credit_'.$credit['status'], 'reply' => 'حساب بستانکار: '.$credit['message']];
        }
        $debitId = (int) $debit['row']['id'];
        $creditId = (int) $credit['row']['id'];
        if ($debitId === $creditId) {
            return ['status' => 'ambiguous', 'reason' => 'same_account', 'reply' => 'حساب بدهکار و بستانکار یکی شد؛ پیشنهاد ساخته نشد.'];
        }
        $args = [
            'description' => "پیشنهاد ثبت دریافت از {$partyName} — ایجادشده از دستیار پوسته",
            'voucher_date' => Jalali::todayGregorian(),
            'lines' => [
                ['account_id' => $debitId, 'description' => "دریافت از {$partyName}", 'debit' => $amount, 'credit' => 0],
                ['account_id' => $creditId, 'party_id' => $partyId, 'description' => "تسویه بخشی از مانده {$partyName}", 'debit' => 0, 'credit' => $amount],
            ],
        ];
        $key = self::idempotencyKey('voucher', $jobId, $wid, $cid, $args + ['party_id' => $partyId]);
        $id = AiToolRegistry::storeProposal($wid, $cid, $jobId, 'create_voucher_draft', $args, '', $key);

        return [
            'status' => 'proposed',
            'proposal_id' => $id,
            'tool' => 'create_voucher_draft',
            'reply' => "پیشنهاد پیش‌نویس سند #{$id} برای دریافت ".number_format($amount)." ریال از {$partyName} ثبت شد. تأیید ثبت نهایی نیست.",
        ];
    }

    /**
     * @return array{party_query:string,lines:list<array{item_query:string,quantity:float|int,unit_price:float|int,tax_percent:?float}>}|null
     */
    private static function parseSalesSpec(string $prompt): ?array
    {
        $text = self::digitNormalize($prompt);
        if (! preg_match('/(?:مشتری|customer)\s*[«"\']\s*([^»"\'\r\n]+?)\s*[»"\']/u', $text, $partyMatch)) {
            return null;
        }
        $partyQuery = trim($partyMatch[1]);
        $lineRows = [];
        if (preg_match_all(
            '/^\s*(\d+(?:\.\d+)?)\s*(?:عدد|واحد|تا)?\s+([^\r\n]+?)\s*\r?\n\s*با\s+قیمت\s+واحد\s+([\d,٬]+(?:\.\d+)?)\s*ریال\b/mu',
            $text,
            $matches,
            PREG_SET_ORDER
        )) {
            $lineRows = $matches;
        } elseif (preg_match_all(
            '/(\d+(?:\.\d+)?)\s*(?:عدد|واحد|تا)?\s+(.+?)\s+با\s+قیمت\s+واحد\s+([\d,٬]+(?:\.\d+)?)\s*ریال\b/iu',
            $text,
            $matches,
            PREG_SET_ORDER
        )) {
            $lineRows = $matches;
        }
        if ($lineRows === []) {
            return null;
        }
        $tax = null;
        if (preg_match('/مالیات(?:\s+هر\s+ردیف|\s+همه\s+اقلام|\s+اقلام)?\s*(\d+(?:\.\d+)?)\s*(?:درصد|%)/u', $text, $taxMatch)) {
            $tax = (float) $taxMatch[1];
        }
        $lines = [];
        foreach ($lineRows as $row) {
            $qty = (float) $row[1];
            $itemQuery = trim(preg_replace('/^[:\-؛،\s]+/u', '', trim($row[2], " \t.;،")) ?? '');
            $unitPrice = (float) str_replace([',', '٬'], '', $row[3]);
            if ($itemQuery === '') {
                return null;
            }
            $lines[] = [
                'item_query' => $itemQuery,
                'quantity' => fmod($qty, 1.0) === 0.0 ? (int) $qty : $qty,
                'unit_price' => fmod($unitPrice, 1.0) === 0.0 ? (int) $unitPrice : $unitPrice,
                'tax_percent' => $tax,
            ];
        }

        return ['party_query' => $partyQuery, 'lines' => $lines];
    }

    /**
     * @return array{party_query:string,debit_account_query:string,credit_account_query:string,amount_rial:int}
     */
    private static function parseReceiptActionSpec(string $prompt): array
    {
        $p = self::norm($prompt);
        if (str_contains($p, 'party_id') || str_contains($p, 'account_id')) {
            throw new RuntimeException('direct_id_forbidden');
        }
        $party = self::quotedAfter($prompt, ['مشتری', 'طرف حساب', 'طرف‌حساب']);
        $debit = self::quotedAfter($prompt, ['حساب بدهکار', 'بدهکار']);
        $credit = self::quotedAfter($prompt, ['حساب بستانکار', 'بستانکار']);
        if ($party === '' || $debit === '' || $credit === '') {
            throw new RuntimeException('phrases_required');
        }
        $text = self::digitNormalize($prompt);
        if (! preg_match_all('/(?<!\d)(\d[\d,٬ ]*\d|\d)\s*ریال/u', $text, $amounts) || count($amounts[0]) !== 1) {
            throw new RuntimeException('amount_not_unique');
        }
        $raw = preg_replace('/[^\d]/', '', $amounts[1][0]) ?? '';
        $amount = (int) $raw;
        if ($amount <= 0) {
            throw new RuntimeException('amount_invalid');
        }

        return [
            'party_query' => $party,
            'debit_account_query' => $debit,
            'credit_account_query' => $credit,
            'amount_rial' => $amount,
        ];
    }

    /**
     * @param  list<string>  $labels
     */
    private static function quotedAfter(string $prompt, array $labels): string
    {
        $text = self::digitNormalize($prompt);
        foreach ($labels as $label) {
            $pattern = '/'.preg_quote($label, '/').'\s*[«"\']\s*([^»"\'\r\n]+?)\s*[»"\']/u';
            if (preg_match($pattern, $text, $m)) {
                return trim($m[1]);
            }
        }

        return '';
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $fields
     * @return array{status:string,row?:array<string,mixed>,message:string}
     */
    private static function resolveUnique(array $rows, string $query, array $fields): array
    {
        $q = self::norm($query);
        if ($q === '') {
            return ['status' => 'not_found', 'message' => 'عبارت جستجو خالی است.'];
        }
        $unique = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? $row['sales_doc_id'] ?? $row['purchase_doc_id'] ?? 0);
            if ($id > 0) {
                $unique[$id] = $row;
            }
        }
        $matches = [];
        foreach ($unique as $row) {
            $rowId = (int) ($row['id'] ?? 0);
            foreach ($fields as $field) {
                $value = self::norm((string) ($row[$field] ?? ''));
                if ($value !== '' && ($value === $q || str_contains($value, $q) || str_contains($q, $value))) {
                    $matches[$rowId] = $row;
                    break;
                }
            }
        }
        if (count($matches) === 1) {
            return ['status' => 'ok', 'row' => array_values($matches)[0], 'message' => ''];
        }
        if ($matches === []) {
            return ['status' => 'not_found', 'message' => "«{$query}» یکتا پیدا نشد."];
        }

        return ['status' => 'ambiguous', 'message' => "«{$query}» مبهم است؛ کد یا نام دقیق‌تر بدهید."];
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private static function idempotencyKey(string $kind, int $jobId, int $wid, int $cid, array $args): string
    {
        $payload = json_encode(['v' => 'p16', 'kind' => $kind, 'job' => $jobId, 'w' => $wid, 'c' => $cid, 'args' => $args], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return 'shell-chat-'.substr(hash('sha256', (string) $payload), 0, 40);
    }

    private static function norm(string $value): string
    {
        $text = self::digitNormalize($value);
        $text = str_replace(['ي', 'ك', "\u{200c}"], ['ی', 'ک', ' '], $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return mb_strtolower(trim($text));
    }

    private static function digitNormalize(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}