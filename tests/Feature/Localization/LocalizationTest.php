<?php

namespace Tests\Feature\Localization;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_login_failure_is_localized(): void
    {
        $this->makeUser(['username' => 'ahmed', 'name' => 'Ahmed']);

        $this->assertLocalized(
            'POST /auth/login',
            fn (?string $locale) => $this->request('POST', '/api/v1/auth/login', [
                'username' => 'ahmed',
                'password' => 'wrong-password',
            ], $locale),
            401,
            'UNAUTHENTICATED',
            'invalid_credentials',
        );
    }

    public function test_unauthenticated_me_is_localized(): void
    {
        $this->assertLocalized(
            'GET /auth/me',
            fn (?string $locale) => $this->request('GET', '/api/v1/auth/me', [], $locale),
            401,
            'UNAUTHENTICATED',
            null,
        );
    }

    public function test_housing_show_is_localized(): void
    {
        $this->actAsAdmin();

        $this->assertLocalized(
            'GET /housing',
            fn (?string $locale) => $this->request('GET', '/api/v1/housing', [], $locale),
            200,
            null,
            null,
            true,
        );
    }

    public function test_member_missing_name_is_localized(): void
    {
        $this->actAsAdmin();

        [$ar, $en] = $this->assertLocalized(
            'POST /members',
            fn (?string $locale) => $this->request('POST', '/api/v1/members', [
                'username' => 'noname',
                'password' => 'password',
            ], $locale),
            422,
            'VALIDATION_ERROR',
            null,
        );

        $ar->assertJsonStructure(['errors' => ['name']]);
        $en->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_last_admin_is_localized(): void
    {
        [$admin, , $membership] = $this->makeAdminHousing(
            ['name' => 'Admin'],
            ['name' => 'House A', 'description' => 'Shared house'],
        );
        Sanctum::actingAs($admin);

        $this->assertLocalized(
            'PATCH /members/{id}/status',
            fn (?string $locale) => $this->request('PATCH', '/api/v1/members/'.$membership->id.'/status', [
                'status' => MemberStatus::Inactive->value,
            ], $locale),
            422,
            'BUSINESS_RULE_VIOLATION',
            'last_admin',
        );
    }

    public function test_category_create_is_localized(): void
    {
        $this->actAsAdmin();
        $names = ['Meals', 'Drinks'];

        [$ar, $en] = $this->assertLocalized(
            'POST /categories',
            function (?string $locale) use (&$names) {
                return $this->request('POST', '/api/v1/categories', [
                    'name' => array_shift($names),
                    'description' => 'Shared',
                ], $locale);
            },
            201,
            null,
            null,
            true,
        );

        $this->assertSame('Meals', $ar->json('data.name'));
        $this->assertSame('Drinks', $en->json('data.name'));
    }

    public function test_purchase_create_is_localized(): void
    {
        $this->actAsAdmin();

        [$ar, $en] = $this->assertLocalized(
            'POST /purchases',
            fn (?string $locale) => $this->request('POST', '/api/v1/purchases', $this->draftPayload(), $locale),
            201,
            null,
            null,
            true,
        );

        $this->assertSame('draft', $ar->json('data.status.value'));
        $this->assertSame('draft', $en->json('data.status.value'));
        $this->assertArabic($ar->json('data.status.label'));
        $this->assertNotArabic($en->json('data.status.label'));
    }

    public function test_purchase_confirm_is_localized(): void
    {
        $purchases = [$this->confirmablePurchase(), $this->confirmablePurchase()];

        [$ar, $en] = $this->assertLocalized(
            'POST /purchases/{id}/confirm',
            function (?string $locale) use (&$purchases) {
                $purchase = array_shift($purchases);

                return $this->request('POST', '/api/v1/purchases/'.$purchase->id.'/confirm', [], $locale);
            },
            200,
            null,
            null,
            true,
        );

        $this->assertSame('confirmed', $ar->json('data.status.value'));
        $this->assertSame('confirmed', $en->json('data.status.value'));
        $this->assertSame('مؤكد', $ar->json('data.status.label'));
        $this->assertSame('Confirmed', $en->json('data.status.label'));
    }

    public function test_purchase_double_confirm_is_localized(): void
    {
        $purchase = $this->confirmablePurchase();
        $this->request('POST', '/api/v1/purchases/'.$purchase->id.'/confirm')->assertOk();

        $this->assertLocalized(
            'POST /purchases/{id}/confirm (double)',
            fn (?string $locale) => $this->request('POST', '/api/v1/purchases/'.$purchase->id.'/confirm', [], $locale),
            422,
            'BUSINESS_RULE_VIOLATION',
            'purchase_not_draft',
        );
    }

    public function test_settlement_create_is_localized(): void
    {
        $scenario = $this->scenarioA();

        [$ar, $en] = $this->assertLocalized(
            'POST /settlements',
            fn (?string $locale) => $this->request('POST', '/api/v1/settlements', $this->settlementPayload(
                $scenario['mahmoud']->id,
                $scenario['ahmed']->id,
                '1.00',
            ), $locale),
            201,
            null,
            null,
            true,
        );

        $this->assertSame('pending', $ar->json('data.status.value'));
        $this->assertSame('pending', $en->json('data.status.value'));
        $this->assertArabic($ar->json('data.status.label'));
        $this->assertNotArabic($en->json('data.status.label'));
    }

    public function test_settlement_double_confirm_is_localized(): void
    {
        $scenario = $this->scenarioA();
        $created = $this->request('POST', '/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '5.00',
        ));
        $created->assertCreated();
        $id = $created->json('data.id');
        $this->request('POST', '/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $this->assertLocalized(
            'POST /settlements/{id}/confirm (double)',
            fn (?string $locale) => $this->request('POST', '/api/v1/settlements/'.$id.'/confirm', [], $locale),
            422,
            'BUSINESS_RULE_VIOLATION',
            'settlement_not_pending',
        );
    }

    public function test_finance_overview_is_localized(): void
    {
        $this->actAsAdmin();

        $this->assertLocalized(
            'GET /finance/overview',
            fn (?string $locale) => $this->request('GET', '/api/v1/finance/overview', [], $locale),
            200,
            null,
            null,
            true,
        );
    }

    public function test_reports_overview_is_localized(): void
    {
        $this->actAsAdmin();

        $this->assertLocalized(
            'GET /reports/overview',
            fn (?string $locale) => $this->request('GET', '/api/v1/reports/overview', [], $locale),
            200,
            null,
            null,
            true,
        );
    }

    public function test_purchase_delete_is_localized(): void
    {
        $this->actAsAdmin();

        $this->assertLocalized(
            'DELETE /purchases/{id}',
            function (?string $locale) {
                $created = $this->request('POST', '/api/v1/purchases', $this->draftPayload());
                $created->assertCreated();

                return $this->request('DELETE', '/api/v1/purchases/'.$created->json('data.id'), [], $locale);
            },
            200,
            null,
            null,
            true,
        );
    }

    public function test_wrong_method_is_localized(): void
    {
        $this->assertLocalized(
            'POST /finance/overview',
            fn (?string $locale) => $this->request('POST', '/api/v1/finance/overview', [], $locale),
            405,
            'METHOD_NOT_ALLOWED',
        );
    }

    /**
     * @param  callable(?string): TestResponse  $call
     * @return array{0: TestResponse, 1: TestResponse}
     */
    private function assertLocalized(
        string $endpoint,
        callable $call,
        int $status,
        ?string $code,
        ?string $subCode = null,
        bool $success = false,
    ): array {
        $ar = $call(null);
        $en = $call('en');

        if ($success) {
            $this->assertSuccessEnvelope($ar, $status);
            $this->assertSuccessEnvelope($en, $status);
        } else {
            $this->assertErrorEnvelope($ar, $status, (string) $code, $subCode);
            $this->assertErrorEnvelope($en, $status, (string) $code, $subCode);
        }

        $this->assertSame($ar->json('code'), $en->json('code'), $endpoint);
        $this->assertSame($ar->json('sub_code'), $en->json('sub_code'), $endpoint);
        $this->assertArabic((string) $ar->json('message'));
        $this->assertNotArabic((string) $en->json('message'));
        $this->assertErrorText($ar, true);
        $this->assertErrorText($en, false);
        $this->assertEnumLabels($ar->json(), true);
        $this->assertEnumLabels($en->json(), false);

        return [$ar, $en];
    }

    private function assertErrorText(TestResponse $response, bool $arabic): void
    {
        $errors = $response->json('errors');

        if (! is_array($errors)) {
            return;
        }

        foreach (Arr::flatten($errors) as $message) {
            if (! is_string($message)) {
                continue;
            }

            $arabic ? $this->assertArabic($message) : $this->assertNotArabic($message);
        }
    }

    private function assertEnumLabels(mixed $node, bool $arabic): void
    {
        if (! is_array($node)) {
            return;
        }

        if (is_string($node['value'] ?? null) && is_string($node['label'] ?? null)) {
            $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $node['value']);
            $this->assertNotArabic($node['value']);
            $arabic ? $this->assertArabic($node['label']) : $this->assertNotArabic($node['label']);
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $this->assertEnumLabels($value, $arabic);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function draftPayload(): array
    {
        return [
            'title' => 'Weekly groceries',
            'purchased_at' => '2026-12-01 10:00:00',
            'notes' => 'Market',
        ];
    }

    private function actAsAdmin(): void
    {
        [$admin] = $this->makeAdminHousing(
            ['name' => 'Admin'],
            ['name' => 'House A', 'description' => 'Shared house'],
        );
        Sanctum::actingAs($admin);
    }

    /**
     * @var array{0: User, 1: Housing, 2: list<HousingMember>, 3: Category}|null
     */
    private ?array $confirmHousehold = null;

    private function confirmablePurchase(): Purchase
    {
        if ($this->confirmHousehold === null) {
            $this->confirmHousehold = $this->household(2);
        }

        [, $housing, $members, $category] = $this->confirmHousehold;
        [$first] = $members;

        return $this->makePurchase($housing, $first, $category, '10.00', [
            [
                'name' => 'Rice',
                'total' => '10.00',
                'shares' => [
                    $first->id => '10.00',
                ],
            ],
        ], [
            $first->id => '10.00',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function request(string $method, string $uri, array $data = [], ?string $locale = null): TestResponse
    {
        app()->setLocale((string) config('app.locale'));
        $this->defaultHeaders = $locale === null ? [] : ['X-Locale' => $locale];

        return $this->json($method, $uri, $data);
    }

    private function assertArabic(string $s): void
    {
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $s,
            "Expected Arabic text, got: $s");
    }

    private function assertNotArabic(string $s): void
    {
        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $s,
            "Expected non-Arabic text, got: $s");
    }
}
