<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'quotation_id',
        'customer_id',
        'invoice_number',
        'date',
        'due_date',
        'total_amount',
        'status',
        'is_proforma',
        'brand_name',
        'attention_to',
        'address_line_1',
        'address_line_2',
        'address_line_3',
        'designation',
        'currency',
        'heading',
        'terms',
        'special_terms',
        'advance_payment',
        'advance_percentage',
        'advance_received_amount',
        'invoice_type',
        'senior_manager',
        'sscl_applicable',
        'vat_applicable',
        'proforma_percentage',
        'proforma_tax',
        'proforma_with_tax',
        'date_of_delivery',
        'place_of_supply',
        'additional_information',
    ];


    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function estimate()
    {
        return $this->belongsTo(Estimate::class, 'quotation_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('payment_date', 'asc')->orderBy('id', 'asc');
    }

    public function getTotalPaidAmountAttribute(): float
    {
        return (float) $this->payments->sum('amount');
    }

    public function getDueAmountAttribute(): float
    {
        $total = (float) $this->total_amount;
        if ($this->payments->isNotEmpty()) {
            $paid = (float) $this->payments->sum('amount');
            return max(0.0, round($total - $paid, 2));
        }

        if ($this->status === 'paid') {
            return 0.0;
        }

        return $total;
    }

    public function isFullyPaidThroughPartial(): bool
    {
        return $this->payments->isNotEmpty() && $this->total_paid_amount >= (float) $this->total_amount;
    }

    public function isPartiallyPaid(): bool
    {
        return $this->payments->isNotEmpty() && $this->total_paid_amount > 0 && $this->total_paid_amount < (float) $this->total_amount;
    }

    public function getCurrencyCodeAttribute(): string
    {
        return $this->currency ?: ($this->estimate->deal->currency ?? ($this->estimate->currency ?? 'LKR'));
    }

    /**
     * Generate the next sequential YYMMM_LDSL_XXXXX invoice number using the highest existing sequence.
     */
    public static function nextLdslInvoiceNumber($date = null): string
    {
        $carbonDate = $date ? \Carbon\Carbon::parse($date) : now();
        $prefix = strtoupper($carbonDate->format('yM')) . '_LDSL_';

        $maxSequence = self::where('invoice_number', 'LIKE', '%_LDSL_%')
            ->pluck('invoice_number')
            ->reduce(function (int $max, string $number): int {
                if (preg_match('/_LDSL_(\d+)$/', trim($number), $matches)) {
                    return max($max, (int) $matches[1]);
                }

                return $max;
            }, 0);

        return $prefix . str_pad((string) ($maxSequence + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Sort an Invoice collection descending by invoice sequence number (with timestamp/id tiebreakers).
     */
    public static function sortDescendingByNumber(\Illuminate\Support\Collection $invoices): \Illuminate\Support\Collection
    {
        $monthMap = [
            'JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4,
            'MAY' => 5, 'JUN' => 6, 'JUL' => 7, 'AUG' => 8,
            'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DEC' => 12,
        ];

        return $invoices->sort(function (self $a, self $b) use ($monthMap): int {
            $keyA = self::invoiceSortTuple($a, $monthMap);
            $keyB = self::invoiceSortTuple($b, $monthMap);

            return $keyB <=> $keyA;
        })->values();
    }

    private static function invoiceSortTuple(self $invoice, array $monthMap): array
    {
        $number = trim((string) $invoice->invoice_number);
        $createdTs = $invoice->created_at ? $invoice->created_at->getTimestamp() : 0;
        $id = (int) $invoice->id;

        if (preg_match('/^(\d{2})([A-Z]{3})_LDSL_(\d+)$/i', $number, $matches)) {
            $month = $monthMap[strtoupper($matches[2])] ?? 0;

            return [1, (int) $matches[1], (int) $matches[3], $month, $createdTs, $id];
        }

        if (preg_match('/^PROINV_(\d+)_(\d+)$/i', $number, $matches)) {
            return [1, (int) $matches[1], (int) $matches[2], 0, $createdTs, $id];
        }

        $dateTs = $invoice->date ? \Carbon\Carbon::parse($invoice->date)->getTimestamp() : $createdTs;

        return [0, $dateTs, $createdTs, 0, $id, 0];
    }
}
