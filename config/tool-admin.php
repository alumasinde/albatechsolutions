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
                'icon' => ['Icon text', 'text'], 'group' => ['Section', 'select:tax|business'],
                'new' => ['New badge', 'bool'], 'hidden' => ['Hidden', 'bool'],
            ]],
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
    'website-cost' => [
        'title' => 'Website cost calculator prices',
        'tool' => 'website-cost-calculator',
        'tables' => [
            'types' => ['Website types', 'keyed+', ['label' => ['Name', 'text'], 'price' => ['Price (KES)', 'number'], 'note' => ['Description', 'longtext']]],
            'addons' => ['Extras', 'keyed+', ['label' => ['Name', 'text'], 'price' => ['Price (KES)', 'number'], 'suffix' => ['Suffix ("/ year", "/ month" = recurring, or "one-off")', 'text?']]],
        ],
    ],
];
