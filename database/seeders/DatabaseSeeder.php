<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Invented demo data: three months of freelance spending for a fictional
 * designer. Every vendor, amount and receipt here is made up.
 */
class DatabaseSeeder extends Seeder
{
    /** @var list<array{0:string, 1:string}> name, colour */
    private array $categories = [
        ['Software & subscriptions', '#0f766e'],
        ['Hardware', '#1d4ed8'],
        ['Travel', '#b45309'],
        ['Meals & coffee', '#be123c'],
        ['Studio supplies', '#7c3aed'],
        ['Marketing', '#0369a1'],
        ['Accounting', '#475467'],
    ];

    /** @var list<array{0:string, 1:int, 2:string, 3:?string}> category index, vendor, description, payment method */
    private array $vendors = [
        [0, 'Deploybox', 'Staging server, monthly', 'card'],
        [0, 'Gridline Cloud', 'Object storage', 'card'],
        [0, 'Codefox', 'Editor licence, annual', 'card'],
        [0, 'Fontstand', 'Type licence, 3 months', 'card'],
        [1, 'NovaTech Store', 'Colour calibrator', 'card'],
        [1, 'Cable & Co', 'USB-C hub and 2 m cable', 'cash'],
        [1, 'NovaTech Store', 'Replacement stylus tips', 'card'],
        [2, 'Nile Cab', 'Airport run to the client office', 'cash'],
        [2, 'Delta Regional', 'Return flight, one-day workshop', 'card'],
        [2, 'Cairo Air Shuttle', 'Seat upgrade, long leg', 'card'],
        [3, 'Zahra Cafe', 'Working lunch with a client', 'cash'],
        [3, 'Bread & Salt', 'Coffee, four meetings', 'cash'],
        [3, 'Zahra Cafe', 'Team lunch after handover', 'cash'],
        [4, 'Paper & Co', 'A5 sketchbooks, pack of 5', 'card'],
        [4, 'Desk Supply', 'Monitor arm', 'card'],
        [4, 'Paper & Co', 'Printer paper and ink', 'card'],
        [5, 'Adreach', 'Campaign, two weeks', 'card'],
        [5, 'Printworks', 'Business cards, 250', 'transfer'],
        [5, 'Adreach', 'Landing page ads', 'card'],
        [6, 'Hoda Bassiouny CPA', 'Quarterly filing', 'transfer'],
        [6, 'Hoda Bassiouny CPA', 'Payroll advice', 'transfer'],
    ];

    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Layla Mansour',
            'email' => 'layla@studio.example',
            'password' => 'password',
        ]);

        $categories = collect($this->categories)
            ->map(fn (array $row, int $index) => Category::create([
                'name' => $row[0],
                'colour' => $row[1],
                'position' => $index,
            ]));

        $receipts = 0;

        foreach ([2, 1, 0] as $monthsAgo) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $entries = $monthsAgo === 0 ? 12 : 16;

            for ($i = 0; $i < $entries; $i++) {
                [$categoryIndex, $vendor, $description, $method] = $this->vendors[($monthsAgo * 7 + $i) % count($this->vendors)];

                $net = 12_000 + (($i * 3_700 + $monthsAgo * 11_000) % 280_000);
                $vat = in_array($categoryIndex, [0, 1, 5], true) ? (int) round($net * 0.14) : 0;
                $day = min(1 + (($i * 3) % 26), (int) $month->copy()->endOfMonth()->format('j'));

                $expense = Expense::create([
                    'user_id' => $user->id,
                    'category_id' => $categories[$categoryIndex]->id,
                    'spent_on' => $month->copy()->day($day)->toDateString(),
                    'vendor' => $vendor,
                    'description' => $description,
                    'amount_cents' => $net,
                    'vat_cents' => $vat,
                    'currency' => config('app.currency', 'EGP'),
                    'payment_method' => $method,
                ]);

                // Two receipts in the current month, so the screens show a real file
                // and a real "missing" state side by side.
                if ($monthsAgo === 0 && $receipts < 2 && $i % 5 === 2) {
                    $path = 'receipts/'.$expense->spent_on->format('Y/m').'/sample-receipt-'.$expense->id.'.png';
                    Storage::disk('local')->put($path, $this->receiptImage($vendor, $net + $vat, $expense->spent_on->format('j M Y')));

                    $expense->update([
                        'receipt_path' => $path,
                        'receipt_name' => 'receipt-'.$vendor.'.png',
                    ]);

                    $receipts++;
                }
            }
        }
    }

    /** A readable placeholder receipt, drawn with GD so no binary files live in git. */
    private function receiptImage(string $vendor, int $totalCents, string $date): string
    {
        $width = 620;
        $height = 820;
        $image = imagecreatetruecolor($width, $height);

        $paper = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, 23, 23, 23);
        $grey = imagecolorallocate($image, 120, 120, 120);
        $rule = imagecolorallocate($image, 226, 232, 240);

        imagefilledrectangle($image, 0, 0, $width, $height, $paper);
        imagerectangle($image, 12, 12, $width - 12, $height - 12, $rule);

        $lines = [
            ['SAMPLE RECEIPT', 60, $ink],
            ['Demo data - not a real purchase', 96, $grey],
            [$vendor, 150, $ink],
            [$date, 178, $grey],
            ['', 210, $grey],
            ['Services rendered', 250, $ink],
            ['Total paid', 290, $ink],
            ['EGP '.\App\Support\Money::format($totalCents), 318, $ink],
            ['', 360, $grey],
            ['Paid by card ending 4242', 400, $grey],
            ['', 430, $grey],
            ['Thank you', 470, $grey],
        ];

        foreach ($lines as [$text, $y, $colour]) {
            if ($text === '') {
                continue;
            }
            imagestring($image, $y < 200 ? 5 : 4, 60, $y, $text, $colour);
        }

        for ($y = 500; $y < 700; $y += 6) {
            imageline($image, 60, $y, $width - 60, $y, $rule);
        }

        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }
}
