<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Finance\Services\MemberFinancialProfileService;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class MemberFinancialProfileEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_scenario_a_profiles_match_the_phase_2b_allocations(): void
    {
        $scenario = $this->scenarioA();
        $rows = PurchaseDebtAllocation::query()->where('purchase_id', $scenario['purchase']->id)->orderBy('id')->get();
        $this->assertSame('16.66', (string) $rows[0]->amount);
        $this->assertSame('16.67', (string) $rows[1]->amount);

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $mahmoud = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/financial-profile');

        $this->assertSuccessEnvelope($mahmoud);
        $this->assertSame('Profile retrieved.', $mahmoud->json('message'));
        $this->assertSame('Mahmoud', $mahmoud->json('data.display_name'));
        $this->assertSame('active', $mahmoud->json('data.status'));
        $this->assertSame('member', $mahmoud->json('data.role'));
        $this->assertSame('0.00', $mahmoud->json('data.total_paid'));
        $this->assertSame('33.33', $mahmoud->json('data.total_consumed'));
        $this->assertSame('-33.33', $mahmoud->json('data.net_balance'));
        $this->assertSame('0.00', $mahmoud->json('data.total_receivables'));
        $this->assertSame('33.33', $mahmoud->json('data.total_payables'));
        $this->assertSame([], $mahmoud->json('data.receivables_from'));
        $this->assertCount(2, $mahmoud->json('data.payables_to'));
        $this->assertSame($scenario['ahmed']->id, $mahmoud->json('data.payables_to.0.counterparty.id'));
        $this->assertSame('Ahmed', $mahmoud->json('data.payables_to.0.counterparty.display_name'));
        $this->assertSame('16.66', $mahmoud->json('data.payables_to.0.amount'));
        $this->assertSame('payable', $mahmoud->json('data.payables_to.0.direction'));
        $this->assertSame($scenario['mohamed']->id, $mahmoud->json('data.payables_to.1.counterparty.id'));
        $this->assertSame('16.67', $mahmoud->json('data.payables_to.1.amount'));
        $this->assertLessThanOrEqual(10, count($queries), implode("\n", $queries));

        $direct = app(MemberFinancialProfileService::class)->profile($scenario['mahmoud']->fresh());
        $this->assertSame($mahmoud->json('data.net_balance'), $direct->netBalance);
        $this->assertSame($mahmoud->json('data.total_payables'), $direct->totalPayables);

        $ahmed = $this->getJson('/api/v1/members/'.$scenario['ahmed']->id.'/financial-profile');
        $this->assertSame('100.00', $ahmed->json('data.total_paid'));
        $this->assertSame('83.34', $ahmed->json('data.total_consumed'));
        $this->assertSame('16.66', $ahmed->json('data.net_balance'));
        $this->assertSame('16.66', $ahmed->json('data.total_receivables'));
        $this->assertSame('0.00', $ahmed->json('data.total_payables'));
        $this->assertSame([], $ahmed->json('data.payables_to'));
        $this->assertSame($scenario['mahmoud']->id, $ahmed->json('data.receivables_from.0.counterparty.id'));
        $this->assertSame('16.66', $ahmed->json('data.receivables_from.0.amount'));
        $this->assertSame('receivable', $ahmed->json('data.receivables_from.0.direction'));
        $this->assertSame('admin', $ahmed->json('data.role'));

        $mohamed = $this->getJson('/api/v1/members/'.$scenario['mohamed']->id.'/financial-profile');
        $this->assertSame('150.00', $mohamed->json('data.total_paid'));
        $this->assertSame('133.33', $mohamed->json('data.total_consumed'));
        $this->assertSame('16.67', $mohamed->json('data.net_balance'));
        $this->assertSame('16.67', $mohamed->json('data.total_receivables'));
        $this->assertSame('0.00', $mohamed->json('data.total_payables'));
        $this->assertSame($scenario['mahmoud']->id, $mohamed->json('data.receivables_from.0.counterparty.id'));
        $this->assertSame('16.67', $mohamed->json('data.receivables_from.0.amount'));

        $ali = $this->getJson('/api/v1/members/'.$scenario['ali']->id.'/financial-profile');
        $this->assertSame('50.00', $ali->json('data.total_paid'));
        $this->assertSame('50.00', $ali->json('data.total_consumed'));
        $this->assertSame('0.00', $ali->json('data.net_balance'));
        $this->assertSame('0.00', $ali->json('data.total_receivables'));
        $this->assertSame('0.00', $ali->json('data.total_payables'));
        $this->assertSame([], $ali->json('data.receivables_from'));
        $this->assertSame([], $ali->json('data.payables_to'));
    }

    public function test_a_member_from_another_housing_is_not_found(): void
    {
        $this->scenarioA();
        [, , $other] = $this->makeAdminHousing(['name' => 'Other']);

        $response = $this->getJson('/api/v1/members/'.$other->id.'/financial-profile');

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
    }

    public function test_the_profile_service_stays_within_ten_queries(): void
    {
        $scenario = $this->scenarioA();
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(MemberFinancialProfileService::class)->profile($scenario['mahmoud']);

        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));
    }
}
