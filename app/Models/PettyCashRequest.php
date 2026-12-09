<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PettyCashRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_number',
        'iou_number',
        'user_id',
        'hod_id',
        'department',
        'job_number',
        'extra_notes',
        'total_amount',
        'approved_amount',
        'settlement_amount',
        'is_iou',
        'issued_at',
        'issued_money_notes',
        'status',
        'hod_rejection_note',
        'admin_rejection_note',
        'signature_path',
        'settlement_signature_path',
        'settled_at',
        'settlement_note',
        'settlement_money_notes',
        'management_notes',
        'sent_to_management_at',
        'sent_to_management_by',
        'management_approved_at',
        'management_approved_by',
        'management_rejection_note',
        'reappeal_count',
    ];

    protected $casts = [
        'is_iou' => 'boolean',
        'approved_amount' => 'decimal:2',
        'settlement_amount' => 'decimal:2',
        'issued_at' => 'datetime',
        'settled_at' => 'datetime',
        'sent_to_management_at' => 'datetime',
        'management_approved_at' => 'datetime',
        'issued_money_notes' => 'array',
        'settlement_money_notes' => 'array',
    ];

    protected $appends = [
        'issued_notes_total',
        'settlement_notes_total',
        'signature_url',
        'settlement_signature_url',
        'status_label',
    ];

    public function getIssuedNotesTotalAttribute()
    {
        if (!$this->issued_money_notes || !is_array($this->issued_money_notes)) {
            return 0;
        }
        $n = $this->issued_money_notes;
        return ((int)($n['5000'] ?? 0)) * 5000 +
               ((int)($n['2000'] ?? 0)) * 2000 +
               ((int)($n['1000'] ?? 0)) * 1000 +
               ((int)($n['500'] ?? 0)) * 500 +
               ((int)($n['100'] ?? 0)) * 100 +
               ((int)($n['50'] ?? 0)) * 50 +
               ((int)($n['20'] ?? 0)) * 20 +
               (float)($n['coins'] ?? 0);
    }

    public function getSettlementNotesTotalAttribute()
    {
        if (!$this->settlement_money_notes || !is_array($this->settlement_money_notes)) {
            return 0;
        }
        $n = $this->settlement_money_notes;
        return ((int)($n['5000'] ?? 0)) * 5000 +
               ((int)($n['2000'] ?? 0)) * 2000 +
               ((int)($n['1000'] ?? 0)) * 1000 +
               ((int)($n['500'] ?? 0)) * 500 +
               ((int)($n['100'] ?? 0)) * 100 +
               ((int)($n['50'] ?? 0)) * 50 +
               ((int)($n['20'] ?? 0)) * 20 +
               (float)($n['coins'] ?? 0);
    }

    public function getSignatureUrlAttribute()
    {
        if (empty($this->signature_path)) {
            return null;
        }
        if (str_starts_with($this->signature_path, 'data:image/') || str_starts_with($this->signature_path, 'http://') || str_starts_with($this->signature_path, 'https://')) {
            return $this->signature_path;
        }
        $clean = ltrim($this->signature_path, '/');
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }
        return url($clean);
    }

    public function getSettlementSignatureUrlAttribute()
    {
        if (empty($this->settlement_signature_path)) {
            return null;
        }
        if (str_starts_with($this->settlement_signature_path, 'data:image/') || str_starts_with($this->settlement_signature_path, 'http://') || str_starts_with($this->settlement_signature_path, 'https://')) {
            return $this->settlement_signature_path;
        }
        $clean = ltrim($this->settlement_signature_path, '/');
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }
        return url($clean);
    }

    public function getJobNumbersAttribute(): array
    {
        if (empty($this->job_number)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $this->job_number))));
    }

    public function isIOU()
    {
        if ($this->is_iou) {
            return true;
        }
        return $this->items()->whereHas('category', function($q) {
            $q->where('name', 'LIKE', '%IOU%');
        })->exists();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hod()
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    /**
     * Get the associated HOD, with fallback to requester's associated HOD.
     */
    public function getAssociatedHodAttribute()
    {
        if ($this->hod && (int)$this->hod_id !== (int)$this->user_id) {
            return $this->hod;
        }
        if ($this->user && $this->user->associated_hod && (int)$this->user->associated_hod->id !== (int)$this->user_id) {
            return $this->user->associated_hod;
        }
        return null;
    }

    public function items()
    {
        return $this->hasMany(PettyCashItem::class, 'petty_cash_request_id');
    }

    public function proofs()
    {
        return $this->hasMany(PettyCashProof::class, 'petty_cash_request_id');
    }

    public function managementSender()
    {
        return $this->belongsTo(User::class, 'sent_to_management_by');
    }

    public function managementApprover()
    {
        return $this->belongsTo(User::class, 'management_approved_by');
    }

    /**
     * Generate separate IOU voucher number starting with IOU001, IOU002, IOU003, ...
     */
    public static function generateIouVoucherNumber(): string
    {
        $iouRefs = self::whereNotNull('reference_number')
            ->where('reference_number', 'LIKE', 'IOU%')
            ->pluck('reference_number')
            ->merge(
                self::whereNotNull('iou_number')
                    ->where('iou_number', 'LIKE', 'IOU%')
                    ->pluck('iou_number')
            );

        $max = 0;
        foreach ($iouRefs as $ref) {
            if (preg_match('/^IOU(\d+)$/i', $ref, $matches)) {
                $num = (int) $matches[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return 'IOU' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Generate standard Petty Cash voucher number (e.g. PC-2026-0001, PC-2026-0002).
     */
    public static function generateReferenceNumber(): string
    {
        $year = date('Y');
        $prefix = 'PC-' . $year . '-';

        $refs = self::whereNotNull('reference_number')
            ->where('reference_number', 'LIKE', $prefix . '%')
            ->pluck('reference_number');

        $max = 0;
        $prefixLen = strlen($prefix);
        foreach ($refs as $ref) {
            $part = substr($ref, $prefixLen);
            if (is_numeric($part)) {
                $num = (int) $part;
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $prefix . str_pad($max + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate the appropriate voucher number based on request type (IOU vs standard Petty Cash).
     */
    public static function generateVoucherNumber(bool $isIou = false): string
    {
        return $isIou ? self::generateIouVoucherNumber() : self::generateReferenceNumber();
    }

    /**
     * Resolve voucher number attributes when a request reaches an issued, approved, or settled state.
     * IOUs receive an IOUxxx number when issued and transition to the normal PC-YYYY-XXXX sequence only once settled.
     */
    public function voucherAttributesForStatus(string $targetStatus, ?bool $isIouOverride = null): array
    {
        $isIou = $isIouOverride ?? $this->isIOU();
        $currentRef = (string) ($this->reference_number ?? '');

        if ($targetStatus === 'settled') {
            if (stripos($currentRef, 'PC-') === 0) {
                return [];
            }

            $attrs = [
                'reference_number' => self::generateReferenceNumber(),
            ];

            if (empty($this->iou_number) && preg_match('/^IOU\d+$/i', $currentRef)) {
                $attrs['iou_number'] = $currentRef;
            }

            return $attrs;
        }

        if ($targetStatus === 'iou_issued' || ($targetStatus === 'approved' && $isIou)) {
            if (empty($currentRef)) {
                $iouRef = $this->iou_number ?: self::generateIouVoucherNumber();

                return [
                    'reference_number' => $iouRef,
                    'iou_number' => $iouRef,
                ];
            }

            if (empty($this->iou_number) && preg_match('/^IOU\d+$/i', $currentRef)) {
                return ['iou_number' => $currentRef];
            }

            return [];
        }

        if ($targetStatus === 'approved' && empty($currentRef)) {
            return [
                'reference_number' => self::generateReferenceNumber(),
            ];
        }

        return [];
    }

    /**
     * Generate a short, encrypted URL-safe token for public voucher links.
     */
    public function getSecureVoucherToken(): string
    {
        $hash = substr(hash_hmac('sha256', 'pc_' . $this->id . '_' . $this->created_at, config('app.key')), 0, 10);
        return base_convert($this->id, 10, 36) . 'z' . $hash;
    }

    /**
     * Decrypt and validate a short secure voucher token.
     */
    public static function findBySecureVoucherToken(string $token)
    {
        try {
            if (str_contains($token, 'z')) {
                $parts = explode('z', $token, 2);
                $id = (int) base_convert($parts[0], 36, 10);
                $hash = $parts[1] ?? '';

                $pc = self::find($id);
                if ($pc) {
                    $expectedHash = substr(hash_hmac('sha256', 'pc_' . $pc->id . '_' . $pc->created_at, config('app.key')), 0, 10);
                    if (hash_equals($expectedHash, $hash)) {
                        return $pc;
                    }
                }
            }
        } catch (\Throwable $e) {
            return null;
        }
        return null;
    }

    /**
     * Human-readable label for petty cash status.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Approved',
            'iou_issued' => 'IOU Issued (Unsettled)',
            'settled' => 'Settled',
            'pending_settlement' => 'Pending Settlement',
            'pending_settlement_hod' => 'Settlement Exceeded (Pending HOD)',
            'pending_super_admin' => 'Pending Finance Approval',
            'pending_hod' => 'Pending HOD Approval',
            'pending_management' => 'Pending Management Approval',
            'rejected_by_super_admin' => 'Rejected by Finance',
            'rejected_by_management' => 'Rejected by Management',
            'rejected_by_hod' => 'Rejected by HOD',
            default => ucwords(str_replace('_', ' ', $this->status ?? '')),
        };
    }

    /**
     * Check if the IOU settlement has exceeded the approved amount.
     */
    public function isSettlementExceeded(): bool
    {
        if (!$this->isIOU()) {
            return false;
        }
        $approved = (float)($this->approved_amount ?: $this->total_amount);
        $settled = (float)($this->settlement_amount ?: ($this->status === 'pending_settlement' || $this->status === 'pending_settlement_hod' || $this->status === 'settled' ? $this->total_amount : 0));
        return round($settled, 2) > round($approved, 2);
    }

    /**
     * Get the amount by which settlement exceeded the approved amount.
     */
    public function getExceededAmountAttribute(): float
    {
        $approved = (float)($this->approved_amount ?: $this->total_amount);
        $settled = (float)($this->settlement_amount ?: $this->total_amount);
        return max(0, round($settled - $approved, 2));
    }

    /**
     * Get the effective approved amount with fallback to total_amount.
     */
    public function getEffectiveApprovedAmountAttribute(): float
    {
        return (float)($this->approved_amount ?: $this->total_amount);
    }

    /**
     * Determine whether the given user is the HOD associated with this request.
     */
    public function isRelatedHod(User $user): bool
    {
        if ((int) $user->id === (int) $this->user_id) {
            return false;
        }

        return ((int) $user->id === (int) $this->hod_id)
            || ($this->user && (int) $this->user->supervisor_id === (int) $user->id);
    }

    /**
     * Determine whether the given user can edit this petty cash request.
     * Admins/Management can always edit; the related HOD can edit only while pending HOD approval.
     */
    public function canBeEditedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasAdminPrivileges()) {
            return true;
        }

        return $this->status === 'pending_hod' && $this->isRelatedHod($user);
    }
}
