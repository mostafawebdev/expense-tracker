# Receiptbook

An expense ledger for a freelancer: record what you spent, keep the receipt next to it, and hand
your accountant a month of figures that add up. Built with Laravel 13.

![The month at a glance](docs/screenshots/01-overview.png)

## What it does

- **Money is stored as integer cents.** Every amount is parsed from the string you typed into an
  `int` of cents, added up as integers, and only turned back into a decimal for display. No float
  ever touches a total, so a month of 200 entries sums to the same figure your bank statement does.
- **Net, VAT and gross are three separate numbers.** VAT is entered per expense and can be zero.
  The summary shows net (what the service cost), VAT (what you can reclaim) and gross (what left the
  account), because an accountant asks for all three and mixing them up is how returns go wrong.
- **Receipts are private.** A PDF or image attaches to the expense, is stored outside the web root,
  and is served back through an authenticated route with the original filename. Nothing in
  `storage/` is reachable by URL.
- **A month is a page, not a filter.** Every screen is scoped to one month, switchable from the
  header, so "what did I spend in November" is one click and the export matches what you are looking at.
- **The export is for a human with a spreadsheet.** One row per expense, a totals row, ISO dates,
  plain decimals, and a receipt column that says yes or no. Commas and quotes in vendor names
  survive the round trip because it is written with `fputcsv`.
- **Missing receipts are a first-class state.** The overview counts the expenses with no paper
  attached and what they are worth, because that is the list your accountant will send back.
- **No JavaScript build step.** Blade templates and one CSS file. `git clone` and `composer install`
  is the whole setup.

| Expense list | Adding one | Month summary |
| --- | --- | --- |
| ![Expenses](docs/screenshots/02-expenses.png) | ![Add expense](docs/screenshots/03-add-expense.png) | ![Summary](docs/screenshots/04-month-summary.png) |

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | SQLite by default, MySQL or Postgres by changing `.env` |
| Views | Blade, one stylesheet in `public/css/app.css` |
| Auth | Laravel session guard, one seeded user, login throttled to 6 attempts a minute |
| Files | `local` disk under `storage/app/private`, streamed through a controller |
| Tests | PHPUnit 12, 43 tests |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`, `gd` (the seeder draws its
  placeholder receipts with GD)
- Composer 2

## Run it locally

```bash
git clone <this-repo> receiptbook && cd receiptbook
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Then open http://127.0.0.1:8000 and sign in:

```
email:    layla@studio.example
password: password
```

The seeder writes three months of invented spending for a fictional freelance designer, two
receipts in the current month so the "View" and "Missing" states both appear, and seven categories.
Vendors, amounts and receipts are all made up.

## How the money handling works

`app/Support/Money.php` is the only place that converts between what a person types and the integer
the database stores.

- **Parsing is text, not arithmetic.** `"1,250.75"` becomes `125075` by matching digits, stripping
  separators, and shifting the decimal two places. Casting to `float` first would be shorter and
  would round a large total wrong.
- **Three decimals are refused, not rounded.** `10.005` is a typo or a currency this app does not
  handle, so validation says so instead of guessing which cent you meant.
- **Formatting keeps the sign out of the way.** Thousands are grouped by reversing the string, so
  the display of `-100000` is `-1,000.00` without a float in sight.

`app/Services/MonthlySummary.php` does the totals in two queries: one aggregate for net, VAT and
count, one grouped by category. The month range is half-open (`>= the 1st`, `< the 1st of next
month`) because a stored date carries a time part and a "between the 1st and the 30th" comparison
silently drops the last day.

`app/Services/ExpenseCsv.php` writes the accountant's copy: header, one row per expense, totals.
Amounts go out as `1250.75`, not `1,250.75`, so a spreadsheet reads them as numbers.

## Tests

```bash
php artisan test
```

43 tests, 114 assertions, in-memory SQLite, no database server needed.

| File | Covers |
| --- | --- |
| `MoneyTest` | Reading typed amounts (separators, one decimal, negatives), refusing three decimals and letters, decimal and grouped output |
| `ExpenseTest` | Guest redirects, sign in and out, storing cents, optional VAT, future dates, bad amounts, unknown categories, private receipt upload and download, replacing a receipt, deleting the file with the record, month and category filters, a nonsense month falling back |
| `SummaryTest` | Monthly totals, the exact first and last day of the month, 29 February, grouping by category, missing receipts, an empty month, an unreadable month, the summary page rendering |
| `ExportTest` | Guests blocked, header and row layout, the totals row, commas and quotes in vendor names, and that only the requested month is exported |

## Decisions worth arguing about

- **Integer cents, not a money library.** One currency, one ledger, no exchange rates. A decimal
  library would be the right call the day this handles more than one currency.
- **Net and VAT are typed by hand.** Reading them off the receipt is a five second job and guessing
  a VAT rate per category would be wrong for half the vendors a freelancer deals with.
- **Receipts on the local disk.** S3 would survive the laptop, but a local folder makes the demo
  runnable with no accounts and no credentials. The controller already streams the file, so swapping
  the disk is a one line change.
- **No receipt OCR.** Tempting, and it would make a nicer demo than it makes a tool. The fields a
  receipt gives you are the fields you would check anyway.
- **One user.** The `user_id` column and the login are there because this is personal financial
  data, not because multi-tenancy is implemented. A team ledger needs policies, not another column.

## If this went to production

Queue the receipt files to object storage with a virus scan, add a per-client dimension so a
freelancer can see which project an expense belongs to, support more than one currency with a rate
per expense, and add a reconciliation view that imports a bank CSV and matches lines to expenses.

## License

MIT. See [LICENSE](LICENSE).
