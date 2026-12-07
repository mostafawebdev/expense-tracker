<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private function lines(string $csv): array
    {
        return array_map(
            fn (string $line) => str_getcsv($line, ',', '"', ''),
            array_values(array_filter(explode("\n", trim($csv)))),
        );
    }

    public function test_guests_cannot_download_the_export(): void
    {
        $this->get('/summary/export.csv?month=2026-11')->assertRedirect('/login');
    }

    public function test_the_export_has_a_header_a_row_per_expense_and_a_total(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Travel']);

        Expense::factory()->for($user)->for($category)->create([
            'spent_on' => '2026-11-03',
            'vendor' => 'Nile Cab',
            'description' => 'Airport run',
            'amount_cents' => 45_000,
            'vat_cents' => 0,
            'payment_method' => 'cash',
            'receipt_path' => 'receipts/2026/11/nile.png',
        ]);
        Expense::factory()->for($user)->for($category)->create([
            'spent_on' => '2026-11-09',
            'vendor' => 'Delta Regional',
            'description' => null,
            'amount_cents' => 320_000,
            'vat_cents' => 44_800,
            'payment_method' => 'card',
            'receipt_path' => null,
        ]);

        $response = $this->actingAs($user)->get('/summary/export.csv?month=2026-11');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString(
            'attachment; filename="expenses-2026-11.csv"',
            $response->headers->get('Content-Disposition'),
        );

        $rows = $this->lines($response->getContent());

        $this->assertSame(
            ['Date', 'Vendor', 'Description', 'Category', 'Payment method', 'Net', 'VAT', 'Gross', 'Currency', 'Receipt'],
            $rows[0],
        );
        $this->assertSame(['2026-11-03', 'Nile Cab', 'Airport run', 'Travel', 'Cash', '450.00', '0.00', '450.00', 'EGP', 'yes'], $rows[1]);
        $this->assertSame(['2026-11-09', 'Delta Regional', '', 'Travel', 'Card', '3200.00', '448.00', '3648.00', 'EGP', 'no'], $rows[2]);
        $this->assertSame(['', 'Total', '', '', '', '3650.00', '448.00', '4098.00', 'EGP', '1/2'], $rows[3]);
    }

    public function test_a_vendor_name_with_a_comma_survives_the_round_trip(): void
    {
        $user = User::factory()->create();

        Expense::factory()->for($user)->create([
            'spent_on' => '2026-11-04',
            'vendor' => 'Paper, Ink & Co',
            'description' => 'He said "send it"',
            'amount_cents' => 1_000,
            'vat_cents' => 0,
        ]);

        $response = $this->actingAs($user)->get('/summary/export.csv?month=2026-11');
        $rows = $this->lines($response->getContent());

        $this->assertSame('Paper, Ink & Co', $rows[1][1]);
        $this->assertSame('He said "send it"', $rows[1][2]);
    }

    public function test_the_export_only_covers_the_month_asked_for(): void
    {
        $user = User::factory()->create();

        Expense::factory()->for($user)->create(['spent_on' => '2026-10-30', 'vendor' => 'October vendor', 'amount_cents' => 1_000]);
        Expense::factory()->for($user)->create(['spent_on' => '2026-11-02', 'vendor' => 'November vendor', 'amount_cents' => 2_000]);

        $rows = $this->lines($this->actingAs($user)->get('/summary/export.csv?month=2026-11')->getContent());

        $this->assertCount(3, $rows);
        $this->assertSame('November vendor', $rows[1][1]);
    }
}
