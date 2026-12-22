<?php
// Seeds the Johnson Bookkeeping listing (the demo website tenant). Run once: php tools/seed_johnson.php [path-to-logo.png]
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (DB::val("SELECT 1 FROM listings WHERE slug = 'johnson-bookkeeping'")) { echo "exists\n"; exit; }
$logo = null;
if (!empty($argv[1]) && is_file($argv[1])) { $logo = bin2hex(random_bytes(10)) . '.png'; copy($argv[1], STORAGE . '/uploads/logos/' . $logo); }
DB::insert('listings', [
    'slug' => 'johnson-bookkeeping', 'name' => 'Johnson Bookkeeping', 'owner_name' => 'Karissa Johnson', 'email' => 'johnsonbookkeeping88@gmail.com', 'phone' => '',
    'website' => 'https://johnsonbookkeeping.tax', 'service_area' => 'nationwide', 'radius' => 35,
    'services' => json_encode(['monthly-bookkeeping', 'payroll', 'accounts-payable-receivable', 'catch-up-bookkeeping', 'quickbooks', 'financial-statements', 'loan-ready-financials', 'tax-preparation']),
    'certs' => '[]', 'short' => 'Accurate. Reliable. Stress-free. Monthly bookkeeping, payroll and tax-ready financials with a secure client portal.',
    'description' => "Johnson Bookkeeping keeps small-business books accurate, current and stress-free. Karissa Johnson works with every client directly, from the first call to the monthly close.\n\nServices include monthly bookkeeping and reconciliations, payroll, payables and receivables, invoicing, catch-up and clean-up projects, QuickBooks health audits, tax-ready year-end packages and lender-ready loan packages. Clients share documents, answer questions and approve monthly statements through a secure online portal.",
    'logo' => $logo, 'socials' => '{}', 'hours' => json_encode('Mon–Fri, 9am–5pm'), 'plan' => 'website', 'plan_expires' => '2028-12-31 23:59:59', 'status' => 'active', 'verified' => 1, 'claimed' => 1, 'source' => 'admin',
    'site_slug' => 'johnson', 'site_host' => 'johnson.book-keeping.tax', 'site_status' => 'live', 'site_config' => json_encode(['managed' => true]), 'created_at' => now(), 'updated_at' => now(),
]);
echo "seeded\n";
