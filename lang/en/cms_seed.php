<?php

/*
| Public site seed content: home, ERP, CRM and about pages, FAQ, screenshot captions, author and blog taxonomy.
| Written once by `CmsContentSeeder` on first install; afterwards the content is edited in the panel.
| `[[page]]` markers resolve to system page URLs, `:brand` to the brand name (from settings).
*/

return [
    'images' => [
        'home_overview' => 'Schematic illustration of the dashboard screen',
        'erp_overview' => 'Schematic illustration of the ERP sales list and dashboard screen',
        'crm_overview' => 'Schematic illustration of the CRM customer card screen',
        'portals' => 'Schematic illustration of the customer and partner portal home page',
        'reports' => 'Schematic illustration of a report and chart screen',
        'erp_sales' => 'Schematic illustration of the sales documents list',
        'erp_stock' => 'Schematic illustration of the stock movements board',
        'crm_activities' => 'Schematic illustration of the activities and tasks board',
        'crm_portals' => 'Schematic illustration of the partner portal home page',
    ],

    'home' => [
        'seo_title' => 'ERP and CRM Software: One Self-Hosted Platform',
        'summary' => 'Bring sales, inventory, finance and customer relationships into one platform. ERP and CRM on your own server, in 5 languages and several currencies.',
        'hero' => [
            'badge' => 'Self-Hosted ERP and CRM',
            'title' => 'Run Your Entire Business from One Platform',
            'subtitle' => 'Sales, inventory, finance, customer relationships and partners in one place. Install the software on your own server and keep full control of your data.',
            'primary' => 'View Pricing',
            'secondary' => 'Contact Us',
            'image_alt' => 'Schematic illustration of the dashboard screen',
        ],
        'stats' => [
            'title' => 'The Platform in Numbers',
            'items' => [
                ['value' => '5', 'label' => 'Separate Portals'],
                ['value' => '5', 'label' => 'Interface Languages'],
                ['value' => '4', 'label' => 'Currencies'],
            ],
        ],
        'features' => [
            'title' => 'Everything Your Business Needs',
            'intro' => 'Most daily work runs on the same core, so you do not have to move data between separate tools.',
            'items' => [
                ['title' => 'Customer and Partner Management', 'text' => 'Customers, partners and suppliers live in one register; contacts, conversations and tasks gather on the record.'],
                ['title' => 'From Sale to Payment', 'text' => 'Quote, order, delivery note, invoice and payment follow one chain; every document is numbered and keeps its history.'],
                ['title' => 'Inventory and Warehouses', 'text' => 'Warehouses, lots, counts, transfers and reservations in one place; stock movements are never deleted, corrections are new entries.'],
                ['title' => 'A Portal for Every Stakeholder', 'text' => 'Your customers, partners, suppliers and field staff each get their own login and see only their own data.'],
                ['title' => 'Multiple Languages and Currencies', 'text' => 'The interface comes in Turkish, English, German, French and Dutch; pricing works in Turkish lira, US dollars, euros and pounds.'],
                ['title' => 'Security and Traceability', 'text' => 'Role-based permissions, two-step verification and activity logs show who did what and when.'],
            ],
        ],
        'steps' => [
            'title' => 'How It Works',
            'items' => [
                ['title' => 'Choose a Plan and Modules', 'text' => 'Pick the plan that fits, then add modules such as manufacturing, accounting or human resources whenever you need them.'],
                ['title' => 'Install on Your Own Server', 'text' => 'Upload the package to your hosting space; the setup wizard guides you through the database, administrator and language steps.'],
                ['title' => 'Activate Your License', 'text' => 'The license key is bound to your domain and the modules you purchased switch on automatically.'],
                ['title' => 'Work and Stay Up to Date', 'text' => 'New versions install from the admin panel in one click; a backup is taken first and the update is rolled back if something goes wrong.'],
            ],
        ],
        'split_a' => [
            'title' => 'A Separate Login for Every Stakeholder',
            'text' => 'Administrators, partners, customers, suppliers and field staff work on the same codebase but never see each other’s data. Each portal has its own login screen and branding.',
            'bullets' => [
                'Partners manage their own customers and sub-partners',
                'Customers follow their orders, invoices and service records',
                'Field teams track tasks and visits from their phones',
            ],
            'cta' => 'Explore the CRM',
        ],
        'split_b' => [
            'title' => 'Reports and Instant Search',
            'text' => 'The dashboard shows the state of the business at a glance. When you need detail, filters, exports and global search take over.',
            'bullets' => [
                'Multi-condition filtering and saved filters on every list',
                'Long-running reports are prepared in the background',
                'Instant search across all records with Ctrl+K or Cmd+K',
            ],
            'cta' => 'Explore the ERP',
        ],
        'gallery' => ['title' => 'A Look Inside the Platform'],
        'modules' => [
            'title' => 'Modules You Add as You Grow',
            'intro' => 'Core features are included in every license. You switch on areas such as manufacturing, accounting or human resources with separate modules; a module’s data is never deleted when you turn it off.',
        ],
        'posts' => ['title' => 'Latest from the Blog'],
        'faq' => [
            'title' => 'Frequently Asked Questions',
            'intro' => 'The questions we hear most about installation, licensing and daily use.',
        ],
        'cta' => [
            'title' => 'Ready to Try It on Your Own Server?',
            'text' => 'Tell us what you need and we will work out the right plan and installation steps together.',
            'primary' => 'Contact Us',
            'secondary' => 'View Pricing',
        ],
    ],

    'erp' => [
        'seo_title' => 'ERP Software: Sales, Inventory and Finance Together',
        'summary' => 'Manage quotes, orders, invoices, inventory and finance basics in one ERP. Numbered documents, immutable records, data on your own server.',
        'hero' => [
            'badge' => 'ERP',
            'title' => 'The Backbone: Sales, Inventory and Finance',
            'subtitle' => 'Documents stay orderly, records stay unchanged and data stays on your own server. Run daily operations from a single screen.',
            'primary' => 'View Pricing',
            'secondary' => 'Contact Us',
        ],
        'intro' => [
            'eyebrow' => 'Why This ERP?',
            'title' => 'Orderly Documents, Unchangeable Records',
            'text' => 'Every document passes through defined steps from draft to posted. A posted document is never edited; corrections are made by cancellation and a reversing entry, so the history can always be audited.',
        ],
        'features' => [
            'title' => 'What the ERP Covers',
            'intro' => 'These areas come with the core package; additional modules build on top of them.',
            'items' => [
                ['title' => 'Sales Documents', 'text' => 'Quotes, orders, delivery notes, invoices and returns, with approval flows and gap-free document numbers.'],
                ['title' => 'Purchasing', 'text' => 'Supplier orders, goods receipt and purchase returns move together with inventory.'],
                ['title' => 'Inventory and Warehouses', 'text' => 'Multiple warehouses, lot and unit handling, counts, transfers and reservations.'],
                ['title' => 'Product Catalog', 'text' => 'Products, variants and units of measure in one catalog; price rules can differ by partner.'],
                ['title' => 'Finance Basics', 'text' => 'Cash and bank movements, VAT and customer accounts; balances are always calculated from movements.'],
                ['title' => 'Reports', 'text' => 'Ready-made reports, filters and exports; long reports are prepared in the background.'],
                ['title' => 'Approvals and Notifications', 'text' => 'Items awaiting approval reach the right person; notifications arrive in the app and by e-mail.'],
                ['title' => 'Instant Search', 'text' => 'Find customers, documents and products from one box with Ctrl+K or Cmd+K.'],
            ],
        ],
        'split_a' => [
            'title' => 'One Chain from Quote to Payment',
            'text' => 'Sales documents derive from one another: a quote becomes an order, an order a delivery note, a delivery note an invoice. You never retype the same information.',
            'bullets' => [
                'A separate number series for each document type',
                'Documents that need approval go to the authorized person',
                'A posted document never changes; cancellation uses a reversing entry',
                'Payment reminders and payment links',
            ],
            'cta' => 'View Pricing',
        ],
        'split_b' => [
            'title' => 'Stock Movements Are Always Traceable',
            'text' => 'Stock is not a number in a column but the sum of movements. That is why every unit can show where it came from and where it went.',
            'bullets' => [
                'Tracking by warehouse, lot and serial number',
                'Count differences are corrected with a separate movement',
                'Transfers between warehouses and reservations',
                'Minimum stock alerts',
            ],
            'cta' => 'See the Modules',
        ],
        'steps' => [
            'title' => 'The Sales Chain',
            'items' => [
                ['title' => 'Quote', 'text' => 'Prepare a quote for the customer with price, payment terms and validity.'],
                ['title' => 'Order', 'text' => 'An approved quote becomes an order in one click and stock is reserved.'],
                ['title' => 'Delivery Note', 'text' => 'The shipment is recorded with a delivery note and leaves stock.'],
                ['title' => 'Invoice', 'text' => 'The invoice is created from the delivery note; tax and currency are written to the document.'],
                ['title' => 'Payment', 'text' => 'The payment is matched to the invoice; the customer balance is calculated from movements.'],
            ],
        ],
        'gallery' => ['title' => 'Examples from the ERP Screens'],
        'callout' => [
            'title' => 'Runs on Your Own Server',
            'body' => 'The ERP is installed on your hosting space and your data stays with you. The license key talks to the license server only for activation and updates; if the server cannot be reached, the software keeps working on its last verification for a limited time.',
        ],
        'cta' => [
            'title' => 'Evaluate the ERP Against Your Own Processes',
            'text' => 'Describe how you work and we will look together at which plan and modules fit.',
            'primary' => 'Contact Us',
            'secondary' => 'View Pricing',
        ],
    ],

    'crm' => [
        'seo_title' => 'CRM Software: Customers, Partners and Support',
        'summary' => 'Customer card, conversation history, tasks, partner portal and support tickets in one CRM. It works on the same records as sales and finance.',
        'hero' => [
            'badge' => 'CRM',
            'title' => 'Know Every Customer in One Record',
            'subtitle' => 'Who said what and when, which quote is open, which payment is pending? The answers sit on the customer card, on the same record as sales and finance.',
            'primary' => 'View Pricing',
            'secondary' => 'Contact Us',
        ],
        'intro' => [
            'eyebrow' => 'Single Source',
            'title' => 'CRM and ERP Share the Same Customer',
            'text' => 'Customer information is entered once. Whoever prepares a quote, issues an invoice or handles a support ticket sees the same up-to-date record.',
        ],
        'features' => [
            'title' => 'What the CRM Covers',
            'intro' => 'The tools needed for everyday customer relationships come with the core package.',
            'items' => [
                ['title' => 'Customer Card', 'text' => 'Balance, open documents, conversations and notes gather on a single card.'],
                ['title' => 'Contacts and Addresses', 'text' => 'A customer can have several contacts, addresses and communication channels.'],
                ['title' => 'Activities and Tasks', 'text' => 'Log conversations, calls and visits, and assign follow-ups to the people responsible as tasks.'],
                ['title' => 'Partner Management', 'text' => 'Partners and sub-partners manage their own customers from a separate portal.'],
                ['title' => 'Support Tickets', 'text' => 'Collect customer requests in queues, assign them and track resolution times.'],
                ['title' => 'Communication Tools', 'text' => 'E-mail and SMS sending, templates and campaigns are managed from the customer record.'],
            ],
        ],
        'split_a' => [
            'title' => 'From Conversation to Task: Nothing Gets Lost',
            'text' => 'Every interaction is saved on the customer card. Work that needs follow-up is assigned as a task and lands in the responsible person’s list.',
            'bullets' => [
                'Activity history on a timeline',
                'Tasks and calendar in one place',
                'Duplicate customer warnings when entering records',
                'A responsible owner for every customer',
            ],
            'cta' => 'Explore the ERP',
        ],
        'split_b' => [
            'title' => 'Customer and Partner Portals',
            'text' => 'Your customers see their orders, invoices and service records from their own login. Partners manage their own customers and sub-partners.',
            'bullets' => [
                'Sign in with phone number or e-mail',
                'Each portal has its own branding and login screen',
                'No access to another portal’s data',
                'Price and discount rules specific to a partner',
            ],
            'cta' => 'See the Modules',
        ],
        'gallery' => ['title' => 'Examples from the CRM Screens'],
        'callout' => [
            'title' => 'From Measurement Request to Order',
            'body' => 'With the Measurement Requests module, a partner takes the measurements on site and enters the request; it becomes a draft quote and, once approved, an order.',
        ],
        'cta' => [
            'title' => 'Bring Order to Your Customer Relationships',
            'text' => 'Tell us about your current customer list and way of working, and we will plan the move together.',
            'primary' => 'Contact Us',
            'secondary' => 'View Pricing',
        ],
    ],

    'about' => [
        'seo_title' => 'About Us: ERP and CRM on Your Own Server',
        'summary' => 'We build licensed ERP and CRM software that runs on your own server and is updated regularly. Get to know our principles and our approach.',
        'story' => [
            'body' => '<p>:brand is ERP and CRM software built so that businesses can manage sales, inventory, finance and customer relationships in one place. We offer the product not as a cloud subscription but as a licensed application that you install on your own server.</p><h2>Why Your Own Server?</h2><p>For many businesses, customer and financial data is the most valuable asset. When you install the software on your own hosting space, you decide where the data sits, who can reach it and when it is backed up. The license server only steps in to verify the key and to deliver updates.</p><h2>How We Work</h2><p>We designed the product as a core plus separately licensed modules. You start small and add areas such as manufacturing, accounting or human resources as your needs grow. The interface is published in five languages, and each translation is written and reviewed for native readers.</p><p>We share prices, scope and installation steps openly on the <a href="[[pricing]]">pricing page</a>. For any question, you are welcome to <a href="[[contact]]">write to us</a>.</p>',
        ],
        'principles' => [
            'title' => 'Our Principles',
            'items' => [
                ['title' => 'You Own Your Data', 'text' => 'Your data stays on your server; exporting and backing up are under your control.'],
                ['title' => 'Natural Text in Every Language', 'text' => 'Turkish, English, German, French and Dutch texts are written so they do not read like translations.'],
                ['title' => 'Transparent Licensing', 'text' => 'Which modules a license includes and what you pay for is clear from the start.'],
                ['title' => 'Safe Updates', 'text' => 'A backup is taken before every update and the previous version is restored if verification fails.'],
            ],
        ],
        'cta' => [
            'title' => 'Let’s Work Together',
            'text' => 'Share your processes and expectations and we will pin down the right setup together.',
            'primary' => 'Contact Us',
            'secondary' => 'View Pricing',
        ],
    ],

    'faq' => [
        'group_name' => 'General Questions',
        'items' => [
            [
                'question' => 'How is the software installed?',
                'answer' => '<p>You upload the package to your hosting space and open the setup wizard in your browser. The wizard checks system requirements and asks for the database, administrator account and language step by step. No command-line knowledge is needed.</p>',
            ],
            [
                'question' => 'Where is my data stored?',
                'answer' => '<p>Data is stored in the database and file area on your own server. Only the license key, domain name and version information are shared with the license server.</p>',
            ],
            [
                'question' => 'How does licensing work?',
                'answer' => '<p>The license key is bound to your domain on first activation. The software verifies the license regularly and stores the result; if the license server is temporarily unreachable, it keeps working on the last verification.</p>',
            ],
            [
                'question' => 'How are updates done?',
                'answer' => '<p>The update page in the admin panel shows the new version. The process, started with one click, takes a backup first, verifies the signed package, updates files and database, and runs a health check. If the check fails, the previous version is restored.</p>',
            ],
            [
                'question' => 'Can I add modules later?',
                'answer' => '<p>Yes. Core features are included in every license; modules such as manufacturing, accounting or human resources are licensed separately and can be added at any time. When you turn a module off its data is not deleted, and it picks up where you left off when you turn it on again.</p>',
            ],
            [
                'question' => 'Which languages and currencies are supported?',
                'answer' => '<p>The interface is available in Turkish, English, German, French and Dutch, and each user picks a language in their profile. Documents can be issued in Turkish lira, US dollars, euros and pounds.</p>',
            ],
            [
                'question' => 'Can my customers and partners log in?',
                'answer' => '<p>Yes. There are separate portals for customers, partners, suppliers and field staff. Each portal has its own login screen, and users see only their own data.</p>',
            ],
            [
                'question' => 'Can I use it on a phone or tablet?',
                'answer' => '<p>Yes. The application runs in the browser and can be installed on a phone, tablet or computer like an app. You do not need to download a separate store app.</p>',
            ],
            [
                'question' => 'Can invoices and other documents be deleted?',
                'answer' => '<p>Posted financial documents are neither deleted nor changed. To correct a mistake, the document is cancelled and a reversing entry is created, so the history stays auditable.</p>',
            ],
            [
                'question' => 'How do I get technical support?',
                'answer' => '<p>You can open a support ticket from your customer area or <a href="[[contact]]">write to us on the contact page</a>. Tickets are tracked in a queue and we reply by e-mail.</p>',
            ],
        ],
    ],

    'screens' => [
        'erp_dashboard' => ['caption' => 'Dashboard summarizing sales and inventory', 'alt' => 'Schematic illustration of a dashboard made of cards and charts'],
        'erp_sales' => ['caption' => 'Sales documents list with status and totals', 'alt' => 'Schematic illustration of a row-by-row document list'],
        'erp_stock' => ['caption' => 'Stock movements and warehouse status board', 'alt' => 'Schematic illustration of a stock board split into columns'],
        'crm_customers' => ['caption' => 'Customer card showing balance and conversations together', 'alt' => 'Schematic illustration of the customer card screen'],
        'crm_activities' => ['caption' => 'Activities and tasks board', 'alt' => 'Schematic illustration of a task board split into columns'],
        'general_overview' => ['caption' => 'Dashboard summarizing daily work', 'alt' => 'Schematic illustration of the dashboard screen'],
        'general_portals' => ['caption' => 'Home page of the customer and partner portal', 'alt' => 'Schematic illustration of a portal home page'],
        'general_reports' => ['caption' => 'Report screen with charts', 'alt' => 'Schematic illustration of a report screen made of charts and bars'],
    ],

    'author' => [
        'job_title' => 'Product and Engineering Team',
        'bio' => 'The team behind the product writes about their experience with ERP and CRM applications, licensing and update processes.',
    ],

    'categories' => [
        'erp_crm' => ['name' => 'ERP and CRM', 'slug' => 'erp-and-crm', 'description' => 'Articles on how ERP and CRM software is chosen, installed and used.'],
        'licensing' => ['name' => 'Licensing and Updates', 'slug' => 'licensing-and-updates', 'description' => 'Licenses, domain binding and safe updates for software that runs on your own server.'],
        'tips' => ['name' => 'Tips', 'slug' => 'tips', 'description' => 'Practical advice and checklists that make daily work easier.'],
    ],

    'tags' => [
        'erp' => ['name' => 'ERP', 'slug' => 'erp'],
        'crm' => ['name' => 'CRM', 'slug' => 'crm'],
        'licensing' => ['name' => 'Licensing', 'slug' => 'licensing'],
        'updates' => ['name' => 'Updates', 'slug' => 'updates'],
        'currency' => ['name' => 'Currency', 'slug' => 'currency'],
        'portals' => ['name' => 'Portals', 'slug' => 'portals'],
        'migration' => ['name' => 'Migration', 'slug' => 'migration'],
    ],
];
