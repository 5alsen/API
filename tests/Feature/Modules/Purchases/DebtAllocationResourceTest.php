<?php

namespace Tests\Feature\Modules\Purchases;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class DebtAllocationResourceTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_allocations_appear_only_when_included_and_amounts_are_strings(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $draft = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Draft',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);

        $draftIncluded = $this->getJson('/api/v1/purchases/'.$draft->id.'?include=allocations');
        $this->assertSuccessEnvelope($draftIncluded);
        $draftIncluded->assertJsonPath('data.debt_allocations', []);

        $this->confirmPurchase($draft)->assertOk();

        $hidden = $this->getJson('/api/v1/purchases/'.$draft->id);
        $this->assertSuccessEnvelope($hidden);
        $this->assertArrayNotHasKey('debt_allocations', $hidden->json('data'));

        $shown = $this->getJson('/api/v1/purchases/'.$draft->id.'?include=allocations');
        $this->assertSuccessEnvelope($shown);
        $shown->assertJsonPath('data.debt_allocations.0.amount', '10.00');
        $shown->assertJsonPath('data.debt_allocations.0.debtor.id', $m2->id);
        $shown->assertJsonPath('data.debt_allocations.0.creditor.id', $m1->id);
        $this->assertIsString($shown->json('data.debt_allocations.0.amount'));
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $shown->json('data.debt_allocations.0.amount'));
        $this->assertStringContainsString('"amount":"10.00"', $shown->getContent());
    }
}
