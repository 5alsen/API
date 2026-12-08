<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Members\Services\MemberService;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Services\PurchaseService;
use App\Modules\Settlements\Services\SettlementService;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Database\Seeder;

/**
 * Demo housing for manual checks and LAN setup.
 *
 * Login: admin / password. The three members use the same password.
 * Run on an empty database:
 * php artisan migrate:fresh --seed --seeder=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Purchase::query()->where('title', 'Demo: Friday lunch')->exists()) {
            return;
        }

        $adminUser = User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'password' => 'password',
                'is_active' => true,
            ],
        );

        $housing = Housing::query()->firstOrCreate(
            ['name' => '5alsen'],
            [
                'description' => 'Shared household demo',
                'created_by' => $adminUser->id,
            ],
        );

        $admin = HousingMember::query()->firstOrCreate(
            [
                'housing_id' => $housing->id,
                'user_id' => $adminUser->id,
            ],
            [
                'display_name' => 'Administrator',
                'role' => HousingRole::Admin,
                'status' => MemberStatus::Active,
                'joined_at' => now(),
            ],
        );
        $admin->forceFill([
            'display_name' => 'Administrator',
            'role' => HousingRole::Admin,
            'status' => MemberStatus::Active,
        ])->save();

        $members = app(MemberService::class);
        $sara = $this->member($members, $housing, $admin, 'sara', 'Sara');
        $omar = $this->member($members, $housing, $admin, 'omar', 'Omar');
        $nour = $this->member($members, $housing, $admin, 'nour', 'Nour');

        $categories = [];
        foreach (['Meals', 'Drinks', 'Groceries', 'Sweets', 'Other'] as $name) {
            $categories[$name] = Category::query()->firstOrCreate(
                ['housing_id' => $housing->id, 'name' => $name],
                ['is_active' => true],
            );
        }

        $purchases = app(PurchaseService::class);

        $lunch = $purchases->createDraft($admin, [
            'title' => 'Demo: Friday lunch',
            'purchased_at' => '2026-12-01 12:00:00',
            'notes' => 'Administrator paid. Sara and Omar consumed equal shares.',
        ]);
        $lunchItem = $purchases->addItem($lunch, [
            'category_id' => $categories['Meals']->id,
            'product_name' => 'Lunch',
            'quantity' => '1.000',
            'unit_price' => '100.00',
        ], $admin);
        $purchases->addParticipant($lunchItem, ['member_id' => $sara->id], $admin);
        $purchases->addParticipant($lunchItem, ['member_id' => $omar->id], $admin);
        $purchases->addPayment($lunch, ['member_id' => $admin->id, 'amount' => '100.00'], $admin);
        $purchases->confirm($lunch, $admin);

        $groceries = $purchases->createDraft($admin, [
            'title' => 'Demo: Groceries',
            'purchased_at' => '2026-12-02 18:00:00',
            'notes' => 'Nour paid. Administrator, Sara, and Omar consumed equal shares.',
        ]);
        $groceryItem = $purchases->addItem($groceries, [
            'category_id' => $categories['Groceries']->id,
            'product_name' => 'Groceries',
            'quantity' => '1.000',
            'unit_price' => '90.00',
        ], $admin);
        $purchases->addParticipant($groceryItem, ['member_id' => $admin->id], $admin);
        $purchases->addParticipant($groceryItem, ['member_id' => $sara->id], $admin);
        $purchases->addParticipant($groceryItem, ['member_id' => $omar->id], $admin);
        $purchases->addPayment($groceries, ['member_id' => $nour->id, 'amount' => '90.00'], $admin);
        $purchases->confirm($groceries, $admin);

        $drinks = $purchases->createDraft($admin, [
            'title' => 'Demo: Drinks',
            'purchased_at' => '2026-12-03 20:00:00',
            'notes' => 'Sara paid and shared the drinks with Omar.',
        ]);
        $drinkItem = $purchases->addItem($drinks, [
            'category_id' => $categories['Drinks']->id,
            'product_name' => 'Drinks',
            'quantity' => '1.000',
            'unit_price' => '40.00',
        ], $admin);
        $purchases->addParticipant($drinkItem, ['member_id' => $sara->id], $admin);
        $purchases->addParticipant($drinkItem, ['member_id' => $omar->id], $admin);
        $purchases->addPayment($drinks, ['member_id' => $sara->id, 'amount' => '40.00'], $admin);
        $purchases->confirm($drinks, $admin);

        $settlements = app(SettlementService::class);
        $partial = $settlements->create($admin, [
            'from_member_id' => $sara->id,
            'to_member_id' => $admin->id,
            'amount' => '20.00',
            'paid_at' => '2026-12-04 10:00:00',
            'notes' => 'Partial payment for Friday lunch.',
        ]);
        $settlements->confirm($partial, $admin);

        $settlements->create($admin, [
            'from_member_id' => $omar->id,
            'to_member_id' => $admin->id,
            'amount' => '10.00',
            'paid_at' => '2026-12-04 11:00:00',
            'notes' => 'Pending payment for Friday lunch.',
        ]);
    }

    private function member(MemberService $members, Housing $housing, HousingMember $actor, string $username, string $name): HousingMember
    {
        $existing = HousingMember::query()
            ->where('housing_id', $housing->id)
            ->whereHas('user', fn ($query) => $query->where('username', $username))
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $members->create($housing, [
            'name' => $name,
            'username' => $username,
            'password' => 'password',
            'display_name' => $name,
        ], $actor);
    }
}
