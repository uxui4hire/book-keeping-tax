<?php
// Book-Keeping.tax — platform identity, plans and service taxonomy.
// Secrets and per-install values live in config/local.php (not in git).
return [
    'name' => 'Book-Keeping.tax',
    'short' => 'Book-Keeping',
    'tld' => '.tax',
    'domain' => 'book-keeping.tax',
    'site_url' => 'https://book-keeping.tax',
    'tagline' => 'Find your bookkeeper.',
    'description' => 'Book-Keeping.tax is the nationwide directory of bookkeepers. Compare local and remote bookkeepers in every state and city, read what they offer and get free quotes. Bookkeepers list free.',
    'email' => 'hello@book-keeping.tax',
    'colors' => ['blue' => '#036E9A', 'blue_dk' => '#0A4F78', 'navy' => '#0B2B40', 'green' => '#7BC73E', 'green_dk' => '#4E9A1F', 'sky' => '#F2F8FC'],
    'credit' => ['name' => 'Marcus Ventures', 'url' => 'https://marcus.ventures'],
    'staging' => false,

    // Paid tiers. Prices are monthly, in USD.
    'plans' => [
        'free' => ['name' => 'Free listing', 'price' => 0, 'rank' => 0, 'blurb' => 'Get found in your city and state.',
            'features' => ['Listed on your city and state pages', 'Business name, phone, services and short description', 'Customers can message you through your profile', 'Edit any time from your dashboard']],
        'featured' => ['name' => 'Featured', 'price' => 29, 'rank' => 1, 'blurb' => 'Stand out above free listings.',
            'features' => ['Everything in Free', 'Shown above free listings with a Featured badge', 'Your logo and a link to your website', 'Full description, certifications and hours', 'Rotates on the homepage and state page']],
        'premium' => ['name' => 'Premium', 'price' => 79, 'rank' => 2, 'popular' => true, 'blurb' => 'Top placement and quote requests.',
            'features' => ['Everything in Featured', 'Top placement in your city and state', 'Quote requests from businesses in your area', 'Verified badge and social links', 'No competitor listings on your profile', 'Profile views, calls and clicks dashboard']],
        'website' => ['name' => 'Premium + Website', 'price' => 149, 'rank' => 3, 'blurb' => 'Your own branded website and client portal.',
            'features' => ['Everything in Premium', 'Your own website at yourname.book-keeping.tax (or your domain)', 'Secure client portal, document requests and e-signed statements', 'QuickBooks Online connection, auto-categorizing and books audits', 'Recurring-payment spotting and monthly statements', 'Free website checkup that brings you leads']],
    ],

    // Service taxonomy used for listings, filters and /services pages.
    'services' => [
        'monthly-bookkeeping' => ['Monthly bookkeeping', 'Ongoing categorizing, reconciling and month-end close so your books stay current.'],
        'catch-up-bookkeeping' => ['Catch-up & cleanup', 'Behind by months or years? Catch-up bookkeepers rebuild and reconcile past periods.'],
        'payroll' => ['Payroll', 'Paychecks, direct deposit, payroll tax filings, W-2s and 1099s.'],
        'accounts-payable-receivable' => ['Bills & invoicing (AP/AR)', 'Paying vendors on time, sending invoices and chasing receivables.'],
        'quickbooks' => ['QuickBooks setup & support', 'QuickBooks Online setup, clean-up, training and certified ProAdvisor help.'],
        'xero' => ['Xero bookkeeping', 'Bookkeepers who specialize in Xero setup and ongoing Xero books.'],
        'tax-preparation' => ['Tax preparation', 'Business and personal tax returns, plus tax-ready financials for your CPA.'],
        'sales-tax' => ['Sales tax filing', 'Sales tax registration, calculation and on-time filing.'],
        'financial-statements' => ['Financial statements', 'Profit and loss, balance sheet and cash flow reports you can act on.'],
        'cfo-advisory' => ['Fractional CFO & advisory', 'Budgets, forecasts, KPIs and cash-flow planning for growing businesses.'],
        'loan-ready-financials' => ['Loan-ready financials', 'Lender packages and clean statements for SBA and bank loans.'],
        'nonprofit' => ['Nonprofit bookkeeping', 'Fund accounting, grant tracking and Form 990 support.'],
        'construction' => ['Construction bookkeeping', 'Job costing, WIP, retainage and contractor 1099s.'],
        'restaurant' => ['Restaurant bookkeeping', 'Food and labor cost tracking, tips, POS and inventory.'],
        'real-estate' => ['Real estate & property', 'Rental properties, property management trust accounts and investors.'],
        'ecommerce' => ['E-commerce bookkeeping', 'Shopify, Amazon and marketplace payouts, inventory and COGS.'],
        'medical-dental' => ['Medical & dental practices', 'Practice bookkeeping, insurance deposits and provider payroll.'],
    ],

    'certifications' => ['QuickBooks ProAdvisor', 'QuickBooks Certified Advanced', 'Xero Certified Advisor', 'Certified Bookkeeper (AIPB)', 'Certified Public Bookkeeper (NACPB)', 'Enrolled Agent (EA)', 'CPA', 'Gusto Certified Partner', 'Bill.com Certified'],

    // Bookkeeper websites (Ledgerline tenants) hosted on this platform.
    'sites' => [
        'suffix' => '.book-keeping.tax',
        'reserved' => ['www', 'mail', 'admin', 'api', 'app', 'portal', 'help', 'support', 'blog', 'status', 'ftp', 'cpanel', 'webmail', 'ns1', 'ns2', 'ns3', 'demo', 'staging', 'dev', 'test'],
        'demo' => 'https://johnson.book-keeping.tax',
    ],
];
