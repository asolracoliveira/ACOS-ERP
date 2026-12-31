<?php

namespace App\Modules\Vendas\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Seller;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Services\CardReconciliationService;
use App\Modules\Financeiro\Services\SaleReceivableService;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Models\SaleItem;
use App\Modules\Vendas\Models\SalesOrder;
use App\Modules\Vendas\Models\SalesOrderItem;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use ValueError;

class SaleService
{
    /**
     * Create a draft sales order with a sequential number per company.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createOrder(Company $company, array $data, ?User $user = null): SalesOrder
    {
        return DB::transaction(function () use ($company, $data, $user): SalesOrder {
            $customer = $this->resolveCustomer($company, $data['customer_id'] ?? null);
            $seller = $this->resolveSeller($company, $data['seller_id'] ?? null);
            $paymentMethod = $this->resolvePaymentMethod($company, $data['payment_method_id'] ?? null);
            $acquirer = $this->resolveAcquirer($company, $data['acquirer_id'] ?? null);
            $cardBrand = $paymentMethod?->isCard() ? $this->resolveCardBrand($data['card_brand_id'] ?? null, required: true) : null;
            $status = $this->enumValue(
                SalesOrderStatus::class,
                $data['status'] ?? SalesOrderStatus::Orcamento->value,
                'status',
                'Status de pedido de venda inválido.',
            );

            $issueDate = filled($data['issue_date'] ?? null)
                ? $this->parseDate($data['issue_date'], 'issue_date')
                : CarbonImmutable::today();
            $expectedDeliveryDate = filled($data['expected_delivery_date'] ?? null)
                ? $this->parseDate($data['expected_delivery_date'], 'expected_delivery_date')
                : null;
            $firstDueDate = filled($data['first_due_date'] ?? null)
                ? $this->parseDate($data['first_due_date'], 'first_due_date')
                : null;
            $installments = $this->installments($data['installments'] ?? 1);
            $intervalDays = $this->intervalDays($data['interval_days'] ?? 30);
            $discountCents = $this->nonNegativeCents($data['discount_cents'] ?? 0, 'discount_cents', 'O desconto');
            $actorId = $user?->getKey() ?? auth()->id();
            $paymentTerms = $this->nullableString($data['payment_terms'] ?? null, 255, 'payment_terms', 'As condições de pagamento');
            $negotiationNotes = $this->nullableText($data['negotiation_notes'] ?? null, 'negotiation_notes', 'As informações da negociação');
            $acquirerNsu = $this->nullableString($data['acquirer_nsu'] ?? null, 120, 'acquirer_nsu', 'O identificador/NSU da adquirente');
            $saleTime = $this->nullableTime($data['sale_time'] ?? null);

            return SalesOrder::create([
                'company_id' => $company->getKey(),
                'number' => $this->nextNumber($company, SalesOrder::class),
                'customer_id' => $customer->getKey(),
                'seller_id' => $seller?->getKey(),
                'status' => $status->value,
                'issue_date' => $issueDate->toDateString(),
                'expected_delivery_date' => $expectedDeliveryDate?->toDateString(),
                'payment_method_id' => $paymentMethod?->getKey(),
                'acquirer_id' => $acquirer?->getKey(),
                'card_brand_id' => $cardBrand?->getKey(),
                'acquirer_nsu' => $acquirerNsu,
                'sale_time' => $saleTime,
                'payment_terms' => $paymentTerms,
                'installments' => $installments,
                'first_due_date' => $firstDueDate?->toDateString(),
                'interval_days' => $intervalDays,
                'discount_cents' => $discountCents,
                'products_total_cents' => 0,
                'services_total_cents' => 0,
                'total_cents' => 0,
                'negotiation_notes' => $negotiationNotes,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function addItem(SalesOrder $order, array $data, ?User $user = null): SalesOrderItem
    {
        return DB::transaction(function () use ($order, $data, $user): SalesOrderItem {
            $locked = SalesOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($locked);
            $company = Company::query()->findOrFail($locked->company_id);

            $item = SalesOrderItem::create(array_merge(
                $this->prepareItemData($company, $data),
                ['sales_order_id' => $locked->getKey()],
            ));

            $this->recalculateTotals($locked, $user);

            return $item->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateItem(SalesOrderItem $item, array $data, ?User $user = null): SalesOrderItem
    {
        return DB::transaction(function () use ($item, $data, $user): SalesOrderItem {
            $lockedItem = SalesOrderItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $lockedOrder = SalesOrder::query()->whereKey($lockedItem->sales_order_id)->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($lockedOrder);
            $company = Company::query()->findOrFail($lockedOrder->company_id);

            $lockedItem->update($this->prepareItemData($company, $data));

            $this->recalculateTotals($lockedOrder, $user);

            return $lockedItem->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function removeItem(SalesOrderItem $item, ?User $user = null): void
    {
        DB::transaction(function () use ($item, $user): void {
            $lockedItem = SalesOrderItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $lockedOrder = SalesOrder::query()->whereKey($lockedItem->sales_order_id)->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($lockedOrder);

            $lockedItem->delete();
            $this->recalculateTotals($lockedOrder, $user);
        });
    }

    public function recalculateTotals(SalesOrder $order, ?User $user = null): SalesOrder
    {
        return DB::transaction(function () use ($order, $user): SalesOrder {
            $locked = SalesOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $products = (int) $locked->items()->where('type', SaleItemType::Product->value)->sum('subtotal_cents');
            $services = (int) $locked->items()->where('type', SaleItemType::Service->value)->sum('subtotal_cents');
            $discount = max(0, (int) $locked->discount_cents);

            $locked->update([
                'products_total_cents' => $products,
                'services_total_cents' => $services,
                'total_cents' => max(0, $products + $services - $discount),
                'updated_by' => $user?->getKey() ?? $locked->updated_by,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Confirm a draft sales order and convert it into an immutable sale.
     *
     * @throws ValidationException
     */
    public function confirmOrder(SalesOrder $order, ?User $user = null): Sale
    {
        return DB::transaction(function () use ($order, $user): Sale {
            $locked = SalesOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->isConfirmable()) {
                throw ValidationException::withMessages([
                    'status' => 'Pedidos finalizados ou cancelados não podem ser confirmados.',
                ]);
            }

            if ($locked->sale()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Este pedido já foi convertido em venda.',
                ]);
            }

            $company = Company::query()->findOrFail($locked->company_id);
            $paymentMethod = $this->resolvePaymentMethod($company, $locked->payment_method_id, required: true);
            $acquirer = $this->resolveAcquirer($company, $locked->acquirer_id, required: $paymentMethod->isCard());
            $cardBrand = $paymentMethod->isCard() ? $this->resolveCardBrand($locked->card_brand_id, required: true) : null;
            $items = $locked->items()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Inclua pelo menos um item no pedido antes de confirmar.',
                ]);
            }

            if ($locked->total_cents <= 0) {
                throw ValidationException::withMessages([
                    'total_cents' => 'O pedido precisa ter valor total maior que zero para ser confirmado.',
                ]);
            }

            $advanceCardPlan = $paymentMethod->isCard() && in_array($acquirer?->settlementPlan(), [
                SettlementPlan::Immediate,
                SettlementPlan::BusinessDays,
            ], true);

            if (! $advanceCardPlan && $locked->first_due_date === null) {
                throw ValidationException::withMessages([
                    'first_due_date' => 'Informe a data do primeiro vencimento antes de confirmar o pedido.',
                ]);
            }

            $this->installments($locked->installments);
            $this->intervalDays($locked->interval_days);

            if ($paymentMethod->isCard() && $acquirer !== null && $paymentMethod->cardType() === CardPaymentMethod::Credit) {
                if (! $acquirer->allows_installments && $locked->installments > 1) {
                    throw ValidationException::withMessages([
                        'installments' => 'O adquirente selecionado não permite parcelamento.',
                    ]);
                }

                if ($locked->installments > $acquirer->max_installments) {
                    throw ValidationException::withMessages([
                        'installments' => 'O adquirente selecionado permite no máximo '.$acquirer->max_installments.' parcelas.',
                    ]);
                }
            }

            $actorId = $user?->getKey() ?? auth()->id();
            $confirmedAt = CarbonImmutable::now();
            $sale = Sale::create([
                'company_id' => $company->getKey(),
                'number' => $this->nextNumber($company, Sale::class),
                'sales_order_id' => $locked->getKey(),
                'sales_order_number' => $locked->number,
                'customer_id' => $locked->customer_id,
                'seller_id' => $locked->seller_id,
                'payment_method_id' => $paymentMethod->getKey(),
                'acquirer_id' => $paymentMethod->isCard() ? $acquirer?->getKey() : null,
                'card_brand_id' => $cardBrand?->getKey(),
                'acquirer_nsu' => $locked->acquirer_nsu,
                'sale_time' => $locked->sale_time,
                'issue_date' => $locked->issue_date?->toDateString(),
                'expected_delivery_date' => $locked->expected_delivery_date?->toDateString(),
                'payment_terms' => $locked->payment_terms,
                'installments' => $locked->installments,
                'first_due_date' => $locked->first_due_date?->toDateString(),
                'interval_days' => $locked->interval_days,
                'discount_cents' => $locked->discount_cents,
                'products_total_cents' => $locked->products_total_cents,
                'services_total_cents' => $locked->services_total_cents,
                'total_cents' => $locked->total_cents,
                'negotiation_notes' => $locked->negotiation_notes,
                'confirmed_at' => $confirmedAt,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            foreach ($items as $item) {
                SaleItem::create([
                    'company_id' => $company->getKey(),
                    'sale_id' => $sale->getKey(),
                    'type' => $item->type->value,
                    'product_id' => $item->product_id,
                    'service_id' => $item->service_id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                    'unit_cost_cents' => $item->unit_cost_cents,
                    'subtotal_cents' => $item->subtotal_cents,
                ]);
            }

            $locked->update([
                'status' => SalesOrderStatus::Pedido->value,
                'confirmed_at' => $confirmedAt,
                'updated_by' => $actorId,
            ]);

            app(CardReconciliationService::class)->generateFromSale($sale->refresh());
            app(SaleReceivableService::class)->generateForSale($sale->refresh(), $user);

            return $sale->refresh();
        });
    }

    /**
     * Reabre um pedido já confirmado para correção, desfazendo a venda,
     * a conciliação de cartões (prevista) e os títulos não baixados em Contas a Receber.
     *
     * @throws ValidationException
     */
    public function reopenOrderForCorrection(SalesOrder $order, ?User $user = null): SalesOrder
    {
        return DB::transaction(function () use ($order, $user): SalesOrder {
            $locked = SalesOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $sale = Sale::query()->where('sales_order_id', $locked->getKey())->first();

            if ($sale === null) {
                throw ValidationException::withMessages([
                    'sale' => 'Este pedido não possui venda confirmada para reabrir.',
                ]);
            }

            if (in_array($locked->status, [SalesOrderStatus::Finalizado, SalesOrderStatus::Cancelado], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pedidos finalizados ou cancelados não podem ser reabertos para correção.',
                ]);
            }

            $reconciliations = CardReconciliation::query()
                ->where('sale_id', $sale->getKey())
                ->with(['schedules'])
                ->get();

            foreach ($reconciliations as $reconciliation) {
                if ($reconciliation->realized_gross_amount_cents !== null
                    || in_array($reconciliation->status, [CardReconciliationStatus::Reconciled, CardReconciliationStatus::PartiallyReconciled], true)) {
                    throw ValidationException::withMessages([
                        'sale' => 'A venda já possui conciliação de cartões realizada. Desvincule/reabra a conciliação antes de corrigir o pedido.',
                    ]);
                }

                foreach ($reconciliation->schedules as $schedule) {
                    if ($schedule->realized_gross_amount_cents !== null || $schedule->status === CardReconciliationStatus::Reconciled) {
                        throw ValidationException::withMessages([
                            'sale' => 'A agenda da conciliação de cartões já possui parcela conciliada. Desvincule/reabra a conciliação antes de corrigir o pedido.',
                        ]);
                    }
                }
            }

            $entryIds = $reconciliations
                ->flatMap(fn (CardReconciliation $reconciliation) => $reconciliation->schedules->pluck('financial_entry_id'))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $entries = FinancialEntry::withTrashed()
                ->where(function ($query) use ($sale, $entryIds): void {
                    $query->where('sale_id', $sale->getKey());

                    if ($entryIds !== []) {
                        $query->orWhereIn('id', $entryIds);
                    }
                })
                ->get();

            foreach ($entries as $entry) {
                if ($entry->settled_amount_cents > 0 || $entry->settlements()->exists()) {
                    throw ValidationException::withMessages([
                        'sale' => 'A venda possui títulos baixados no Contas a Receber. Estorne as baixas antes de corrigir o pedido.',
                    ]);
                }
            }

            foreach ($entries as $entry) {
                $entry->forceDelete();
            }

            foreach ($reconciliations as $reconciliation) {
                foreach ($reconciliation->schedules as $schedule) {
                    $schedule->delete();
                }

                $reconciliation->forceDelete();
            }

            $sale->items()->delete();
            $sale->forceDelete();

            $locked->update([
                'status' => SalesOrderStatus::Orcamento->value,
                'confirmed_at' => null,
                'updated_by' => $user?->getKey() ?? auth()->id(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function cancelOrder(SalesOrder $order, ?User $user = null): SalesOrder
    {
        return DB::transaction(function () use ($order, $user): SalesOrder {
            $locked = SalesOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Pedidos finalizados ou cancelados não podem ser cancelados.',
                ]);
            }

            if ($locked->sale()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Este pedido já foi convertido em venda e não pode ser cancelado.',
                ]);
            }

            $locked->update([
                'status' => SalesOrderStatus::Cancelado->value,
                'updated_by' => $user?->getKey() ?? auth()->id(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function prepareItemData(Company $company, array $data): array
    {
        $type = $this->enumValue(
            SaleItemType::class,
            $data['type'] ?? null,
            'type',
            'Tipo de item inválido.',
        );
        $product = null;

        if (filled($data['product_id'] ?? null)) {
            $product = Product::query()
                ->where('company_id', $company->getKey())
                ->find($data['product_id']);

            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => 'Selecione um produto válido desta empresa.',
                ]);
            }
        }

        $service = null;

        if (filled($data['service_id'] ?? null)) {
            $service = Service::query()
                ->where('company_id', $company->getKey())
                ->find($data['service_id']);

            if (! $service) {
                throw ValidationException::withMessages([
                    'service_id' => 'Selecione um serviço válido desta empresa.',
                ]);
            }
        }

        $description = trim((string) ($data['description'] ?? ''));

        if ($description === '') {
            $description = $product?->name ?? $service?->name ?? '';
        }

        if ($description === '') {
            throw ValidationException::withMessages([
                'description' => 'Informe a descrição do item.',
            ]);
        }

        if (mb_strlen($description) > 255) {
            throw ValidationException::withMessages([
                'description' => 'A descrição deve ter no máximo 255 caracteres.',
            ]);
        }

        $quantity = (float) ($data['quantity'] ?? 1);

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'A quantidade deve ser maior que zero.',
            ]);
        }

        $unitPriceCents = (int) ($data['unit_price_cents'] ?? 0);

        if ($unitPriceCents < 0) {
            throw ValidationException::withMessages([
                'unit_price_cents' => 'O valor unitário não pode ser negativo.',
            ]);
        }

        $unitCostCents = filled($data['unit_cost_cents'] ?? null)
            ? (int) $data['unit_cost_cents']
            : null;

        if ($unitCostCents !== null && $unitCostCents < 0) {
            throw ValidationException::withMessages([
                'unit_cost_cents' => 'O custo unitário não pode ser negativo.',
            ]);
        }

        return [
            'company_id' => $company->getKey(),
            'type' => $type->value,
            'product_id' => $product?->getKey(),
            'service_id' => $service?->getKey(),
            'description' => $description,
            'quantity' => round($quantity, 3),
            'unit_price_cents' => $unitPriceCents,
            'unit_cost_cents' => $unitCostCents,
            'subtotal_cents' => (int) round($quantity * $unitPriceCents),
        ];
    }

    /**
     * @throws ValidationException
     */
    protected function assertItemsEditable(SalesOrder $order): void
    {
        if (! $order->canEditItems()) {
            throw ValidationException::withMessages([
                'status' => 'Não é possível alterar itens de um pedido já convertido em venda, finalizado ou cancelado.',
            ]);
        }
    }

    protected function resolveCustomer(Company $company, mixed $id): Customer
    {
        $customer = filled($id)
            ? Customer::query()->where('company_id', $company->getKey())->find($id)
            : null;

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Selecione um cliente válido desta empresa.',
            ]);
        }

        return $customer;
    }

    protected function resolveSeller(Company $company, mixed $id): ?Seller
    {
        if (blank($id)) {
            return null;
        }

        $seller = Seller::query()
            ->where('company_id', $company->getKey())
            ->find($id);

        if (! $seller) {
            throw ValidationException::withMessages([
                'seller_id' => 'Selecione um vendedor válido desta empresa.',
            ]);
        }

        return $seller;
    }

    protected function resolvePaymentMethod(Company $company, mixed $id, bool $required = false): ?PaymentMethod
    {
        if (blank($id)) {
            if ($required) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Informe a forma de pagamento antes de confirmar o pedido.',
                ]);
            }

            return null;
        }

        $paymentMethod = PaymentMethod::query()
            ->where('company_id', $company->getKey())
            ->find($id);

        if (! $paymentMethod) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'Selecione uma forma de pagamento válida desta empresa.',
            ]);
        }

        if (! $paymentMethod->isAvailableFor(FinancialEntryDirection::Receivable)) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'Selecione uma forma de pagamento disponível para recebimentos.',
            ]);
        }

        return $paymentMethod;
    }

    /**
     * @throws ValidationException
     */
    protected function resolveCardBrand(mixed $id, bool $required = false): ?CardBrand
    {
        if (blank($id)) {
            if ($required) {
                throw ValidationException::withMessages([
                    'card_brand_id' => 'Selecione a bandeira para vendas no cartão.',
                ]);
            }

            return null;
        }

        $cardBrand = CardBrand::withTrashed()->find($id);

        if (! $cardBrand) {
            throw ValidationException::withMessages([
                'card_brand_id' => 'Selecione uma bandeira válida.',
            ]);
        }

        return $cardBrand;
    }

    /**
     * @throws ValidationException
     */
    protected function resolveAcquirer(Company $company, mixed $id, bool $required = false): ?Acquirer
    {
        if (blank($id)) {
            if ($required) {
                throw ValidationException::withMessages([
                    'acquirer_id' => 'Selecione o adquirente para vendas no cartão.',
                ]);
            }

            return null;
        }

        $acquirer = Acquirer::query()
            ->where('company_id', $company->getKey())
            ->find($id);

        if (! $acquirer) {
            throw ValidationException::withMessages([
                'acquirer_id' => 'Selecione um adquirente válido.',
            ]);
        }

        return $acquirer;
    }

    protected function installments(mixed $value): int
    {
        $installments = (int) $value;

        if ($installments < 1 || $installments > 120) {
            throw ValidationException::withMessages([
                'installments' => 'Informe entre 1 e 120 parcelas.',
            ]);
        }

        return $installments;
    }

    protected function intervalDays(mixed $value): int
    {
        $intervalDays = (int) $value;

        if ($intervalDays < 1 || $intervalDays > 365) {
            throw ValidationException::withMessages([
                'interval_days' => 'Informe um intervalo entre parcelas entre 1 e 365 dias.',
            ]);
        }

        return $intervalDays;
    }

    protected function nonNegativeCents(mixed $value, string $field, string $label): int
    {
        $cents = (int) $value;

        if ($cents < 0) {
            throw ValidationException::withMessages([
                $field => $label.' não pode ser negativo.',
            ]);
        }

        return $cents;
    }

    protected function nullableString(mixed $value, int $maxLength, string $field, string $label): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (mb_strlen($value) > $maxLength) {
            throw ValidationException::withMessages([
                $field => $label.' devem ter no máximo '.$maxLength.' caracteres.',
            ]);
        }

        return $value;
    }

    protected function nullableTime(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $value) !== 1) {
            throw ValidationException::withMessages([
                'sale_time' => 'Informe uma hora válida (HH:MM).',
            ]);
        }

        return substr($value, 0, 5);
    }

    protected function nullableText(mixed $value, string $field, string $label): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (mb_strlen($value) > 5000) {
            throw ValidationException::withMessages([
                $field => $label.' devem ter no máximo 5000 caracteres.',
            ]);
        }

        return $value;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function nextNumber(Company $company, string $modelClass): int
    {
        $max = $modelClass::query()
            ->withTrashed()
            ->where('company_id', $company->getKey())
            ->max('number');

        return ((int) $max) + 1;
    }

    /**
     * @param  class-string<SalesOrderStatus|SaleItemType>  $enumClass
     *
     * @throws ValidationException
     */
    protected function enumValue(string $enumClass, mixed $value, string $field, string $message): SalesOrderStatus|SaleItemType
    {
        if ($value instanceof $enumClass) {
            return $value;
        }

        try {
            return $enumClass::from((string) $value);
        } catch (ValueError) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    protected function parseDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            if ($value instanceof DateTimeInterface) {
                return CarbonImmutable::instance($value)->startOfDay();
            }

            return CarbonImmutable::parse((string) $value)->startOfDay();
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'Data inválida.']);
        }
    }
}
