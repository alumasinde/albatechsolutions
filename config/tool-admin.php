<?php
declare(strict_types=1);

/*
 * What Admin → Tools & rates lets you edit, per data set in ToolData::KEYS.
 *
 * fields: dotted path => [label, type, help?]
 * tables: dotted path => [label, rows, columns, help?]
 *   rows: 'list'  rows can be added and removed (bands)
 *         'keyed' fixed keys, edit only (one row per tool, tax type...)
 *         'keyed+' fixed keys, new rows allowed (key made from the label)
 *   columns: key/index => [label, type]
 * types: text, longtext, number, int, percent (stored as a fraction),
 *        date, bool, select:a|b|c; a trailing ? allows blank = none.
 * repeat: the data set is a list of records with this shape (PAYE rules).
 */
return [
    'tools' => [
        'title' => 'Tools page listing',
        'intro' => 'Names and descriptions on the Tools page, the "New" badge, and hiding a tool. A hidden tool disappears from the site, sitemap and menus and its page returns "not found".',
        'tables' => [
            '' => ['Tools', 'keyed', [
                'name' => ['Name', 'text'], 'blurb' => ['Short description', 'longtext'], 'cta' => ['Link text', 'text'],
                'icon' => ['Icon text', 'text'], 'group' => ['Section', 'select:tax|money|education|business'],
                'new' => ['New badge', 'bool'], 'hidden' => ['Hidden', 'bool'],
            ]],
        ],
    ],
    'paye-rates' => [
        'title' => 'PAYE, NSSF, SHIF & Housing Levy',
        'tool' => 'paye-calculator',
        'intro' => 'Each ruleset applies from its effective date until the next one starts. When rates change, click "Add a new ruleset", set the new effective date and edit what changed. Keep old rulesets so past months still calculate correctly.',
        'repeat' => true,
        'fields' => [
            'id' => ['ID', 'text', 'Short unique name, e.g. ke-2027.01'],
            'label' => ['Label', 'text', 'Shown to visitors, e.g. January 2027'],
            'effective_from' => ['Effective from', 'date'],
            'verified_on' => ['Checked on', 'date?'],
            'paye.personal_relief_monthly' => ['Personal relief / month (KES)', 'number'],
            'paye.non_cash_benefit_threshold_monthly' => ['Non-cash benefit threshold / month (KES)', 'number'],
            'nssf.employee_rate' => ['NSSF employee rate', 'percent'],
            'nssf.employer_rate' => ['NSSF employer rate', 'percent'],
            'nssf.tier1_pay_ceiling' => ['NSSF Tier I ceiling (KES)', 'number'],
            'nssf.upper_earnings_limit' => ['NSSF upper earnings limit (KES)', 'number'],
            'shif.employee_rate' => ['SHIF rate', 'percent'],
            'shif.minimum_monthly' => ['SHIF minimum / month (KES)', 'number'],
            'housing_levy.employee_rate' => ['Housing Levy employee rate', 'percent'],
            'housing_levy.employer_rate' => ['Housing Levy employer rate', 'percent'],
            'nita.employer_monthly' => ['NITA / month (KES)', 'number'],
            'reliefs.pension_cap_monthly' => ['Pension deduction cap / month (KES)', 'number'],
            'reliefs.mortgage_interest_cap_monthly' => ['Mortgage interest cap / month (KES)', 'number'],
            'reliefs.insurance_relief_rate' => ['Insurance relief rate', 'percent'],
            'reliefs.insurance_relief_cap_monthly' => ['Insurance relief cap / month (KES)', 'number'],
        ],
        'tables' => [
            'paye.bands' => ['PAYE bands (monthly taxable pay)', 'list', [
                'up_to' => ['Up to (KES), blank for the top band', 'number?'], 'rate' => ['Rate', 'percent'],
            ]],
        ],
    ],
    'paye-proposals' => [
        'title' => 'Zero-PAYE Bill (proposal)',
        'tool' => 'zero-paye-calculator',
        'intro' => 'The proposed PAYE schedule compared against today\'s payslip. If the Bill becomes law, add it as a new ruleset under PAYE rules with its effective date, then update the status here.',
        'fields' => [
            'zero-paye.label' => ['Label', 'text'],
            'zero-paye.status' => ['Status line', 'text', 'e.g. "Proposal, not yet law (checked 14 December 2026)"'],
            'zero-paye.paye.personal_relief_monthly' => ['Personal relief / month (KES)', 'number'],
        ],
        'tables' => [
            'zero-paye.paye.bands' => ['Proposed PAYE bands', 'list', [
                'up_to' => ['Up to (KES), blank for the top band', 'number?'], 'rate' => ['Rate', 'percent'],
            ]],
        ],
    ],
    'mpesa-rates' => [
        'title' => 'M-Pesa charges',
        'tool' => 'mpesa-charges',
        'intro' => 'Safaricom customer tariffs. Each row is an amount band.',
        'fields' => [
            'max_transaction' => ['Max per transaction (KES)', 'number'],
            'daily_limit' => ['Daily limit (KES)', 'number'],
            'min_withdrawal' => ['Minimum agent withdrawal (KES)', 'number'],
        ],
        'tables' => [
            'bands' => ['Send and agent withdrawal fees', 'list', [
                0 => ['From (KES)', 'number'], 1 => ['To (KES)', 'number'], 2 => ['Send fee', 'number'], 3 => ['Agent withdrawal fee (blank = not allowed)', 'number?'],
            ]],
            'atm' => ['ATM withdrawal fees', 'list', [0 => ['From (KES)', 'number'], 1 => ['To (KES)', 'number'], 2 => ['ATM fee', 'number']]],
        ],
    ],
    'fuliza-rates' => [
        'title' => 'Fuliza charges',
        'tool' => 'fuliza-calculator',
        'fields' => [
            'checked_on' => ['Checked on', 'date'],
            'access_fee_rate' => ['Access fee', 'percent'],
            'excise_rate' => ['Excise duty on fees', 'percent'],
            'max_limit' => ['Highest Fuliza limit (KES)', 'number'],
            'free_days' => ['Free days', 'int'],
            'free_days_max_amount' => ['Free days apply up to (KES)', 'number'],
        ],
        'tables' => [
            'daily' => ['Daily maintenance fee', 'list', [0 => ['From (KES)', 'number'], 1 => ['To (KES)', 'number'], 2 => ['Fee per day (KES)', 'number']]],
        ],
    ],
    'kra-penalties' => [
        'title' => 'KRA penalties & amnesty',
        'tool' => 'kra-penalty-calculator',
        'fields' => [
            'interest_monthly' => ['Interest per month', 'percent'],
            'payment_rate' => ['Late payment penalty', 'percent'],
            'amnesty.periods_up_to' => ['Amnesty covers periods up to', 'date'],
            'amnesty.pay_by' => ['Amnesty: pay principal by', 'date'],
        ],
        'tables' => [
            'types' => ['Late filing penalty by tax', 'keyed', [
                'label' => ['Tax', 'text'], 'filing_rate' => ['Rate of tax due', 'percent?'],
                'filing_min' => ['Or at least (KES)', 'number?'], 'filing_per_month' => ['Flat per month (KES)', 'number?'],
            ], 'Use either rate + minimum, or a flat amount per month (Turnover Tax).'],
        ],
    ],
    'energy-prices' => [
        'title' => 'Fuel & electricity prices',
        'tool' => 'ev-vs-petrol-calculator',
        'intro' => 'Defaults that prefill the Electric vs Petrol calculator. EPRA publishes new pump prices on the 14th of each month.',
        'fields' => [
            'fuel_period' => ['EPRA price period', 'text', 'e.g. 15 December 2026 to 14 January 2027'],
            'petrol' => ['Super petrol, Nairobi (KES/litre)', 'number'],
            'diesel' => ['Diesel, Nairobi (KES/litre)', 'number'],
            'em_tariff.peak' => ['E-mobility tariff, peak energy charge (KES/kWh)', 'number', 'Shown in the page text'],
            'em_tariff.offpeak' => ['E-mobility tariff, off-peak energy charge (KES/kWh)', 'number'],
        ],
        'tables' => [
            'power' => ['Electricity price presets (all-in KES per kWh)', 'keyed', ['label' => ['Name', 'text'], 'price' => ['KES / kWh', 'number']]],
            'vehicles' => ['Vehicle presets', 'keyed', [
                'label' => ['Vehicle', 'text'], 'km_per_litre' => ['Km per litre', 'number'], 'kwh_per_km' => ['kWh per km', 'number'],
                'km_per_day' => ['Km per day', 'number'], 'premium' => ['Extra price of EV (KES)', 'number'],
            ]],
        ],
    ],
    'website-cost' => [
        'title' => 'Website cost calculator prices',
        'tool' => 'website-cost-calculator',
        'tables' => [
            'types' => ['Website types', 'keyed+', ['label' => ['Name', 'text'], 'price' => ['Price (KES)', 'number'], 'note' => ['Description', 'longtext']]],
            'addons' => ['Extras', 'keyed+', ['label' => ['Name', 'text'], 'price' => ['Price (KES)', 'number'], 'suffix' => ['Suffix ("/ year", "/ month" = recurring, or "one-off")', 'text?']]],
        ],
    ],
];
