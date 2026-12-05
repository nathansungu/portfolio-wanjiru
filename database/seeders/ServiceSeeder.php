<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /** Sample services from the original template. Idempotent: matches on slug. */
    public function run(): void
    {
        $services = [
            ['tax-return', 'Annual Tax Return Filing', 6500, 'We prepare and file your KRA income tax return and send you a clear summary.', ['Review of your documents', 'iTax filing and receipt', 'Summary of tax paid or refundable'], '3 working days'],
            ['bookkeeping', 'Monthly Bookkeeping Package', 15000, 'Your books kept current each month with a financial pack you can read.', ['Bank reconciliation', 'Management accounts', 'Quarterly review call'], 'Monthly'],
            ['tax-health', 'Tax Health Check', 12000, 'A review of your VAT, PAYE and income tax positions to find risks before KRA does.', ['Compliance review', 'Risk report', '30-minute walk-through'], '5 working days'],
            ['audit-ready', 'Audit Readiness Review', 25000, 'Get your records in shape before the auditors arrive.', ['Gap analysis', 'Schedules checklist', 'Remediation plan'], '1 week'],
            ['budget-model', 'Budget and Cash-flow Model', 30000, 'A 12-month budget and cash-flow forecast in Excel built around your business.', ['Custom model', 'Scenario testing', 'Handover training'], '2 weeks'],
        ];

        foreach ($services as $i => [$slug, $name, $price, $description, $inclusions, $turnaround]) {
            Service::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'price_kes' => $price,
                'description' => $description,
                'inclusions' => $inclusions,
                'turnaround' => $turnaround,
                'is_published' => true,
                'sort_order' => $i,
            ]);
        }
    }
}
