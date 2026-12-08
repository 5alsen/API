<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\Purchase;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\Money;

class PurchaseValidationService
{
    public function validateForConfirmation(Purchase $purchase): void
    {
        $purchase->refresh();

        if ($purchase->status !== PurchaseStatus::Draft) {
            throw DomainException::businessRule(
                'Only draft purchases can be confirmed.',
                'purchase_not_draft',
            );
        }

        $items = $purchase->items()->with(['participants.member.user'])->get();

        if ($items->isEmpty()) {
            throw DomainException::businessRule(
                'A purchase must contain at least one item.',
                'purchase_empty',
            );
        }

        foreach ($items as $item) {
            $expected = Money::lineTotal((string) $item->quantity, (string) $item->unit_price);

            if (Money::compare((string) $item->total_price, $expected) !== 0) {
                throw DomainException::businessRule(
                    'Item "'.$item->product_name.'" total does not match quantity × unit price.',
                    'item_total_mismatch',
                );
            }
        }

        $itemSum = Money::zero();

        foreach ($items as $item) {
            $itemSum = $itemSum->plus(Money::of((string) $item->total_price));
        }

        if (Money::compare((string) $purchase->total_amount, $itemSum) !== 0) {
            throw DomainException::businessRule(
                'Purchase total does not match the sum of item totals.',
                'total_mismatch',
            );
        }

        foreach ($items as $item) {
            if ($item->participants->isEmpty()) {
                throw DomainException::businessRule(
                    'Item "'.$item->product_name.'" has no participants.',
                    'item_without_participants',
                );
            }
        }

        foreach ($items as $item) {
            $shareSum = Money::zero();

            foreach ($item->participants as $participant) {
                $shareSum = $shareSum->plus(Money::of((string) $participant->share_amount));
            }

            if (Money::compare($shareSum, (string) $item->total_price) !== 0) {
                throw DomainException::businessRule(
                    'Item "'.$item->product_name.'" participant shares do not add up to the item total.',
                    'shares_mismatch',
                );
            }
        }

        $payments = $purchase->payments()->with(['member.user'])->get();

        if ($payments->isEmpty()) {
            throw DomainException::businessRule(
                'A purchase must have at least one contributor.',
                'purchase_without_payments',
            );
        }

        $paid = Money::zero();

        foreach ($payments as $payment) {
            $paid = $paid->plus(Money::of((string) $payment->amount));
        }

        if (Money::compare($paid, (string) $purchase->total_amount) !== 0) {
            throw DomainException::businessRule(
                'Purchase contributions do not add up to the purchase total.',
                'payments_mismatch',
            );
        }

        $members = $payments->pluck('member');

        foreach ($items as $item) {
            foreach ($item->participants as $participant) {
                $members->push($participant->member);
            }
        }

        foreach ($members as $member) {
            if ($member->housing_id !== $purchase->housing_id) {
                throw DomainException::businessRule(
                    'All members must belong to the same housing.',
                    'cross_housing_member',
                );
            }
        }

        foreach ($members as $member) {
            if ($member->status !== MemberStatus::Active || ! $member->user->is_active) {
                throw DomainException::businessRule(
                    'All members must be active.',
                    'inactive_member_in_purchase',
                );
            }
        }
    }

    public function validateForCancellation(Purchase $purchase): void
    {
        $purchase->refresh();

        if ($purchase->status !== PurchaseStatus::Confirmed) {
            throw DomainException::businessRule(
                'Only confirmed purchases can be cancelled.',
                'purchase_not_confirmed',
            );
        }
    }
}
