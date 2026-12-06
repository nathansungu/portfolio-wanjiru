<?php

/*
| About-page defaults (sample copy). The owner-editable lead and story move to
| the database in the "About page" admin step; these remain as fallbacks.
*/
return [

    'lead' => 'I am Wanjiru, an auditor and financial advisor based in Nairobi. I help business owners understand their numbers and stay on the right side of KRA.',

    'story' => "I started my career at a Big Four firm in Nairobi, auditing everything from small shops to large NGOs. I saw the same pattern again and again: businesses rarely failed because of bad ideas. They struggled because nobody explained their numbers in plain language.\n\nSo I opened my own practice. Today I work with SMEs, SACCOs and NGOs on audit, tax and financial planning. I believe good financial advice should be clear, honest and on time.\n\nOutside client work, I mentor young accountants and write about tax and finance.",

    // Hero figures on the home page. Sample values: the owner replaces them in the dashboard.
    'stats' => [
        ['value' => '12+', 'label' => 'years of experience'],
        ['value' => '200+', 'label' => 'clients served'],
        ['value' => 'CPA(K)', 'label' => 'ICPAK member'],
    ],

    'credentials' => [
        'CPA(K) · ICPAK member no. 12345',
        'KRA registered tax agent',
        'BCom Accounting',
        'MBA Finance',
        'IFRS certificate',
    ],

    'journey' => [
        ['year' => '2014', 'title' => 'Audit associate', 'text' => 'Joined a Big Four firm in Nairobi and audited retail, agriculture and NGO clients.'],
        ['year' => '2018', 'title' => 'Audit senior', 'text' => 'Led statutory and donor-funded audits and trained new associates.'],
        ['year' => '2020', 'title' => 'Opened my own practice', 'text' => 'Started serving SMEs, SACCOs and NGOs from Westlands.'],
        ['year' => '2023', 'title' => 'Went digital', 'text' => 'Launched online services, booking and financial toolkits for clients.'],
        ['year' => 'Today', 'title' => '200+ clients', 'text' => 'Helping business owners keep clean books and plan with confidence.'],
    ],

    // "How it works" on the home page. Draft wording for the owner to approve.
    'steps' => [
        ['title' => 'Book a free intro call', 'text' => 'Pick a time that suits you. Thirty minutes, online or in person, no obligation.'],
        ['title' => 'We review your numbers', 'text' => 'I look at where you are today: your books, filings and the questions keeping you up at night.'],
        ['title' => 'You get a clear plan', 'text' => 'A plain-language plan with fees agreed up front, so you know exactly what happens next.'],
    ],

    'principles' => [
        ['title' => 'Plain language', 'text' => 'No jargon. You will always understand what I am telling you and why.'],
        ['title' => 'On time', 'text' => 'Deadlines are kept, and I tell you early if something needs more time.'],
        ['title' => 'Confidential', 'text' => 'Your financial information is private and handled with care.'],
    ],

];
