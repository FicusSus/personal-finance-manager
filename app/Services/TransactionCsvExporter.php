<?php

namespace App\Services;

use App\Data\TransactionFilters;
use App\Models\Transaction;
use App\Models\User;
use RuntimeException;

class TransactionCsvExporter
{
    private const array HEADER = ['Date', 'Type', 'Category', 'Description', 'Amount', 'Currency'];

    private const string UTF8_BOM = "\xEF\xBB\xBF";

    private const int CHUNK_SIZE = 1000;

    /** Writes the matching transactions to the output stream without loading them all into memory. */
    public function stream(User $user, TransactionFilters $filters): void
    {
        $output = fopen('php://output', 'w');

        if ($output === false) {
            throw new RuntimeException('Unable to open the output stream.');
        }

        // Excel needs the byte order mark to detect UTF-8.
        fwrite($output, self::UTF8_BOM);
        $this->writeRow($output, self::HEADER);

        $user->transactions()
            ->filter($filters)
            ->with('category')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->lazy(self::CHUNK_SIZE)
            ->each(fn (Transaction $transaction) => $this->writeRow($output, [
                $transaction->occurred_on->toDateString(),
                $transaction->type->value,
                $this->escapeFormula($transaction->category->name ?? 'Uncategorized'),
                $this->escapeFormula($transaction->description ?? ''),
                $this->formatAmount($transaction->amount_cents),
                $user->currency->value,
            ]));

        fclose($output);
    }

    /**
     * @param  resource  $output
     * @param  list<string>  $row
     */
    private function writeRow($output, array $row): void
    {
        fputcsv($output, $row, escape: '');
    }

    private function formatAmount(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** Stops spreadsheet applications from executing user-supplied text as a formula. */
    private function escapeFormula(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
