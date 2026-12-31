<?php

namespace App\Modules\OrdemServico\Services;

use App\Models\User;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Services\FinancialEntryService;
use App\Modules\OrdemServico\Enums\Priority;
use App\Modules\OrdemServico\Enums\ServiceOrderFinancialStatus;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Enums\TicketOrigin;
use App\Modules\OrdemServico\Enums\TicketStatus;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\ServiceOrderItem;
use App\Modules\OrdemServico\Models\Ticket;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use ValueError;

class ServiceOrderService
{
    /**
     * Create a ticket with a sequential number per company.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createTicket(Company $company, array $data, ?User $user = null): Ticket
    {
        return DB::transaction(function () use ($company, $data, $user): Ticket {
            $this->lockCompany($company);
            $customer = $this->resolveCustomer($company, $data['customer_id'] ?? null);
            $technician = $this->resolveTechnician($company, $data['technician_id'] ?? null);
            $status = $this->enumValue(TicketStatus::class, $data['status'] ?? TicketStatus::Open->value, 'status', 'Status de chamado inválido.');
            $priority = $this->enumValue(Priority::class, $data['priority'] ?? Priority::Normal->value, 'priority', 'Prioridade inválida.');
            $origin = $this->enumValue(TicketOrigin::class, $data['origin'] ?? TicketOrigin::Phone->value, 'origin', 'Origem inválida.');
            $title = trim((string) ($data['title'] ?? ''));

            if ($title === '') {
                throw ValidationException::withMessages(['title' => 'Informe o título do chamado.']);
            }

            if (mb_strlen($title) > 255) {
                throw ValidationException::withMessages(['title' => 'O título deve ter no máximo 255 caracteres.']);
            }

            $openedAt = filled($data['opened_at'] ?? null)
                ? $this->parseDate($data['opened_at'], 'opened_at')
                : CarbonImmutable::today();
            $dueDate = filled($data['due_date'] ?? null)
                ? $this->parseDate($data['due_date'], 'due_date')
                : null;
            $actorId = $user?->getKey() ?? auth()->id();

            return Ticket::create([
                'company_id' => $company->getKey(),
                'number' => $this->nextNumber($company, Ticket::class),
                'customer_id' => $customer->getKey(),
                'contact' => filled($data['contact'] ?? null) ? trim((string) $data['contact']) : null,
                'equipment' => filled($data['equipment'] ?? null) ? trim((string) $data['equipment']) : null,
                'title' => $title,
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'priority' => $priority->value,
                'origin' => $origin->value,
                'technician_id' => $technician?->getKey(),
                'status' => $status->value,
                'opened_at' => $openedAt->toDateString(),
                'due_date' => $dueDate?->toDateString(),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    /**
     * Create a service order with a sequential number per company.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createServiceOrder(Company $company, array $data, ?User $user = null): ServiceOrder
    {
        return DB::transaction(function () use ($company, $data, $user): ServiceOrder {
            $this->lockCompany($company);
            $customer = $this->resolveCustomer($company, $data['customer_id'] ?? null);
            $technician = $this->resolveTechnician($company, $data['technician_id'] ?? null);
            $ticket = $this->resolveTicket($company, $data['ticket_id'] ?? null);

            if ($ticket && $ticket->customer_id !== $customer->getKey()) {
                throw ValidationException::withMessages([
                    'ticket_id' => 'O chamado selecionado pertence a outro cliente.',
                ]);
            }

            $status = $this->enumValue(
                ServiceOrderStatus::class,
                $data['status'] ?? ServiceOrderStatus::Draft->value,
                'status',
                'Status de ordem de serviço inválido.',
            );
            $priority = $this->enumValue(
                Priority::class,
                $data['priority'] ?? Priority::Normal->value,
                'priority',
                'Prioridade inválida.',
            );
            $discountCents = $this->nonNegativeCents($data['discount_cents'] ?? 0, 'discount_cents', 'O desconto');
            $openedAt = filled($data['opened_at'] ?? null)
                ? $this->parseDate($data['opened_at'], 'opened_at')
                : CarbonImmutable::today();
            $estimatedAt = filled($data['estimated_at'] ?? null)
                ? $this->parseDate($data['estimated_at'], 'estimated_at')
                : null;
            $actorId = $user?->getKey() ?? auth()->id();

            return ServiceOrder::create([
                'company_id' => $company->getKey(),
                'number' => $this->nextNumber($company, ServiceOrder::class),
                'customer_id' => $customer->getKey(),
                'ticket_id' => $ticket?->getKey(),
                'equipment' => filled($data['equipment'] ?? null) ? trim((string) $data['equipment']) : null,
                'technician_id' => $technician?->getKey(),
                'priority' => $priority->value,
                'reported_issue' => filled($data['reported_issue'] ?? null) ? trim((string) $data['reported_issue']) : null,
                'diagnosis' => filled($data['diagnosis'] ?? null) ? trim((string) $data['diagnosis']) : null,
                'solution_applied' => filled($data['solution_applied'] ?? null) ? trim((string) $data['solution_applied']) : null,
                'internal_notes' => filled($data['internal_notes'] ?? null) ? trim((string) $data['internal_notes']) : null,
                'customer_notes' => filled($data['customer_notes'] ?? null) ? trim((string) $data['customer_notes']) : null,
                'acquirer_nsu' => filled($data['acquirer_nsu'] ?? null) ? mb_substr(trim((string) $data['acquirer_nsu']), 0, 120) : null,
                'opened_at' => $openedAt->toDateString(),
                'estimated_at' => $estimatedAt?->toDateString(),
                'status' => $status->value,
                'products_total_cents' => 0,
                'services_total_cents' => 0,
                'discount_cents' => $discountCents,
                'total_cents' => 0,
                'financial_status' => ServiceOrderFinancialStatus::Pending->value,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    /**
     * Convert a ticket into an open service order.
     *
     * @throws ValidationException
     */
    public function convertTicket(Ticket $ticket, ?User $user = null): ServiceOrder
    {
        return DB::transaction(function () use ($ticket, $user): ServiceOrder {
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedTicket->status->isConvertible()) {
                throw ValidationException::withMessages([
                    'status' => 'Este chamado não pode ser convertido em ordem de serviço no status atual.',
                ]);
            }

            $company = Company::query()->findOrFail($lockedTicket->company_id);
            $description = $lockedTicket->description;
            $reportedIssue = trim($lockedTicket->title.($description ? "\n\n".$description : ''));
            $actorId = $user?->getKey() ?? auth()->id();

            $order = $this->createServiceOrder($company, [
                'customer_id' => $lockedTicket->customer_id,
                'ticket_id' => $lockedTicket->getKey(),
                'equipment' => $lockedTicket->equipment,
                'technician_id' => $lockedTicket->technician_id,
                'priority' => $lockedTicket->priority->value,
                'reported_issue' => $reportedIssue,
                'opened_at' => CarbonImmutable::today()->toDateString(),
                'status' => ServiceOrderStatus::Open->value,
            ], $user);

            $lockedTicket->update([
                'status' => TicketStatus::ConvertedToServiceOrder->value,
                'updated_by' => $actorId,
            ]);

            return $order;
        });
    }

    /**
     * Transition a service order to a valid next status.
     *
     * @throws ValidationException
     */
    public function updateStatus(ServiceOrder $order, ServiceOrderStatus $target, ?User $user = null): ServiceOrder
    {
        return DB::transaction(function () use ($order, $target, $user): ServiceOrder {
            $locked = ServiceOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === $target) {
                return $locked;
            }

            if (! $locked->status->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => sprintf(
                        'Não é possível alterar o status de "%s" para "%s".',
                        $locked->status->label(),
                        $target->label(),
                    ),
                ]);
            }

            $updates = [
                'status' => $target->value,
                'updated_by' => $user?->getKey() ?? auth()->id(),
            ];

            if ($target === ServiceOrderStatus::InProgress && $locked->started_at === null) {
                $updates['started_at'] = CarbonImmutable::today()->toDateString();
            }

            if ($target === ServiceOrderStatus::Completed && $locked->completed_at === null) {
                $updates['completed_at'] = CarbonImmutable::today()->toDateString();
            }

            $locked->update($updates);

            return $locked->refresh();
        });
    }

    /**
     * Add an item to an editable service order and recalculate totals.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function addItem(ServiceOrder $order, array $data, ?User $user = null): ServiceOrderItem
    {
        return DB::transaction(function () use ($order, $data, $user): ServiceOrderItem {
            $locked = ServiceOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($locked);
            $company = Company::query()->findOrFail($locked->company_id);
            $item = ServiceOrderItem::create(array_merge(
                $this->prepareItemData($company, $locked, $data),
                ['service_order_id' => $locked->getKey()],
            ));

            $this->recalculateTotals($locked, $user);

            return $item->refresh();
        });
    }

    /**
     * Update an item and recalculate the order totals.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateItem(ServiceOrderItem $item, array $data, ?User $user = null): ServiceOrderItem
    {
        return DB::transaction(function () use ($item, $data, $user): ServiceOrderItem {
            $lockedItem = ServiceOrderItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $lockedOrder = ServiceOrder::query()->whereKey($lockedItem->service_order_id)->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($lockedOrder);
            $company = Company::query()->findOrFail($lockedOrder->company_id);
            $lockedItem->update($this->prepareItemData($company, $lockedOrder, $data));

            $this->recalculateTotals($lockedOrder, $user);

            return $lockedItem->refresh();
        });
    }

    /**
     * Remove an item and recalculate the order totals.
     *
     * @throws ValidationException
     */
    public function removeItem(ServiceOrderItem $item, ?User $user = null): void
    {
        DB::transaction(function () use ($item, $user): void {
            $lockedItem = ServiceOrderItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $lockedOrder = ServiceOrder::query()->whereKey($lockedItem->service_order_id)->lockForUpdate()->firstOrFail();
            $this->assertItemsEditable($lockedOrder);
            $lockedItem->delete();
            $this->recalculateTotals($lockedOrder, $user);
        });
    }

    /**
     * Recalculate products/services totals and the order total.
     */
    public function recalculateTotals(ServiceOrder $order, ?User $user = null): ServiceOrder
    {
        return DB::transaction(function () use ($order, $user): ServiceOrder {
            $locked = ServiceOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $products = (int) $locked->items()->where('type', ServiceOrderItemType::Product->value)->sum('subtotal_cents');
            $services = (int) $locked->items()->where('type', ServiceOrderItemType::Service->value)->sum('subtotal_cents');
            $discount = max(0, (int) $locked->discount_cents);
            $total = max(0, $products + $services - $discount);

            $locked->update([
                'products_total_cents' => $products,
                'services_total_cents' => $services,
                'total_cents' => $total,
                'updated_by' => $user?->getKey() ?? $locked->updated_by,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Generate a receivable financial entry for a completed/delivered order.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function bill(ServiceOrder $order, array $data, ?User $user = null): FinancialEntry
    {
        return DB::transaction(function () use ($order, $data, $user): FinancialEntry {
            $locked = ServiceOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ServiceOrderStatus::Completed, ServiceOrderStatus::Delivered], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Somente ordens concluídas ou entregues podem gerar conta a receber.',
                ]);
            }

            if ($locked->total_cents <= 0) {
                throw ValidationException::withMessages([
                    'total_cents' => 'A ordem precisa ter valor total maior que zero para ser faturada.',
                ]);
            }

            if ($locked->financialEntries()->exists()) {
                throw ValidationException::withMessages([
                    'financial' => 'Esta ordem de serviço já possui uma conta a receber gerada.',
                ]);
            }

            $chartAccount = ChartOfAccount::query()
                ->where('company_id', $locked->company_id)
                ->find($data['chart_of_account_id'] ?? null);

            if (! $chartAccount) {
                throw ValidationException::withMessages([
                    'chart_of_account_id' => 'Selecione uma conta do plano de contas desta empresa.',
                ]);
            }

            if (blank($data['due_date'] ?? null)) {
                throw ValidationException::withMessages(['due_date' => 'Informe o vencimento da conta a receber.']);
            }

            $company = Company::query()->findOrFail($locked->company_id);
            $actorId = $user?->getKey() ?? auth()->id();
            $description = filled($data['description'] ?? null)
                ? trim((string) $data['description'])
                : sprintf('OS #%04d — %s', $locked->number, $locked->customer?->name ?? 'Cliente');

            $entries = app(FinancialEntryService::class)->create($company, [
                'type' => FinancialEntryDirection::Receivable->value,
                'entry_type' => FinancialEntryType::OneTime->value,
                'chart_of_account_id' => $chartAccount->getKey(),
                'customer_id' => $locked->customer_id,
                'service_order_id' => $locked->getKey(),
                'description' => $description,
                'document_number' => filled($data['document_number'] ?? null) ? trim((string) $data['document_number']) : null,
                'issue_date' => CarbonImmutable::today()->toDateString(),
                'due_date' => $this->parseDate($data['due_date'], 'due_date')->toDateString(),
                'original_amount_cents' => $locked->total_cents,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ], $user);

            $locked->update([
                'financial_status' => ServiceOrderFinancialStatus::Billed->value,
                'updated_by' => $actorId,
            ]);

            return $entries->firstOrFail();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function prepareItemData(Company $company, ServiceOrder $order, array $data): array
    {
        $type = $this->enumValue(
            ServiceOrderItemType::class,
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
    protected function assertItemsEditable(ServiceOrder $order): void
    {
        if (in_array($order->status, [
            ServiceOrderStatus::Completed,
            ServiceOrderStatus::Delivered,
            ServiceOrderStatus::Cancelled,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Não é possível alterar itens de uma OS concluída, entregue ou cancelada.',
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

    protected function resolveTechnician(Company $company, mixed $id): ?User
    {
        if (blank($id)) {
            return null;
        }

        $user = User::query()
            ->whereKey($id)
            ->whereHas('companies', fn ($query) => $query->where('companies.id', $company->getKey()))
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'technician_id' => 'Selecione um técnico vinculado a esta empresa.',
            ]);
        }

        return $user;
    }

    protected function resolveTicket(Company $company, mixed $id): ?Ticket
    {
        if (blank($id)) {
            return null;
        }

        $ticket = Ticket::query()
            ->where('company_id', $company->getKey())
            ->find($id);

        if (! $ticket) {
            throw ValidationException::withMessages([
                'ticket_id' => 'Selecione um chamado válido desta empresa.',
            ]);
        }

        return $ticket;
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

    protected function lockCompany(Company $company): void
    {
        Company::query()->whereKey($company->getKey())->lockForUpdate()->firstOrFail();
    }

    protected function nonNegativeCents(mixed $value, string $field, string $label): int
    {
        $cents = (int) ($value ?? 0);

        if ($cents < 0) {
            throw ValidationException::withMessages([
                $field => "{$label} não pode ser negativo.",
            ]);
        }

        return $cents;
    }

    protected function parseDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            if ($value instanceof DateTimeInterface) {
                return CarbonImmutable::parse($value->format('Y-m-d'));
            }

            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'Informe uma data válida.']);
        }
    }

    /**
     * @template TEnum of \BackedEnum
     *
     * @param  class-string<TEnum>  $enumClass
     * @return TEnum
     */
    protected function enumValue(string $enumClass, mixed $value, string $field, string $message): object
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
}
