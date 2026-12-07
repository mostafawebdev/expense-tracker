<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/expenses')->assertRedirect('/login');
        $this->get('/summary')->assertRedirect('/login');
    }

    public function test_a_user_can_sign_in_and_out(): void
    {
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_wrong_password_does_not_sign_anyone_in(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => $this->user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_it_saves_an_expense_with_amounts_as_cents(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->user)
            ->post('/expenses', [
                'spent_on' => '2026-11-14',
                'vendor' => 'Paper & Co',
                'description' => 'Sketchbooks',
                'category_id' => $category->id,
                'amount' => '1,250.75',
                'vat' => '175.10',
                'payment_method' => 'card',
            ])
            ->assertRedirect('/expenses?month=2026-11');

        $expense = Expense::sole();

        $this->assertSame(125_075, $expense->amount_cents);
        $this->assertSame(17_510, $expense->vat_cents);
        $this->assertSame(142_585, $expense->grossCents());
        $this->assertSame($this->user->id, $expense->user_id);
        $this->assertSame('Paper & Co', $expense->vendor);
    }

    public function test_vat_is_optional(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->user)->post('/expenses', [
            'spent_on' => '2026-11-14',
            'vendor' => 'Nile Cab',
            'category_id' => $category->id,
            'amount' => '90',
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, Expense::sole()->vat_cents);
    }

    public function test_it_rejects_an_expense_dated_in_the_future(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->user)
            ->post('/expenses', [
                'spent_on' => now()->addDay()->toDateString(),
                'vendor' => 'Paper & Co',
                'category_id' => $category->id,
                'amount' => '10',
                'payment_method' => 'card',
            ])
            ->assertSessionHasErrors('spent_on');

        $this->assertSame(0, Expense::count());
    }

    public function test_it_rejects_a_malformed_amount(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->user)
            ->post('/expenses', [
                'spent_on' => '2026-11-14',
                'vendor' => 'Paper & Co',
                'category_id' => $category->id,
                'amount' => '12.345',
                'payment_method' => 'card',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_it_rejects_an_unknown_category(): void
    {
        $this->actingAs($this->user)
            ->post('/expenses', [
                'spent_on' => '2026-11-14',
                'vendor' => 'Paper & Co',
                'category_id' => 999,
                'amount' => '10',
                'payment_method' => 'card',
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_a_receipt_is_stored_privately_and_served_through_the_app(): void
    {
        Storage::fake('local');
        $category = Category::factory()->create();

        $this->actingAs($this->user)->post('/expenses', [
            'spent_on' => '2026-11-14',
            'vendor' => 'NovaTech Store',
            'category_id' => $category->id,
            'amount' => '4500',
            'payment_method' => 'card',
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])->assertSessionHasNoErrors();

        $expense = Expense::sole();

        $this->assertNotNull($expense->receipt_path);
        $this->assertStringStartsWith('receipts/2026/11/', $expense->receipt_path);
        $this->assertSame('receipt.png', $expense->receipt_name);
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->actingAs($this->user)
            ->get(route('expenses.receipt', $expense))
            ->assertOk()
            ->assertDownload('receipt.png');
    }

    public function test_the_receipt_route_404s_when_there_is_no_file(): void
    {
        $expense = Expense::factory()->for($this->user)->create(['receipt_path' => null]);

        $this->actingAs($this->user)
            ->get(route('expenses.receipt', $expense))
            ->assertNotFound();
    }

    public function test_a_new_upload_replaces_the_old_receipt(): void
    {
        Storage::fake('local');
        $category = Category::factory()->create();

        $this->actingAs($this->user)->post('/expenses', [
            'spent_on' => '2026-11-14',
            'vendor' => 'NovaTech Store',
            'category_id' => $category->id,
            'amount' => '4500',
            'payment_method' => 'card',
            'receipt' => UploadedFile::fake()->image('first.png'),
        ]);

        $expense = Expense::sole();
        $first = $expense->receipt_path;

        $this->actingAs($this->user)->put(route('expenses.update', $expense), [
            'spent_on' => '2026-11-14',
            'vendor' => 'NovaTech Store',
            'category_id' => $category->id,
            'amount' => '4600',
            'payment_method' => 'card',
            'receipt' => UploadedFile::fake()->image('second.png'),
        ])->assertSessionHasNoErrors();

        $expense->refresh();

        $this->assertSame('second.png', $expense->receipt_name);
        $this->assertSame(460_000, $expense->amount_cents);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($expense->receipt_path);
    }

    public function test_deleting_an_expense_removes_its_receipt_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('receipts/2026/11/one.png', 'bytes');

        $expense = Expense::factory()->for($this->user)->create([
            'receipt_path' => 'receipts/2026/11/one.png',
            'receipt_name' => 'one.png',
        ]);

        $this->actingAs($this->user)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect();

        $this->assertSame(0, Expense::count());
        Storage::disk('local')->assertMissing('receipts/2026/11/one.png');
    }

    public function test_the_list_only_shows_the_chosen_month(): void
    {
        Expense::factory()->for($this->user)->create([
            'spent_on' => '2026-10-31', 'vendor' => 'October vendor',
        ]);
        Expense::factory()->for($this->user)->create([
            'spent_on' => '2026-11-01', 'vendor' => 'November vendor',
        ]);
        Expense::factory()->for($this->user)->create([
            'spent_on' => '2026-11-30', 'vendor' => 'Last day vendor',
        ]);

        $this->actingAs($this->user)
            ->get('/expenses?month=2026-11')
            ->assertOk()
            ->assertSee('November vendor')
            ->assertSee('Last day vendor')
            ->assertDontSee('October vendor');
    }

    public function test_the_list_can_be_filtered_by_category(): void
    {
        $software = Category::factory()->create(['name' => 'Software']);
        $travel = Category::factory()->create(['name' => 'Travel']);

        Expense::factory()->for($this->user)->for($software)->create([
            'spent_on' => '2026-11-02', 'vendor' => 'Deploybox',
        ]);
        Expense::factory()->for($this->user)->for($travel)->create([
            'spent_on' => '2026-11-03', 'vendor' => 'Nile Cab',
        ]);

        $this->actingAs($this->user)
            ->get('/expenses?month=2026-11&category='.$software->id)
            ->assertOk()
            ->assertSee('Deploybox')
            ->assertDontSee('Nile Cab');
    }

    public function test_a_nonsense_month_falls_back_to_the_current_one(): void
    {
        $this->actingAs($this->user)
            ->get('/expenses?month=not-a-month')
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary->month === now()->format('Y-m'));
    }
}
