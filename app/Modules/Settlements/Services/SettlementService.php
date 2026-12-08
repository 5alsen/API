<?php

namespace App\Modules\Settlements\Services;

use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Modules\Settlements\Models\Settlement;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ErrorCode;
use App\Shared\Support\Money;
use App\Shared\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SettlementService
{
    /**
     * @var list<string>
     */
    private array $relations = [
        'fromMember',
        'toMember',
        'createdBy',
        'confirmedBy',
        'cancelledBy',
    ];

    public function __construct(
        private readonly DebtCalculationService $debts,
        private readonly SettlementIntegrity $integrity,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(HousingMember $creator, array $data): Settlement
    {
        $from = $this->memberInHousing($creator->housing_id, (int) $data['from_member_id'], 'from_member_id');
        $to = $this->memberInHousing($creator->housing_id, (int) $data['to_member_id'], 'to_member_id');
        $amount = $this->assertPair($creator, $from, $to, (string) $data['amount']);
        $paidAt = $this->assertPaidAt((string) $data['paid_at']);

        $settlement = Settlement::query()->create([
            'housing_id' => $creator->housing_id,
            'from_member_id' => $from->id,
            'to_member_id' => $to->id,
            'amount' => $amount->amount(),
            'paid_at' => $paidAt,
            'status' => SettlementStatus::Pending,
            'notes' => $data['notes'] ?? null,
            'created_by' => $creator->id,
        ]);

        return $settlement->fresh($this->relations);
    }

    public function confirm(Settlement $settlement, HousingMember $actor): Settlement
    {
        return DB::transaction(function () use ($settlement, $actor) {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SettlementStatus::Pending) {
                throw DomainException::businessRule(
                    'Only pending settlements can be confirmed.',
                    'settlement_not_pending',
                );
            }

            $from = $this->memberInHousing($locked->housing_id, $locked->from_member_id, 'from_member_id');
            $to = $this->memberInHousing($locked->housing_id, $locked->to_member_id, 'to_member_id');
            $this->assertPair($actor, $from, $to, (string) $locked->amount, enforceCreator: false);
            $this->assertPaidAt($locked->paid_at->toDateTimeString());

            $locked->update([
                'status' => SettlementStatus::Confirmed,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            $this->integrity->assert($locked);

            return $locked->fresh($this->relations);
        });
    }

    public function cancel(Settlement $settlement, HousingMember $actor, string $reason): Settlement
    {
        return DB::transaction(function () use ($settlement, $actor, $reason) {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SettlementStatus::Cancelled) {
                throw DomainException::businessRule(
                    'This settlement cannot be cancelled.',
                    'settlement_not_cancellable',
                );
            }

            $locked->update([
                'status' => SettlementStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $this->integrity->assert($locked);

            return $locked->fresh($this->relations);
        });
    }

    public function outstandingFor(HousingMember $from, HousingMember $to): string
    {
        $amount = $this->debts->outstandingBetween($from, $to);

        if (Money::of($amount)->isNegative()) {
            if (! app()->isProduction()) {
                throw new RuntimeException('Outstanding debt became negative.');
            }
        }

        return $amount;
    }

    public function paginate(int $housingId, Request $request): LengthAwarePaginator
    {
        $sort = $request->string('sort')->toString();
        $column = in_array($sort, ['paid_at', 'created_at'], true) ? $sort : 'paid_at';

        return Settlement::query()
            ->forHousing($housingId)
            ->with($this->relations)
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('from_member_id'), fn ($query) => $query->where('from_member_id', (int) $request->input('from_member_id')))
            ->when($request->filled('to_member_id'), fn ($query) => $query->where('to_member_id', (int) $request->input('to_member_id')))
            ->when($request->filled('from'), fn ($query) => $query->where('paid_at', '>=', Carbon::parse($request->string('from')->toString())->startOfDay()))
            ->when($request->filled('to'), fn ($query) => $query->where('paid_at', '<=', Carbon::parse($request->string('to')->toString())->endOfDay()))
            ->orderByDesc($column)
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    private function assertPair(
        HousingMember $actor,
        HousingMember $from,
        HousingMember $to,
        string $amount,
        bool $enforceCreator = true,
    ): Money {
        if ($enforceCreator) {
            $isAdmin = $actor->role === HousingRole::Admin && $actor->status === MemberStatus::Active;

            if (! $isAdmin && $actor->id !== $from->id) {
                throw new DomainException(
                    'You cannot create a settlement for this member.',
                    ErrorCode::Forbidden,
                    403,
                );
            }
        }

        if ($from->id === $to->id) {
            throw DomainException::businessRule(
                'A settlement must be between two different members.',
                'settlement_same_member',
            );
        }

        if ($from->status !== MemberStatus::Active || $to->status !== MemberStatus::Active) {
            throw DomainException::businessRule(
                'Both members must be active.',
                'inactive_member_in_settlement',
            );
        }

        $money = Money::of($amount);

        if (! $money->isPositive()) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be greater than 0.',
            ]);
        }

        $outstanding = Money::of($this->debts->outstandingBetween($from, $to));

        if (Money::compare($money, $outstanding) === 1) {
            throw DomainException::businessRule(
                'The amount exceeds the outstanding debt.',
                'settlement_exceeds_debt',
            );
        }

        return $money;
    }

    private function memberInHousing(int $housingId, int $memberId, string $field): HousingMember
    {
        $member = HousingMember::query()
            ->where('housing_id', $housingId)
            ->find($memberId);

        if ($member === null) {
            throw ValidationException::withMessages([
                $field => 'The selected member is not in this housing.',
            ]);
        }

        return $member;
    }

    private function assertPaidAt(string $paidAt): Carbon
    {
        $parsed = Carbon::parse($paidAt);

        if ($parsed->greaterThan(now())) {
            throw ValidationException::withMessages([
                'paid_at' => 'The paid at must be a date before or equal to now.',
            ]);
        }

        return $parsed;
    }
}
