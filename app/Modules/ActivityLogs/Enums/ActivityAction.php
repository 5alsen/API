<?php

namespace App\Modules\ActivityLogs\Enums;

enum ActivityAction: string
{
    case PurchaseCreated = 'purchase.created';
    case PurchaseUpdated = 'purchase.updated';
    case PurchaseConfirmed = 'purchase.confirmed';
    case PurchaseCancelled = 'purchase.cancelled';
    case ItemCreated = 'purchase_item.created';
    case ItemUpdated = 'purchase_item.updated';
    case ItemDeleted = 'purchase_item.deleted';
    case PaymentCreated = 'purchase_payment.created';
    case PaymentUpdated = 'purchase_payment.updated';
    case PaymentDeleted = 'purchase_payment.deleted';
    case ParticipantCreated = 'purchase_participant.created';
    case ParticipantUpdated = 'purchase_participant.updated';
    case ParticipantDeleted = 'purchase_participant.deleted';
    case SettlementCreated = 'settlement.created';
    case SettlementConfirmed = 'settlement.confirmed';
    case SettlementCancelled = 'settlement.cancelled';
    case MemberCreated = 'member.created';
    case MemberUpdated = 'member.updated';
    case MemberDeactivated = 'member.deactivated';
    case MemberReactivated = 'member.reactivated';
    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryStatusChanged = 'category.status_changed';

    public function label(): string
    {
        return __('enums.activity_action.'.$this->value);
    }
}
