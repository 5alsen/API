<?php

namespace Tests\Feature\Contract;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use App\Modules\Settlements\Models\Settlement;
use App\Shared\Http\ErrorCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class EnvelopeContractTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_every_v1_route_matches_the_envelope_contract(): void
    {
        $routes = collect(Route::getRoutes())->filter(
            fn ($route): bool => str_starts_with($route->uri(), 'api/v1/')
        )->values();

        $this->assertGreaterThan(0, $routes->count());

        [$admin, $housing, $adminMember] = $this->makeAdminHousing(['name' => 'Contract Admin']);
        [, $otherMember] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Contract Member']);
        $category = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Meals']);
        $unusedCategory = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Unused']);
        Sanctum::actingAs($admin);

        $draft = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $adminMember->id,
            'title' => 'Draft',
            'total_amount' => '10.00',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);
        $item = PurchaseItem::factory()->create([
            'purchase_id' => $draft->id,
            'category_id' => $category->id,
            'product_name' => 'Bread',
            'quantity' => '1.000',
            'unit_price' => '10.00',
        ]);
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $draft->id,
            'member_id' => $adminMember->id,
            'amount' => '10.00',
        ]);
        $participant = PurchaseItemParticipant::factory()->create([
            'purchase_item_id' => $item->id,
            'member_id' => $otherMember->id,
            'share_amount' => '10.00',
        ]);
        $disposablePurchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $adminMember->id,
            'title' => 'Disposable',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);
        $disposableItemPurchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $adminMember->id,
            'title' => 'Disposable item parent',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);
        $disposableItem = PurchaseItem::factory()->create([
            'purchase_id' => $disposableItemPurchase->id,
            'category_id' => $category->id,
            'product_name' => 'Disposable',
            'quantity' => '1.000',
            'unit_price' => '5.00',
        ]);
        $disposablePaymentPurchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $adminMember->id,
            'title' => 'Disposable payment parent',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);
        $disposablePayment = PurchasePayment::factory()->create([
            'purchase_id' => $disposablePaymentPurchase->id,
            'member_id' => $adminMember->id,
            'amount' => '5.00',
        ]);
        $disposableParticipantItem = PurchaseItem::factory()->create([
            'purchase_id' => $draft->id,
            'category_id' => $category->id,
            'product_name' => 'Disposable share',
            'quantity' => '1.000',
            'unit_price' => '4.00',
        ]);
        $disposableParticipant = PurchaseItemParticipant::factory()->create([
            'purchase_item_id' => $disposableParticipantItem->id,
            'member_id' => $otherMember->id,
            'share_amount' => '4.00',
        ]);
        $confirmed = $this->makePurchase($housing, $adminMember, $category, '12.00', [[
            'name' => 'Confirmed',
            'total' => '12.00',
            'shares' => [$otherMember->id => '12.00'],
        ]], [$adminMember->id => '12.00']);
        $this->confirmPurchase($confirmed)->assertOk();
        $pendingSettlement = Settlement::factory()->create([
            'housing_id' => $housing->id,
            'from_member_id' => $otherMember->id,
            'to_member_id' => $adminMember->id,
            'created_by' => $adminMember->id,
            'amount' => '1.00',
            'paid_at' => '2026-12-01 10:00:00',
        ]);
        $confirmedSettlement = Settlement::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'from_member_id' => $otherMember->id,
            'to_member_id' => $adminMember->id,
            'created_by' => $adminMember->id,
            'confirmed_by' => $adminMember->id,
            'amount' => '1.00',
            'paid_at' => '2026-12-01 11:00:00',
        ]);

        $ids = [
            'member' => $otherMember->id,
            'admin_member' => $adminMember->id,
            'category' => $category->id,
            'unused_category' => $unusedCategory->id,
            'purchase' => $draft->id,
            'item' => $item->id,
            'payment' => $payment->id,
            'participant' => $participant->id,
            'disposable_purchase' => $disposablePurchase->id,
            'disposable_item_purchase' => $disposableItemPurchase->id,
            'disposable_item' => $disposableItem->id,
            'disposable_payment_purchase' => $disposablePaymentPurchase->id,
            'disposable_payment' => $disposablePayment->id,
            'disposable_participant_item' => $disposableParticipantItem->id,
            'disposable_participant' => $disposableParticipant->id,
            'confirmed_purchase' => $confirmed->id,
            'pending_settlement' => $pendingSettlement->id,
            'confirmed_settlement' => $confirmedSettlement->id,
            'admin_username' => $admin->username,
        ];

        $called = [];

        $ordered = $routes->sortBy(fn ($route): int => $this->rank($this->verb($route), $route->uri()))->values();

        foreach ($ordered as $route) {
            $verb = $this->verb($route);
            $path = $this->path($route->uri(), $verb, $ids);
            $response = $this->json($verb, $path, $this->body($verb, $route->uri(), $ids));
            $this->assertContract($response, $verb.' '.$route->uri());
            $called[] = $verb.' '.$route->uri();
        }

        $this->assertSame($routes->count(), count($called), implode("\n", $called));
    }

    private function verb($route): string
    {
        return array_values(array_diff($route->methods(), ['HEAD']))[0];
    }

    private function rank(string $verb, string $uri): int
    {
        if (str_ends_with($uri, 'auth/logout')) {
            return 90;
        }

        if (str_ends_with($uri, 'auth/change-password')) {
            return 80;
        }

        if ($verb === 'DELETE') {
            return 70;
        }

        if (str_contains($uri, '/confirm') || str_contains($uri, '/cancel')) {
            return 60;
        }

        return match ($verb) {
            'GET' => 10,
            'POST' => 20,
            'PUT', 'PATCH' => 30,
            default => 40,
        };
    }

    /**
     * @param  array<string, int|string>  $ids
     */
    private function path(string $uri, string $verb, array $ids): string
    {
        $purchase = $ids['purchase'];
        $item = $ids['item'];
        $payment = $ids['payment'];
        $participant = $ids['participant'];
        $category = $ids['category'];
        $settlement = $ids['pending_settlement'];

        if ($verb === 'DELETE' && $uri === 'api/v1/purchases/{purchase}') {
            $purchase = $ids['disposable_purchase'];
        }

        if ($verb === 'DELETE' && $uri === 'api/v1/purchases/{purchase}/items/{item}') {
            $purchase = $ids['disposable_item_purchase'];
            $item = $ids['disposable_item'];
        }

        if ($verb === 'DELETE' && $uri === 'api/v1/purchases/{purchase}/payments/{payment}') {
            $purchase = $ids['disposable_payment_purchase'];
            $payment = $ids['disposable_payment'];
        }

        if ($verb === 'DELETE' && $uri === 'api/v1/purchase-items/{item}/participants/{participant}') {
            $item = $ids['disposable_participant_item'];
            $participant = $ids['disposable_participant'];
        }

        if ($verb === 'DELETE' && $uri === 'api/v1/categories/{category}') {
            $category = $ids['unused_category'];
        }

        if ($uri === 'api/v1/purchases/{purchase}/confirm') {
            $purchase = $ids['confirmed_purchase'];
        }

        if ($uri === 'api/v1/purchases/{purchase}/cancel') {
            $purchase = $ids['confirmed_purchase'];
        }

        if ($uri === 'api/v1/settlements/{settlement}/cancel') {
            $settlement = $ids['confirmed_settlement'];
        }

        return '/'.strtr($uri, [
            '{member}' => (string) $ids['member'],
            '{category}' => (string) $category,
            '{purchase}' => (string) $purchase,
            '{item}' => (string) $item,
            '{payment}' => (string) $payment,
            '{participant}' => (string) $participant,
            '{settlement}' => (string) $settlement,
        ]);
    }

    /**
     * @param  array<string, int|string>  $ids
     * @return array<string, mixed>
     */
    private function body(string $verb, string $uri, array $ids): array
    {
        if ($verb === 'GET' || $verb === 'DELETE') {
            return [];
        }

        return match ($uri) {
            'api/v1/auth/login' => [
                'username' => $ids['admin_username'],
                'password' => 'password',
            ],
            'api/v1/auth/change-password' => [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ],
            'api/v1/members' => [
                'name' => 'New Member',
                'username' => 'contract_member',
                'password' => 'password1',
                'display_name' => 'New Member',
            ],
            'api/v1/members/{member}' => ['display_name' => 'Renamed Member'],
            'api/v1/members/{member}/status' => ['status' => 'inactive'],
            'api/v1/categories' => ['name' => 'Drinks'],
            'api/v1/categories/{category}' => ['name' => 'Meals renamed'],
            'api/v1/categories/{category}/status' => ['is_active' => true],
            'api/v1/purchases' => [
                'title' => 'Contract purchase',
                'purchased_at' => '2026-12-01 10:00:00',
            ],
            'api/v1/purchases/{purchase}' => [
                'title' => 'Draft renamed',
                'purchased_at' => '2026-12-01 10:00:00',
            ],
            'api/v1/purchases/{purchase}/cancel', 'api/v1/settlements/{settlement}/cancel' => [
                'cancellation_reason' => 'Contract audit cancellation reason.',
            ],
            'api/v1/purchases/{purchase}/items' => [
                'category_id' => $ids['category'],
                'product_name' => 'Extra',
                'quantity' => '1.000',
                'unit_price' => '3.00',
            ],
            'api/v1/purchases/{purchase}/items/{item}' => [
                'category_id' => $ids['category'],
                'product_name' => 'Bread renamed',
                'quantity' => '1.000',
                'unit_price' => '10.00',
            ],
            'api/v1/purchases/{purchase}/payments' => [
                'member_id' => $ids['member'],
                'amount' => '1.00',
            ],
            'api/v1/purchases/{purchase}/payments/{payment}' => [
                'amount' => '10.00',
            ],
            'api/v1/purchase-items/{item}/participants' => [
                'member_id' => $ids['member'],
                'share_amount' => '1.00',
            ],
            'api/v1/purchase-items/{item}/participants/{participant}' => [
                'share_amount' => '10.00',
            ],
            'api/v1/settlements' => [
                'from_member_id' => $ids['member'],
                'to_member_id' => $ids['admin_member'],
                'amount' => '1.00',
                'paid_at' => '2026-12-01 10:00:00',
            ],
            default => [],
        };
    }

    private function assertContract(TestResponse $response, string $label): void
    {
        $this->assertNotSame(204, $response->getStatusCode(), $label.' returned an empty 204.');

        $json = $response->json();
        $this->assertIsArray($json, $label.' did not return JSON. Status '.$response->getStatusCode().' body '.$response->getContent());
        $this->assertArrayHasKey('success', $json, $label);
        $this->assertIsBool($json['success'], $label);
        $this->assertArrayHasKey('message', $json, $label);
        $this->assertIsString($json['message'], $label);
        $this->assertNotSame('', $json['message'], $label);
        $this->assertArrayHasKey('data', $json, $label);
        $this->assertArrayHasKey('meta', $json, $label);
        $this->assertArrayHasKey('errors', $json, $label);

        if ($json['success'] === true) {
            $this->assertNull($json['errors'], $label);
            $this->assertTrue($json['data'] === null || is_array($json['data']), $label.' data must be null, array, or object.');

            if ($json['meta'] !== null) {
                $this->assertIsArray($json['meta'], $label);
                foreach (['current_page', 'per_page', 'total', 'last_page', 'from', 'to'] as $key) {
                    $this->assertArrayHasKey($key, $json['meta'], $label.' meta missing '.$key);
                }
            }

            return;
        }

        $this->assertNull($json['data'], $label);
        $this->assertNull($json['meta'], $label);
        $this->assertTrue($json['errors'] === null || is_array($json['errors']), $label);
        $this->assertArrayHasKey('code', $json, $label);
        $this->assertContains($json['code'], array_column(ErrorCode::cases(), 'value'), $label);
        $this->assertArrayHasKey('sub_code', $json, $label);
        $this->assertTrue($json['sub_code'] === null || is_string($json['sub_code']), $label);
    }
}
