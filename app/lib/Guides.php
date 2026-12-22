<?php
declare(strict_types=1);

/** Evergreen guides. Original copy; keep claims general and practical. */
final class Guides
{
    public static function all(): array
    {
        return [
            'how-much-does-a-bookkeeper-cost' => [
                'kicker' => 'Hiring', 'title' => 'How much does a bookkeeper cost?', 'service' => 'monthly-bookkeeping', 'minutes' => 6, 'updated' => '2026-12-14',
                'description' => 'What drives bookkeeping prices, the common ways bookkeepers charge, and how to compare quotes fairly.',
                'body' => <<<HTML
<p>There's no single price for bookkeeping because no two businesses have the same books. A solo consultant with one bank account and a few dozen transactions a month needs far less work than a restaurant with daily deposits, payroll, tips and inventory. The good news: once you know what drives the price, quotes become easy to compare.</p>
<h2>What affects the price</h2>
<ul>
<li><strong>Transaction volume.</strong> More transactions mean more categorizing and reconciling. It's the biggest single factor.</li>
<li><strong>Number of accounts.</strong> Each bank account, credit card, loan and payment processor has to be reconciled every month.</li>
<li><strong>Extra services.</strong> Payroll, bill pay, invoicing, sales tax filings and inventory tracking are usually priced on top of core bookkeeping.</li>
<li><strong>How current your books are.</strong> If you're months behind, expect a one-time catch-up project before monthly service starts.</li>
<li><strong>Industry complexity.</strong> Job costing for contractors, trust accounting for property managers and fund accounting for nonprofits take specialized skill.</li>
<li><strong>Reporting needs.</strong> A simple monthly profit and loss costs less than budgets, forecasts and KPI dashboards.</li>
</ul>
<h2>How bookkeepers charge</h2>
<h3>Flat monthly fee</h3>
<p>The most common model for ongoing work. You pay the same amount each month for an agreed scope, which makes budgeting simple. Ask exactly what's included and what triggers a price change (for example, adding a new account or employees).</p>
<h3>Hourly</h3>
<p>Common for small or irregular jobs, training sessions and some catch-up work. Ask for an estimate of hours and a cap so there are no surprises.</p>
<h3>Project pricing</h3>
<p>Catch-up and cleanup projects, QuickBooks setups and year-end packages are often quoted as a fixed project fee after the bookkeeper reviews your situation.</p>
<h2>Typical ranges</h2>
<p>Many very small businesses pay a few hundred dollars a month for core monthly bookkeeping. Businesses with payroll, multiple locations or heavy transaction volume commonly pay more than a thousand dollars a month. Prices vary by region and specialty, so the best benchmark is a few real quotes for <em>your</em> books.</p>
<h2>How to compare quotes</h2>
<ol>
<li>Give every bookkeeper the same information: number of accounts, rough monthly transactions, payroll headcount and software.</li>
<li>Compare scope, not just price. Does it include reconciliations, monthly reports, a year-end package for your CPA?</li>
<li>Ask about turnaround. When will last month's books be closed?</li>
<li>Ask how documents are shared. A secure client portal is safer than email.</li>
</ol>
<p>Ready to compare? <a href="/get-quotes">Request free quotes</a> from bookkeepers who serve your area, or <a href="/bookkeepers">browse bookkeepers by state</a>.</p>
HTML],
            'bookkeeper-vs-accountant' => [
                'kicker' => 'Basics', 'title' => 'Bookkeeper vs. accountant vs. CPA: who do you need?', 'service' => 'monthly-bookkeeping', 'minutes' => 5, 'updated' => '2026-12-14',
                'description' => 'The difference between bookkeepers, accountants and CPAs, and how most small businesses use them together.',
                'body' => <<<HTML
<p>The titles get used interchangeably, but they describe different jobs. Most small businesses end up working with a bookkeeper year-round and a tax professional at tax time.</p>
<h2>Bookkeeper</h2>
<p>A bookkeeper records the day-to-day financial activity of your business: categorizing transactions, reconciling bank and credit card accounts, managing bills and invoices, running payroll and producing monthly reports. Good bookkeeping is the foundation everything else is built on.</p>
<h2>Accountant</h2>
<p>An accountant analyzes and interprets that information. Accountants prepare financial statements, help with budgeting and planning, and often advise on structure and strategy. Many accountants also do bookkeeping, and many experienced bookkeepers offer advisory work.</p>
<h2>CPA and enrolled agent</h2>
<p>A Certified Public Accountant is licensed by a state board and can perform audits and represent clients before the IRS. Enrolled agents (EAs) are federally authorized tax practitioners who also represent taxpayers. You'll usually want one of them for complex tax returns, audits or tax planning.</p>
<h2>How they work together</h2>
<ul>
<li><strong>All year:</strong> your bookkeeper keeps books current and reconciled.</li>
<li><strong>Monthly or quarterly:</strong> you review reports, and an accountant or fractional CFO helps with planning if you need it.</li>
<li><strong>Tax season:</strong> your bookkeeper hands a clean, tax-ready package to your CPA or EA, which usually lowers the tax prep bill.</li>
</ul>
<p>Some practices do all three under one roof. Use the services filter on any <a href="/bookkeepers">city page</a> to find bookkeepers who also offer <a href="/services/tax-preparation">tax preparation</a> or <a href="/services/cfo-advisory">advisory</a>.</p>
HTML],
            'what-does-a-bookkeeper-do' => [
                'kicker' => 'Basics', 'title' => 'What does a bookkeeper do for a small business?', 'service' => 'monthly-bookkeeping', 'minutes' => 5, 'updated' => '2026-12-14',
                'description' => 'A month in the life of your books: what a bookkeeper handles, what you still own and what you should get each month.',
                'body' => <<<HTML
<p>A bookkeeper's job is to make sure every dollar that moves through your business is recorded correctly, so you always know where you stand and tax season is painless.</p>
<h2>Every week</h2>
<ul><li>Categorize bank and credit card transactions</li><li>Record sales and deposits from payment processors</li><li>Enter and schedule bills; send invoices and follow up on late payments</li><li>Ask you about anything unclear (that "what was this?" charge)</li></ul>
<h2>Every month</h2>
<ul><li>Reconcile every bank, credit card and loan account to the statement</li><li>Close the month and deliver a profit and loss statement and balance sheet</li><li>Review accounts receivable and payable aging</li><li>Flag unusual expenses, duplicates and missing receipts</li></ul>
<h2>Every quarter and year</h2>
<ul><li>Support estimated tax payments and sales tax filings</li><li>Prepare 1099s and payroll year-end forms</li><li>Hand your tax preparer a clean year-end package</li></ul>
<h2>What you still own</h2>
<p>You approve payments, answer questions quickly and send documents when asked. A good bookkeeper makes that easy with a secure portal and a short monthly to-do list.</p>
<p>Find a bookkeeper who fits your business: <a href="/bookkeepers">browse by state and city</a> or <a href="/get-quotes">request quotes</a>.</p>
HTML],
            'how-to-choose-a-bookkeeper' => [
                'kicker' => 'Hiring', 'title' => 'How to choose a bookkeeper: 10 questions to ask', 'service' => 'monthly-bookkeeping', 'minutes' => 6, 'updated' => '2026-12-14',
                'description' => 'The questions that separate a great bookkeeper from an expensive mistake.',
                'body' => <<<HTML
<p>You're trusting someone with your financial data and your tax filings. These questions help you hire with confidence.</p>
<ol>
<li><strong>Who do you usually work with?</strong> Experience with businesses like yours (industry and size) matters more than years in business.</li>
<li><strong>Which software do you use?</strong> Make sure they're fluent in QuickBooks Online, Xero or whatever you use. Ask about certifications like QuickBooks ProAdvisor.</li>
<li><strong>What exactly is included each month?</strong> Get the scope in writing: reconciliations, reports, bill pay, invoicing, payroll.</li>
<li><strong>When do you close the books?</strong> A clear month-end deadline tells you how current your numbers will be.</li>
<li><strong>How do we share documents?</strong> Look for a secure, encrypted portal rather than email attachments.</li>
<li><strong>Who does the work?</strong> The person you meet, a team, or an offshore partner? Any is fine if it's transparent.</li>
<li><strong>How do you handle questions?</strong> Ask about response times and how you'll be asked to explain transactions.</li>
<li><strong>Do you carry insurance?</strong> Professional liability (errors and omissions) insurance is a good sign.</li>
<li><strong>Can you work with my CPA?</strong> A smooth handoff at tax time saves money.</li>
<li><strong>Can I talk to a client?</strong> References from similar businesses are the best predictor of fit.</li>
</ol>
<p>Shortlist two or three, request quotes with the same information, and compare scope as well as price. Start with <a href="/bookkeepers">bookkeepers near you</a>.</p>
HTML],
            'catch-up-bookkeeping' => [
                'kicker' => 'Services', 'title' => 'Behind on your books? How catch-up bookkeeping works', 'service' => 'catch-up-bookkeeping', 'minutes' => 5, 'updated' => '2026-12-14',
                'description' => 'What happens in a catch-up project, what it costs, and how to get current fast.',
                'body' => <<<HTML
<p>Falling behind is common, especially in a busy year. Catch-up bookkeeping rebuilds the missing months so you can file taxes, apply for financing or simply know where you stand.</p>
<h2>How a catch-up project works</h2>
<ol><li><strong>Review.</strong> The bookkeeper looks at what exists: software files, bank access, statements and prior returns.</li>
<li><strong>Quote.</strong> Most catch-up work is quoted as a fixed project based on months behind and number of accounts.</li>
<li><strong>Gather.</strong> You provide statements, receipts and access. A portal with a checklist speeds this up.</li>
<li><strong>Rebuild and reconcile.</strong> Every month is categorized and reconciled to the statement.</li>
<li><strong>Hand-off.</strong> You get clean financials and, usually, a transition into monthly service so it doesn't happen again.</li></ol>
<h2>Speed it up</h2>
<ul><li>Download bank and credit card statements as PDFs for every missing month.</li><li>Give read-only bank access where possible.</li><li>Answer "what was this?" questions in batches.</li></ul>
<p>Find <a href="/services/catch-up-bookkeeping">catch-up bookkeepers</a> or <a href="/get-quotes">request quotes</a> and mention how many months you're behind.</p>
HTML],
            'remote-vs-local-bookkeeper' => [
                'kicker' => 'Hiring', 'title' => 'Remote vs. local bookkeeper: which is better?', 'service' => 'monthly-bookkeeping', 'minutes' => 4, 'updated' => '2026-12-14',
                'description' => 'How virtual bookkeeping works, when local is worth it, and what to ask either way.',
                'body' => <<<HTML
<p>Cloud accounting has made it possible to work with a great bookkeeper anywhere. Here's how to decide.</p>
<h2>Why businesses choose remote</h2>
<ul><li>A much larger pool of specialists (for example, a bookkeeper who only works with dental practices or e-commerce brands)</li><li>Everything lives in secure cloud software and a client portal</li><li>Meetings happen by video on your schedule</li></ul>
<h2>Why businesses choose local</h2>
<ul><li>In-person meetings and a handshake relationship</li><li>Lots of paper records that are easier to hand over</li><li>Familiarity with local rules, licenses and the business community</li></ul>
<h2>What matters more than distance</h2>
<p>Specialty, responsiveness, clear pricing and secure document handling. Compare <a href="/remote-bookkeepers">remote bookkeepers</a> with <a href="/bookkeepers">local bookkeepers in your city</a>, or <a href="/get-quotes">ask both for quotes</a>.</p>
HTML],
            'how-to-get-bookkeeping-clients' => [
                'kicker' => 'For bookkeepers', 'title' => 'How to get more bookkeeping clients online', 'service' => null, 'minutes' => 6, 'updated' => '2026-12-14',
                'description' => 'Practical ways bookkeepers win clients from search: listings, local SEO, a niche and a site that converts.',
                'body' => <<<HTML
<p>Most business owners start their search for a bookkeeper online. Being easy to find, and easy to say yes to, is the job.</p>
<h2>1. Be listed where clients look</h2>
<p>Claim your Google Business Profile and <a href="/list-your-practice">list your practice on Book-Keeping.tax</a>. Use the same business name, phone and address everywhere.</p>
<h2>2. Pick a niche</h2>
<p>"Bookkeeping for contractors" or "bookkeeping for therapists" converts better than "bookkeeping for everyone," and it's easier to rank for.</p>
<h2>3. Show your services and pricing</h2>
<p>Clear "starting at" prices and a list of what's included remove friction and pre-qualify leads.</p>
<h2>4. Make it easy to start</h2>
<p>A short quote form, a scheduling link and a secure portal for onboarding documents make you look established from the first click.</p>
<h2>5. Respond fast</h2>
<p>The first bookkeeper to reply often wins. Premium listings on Book-Keeping.tax receive quote requests from businesses in your area by email so you can respond quickly.</p>
<p>Want a website that does this for you? See <a href="/for-bookkeepers#websites">Premium + Website</a>.</p>
HTML],
        ];
    }
}
