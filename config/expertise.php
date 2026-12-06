<?php

/*
| Public "areas of expertise" content (sample copy — replace with the real details).
| Keyed by URL slug; order here is the display order.
*/
return [

    'audit' => [
        'title' => 'Audit and Assurance',
        'summary' => 'Statutory and internal audit for SMEs, NGOs and SACCOs.',
        'years' => '12 years',
        'experience' => [
            'Statutory audits for 60+ companies across retail, agriculture and NGOs',
            'Eight years at a Big Four firm, Nairobi',
            'SACCO and donor-funded project audits (USAID, EU)',
        ],
        'skills' => ['IFRS for SMEs', 'ISA audit methodology', 'Internal controls', 'Donor compliance', 'Audit committees'],
        'offer' => ['Annual statutory audit', 'Agreed-upon procedures', 'Donor grant audits', 'Management letters with practical fixes'],
        // Related services (slugs) shown on the area's page; unknown or unpublished ones are skipped.
        'services' => ['audit-ready'],
    ],

    'tax' => [
        'title' => 'Tax Advisory',
        'summary' => 'KRA compliance, planning and dispute support.',
        'years' => '10 years',
        'experience' => [
            'Corporate and personal tax planning for 200+ clients',
            'Representation in KRA audits and objections',
            'VAT, PAYE and withholding tax health checks',
        ],
        'skills' => ['Income tax', 'VAT', 'Transfer pricing basics', 'KRA iTax', 'Tax disputes'],
        'offer' => ['Annual returns filing', 'Tax health checks', 'Objection and appeal support', 'Tax planning for founders'],
        // Related services (slugs) shown on the area's page; unknown or unpublished ones are skipped.
        'services' => ['tax-return', 'tax-health'],
    ],

    'advisory' => [
        'title' => 'Financial Advisory',
        'summary' => 'Budgeting, cash-flow and investment-readiness guidance.',
        'years' => '9 years',
        'experience' => [
            'Fractional finance lead for 15 startups',
            'Prepared investor-ready models for raises up to USD 2M',
            'Cash-flow turnaround for family businesses',
        ],
        'skills' => ['Financial modelling', 'Budgeting', 'Cash-flow forecasting', 'Valuation', 'Business planning'],
        'offer' => ['Monthly advisory retainer', 'Investor-ready financial models', 'Budget and forecast builds', 'Business valuation'],
        // Related services (slugs) shown on the area's page; unknown or unpublished ones are skipped.
        'services' => ['budget-model', 'bookkeeping'],
    ],

    'risk' => [
        'title' => 'Risk and Internal Controls',
        'summary' => 'Fraud prevention, controls design and compliance reviews.',
        'years' => '8 years',
        'experience' => [
            'Designed controls for 25+ finance teams',
            'Fraud risk assessments for SACCOs and NGOs',
            'Policy manuals and segregation-of-duties reviews',
        ],
        'skills' => ['Fraud risk', 'Process mapping', 'Policy writing', 'Compliance reviews', 'Training'],
        'offer' => ['Controls assessment', 'Fraud risk review', 'Finance policy manuals', 'Staff training workshops'],
        // Related services (slugs) shown on the area's page; unknown or unpublished ones are skipped.
        'services' => ['audit-ready', 'tax-health'],
    ],

];
