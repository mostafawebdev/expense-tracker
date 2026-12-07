<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Services\MonthlySummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_up_one_month(): void
    {
        $software = Category::factory()->create(['name' => 'Software']);
        $travel = Category::factory()->create(['name' => 'Travel']);

        Expense::factory()->for($software)->create([
            'spent_on' => '2026-11-02', 'amount_cents' => 100_000, 'vat_cents' => 14_000,
        ]);
        Expense::factory()->for($software)->create([
            'spent_on' => '2026-11-20', 'amount_cents' => 50_000, 'vat_cents' => 7_000,
        ]);
        Expense::factory()->for($travel)->create([
            'spent_on' => '2026-11-21', 'amount_cents' => 30_000, 'vat_cents' => 0,
        ]);

        $summary = new MonthlySummary('2026-11');

        $this->assertSame(
            ['net' => 180_000, 'vat' => 21_000, 'gross' => 201_000, 'count' => 3],
            $summary->totals(),
        );
    }

    public function test_the_month_edges_are_exact(): void
    {
        Expense::factory()->create(['spent_on' => '2026-10-31', 'amount_cents' => 1_000]);
        Expense::factory()->create(['spent_on' => '2026-11-01', 'amount_cents' => 2_000]);
        Expense::factory()->create(['spent_on' => '2026-11-30', 'amount_cents' => 4_000]);
        Expense::factory()->create(['spent_on' => '2026-12-01', 'amount_cents' => 8_000]);

        $summary = new MonthlySummary('2026-11');

        $this->assertSame(6_000, $summary->totals()['net']);
        $this->assertSame(2, $summary->totals()['count']);
    }

    public function test_february_in_a_leap_year_ends_on_the_29th(): void
    {
        Expense::factory()->create(['spent_on' => '2028-02-29', 'amount_cents' => 5_000]);

        $this->assertSame(5_000, (new MonthlySummary('2028-02'))->totals()['net']);
    }

    public function test_it_groups_by_category_heaviest_first(): void
    {
        $software = Category::factory()->create(['name' => 'Software', 'colour' => '#0f766e']);
        $travel = Category::factory()->create(['name' => 'Travel', 'colour' => '#b45309']);

        Expense::factory()->for($software)->create(['spent_on' => '2026-11-02', 'amount_cents' => 90_000, 'vat_cents' => 10_000]);
        Expense::factory()->for($travel)->create(['spent_on' => '2026-11-03', 'amount_cents' => 40_000, 'vat_cents' => 0]);

        $rows = (new MonthlySummary('2026-11'))->byCategory();

        $this->assertSame('Software', $rows[0]['name']);
        $this->assertSame(100_000, $rows[0]['gross']);
        $this->assertSame(1, $rows[0]['count']);
        $this->assertSame('Travel', $rows[1]['name']);
        $this->assertSame(40_000, $rows[1]['gross']);
    }

    public function test_it_counts_what_is_missing_a_receipt(): void
    {
        Expense::factory()->create([
            'spent_on' => '2026-11-02', 'amount_cents' => 10_000, 'vat_cents' => 1_400,
            'receipt_path' => null,
        ]);
        Expense::factory()->create([
            'spent_on' => '2026-11-03', 'amount_cents' => 20_000, 'vat_cents' => 0,
            'receipt_path' => 'receipts/2026/11/x.png',
        ]);

        $this->assertSame(
            ['count' => 1, 'gross' => 11_400],
            (new MonthlySummary('2026-11'))->missingReceipts(),
        );
    }

    public function test_an_empty_month_is_all_zeros(): void
    {
        $summary = new MonthlySummary('2026-09');

        $this->assertSame(['net' => 0, 'vat' => 0, 'gross' => 0, 'count' => 0], $summary->totals());
        $this->assertTrue($summary->byCategory()->isEmpty());
        $this->assertSame(['count' => 0, 'gross' => 0], $summary->missingReceipts());
    }

    public function test_it_refuses_a_month_it_cannot_read(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MonthlySummary('November');
    }

    public function test_the_summary_page_renders_the_totals(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Software']);

        Expense::factory()->for($user)->for($category)->create([
            'spent_on' => '2026-11-02', 'amount_cents' => 125_000, 'vat_cents' => 17_500,
            'vendor' => 'Deploybox',
        ]);

        $this->actingAs($user)
            ->get('/summary?month=2026-11')
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('1,250.00')
            ->assertSee('Deploybox')
            ->assertSee('Software');
    }
}
