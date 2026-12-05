<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /** Sample books from the original template (no PDF attached). Idempotent by slug. */
    public function run(): void
    {
        $books = [
            ['sme-tax-guide', 'The Kenyan SME Tax Guide', 'Tax', 1500, 86, '#1F2A37', 'A plain-language guide to VAT, PAYE, turnover tax and income tax for small businesses, with deadline calendars and templates.', ['Tax types explained simply', 'KRA iTax walkthrough', 'Deadline calendar', 'Penalty avoidance checklist']],
            ['bookkeeping-weekend', 'Bookkeeping in a Weekend', 'Bookkeeping', 1200, 64, '#374A5E', 'Set up simple books for your business in two days, with ready-made ledgers and a monthly routine.', ['Chart of accounts', 'Excel ledger templates', 'Monthly close routine']],
            ['cashflow-workbook', 'The Cash-flow Workbook', 'Planning', 1800, 72, '#047857', 'A guided workbook and 12-month forecast template to see cash shortfalls before they happen.', ['12-month forecast template', 'Worked examples', 'Scenario planning exercises']],
            ['audit-ready-kit', 'Audit Readiness Kit', 'Audit', 2200, 58, '#334155', 'Checklists and schedules to prepare your records before the auditors arrive.', ['Year-end checklist', 'Fixed-asset register template', 'Audit file index']],
        ];

        foreach ($books as [$slug, $title, $category, $price, $pages, $color, $description, $inclusions]) {
            Book::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'category' => $category, 'price_kes' => $price, 'pages' => $pages,
                'cover_color' => $color, 'description' => $description, 'inclusions' => $inclusions, 'is_published' => true,
            ]);
        }
    }
}
