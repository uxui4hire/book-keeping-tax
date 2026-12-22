<?php
declare(strict_types=1);

/** Page copy for state, city and service pages. Varied by place so pages read naturally and don't repeat word-for-word. */
final class Content
{
    private static function pick(array $opts, int $seed): string { return $opts[$seed % count($opts)]; }

    public static function cityIntro(array $city, string $stateName, int $local, int $remote, array $nearby): string
    {
        $n = $city['name']; $seed = (int)$city['id'];
        $near = array_slice(array_map(fn($c) => $c['name'], $nearby), 0, 3);
        $nearTxt = $near ? ' and nearby ' . implode(', ', array_slice($near, 0, -1)) . (count($near) > 1 ? ' and ' : '') . end($near) : '';
        $lead = self::pick([
            "Looking for a bookkeeper in $n, $stateName? ",
            "Small businesses in $n$nearTxt rely on bookkeepers to keep their books current, payroll on time and taxes stress-free. ",
            "Whether you run a shop, a practice or a crew in $n, a good bookkeeper saves you hours every month. ",
        ], $seed);
        $body = $local
            ? "Compare " . plural($local, 'bookkeeper') . " that serve $n" . ($remote ? ", plus " . plural($remote, 'remote bookkeeper') . " who work with $stateName businesses online" : '') . ". See their services, software and certifications, then call, message or request free quotes."
            : "We're still adding local bookkeepers in $n. In the meantime, " . ($remote ? plural($remote, 'remote bookkeeper') . " serve $stateName businesses online" : "remote bookkeepers serve businesses across the country") . ", and you can request free quotes from bookkeepers who cover your area.";
        return $lead . $body;
    }

    public static function cityFaqs(array $city, string $stateName, string $stateCode): array
    {
        $n = $city['name'];
        return [
            ["How much does a bookkeeper cost in $n, $stateCode?", "<p>Most small businesses in $n pay a monthly fee that depends on how many transactions you have, how many accounts need reconciling and whether you add payroll. Simple monthly bookkeeping often starts around a few hundred dollars a month, while catch-up work is usually quoted as a one-time project. Request free quotes to compare real prices from bookkeepers who serve $n.</p>"],
            ["Should I hire a local bookkeeper in $n or a remote one?", "<p>Both work well. A local $n bookkeeper can meet in person and may know $stateName rules and local business needs. Remote bookkeepers work entirely online through secure portals and cloud software like QuickBooks Online or Xero, and often offer more availability. Many businesses choose based on specialty and responsiveness rather than distance.</p>"],
            ["What does a bookkeeper do for a small business?", "<p>A bookkeeper records and categorizes transactions, reconciles bank and credit card accounts, manages bills and invoices, runs payroll, and produces monthly reports like a profit and loss statement and balance sheet. Many also prepare tax-ready books for your CPA and keep you on track with $stateName filing deadlines.</p>"],
            ["How do I choose the right bookkeeper?", "<p>Look for experience with businesses like yours, the software you use, relevant certifications (such as QuickBooks ProAdvisor), clear monthly pricing and how they'll share documents securely. Ask for references and how quickly they close the books each month.</p>"],
        ];
    }

    public static function stateIntro(array $state, int $count, int $cities, int $remote): string
    {
        $s = $state['name'];
        return ($count ? "Browse " . plural($count, 'bookkeeper') . " in $s" : "Find bookkeepers in $s") . " by city, compare services like monthly bookkeeping, payroll and catch-up cleanups, and request free quotes. "
            . "We cover " . number_format($cities) . " $s cities and towns" . ($remote ? ", plus " . plural($remote, 'remote bookkeeper') . " who serve $s businesses online" : '') . ".";
    }

    public static function stateFaqs(array $state): array
    {
        $s = $state['name'];
        return [
            ["How do I find a bookkeeper in $s?", "<p>Pick your city below or search by ZIP code to see bookkeepers who serve your area. You can also request free quotes, and we'll send your request to bookkeepers who cover your part of $s.</p>"],
            ["Do bookkeepers in $s need a license?", "<p>Bookkeeping itself generally doesn't require a state license, but many bookkeepers hold professional certifications such as Certified Bookkeeper (AIPB), Certified Public Bookkeeper (NACPB) or QuickBooks ProAdvisor. Tax preparers and CPAs have separate credentials. Check each listing's certifications.</p>"],
            ["Can a remote bookkeeper handle a $s business?", "<p>Yes. Remote bookkeepers work through cloud accounting software and secure document portals, and many serve clients in every state. Look for experience with $s payroll and sales tax filings if those apply to you.</p>"],
        ];
    }

    public static function serviceIntro(string $key): string
    {
        $intros = [
            'monthly-bookkeeping' => 'Monthly bookkeeping keeps your books current: every transaction categorized, every account reconciled and a clean set of reports each month. It\'s the foundation for better decisions and an easy tax season.',
            'catch-up-bookkeeping' => 'Behind on your books? Catch-up bookkeepers rebuild past months or years, reconcile every account and get you current, which is often needed before filing taxes, applying for a loan or selling a business.',
            'payroll' => 'Payroll bookkeepers run paychecks and direct deposit, file payroll taxes on time and handle year-end W-2s and 1099s, so your team is paid right and you avoid penalties.',
            'accounts-payable-receivable' => 'AP/AR bookkeepers make sure vendors are paid on schedule and customers pay you on time, with invoicing, reminders and aging reports that keep cash flowing.',
            'quickbooks' => 'QuickBooks specialists set up QuickBooks Online correctly, clean up messy files, connect bank feeds and train your team. Many are certified QuickBooks ProAdvisors.',
            'xero' => 'Xero bookkeepers set up and maintain Xero, connect bank feeds and apps, and keep your Xero books reconciled and report-ready.',
            'tax-preparation' => 'Some bookkeepers also prepare business and personal tax returns, or hand your CPA a tax-ready year-end package so filing is fast and accurate.',
            'sales-tax' => 'Sales tax bookkeepers handle registration, calculate what you owe and file on time in every state where you have nexus.',
            'financial-statements' => 'Clear financial statements (profit and loss, balance sheet and cash flow) show where your money goes and what to do next.',
            'cfo-advisory' => 'Fractional CFOs and advisory bookkeepers build budgets, forecasts and KPI dashboards and help you plan cash flow and growth.',
            'loan-ready-financials' => 'Lenders want clean, current statements. These bookkeepers prepare loan-ready packages for SBA and bank loans quickly.',
        ];
        return $intros[$key] ?? (p('services.' . $key . '.1') . ' Compare bookkeepers who specialize in this work and request free quotes.');
    }
}
