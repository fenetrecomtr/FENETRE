<?php

/*
| Blog seed content: six articles on ERP and CRM software, licensing, updates and practical tips.
| Written once by `CmsBlogSeeder` on first install; afterwards the posts are edited in the panel.
| `[[page]]` markers resolve to system page URLs.
*/

return [
    'posts' => [
        'erp_and_crm' => [
            'headline' => 'What Changes When ERP and CRM Live on One Platform',
            'slug' => 'erp-and-crm-on-one-platform',
            'excerpt' => 'The hidden cost of keeping ERP and CRM in separate tools, and the practical benefits of bringing them together.',
            'body' => '<p>Many businesses keep customer records in one tool and orders and invoices in another. In the first months this causes no trouble, but as the number of records grows, the same customer starts to appear in three places in three different forms.</p><h2>Problems That Repeat with Two Tools</h2><ul><li>The same customer’s address and tax details are written differently in different places.</li><li>The sales team cannot see a payment delay, and the collections team cannot see the open quote.</li><li>Reports are assembled by hand, and every manual merge is a new source of errors.</li></ul><h2>What One Platform Gives You</h2><p>The CRM side manages the customer, contacts and conversation history; the ERP side manages quotes, orders, stock and invoices. When both use the same customer record, the person preparing a quote sees the customer’s open balance, and the person collecting payment sees the last conversation, on the same screen.</p><h2>Things to Watch When You Switch</h2><p>Clean your customer and product records first, then move open documents. You can see what each area covers on the <a href="[[erp]]">ERP</a> and <a href="[[crm]]">CRM</a> pages.</p>',
            'callout_title' => 'Start Small',
            'callout_text' => 'Begin with customers and sales documents, and switch on stock and finance in the next step. Teams settle into the new routine more easily this way.',
        ],
        'self_hosted_licensing' => [
            'headline' => 'Self-Hosted Licensing Explained: Keys, Domains and Grace Periods',
            'slug' => 'self-hosted-licensing-explained',
            'excerpt' => 'How a license works for software you install on your own server, and what is and is not shared with the license server.',
            'body' => '<p>When software runs on your own server, the vendor still needs a way to know that a license is valid. That is the job of the license key, and it works in a few simple steps.</p><h2>Activation and Domain Binding</h2><p>During installation you enter the license key. The software sends the key and your domain name to the license server, which confirms them and binds the key to that domain. The same key will not activate on a different domain.</p><h2>Regular Checks and the Grace Period</h2><p>After activation the software checks the license at regular intervals and stores the result, including which modules your license covers. If the license server cannot be reached for a while, the software keeps working on the last successful check; only after a grace period ends do licensed modules lock, while the core keeps running.</p><h2>What Is Shared</h2><ul><li>The license key and the domain name</li><li>The installed version number</li></ul><p>Customer records, invoices and other business data are not part of this exchange; they stay on your server.</p><h2>Practical Advice</h2><p>Choose a stable domain before activating, and tell the vendor before you move to a new one so the binding can be changed. Details of what each plan includes are on the <a href="[[pricing]]">pricing page</a>.</p>',
            'callout_title' => 'Plan Domain Changes',
            'callout_text' => 'Moving to a new domain or a staging copy needs a license change on the vendor’s side. Ask before you migrate, not after.',
        ],
        'safe_updates' => [
            'headline' => 'One-Click Updates Without the Fear: What a Safe Update Includes',
            'slug' => 'one-click-updates-without-fear',
            'excerpt' => 'A one-click update is only as good as the safety net behind it. These are the steps a trustworthy update process should take.',
            'body' => '<p>“Update” is the word business owners dread most, because a failed update can stop the whole company. A safe process makes the button boring, and these are the steps that make it so.</p><h2>Before the Update</h2><ul><li>A full backup of the database and files, with a checksum so the backup can be verified</li><li>Maintenance mode, so nobody writes data halfway through</li></ul><h2>During the Update</h2><ul><li>Download the package and verify its signature before anything is touched</li><li>Protect configuration and uploaded files so they are never overwritten</li><li>Apply the database changes and clear caches</li></ul><h2>After the Update</h2><p>A health check confirms that the application starts and the database responds. If the check fails, the process restores the previous version instead of leaving you with a half-updated system.</p><h2>What You Can Add</h2><p>Even with a safe process, update outside working hours, keep at least one older backup, and read the release notes first. If you have a staging copy, try the update there before production.</p>',
            'callout_title' => 'Keep an Older Backup',
            'callout_text' => 'Automatic backups are a safety net, not an archive. Copy one recent backup to a different location before every major version.',
        ],
        'multi_currency' => [
            'headline' => 'Pricing in Lira, Dollars, Euros and Pounds Without Losing Margin',
            'slug' => 'multi-currency-pricing-without-losing-margin',
            'excerpt' => 'How to keep prices and documents consistent when you sell in several currencies and exchange rates move every day.',
            'body' => '<p>Selling in more than one currency is simple until the exchange rate moves between the quote and the payment. A few habits keep this under control.</p><h2>Record the Rate on the Document</h2><p>A document should store its own currency, the exchange rate used on that day and the converted amount. If the rate is only looked up later, old invoices change whenever the rate changes, and your books no longer match what you issued.</p><h2>Refresh Rates Regularly</h2><p>Rates that are updated once a week are too slow for volatile currencies. Hourly updates from a trusted source such as the central bank are a practical middle ground.</p><h2>Add a Safety Margin</h2><p>A small percentage added to the fetched rate protects you from the gap between the published rate and the rate your bank actually gives you. Set it per currency, because the spread is not the same for every pair.</p><h2>Get an Alert on Sudden Moves</h2><p>A sharp jump deserves attention before it reaches your price list. An alert when a rate deviates beyond a threshold gives you time to react.</p><p>The platform supports Turkish lira, US dollars, euros and pounds with these ideas built in; see the <a href="[[erp]]">ERP page</a> for the wider scope.</p>',
            'callout_title' => 'Never Recalculate Old Documents',
            'callout_text' => 'A posted invoice keeps the rate of its day. Corrections are made with a cancellation and a reversing entry, not by reapplying a new rate.',
        ],
        'spreadsheet_migration' => [
            'headline' => 'A Checklist for Moving from Spreadsheets to an ERP',
            'slug' => 'moving-from-spreadsheets-to-erp',
            'excerpt' => 'A step-by-step checklist for replacing spreadsheets with an ERP without stopping the business for a week.',
            'body' => '<p>Spreadsheets are a good start and a poor long-term home for orders, stock and invoices. The move is easier when you treat it as a project with clear steps.</p><h2>1. List Your Sources</h2><p>Write down every spreadsheet, who owns it and what it feeds. Most businesses find files they had forgotten.</p><h2>2. Clean the Master Data</h2><p>Merge duplicate customers, fix product names and decide one unit of measure per product. Clean data on day one is worth more than any import tool.</p><h2>3. Decide Numbering and Opening Balances</h2><p>Choose the document number format, and agree on the date from which opening stock and customer balances will be taken.</p><h2>4. Run a Pilot</h2><p>Pick one product line or one team and work in the new system for two weeks. Collect what confuses people.</p><h2>5. Run in Parallel, Then Cut Over</h2><p>Keep the old files read-only while you compare results, then set a clear cut-over date and tell everyone.</p><h2>6. Train Early</h2><p>Short sessions per role work better than one long session for everybody.</p><p>If you want to talk through your own case, you are welcome to <a href="[[contact]]">get in touch</a>.</p>',
            'callout_title' => 'Do Not Import Everything',
            'callout_text' => 'Bring over open documents and current balances, not ten years of history. Keep the old files as an archive.',
        ],
        'business_portals' => [
            'headline' => 'Why Customers, Partners and Suppliers Deserve Their Own Login',
            'slug' => 'why-stakeholders-need-their-own-login',
            'excerpt' => 'Separate portals reduce phone calls and e-mails, and they keep each party away from data that is not theirs.',
            'body' => '<p>A lot of everyday questions are the same: where is my order, can I get a copy of the invoice, what is the status of my request? A portal lets people answer these themselves.</p><h2>Who Needs What</h2><ul><li>Customers follow their orders, invoices and service records.</li><li>Partners manage their own customers and sub-partners and see their own price rules.</li><li>Suppliers see their purchase orders and delivery information.</li><li>Field staff see their tasks and visits on a phone.</li></ul><h2>Why Separate Logins Matter</h2><p>One shared screen with hidden menus is hard to secure. A separate portal for each group, each with its own login screen, makes the boundary clear: a customer can never reach a partner’s data, because that data simply is not part of their portal.</p><h2>How to Start</h2><p>Begin with the group that sends you the most questions, usually customers. Check the permissions with a test account before you invite anyone. You can read how the <a href="[[crm]]">CRM</a> handles customer and partner access.</p>',
            'callout_title' => 'Test with a Dummy Account',
            'callout_text' => 'Before inviting real users, sign in with a test account of each type and walk through what they can see.',
        ],
    ],
];
