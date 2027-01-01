<?php
/**
 * Operational company tax profile writer extracted from AccountingIndustrialModule::saveProfile.
 * Empty taxpayer_private_key keeps the previously encrypted value.
 */
final class CompanyProfileDomain
{
    public const FIELDS = [
        'activity_type', 'tax_office_code', 'tax_office_name', 'tax_case_class', 'trade_name',
        'business_license_no', 'fax', 'mobile', 'email', 'messenger', 'taxpayer_token_type',
        'taxpayer_branch_code', 'tax_memory_uid', 'taxpayer_public_key',
    ];

    public static function save(int $wid, int $cid, int $uid, array $input, bool $keepMissing = false): array
    {
        Tenant::requirePermission('accounting.master.manage');
        if ($cid < 1) {
            throw new RuntimeException('شرکت فعال انتخاب نشده است.');
        }
        $st = pdo()->prepare('SELECT * FROM acc_company_profiles WHERE workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$wid, $cid]);
        $old = $st->fetch() ?: [];
        $data = [];
        foreach (self::FIELDS as $f) {
            if ($keepMissing && !array_key_exists($f, $input) && $old) {
                $data[$f] = (string) ($old[$f] ?? '');
            } else {
                $data[$f] = trim((string) ($input[$f] ?? ''));
            }
        }
        $licenseDate = array_key_exists('business_license_date', $input) || !$keepMissing || !$old
            ? AccountingRepository::date((string) ($input['business_license_date'] ?? ''))
            : ($old['business_license_date'] ?? null);
        $private = trim((string) ($input['taxpayer_private_key'] ?? ''));
        $enc = $private !== '' ? encrypt_value($private) : ($old['taxpayer_private_key_enc'] ?? null);
        pdo()->prepare('INSERT INTO acc_company_profiles (workspace_id,company_id,activity_type,tax_office_code,tax_office_name,tax_case_class,trade_name,business_license_no,business_license_date,fax,mobile,email,messenger,taxpayer_token_type,taxpayer_branch_code,tax_memory_uid,taxpayer_private_key_enc,taxpayer_public_key,updated_at,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE activity_type=VALUES(activity_type),tax_office_code=VALUES(tax_office_code),tax_office_name=VALUES(tax_office_name),tax_case_class=VALUES(tax_case_class),trade_name=VALUES(trade_name),business_license_no=VALUES(business_license_no),business_license_date=VALUES(business_license_date),fax=VALUES(fax),mobile=VALUES(mobile),email=VALUES(email),messenger=VALUES(messenger),taxpayer_token_type=VALUES(taxpayer_token_type),taxpayer_branch_code=VALUES(taxpayer_branch_code),tax_memory_uid=VALUES(tax_memory_uid),taxpayer_private_key_enc=VALUES(taxpayer_private_key_enc),taxpayer_public_key=VALUES(taxpayer_public_key),updated_at=NOW()')
            ->execute([
                $wid, $cid, $data['activity_type'], $data['tax_office_code'], $data['tax_office_name'], $data['tax_case_class'],
                $data['trade_name'], $data['business_license_no'], $licenseDate, $data['fax'], $data['mobile'], $data['email'],
                $data['messenger'], $data['taxpayer_token_type'], $data['taxpayer_branch_code'], $data['tax_memory_uid'], $enc, $data['taxpayer_public_key'],
            ]);
        $idSt = pdo()->prepare('SELECT id FROM acc_company_profiles WHERE workspace_id=? AND company_id=? LIMIT 1');
        $idSt->execute([$wid, $cid]);
        $id = (int) $idSt->fetchColumn();
        if (class_exists('AccountingRepository')) {
            AccountingRepository::clear();
        }
        Audit::log('acc.profile.save', 'acc_company_profiles', $cid, 'ذخیره پروفایل مالی');

        return ['id' => $id, 'company_id' => $cid];
    }
}
