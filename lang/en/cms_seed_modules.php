<?php

/*
| Module profile seed content: the page text for each module in the catalog. Prices and scope are read from the
| catalog; only the description lives here. `CmsModuleProfileSeeder` writes it on first install; afterwards it is edited in the panel.
*/

return [
    'cta' => [
        'title' => 'Is This Module Right for You?',
        'text' => 'Describe how you work and we will look together at how the module fits your processes.',
        'primary' => 'Contact Us',
        'secondary' => 'View Pricing',
    ],

    'modules' => [
        'production' => [
            'slug' => 'manufacturing',
            'headline' => 'Manufacturing',
            'tagline' => 'The whole shop-floor flow, from work orders to quality control.',
            'summary' => 'Work orders, bills of materials, stations, capacity planning and quality control. Production management tied to inventory.',
            'seo_title' => 'Manufacturing Module: Work Orders, BOMs, Capacity',
            'body' => '<p>The manufacturing module manages the shop-floor flow from sales order to finished product on the same records as inventory. Which job runs on which station, with which material and in which order is visible in one plan.</p><h2>What You Can Do</h2><ul><li>Define bills of materials and calculate material requirements automatically</li><li>Plan work orders by station and capacity</li><li>Record production and quality results from station screens</li></ul><p>The module builds on the core inventory management; consumed material and produced goods are posted as stock movements.</p>',
            'features' => [
                ['title' => 'Work Orders', 'text' => 'Create work orders from sales orders and track their status and owner.'],
                ['title' => 'Bills of Materials', 'text' => 'Calculate material requirements from the BOM and spot shortages in advance.'],
                ['title' => 'Stations and Capacity', 'text' => 'Balance the workload with a station-based plan and a capacity board.'],
                ['title' => 'Quality Control', 'text' => 'Record quality results at production stages and follow up on non-conformities.'],
            ],
        ],
        'service_field' => [
            'slug' => 'field-service',
            'headline' => 'Field Service',
            'tagline' => 'From service request to installation, all field work in one place.',
            'summary' => 'Service requests, warranty tracking, field visits, installation records, spare parts and a knowledge base.',
            'seo_title' => 'Field Service Module: Requests, Warranty, Installation',
            'body' => '<p>The field service module carries a customer request to the team in the field and from there to the invoice. Warranty status, spare parts used and work performed are gathered in the same record.</p><h2>What You Can Do</h2><ul><li>Manage service requests by owner and resolution time</li><li>Assign visits and installation jobs to field staff</li><li>Track warranty records and spare part usage</li></ul><p>Field teams follow their tasks from their own portal and from a phone. The module uses stock and personnel records.</p>',
            'features' => [
                ['title' => 'Service Requests', 'text' => 'Collect requests in a queue, assign them and track resolution time.'],
                ['title' => 'Warranty Tracking', 'text' => 'A product’s warranty status shows up automatically on the service record.'],
                ['title' => 'Field Visits and Installation', 'text' => 'Assign visits and installation jobs to the team and record the result from the field.'],
                ['title' => 'Spare Parts and Knowledge Base', 'text' => 'Deduct the parts used from stock and keep solutions in a shared knowledge base.'],
            ],
        ],
        'hr' => [
            'slug' => 'human-resources',
            'headline' => 'Human Resources',
            'tagline' => 'Every personnel process, from leave to payroll.',
            'summary' => 'Leave and overtime, timesheets and shifts, payroll, expenses, performance, recruiting and document management.',
            'seo_title' => 'HR Module: Leave, Timesheets and Payroll',
            'body' => '<p>The human resources module adds working schedules and pay processes on top of the core personnel record. An employee’s leave, overtime and expenses gather on the same person card.</p><h2>What You Can Do</h2><ul><li>Manage leave and overtime requests with an approval flow</li><li>Prepare timesheets and shift plans</li><li>Record payroll and expense processes</li></ul><p>Recruiting, performance reviews and personnel documents are also part of the module.</p>',
            'features' => [
                ['title' => 'Leave and Overtime', 'text' => 'Run requests through an approval flow and track balances automatically.'],
                ['title' => 'Timesheets and Shifts', 'text' => 'Manage working hours and shift plans from one place.'],
                ['title' => 'Payroll and Expenses', 'text' => 'Handle pay calculations and personnel expenses in recorded processes.'],
                ['title' => 'Recruiting and Performance', 'text' => 'Follow candidates and review periods in the same system.'],
            ],
        ],
        'accounting' => [
            'slug' => 'accounting',
            'headline' => 'Accounting',
            'tagline' => 'Full accounting on a double-entry ledger.',
            'summary' => 'Chart of accounts, journal entries, trial balance, ledger, financial statements, period close and reconciliation.',
            'seo_title' => 'Accounting Module: Chart of Accounts and Ledger',
            'body' => '<p>The accounting module builds a double-entry ledger on top of the core finance basics. Movements arising from sales and purchasing documents are carried into journal entries.</p><h2>What You Can Do</h2><ul><li>Adapt the chart of accounts to your business</li><li>Enter journal entries and produce the trial balance and ledger</li><li>Close periods and follow account reconciliations</li></ul><p>No entry can be backdated into a closed period; corrections are made with a reversing entry.</p>',
            'features' => [
                ['title' => 'Chart of Accounts', 'text' => 'Build and adjust the account tree to fit your business.'],
                ['title' => 'Entries and Ledger', 'text' => 'Enter journal entries and get the ledger and trial balance instantly.'],
                ['title' => 'Financial Statements', 'text' => 'Produce reports such as the balance sheet and income statement from the records.'],
                ['title' => 'Period Close and Reconciliation', 'text' => 'Lock the period and check account reconciliations regularly.'],
            ],
        ],
        'automation' => [
            'slug' => 'automation',
            'headline' => 'Automation',
            'tagline' => 'Put repetitive work under rules.',
            'summary' => 'Automate repeating work with a rule engine, workflows, scheduled tasks and webhooks.',
            'seo_title' => 'Automation Module: Rules, Workflows and Webhooks',
            'body' => '<p>The automation module turns “when this happens, do that” work into rules. Without writing code, you can trigger a notification, a task or a record update whenever the conditions you define are met.</p><h2>What You Can Do</h2><ul><li>Build conditional rules and multi-step workflows</li><li>Schedule tasks for set times and days</li><li>Forward events to other systems with webhooks</li></ul><p>Rule templates help you get started quickly with the most common scenarios.</p>',
            'features' => [
                ['title' => 'Rule Engine', 'text' => 'Run operations on their own with rules made of conditions and actions.'],
                ['title' => 'Workflows', 'text' => 'Define multi-step processes in sequence, with approval points.'],
                ['title' => 'Scheduled Tasks', 'text' => 'Run reports, reminders and checks at the times you choose.'],
                ['title' => 'Webhooks', 'text' => 'Pass events in the system to outside applications right away.'],
            ],
        ],
        'project' => [
            'slug' => 'project-management',
            'headline' => 'Project Management',
            'tagline' => 'Manage projects with their tasks, time and files.',
            'summary' => 'Projects, tasks, time tracking, project files and a Gantt view in one module.',
            'seo_title' => 'Project Module: Tasks, Time Tracking and Gantt',
            'body' => '<p>The project module splits customer-related work into tasks and keeps each task’s time, owner and files in one place. The Gantt view shows how the project runs along the calendar.</p><h2>What You Can Do</h2><ul><li>Break projects into tasks and owners</li><li>Record time worked and link it to the project</li><li>Store project files together with the related task</li></ul><p>Projects are linked to customer records; you reach them from the customer card.</p>',
            'features' => [
                ['title' => 'Projects and Tasks', 'text' => 'Split the project into tasks and assign owners and due dates.'],
                ['title' => 'Time Tracking', 'text' => 'Log time worked against a task and follow project cost.'],
                ['title' => 'Project Files', 'text' => 'Keep documents and drawings in the relevant project and task.'],
                ['title' => 'Gantt View', 'text' => 'Follow the order and dependencies of tasks on the calendar.'],
            ],
        ],
    ],
];
