<?php

namespace App\Modules\OrdemServico\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\BelongsToCompany;
use App\Modules\Core\Models\Attachment;
use App\Modules\Core\Models\Customer;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\OrdemServico\Enums\Priority;
use App\Modules\OrdemServico\Enums\ServiceOrderFinancialStatus;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id',
    'number',
    'customer_id',
    'ticket_id',
    'equipment',
    'technician_id',
    'priority',
    'reported_issue',
    'diagnosis',
    'solution_applied',
    'internal_notes',
    'customer_notes',
    'acquirer_nsu',
    'opened_at',
    'started_at',
    'estimated_at',
    'completed_at',
    'status',
    'products_total_cents',
    'services_total_cents',
    'discount_cents',
    'total_cents',
    'financial_status',
    'created_by',
    'updated_by',
])]
class ServiceOrder extends Model
{
    use Auditable, BelongsToCompany, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'priority' => Priority::class,
            'status' => ServiceOrderStatus::class,
            'financial_status' => ServiceOrderFinancialStatus::class,
            'opened_at' => 'date',
            'started_at' => 'date',
            'estimated_at' => 'date',
            'completed_at' => 'date',
            'products_total_cents' => 'integer',
            'services_total_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class, 'service_order_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function financialEntries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class, 'service_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function canBeBilled(): bool
    {
        return in_array($this->status, [ServiceOrderStatus::Completed, ServiceOrderStatus::Delivered], true)
            && $this->total_cents > 0
            && ! $this->financialEntries()->exists();
    }
}
