<?php

namespace Tests\Feature\Modules\Settlements;

use App\Models\User;
use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\MemberFinancialProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementConfirmationTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_confirming_reduces_only_that_direction(): void
    {
        $scenario = $this->scenarioA();
        $created = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'));
        $created->assertCreated();
        $id = $created->json('data.id');

        $response = $this->postJson('/api/v1/settlements/'.$id.'/confirm');
        $this->assertSuccessEnvelope($response);
        $this->assertSame('Settlement confirmed.', $response->json('message'));
        $this->assertSame('confirmed', $response->json('data.status.value'));
        $this->assertSame($scenario['ahmed']->id, $response->json('data.confirmed_by.id'));
        $this->assertNotNull($response->json('data.confirmed_at'));

        $debts = app(DebtCalculationService::class);
        $this->assertSame('0.00', $debts->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']));
        $this->assertSame('16.67', $debts->outstandingBetween($scenario['mahmoud'], $scenario['mohamed']));

        $ahmed = app(MemberFinancialProfileService::class)->profile($scenario['ahmed']->fresh());
        $this->assertSame('0.00', $ahmed->totalReceivables);
        $this->assertSame('0.00', $ahmed->totalPayables);
        $this->assertSame('0.00', $this->sumNets(app(BalanceCalculationService::class)->balancesForHousing($scenario['housing'])));
    }

    public function test_a_second_confirm_and_a_stale_amount_are_rejected(): void
    {
        $scenario = $this->scenarioA();
        $full = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $part = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '10.00'))->json('data.id');

        $this->postJson('/api/v1/settlements/'.$part.'/confirm')->assertOk();
        $stale = $this->postJson('/api/v1/settlements/'.$full.'/confirm');
        $this->assertErrorEnvelope($stale, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_exceeds_debt');

        $again = $this->postJson('/api/v1/settlements/'.$part.'/confirm');
        $this->assertErrorEnvelope($again, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_not_pending');
    }

    public function test_confirm_authorization(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');

        $this->actAsMember($scenario['mahmoud']);
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$id.'/confirm'), 403, 'FORBIDDEN');

        [$otherUser] = $this->makeAdminHousing(['name' => 'Other']);
        Sanctum::actingAs($otherUser);
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$id.'/confirm'), 404, 'NOT_FOUND');

        $scenario['admin']->forceFill(['is_active' => false])->save();
        Sanctum::actingAs($scenario['admin']->fresh());
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$id.'/confirm'), 403, 'FORBIDDEN', 'inactive_account');

        $this->assertInstanceOf(User::class, $scenario['admin']);
    }
}
