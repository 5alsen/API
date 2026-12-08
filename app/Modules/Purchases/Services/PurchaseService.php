<?php

namespace App\Modules\Purchases\Services;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\Money;
use App\Shared\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private readonly PurchaseValidationService $validation,
        private readonly DebtAllocationService $debtAllocation,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(HousingMember $author, array $data): Purchase
    {
        $purchase = Purchase::query()->create([
            'housing_id' => $author->housing_id,
            'title' => $data['title'],
            'total_amount' => Money::zero()->amount(),
            'purchased_at' => $data['purchased_at'],
            'notes' => $data['notes'] ?? null,
            'status' => PurchaseStatus::Draft,
            'created_by' => $author->id,
        ]);

        $this->logger->log(
            $author,
            ActivityAction::PurchaseCreated,
            'Purchase',
            $purchase->id,
            newValues: $this->draftFields($purchase),
            description: __('messages.activity_purchase_created', ['title' => $purchase->title]),
        );

        return $purchase->load($this->detailRelations());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(Purchase $purchase, array $data, HousingMember $actor): Purchase
    {
        $this->ensureDraft($purchase);

        $old = $this->draftFields($purchase);

        $purchase->fill([
            'title' => $data['title'],
            'purchased_at' => $data['purchased_at'],
            'notes' => $data['notes'] ?? null,
        ]);
        $purchase->save();
        $purchase = $purchase->refresh()->load($this->detailRelations());

        $this->logger->log(
            $actor,
            ActivityAction::PurchaseUpdated,
            'Purchase',
            $purchase->id,
            oldValues: $old,
            newValues: $this->draftFields($purchase),
            description: __('messages.activity_purchase_updated', ['title' => $purchase->title]),
        );

        return $purchase;
    }

    public function deleteDraft(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase): void {
            $this->ensureDraft($purchase);

            $itemIds = $purchase->items()->pluck('id');
            PurchaseItemParticipant::query()->whereIn('purchase_item_id', $itemIds)->delete();
            $purchase->items()->delete();
            $purchase->payments()->delete();
            $purchase->delete();
        });
    }

    public function confirm(Purchase $purchase, HousingMember $actor): Purchase
    {
        return DB::transaction(function () use ($purchase, $actor) {
            $locked = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            $this->validation->validateForConfirmation($locked);

            $locked->update([
                'status' => PurchaseStatus::Confirmed,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            $this->debtAllocation->allocateForPurchase($locked);

            $this->logger->log(
                $actor,
                ActivityAction::PurchaseConfirmed,
                'Purchase',
                $locked->id,
                oldValues: ['status' => PurchaseStatus::Draft->value],
                newValues: [
                    'status' => PurchaseStatus::Confirmed->value,
                    'total_amount' => (string) $locked->total_amount,
                    'confirmed_at' => $locked->confirmed_at?->toIso8601String(),
                ],
                description: __('messages.activity_purchase_confirmed', ['title' => $locked->title]),
            );

            return $locked->fresh($this->detailRelations(true));
        });
    }

    public function cancel(Purchase $purchase, HousingMember $actor, string $reason): Purchase
    {
        return DB::transaction(function () use ($purchase, $actor, $reason) {
            $locked = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            $this->validation->validateForCancellation($locked);

            $locked->update([
                'status' => PurchaseStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $this->logger->log(
                $actor,
                ActivityAction::PurchaseCancelled,
                'Purchase',
                $locked->id,
                oldValues: ['status' => PurchaseStatus::Confirmed->value],
                newValues: [
                    'status' => PurchaseStatus::Cancelled->value,
                    'cancellation_reason' => $reason,
                ],
                description: __('messages.activity_purchase_cancelled', ['title' => $locked->title]),
            );

            // Allocation rows stay for audit. Balances include a purchase only while it is confirmed.
            return $locked->fresh($this->detailRelations(true));
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addItem(Purchase $purchase, array $data, HousingMember $actor): PurchaseItem
    {
        return DB::transaction(function () use ($purchase, $data, $actor) {
            $this->ensureDraft($purchase);
            $item = $purchase->items()->create($this->itemAttributes($data));
            $this->recomputeTotal($purchase);
            $item = $item->refresh()->load(['category', 'participants.member']);

            $this->logger->log(
                $actor,
                ActivityAction::ItemCreated,
                'PurchaseItem',
                $item->id,
                newValues: $this->itemFields($item),
                description: __('messages.activity_purchase_item_created', ['name' => $item->product_name]),
            );

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(Purchase $purchase, PurchaseItem $item, array $data, HousingMember $actor): PurchaseItem
    {
        return DB::transaction(function () use ($purchase, $item, $data, $actor) {
            $this->ensureDraft($purchase);
            $this->assertItemBelongsToPurchase($purchase, $item);
            $old = $this->itemFields($item);
            $wasEqual = $this->isEqualSplit($item);
            $item->fill($this->itemAttributes($data));
            $item->save();
            $this->rebalanceAfterTotalChange($item, $wasEqual);
            $this->recomputeTotal($purchase);
            $item = $item->refresh()->load(['category', 'participants.member']);

            $this->logger->log(
                $actor,
                ActivityAction::ItemUpdated,
                'PurchaseItem',
                $item->id,
                oldValues: $old,
                newValues: $this->itemFields($item),
                description: __('messages.activity_purchase_item_updated', ['name' => $item->product_name]),
            );

            return $item;
        });
    }

    public function deleteItem(Purchase $purchase, PurchaseItem $item, HousingMember $actor): void
    {
        DB::transaction(function () use ($purchase, $item, $actor): void {
            $this->ensureDraft($purchase);
            $this->assertItemBelongsToPurchase($purchase, $item);
            $old = $this->itemFields($item);
            $item->participants()->delete();
            $item->delete();
            $this->recomputeTotal($purchase);

            $this->logger->log(
                $actor,
                ActivityAction::ItemDeleted,
                'PurchaseItem',
                $item->id,
                oldValues: $old,
                description: __('messages.activity_purchase_item_deleted', ['name' => $old['product_name']]),
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addPayment(Purchase $purchase, array $data, HousingMember $actor): PurchasePayment
    {
        $this->ensureDraft($purchase);

        $payment = $purchase->payments()->create([
            'member_id' => $data['member_id'],
            'amount' => Money::of((string) $data['amount'])->amount(),
            'notes' => $data['notes'] ?? null,
        ]);
        $payment = $payment->load('member');

        $this->logger->log(
            $actor,
            ActivityAction::PaymentCreated,
            'PurchasePayment',
            $payment->id,
            newValues: $this->paymentFields($payment),
            description: __('messages.activity_purchase_payment_created', ['amount' => (string) $payment->amount]),
        );

        return $payment;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePayment(Purchase $purchase, PurchasePayment $payment, array $data, HousingMember $actor): PurchasePayment
    {
        $this->ensureDraft($purchase);
        $this->assertPaymentBelongsToPurchase($purchase, $payment);

        $old = $this->paymentFields($payment);

        $payment->fill([
            'member_id' => $data['member_id'],
            'amount' => Money::of((string) $data['amount'])->amount(),
            'notes' => $data['notes'] ?? null,
        ]);
        $payment->save();
        $payment = $payment->refresh()->load('member');

        $this->logger->log(
            $actor,
            ActivityAction::PaymentUpdated,
            'PurchasePayment',
            $payment->id,
            oldValues: $old,
            newValues: $this->paymentFields($payment),
            description: __('messages.activity_purchase_payment_updated', ['amount' => (string) $payment->amount]),
        );

        return $payment;
    }

    public function deletePayment(Purchase $purchase, PurchasePayment $payment, HousingMember $actor): void
    {
        $this->ensureDraft($purchase);
        $this->assertPaymentBelongsToPurchase($purchase, $payment);
        $old = $this->paymentFields($payment);
        $payment->delete();

        $this->logger->log(
            $actor,
            ActivityAction::PaymentDeleted,
            'PurchasePayment',
            $payment->id,
            oldValues: $old,
            description: __('messages.activity_purchase_payment_deleted', ['amount' => $old['amount']]),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addParticipant(PurchaseItem $item, array $data, HousingMember $actor): PurchaseItemParticipant
    {
        return DB::transaction(function () use ($item, $data, $actor) {
            $purchase = $this->purchaseOf($item);
            $this->ensureDraft($purchase);

            $participant = $item->participants()->create([
                'member_id' => $data['member_id'],
                'share_amount' => Money::zero()->amount(),
            ]);

            if ($this->hasExplicitShare($data)) {
                $this->applyExplicitShare($item, $participant, (string) $data['share_amount']);
            } else {
                $this->splitEqually($item);
            }

            $participant = $participant->refresh()->load('member');

            $this->logger->log(
                $actor,
                ActivityAction::ParticipantCreated,
                'PurchaseItemParticipant',
                $participant->id,
                newValues: $this->participantFields($participant),
                description: __('messages.activity_purchase_participant_created', ['name' => $item->product_name]),
            );

            return $participant;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateParticipant(PurchaseItem $item, PurchaseItemParticipant $participant, array $data, HousingMember $actor): PurchaseItemParticipant
    {
        return DB::transaction(function () use ($item, $participant, $data, $actor) {
            $purchase = $this->purchaseOf($item);
            $this->ensureDraft($purchase);
            $this->assertParticipantBelongsToItem($item, $participant);

            $old = $this->participantFields($participant);
            $wasEqual = $this->isEqualSplit($item);

            if (isset($data['member_id'])) {
                $participant->member_id = $data['member_id'];
                $participant->save();
            }

            if ($this->hasExplicitShare($data)) {
                $this->applyExplicitShare($item, $participant, (string) $data['share_amount']);
            } elseif (array_key_exists('share_amount', $data) && $data['share_amount'] === null) {
                $this->splitEqually($item);
            } elseif (isset($data['member_id']) && $wasEqual) {
                $this->splitEqually($item);
            }

            $participant = $participant->refresh()->load('member');

            $this->logger->log(
                $actor,
                ActivityAction::ParticipantUpdated,
                'PurchaseItemParticipant',
                $participant->id,
                oldValues: $old,
                newValues: $this->participantFields($participant),
                description: __('messages.activity_purchase_participant_updated', ['name' => $item->product_name]),
            );

            return $participant;
        });
    }

    public function deleteParticipant(PurchaseItem $item, PurchaseItemParticipant $participant, HousingMember $actor): void
    {
        DB::transaction(function () use ($item, $participant, $actor): void {
            $purchase = $this->purchaseOf($item);
            $this->ensureDraft($purchase);
            $this->assertParticipantBelongsToItem($item, $participant);

            $wasEqual = $this->isEqualSplit($item);
            $old = $this->participantFields($participant);
            $participant->delete();

            $this->logger->log(
                $actor,
                ActivityAction::ParticipantDeleted,
                'PurchaseItemParticipant',
                $participant->id,
                oldValues: $old,
                description: __('messages.activity_purchase_participant_deleted', ['name' => $item->product_name]),
            );

            if (! $item->participants()->exists()) {
                return;
            }

            if (! $wasEqual) {
                $this->throwSharesMismatch();
            }

            $this->splitEqually($item);
        });
    }

    public function findInHousing(int $housingId, int $purchaseId): Purchase
    {
        return Purchase::query()->forHousing($housingId)->findOrFail($purchaseId);
    }

    public function findItemInHousing(int $housingId, int $itemId): PurchaseItem
    {
        return PurchaseItem::query()
            ->whereHas('purchase', fn (Builder $query) => $query->where('housing_id', $housingId))
            ->findOrFail($itemId);
    }

    public function paginate(int $housingId, Request $request): LengthAwarePaginator
    {
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, ['created_at', 'purchased_at', 'total_amount'], true) ? $sort : 'created_at';

        $query = Purchase::query()->forHousing($housingId);
        $with = $this->listRelations($request);

        if ($with !== []) {
            $query->with($with);
        }

        return $query
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('created_by'), fn (Builder $query) => $query->where('created_by', $request->integer('created_by')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('purchased_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('purchased_at', '<=', $request->date('to')->endOfDay()))
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where('title', 'like', $search);
            })
            ->orderByDesc($sort)
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    public function paginatePayments(Purchase $purchase, Request $request): LengthAwarePaginator
    {
        return $purchase->payments()
            ->with('member')
            ->orderByDesc('created_at')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    public function paginateParticipants(PurchaseItem $item, Request $request): LengthAwarePaginator
    {
        return $item->participants()
            ->with('member')
            ->orderBy('member_id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    /**
     * @return list<string>
     */
    /**
     * @return list<string>
     */
    public function detailRelations(bool $withAllocations = false): array
    {
        $relations = [
            'creator',
            'confirmer',
            'canceller',
            'items.category',
            'items.participants.member',
            'payments.member',
        ];

        if ($withAllocations) {
            $relations[] = 'debtAllocations.debtor';
            $relations[] = 'debtAllocations.creditor';
        }

        return $relations;
    }

    public function wantsInclude(Request $request, string $name): bool
    {
        return in_array($name, $this->includeTokens($request), true);
    }

    /**
     * @return array{title: string, purchased_at: string|null, notes: string|null}
     */
    private function draftFields(Purchase $purchase): array
    {
        return [
            'title' => $purchase->title,
            'purchased_at' => $purchase->purchased_at?->toIso8601String(),
            'notes' => $purchase->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemFields(PurchaseItem $item): array
    {
        return [
            'product_name' => $item->product_name,
            'quantity' => (string) $item->quantity,
            'unit_price' => (string) $item->unit_price,
            'total_price' => (string) $item->total_price,
            'category_id' => $item->category_id,
            'notes' => $item->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentFields(PurchasePayment $payment): array
    {
        return [
            'member_id' => $payment->member_id,
            'amount' => (string) $payment->amount,
            'notes' => $payment->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function participantFields(PurchaseItemParticipant $participant): array
    {
        return [
            'member_id' => $participant->member_id,
            'share_amount' => (string) $participant->share_amount,
        ];
    }

    private function ensureDraft(Purchase $purchase): void
    {
        $purchase->refresh();

        if (! $purchase->status->isDraft()) {
            throw DomainException::businessRule(
                __('messages.purchase_not_draft'),
                'purchase_not_draft',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function itemAttributes(array $data): array
    {
        $quantity = (string) $data['quantity'];
        $unitPrice = Money::of((string) $data['unit_price'])->amount();

        return [
            'category_id' => $data['category_id'],
            'product_name' => $data['product_name'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => Money::lineTotal($quantity, $unitPrice)->amount(),
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function recomputeTotal(Purchase $purchase): void
    {
        $total = Money::zero();

        foreach ($purchase->items()->get() as $item) {
            $total = $total->plus(Money::of($item->total_price));
        }

        $purchase->total_amount = $total->amount();
        $purchase->save();
    }

    private function purchaseOf(PurchaseItem $item): Purchase
    {
        return $item->purchase()->firstOrFail();
    }

    private function assertItemBelongsToPurchase(Purchase $purchase, PurchaseItem $item): void
    {
        if ($item->purchase_id !== $purchase->id) {
            throw DomainException::notFound(__('messages.not_found'));
        }
    }

    private function assertPaymentBelongsToPurchase(Purchase $purchase, PurchasePayment $payment): void
    {
        if ($payment->purchase_id !== $purchase->id) {
            throw DomainException::notFound(__('messages.not_found'));
        }
    }

    private function assertParticipantBelongsToItem(PurchaseItem $item, PurchaseItemParticipant $participant): void
    {
        if ($participant->purchase_item_id !== $item->id) {
            throw DomainException::notFound(__('messages.not_found'));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hasExplicitShare(array $data): bool
    {
        return array_key_exists('share_amount', $data) && $data['share_amount'] !== null;
    }

    private function applyExplicitShare(PurchaseItem $item, PurchaseItemParticipant $participant, string $shareAmount): void
    {
        $share = Money::of($shareAmount);
        $itemTotal = Money::of($item->total_price);
        $others = $item->participants()->whereKeyNot($participant->id)->get();

        if ($share->greaterThan($itemTotal) || ! $share->isPositive()) {
            $this->throwSharesMismatch();
        }

        if ($others->isEmpty()) {
            if (! $share->equals($itemTotal)) {
                $this->throwSharesMismatch();
            }
        } elseif ($others->count() === 1) {
            $remainder = $itemTotal->minus($share);

            if (! $remainder->isPositive()) {
                $this->throwSharesMismatch();
            }

            $others->first()->update(['share_amount' => $remainder->amount()]);
        }

        $participant->share_amount = $share->amount();
        $participant->save();

        if ($others->count() > 1) {
            $this->assertSharesMatch($item);
        }
    }

    private function rebalanceAfterTotalChange(PurchaseItem $item, bool $wasEqual): void
    {
        if (! $item->participants()->exists()) {
            return;
        }

        if ($wasEqual) {
            $this->splitEqually($item);

            return;
        }

        $this->assertSharesMatch($item);
    }

    private function splitEqually(PurchaseItem $item): void
    {
        $memberIds = $item->participants()->orderBy('member_id')->pluck('member_id')->all();

        if ($memberIds === []) {
            return;
        }

        $shares = Money::of($item->total_price)->allocateByMemberId($memberIds);

        foreach ($shares as $memberId => $share) {
            $item->participants()->where('member_id', $memberId)->update([
                'share_amount' => $share->amount(),
            ]);
        }
    }

    private function isEqualSplit(PurchaseItem $item): bool
    {
        $participants = $item->participants()->get();

        if ($participants->isEmpty()) {
            return true;
        }

        $expected = Money::of($item->total_price)->allocateByMemberId(
            $participants->pluck('member_id')->all()
        );

        foreach ($participants as $participant) {
            if (! Money::of($participant->share_amount)->equals($expected[$participant->member_id])) {
                return false;
            }
        }

        return true;
    }

    private function assertSharesMatch(PurchaseItem $item): void
    {
        if (! $this->shareSum($item)->equals(Money::of($item->total_price))) {
            $this->throwSharesMismatch();
        }
    }

    private function shareSum(PurchaseItem $item): Money
    {
        $sum = Money::zero();

        foreach ($item->participants()->get() as $participant) {
            $sum = $sum->plus(Money::of($participant->share_amount));
        }

        return $sum;
    }

    private function throwSharesMismatch(): never
    {
        throw DomainException::businessRule(
            __('messages.shares_mismatch'),
            'shares_mismatch',
        );
    }

    /**
     * @return list<string>
     */
    private function listRelations(Request $request): array
    {
        $include = $this->includeTokens($request);
        $with = [];
        $withParticipants = in_array('items.participants', $include, true) || in_array('participants', $include, true);

        if (in_array('items', $include, true) || $withParticipants) {
            $with[] = 'items.category';
        }

        if ($withParticipants) {
            $with[] = 'items.participants.member';
        }

        if (in_array('payments', $include, true)) {
            $with[] = 'payments.member';
        }

        if (in_array('allocations', $include, true)) {
            $with[] = 'debtAllocations.debtor';
            $with[] = 'debtAllocations.creditor';
        }

        return $with;
    }

    /**
     * @return list<string>
     */
    private function includeTokens(Request $request): array
    {
        return array_values(array_filter(array_map(
            trim(...),
            explode(',', $request->string('include')->toString())
        )));
    }
}
