<?php

namespace App\Modules\Members\Services;

use App\Models\User;
use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberService
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function paginate(int $housingId, Request $request): LengthAwarePaginator
    {
        $this->assertFilter($request, 'status', MemberStatus::class);
        $this->assertFilter($request, 'role', HousingRole::class);

        return HousingMember::query()
            ->where('housing_id', $housingId)
            ->with('user')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')->toString()))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(function ($query) use ($search) {
                    $query->where('display_name', 'like', $search)
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', $search)
                                ->orWhere('username', 'like', $search);
                        });
                });
            })
            ->orderBy('display_name')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    public function findInHousing(int $housingId, int $memberId): HousingMember
    {
        return HousingMember::query()
            ->where('housing_id', $housingId)
            ->with('user')
            ->findOrFail($memberId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Housing $housing, array $data, HousingMember $actor): HousingMember
    {
        return DB::transaction(function () use ($housing, $data, $actor) {
            $user = $this->resolveUser($data);

            $alreadyMember = HousingMember::query()
                ->where('housing_id', $housing->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'user_id' => __('validation.unique', ['attribute' => __('validation.attributes.user_id')]),
                ]);
            }

            $member = HousingMember::query()->create([
                'housing_id' => $housing->id,
                'user_id' => $user->id,
                'display_name' => $data['display_name'] ?? $user->name,
                'role' => $data['role'] ?? HousingRole::Member,
                'status' => MemberStatus::Active,
                'joined_at' => now(),
            ])->load('user');

            $this->logger->log(
                $actor,
                ActivityAction::MemberCreated,
                'HousingMember',
                $member->id,
                newValues: $this->memberFields($member),
                description: __('messages.activity_member_created', ['name' => $member->display_name]),
            );

            return $member;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HousingMember $member, array $data, HousingMember $actor): HousingMember
    {
        return DB::transaction(function () use ($member, $data, $actor) {
            $member->load('user');
            $old = $this->memberFields($member);

            $role = isset($data['role']) ? HousingRole::from($data['role']) : $member->role;
            $userActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $member->user->is_active;

            $this->assertAdminCoverage($member, $role, $member->status, $userActive);

            if (array_key_exists('display_name', $data)) {
                $member->display_name = $data['display_name'];
            }

            $member->role = $role;
            $member->save();

            $user = $member->user;

            if (array_key_exists('name', $data)) {
                $user->name = $data['name'];
            }

            if (array_key_exists('username', $data)) {
                $user->username = Str::lower($data['username']);
            }

            $user->is_active = $userActive;

            if (array_key_exists('password', $data)) {
                $user->password = $data['password'];
            }

            $user->save();

            if (! $userActive || array_key_exists('password', $data)) {
                $user->tokens()->delete();
            }

            $member = $member->refresh()->load('user');

            $this->logger->log(
                $actor,
                ActivityAction::MemberUpdated,
                'HousingMember',
                $member->id,
                oldValues: $old,
                newValues: $this->memberFields($member),
                description: __('messages.activity_member_updated', ['name' => $member->display_name]),
            );

            return $member;
        });
    }

    public function changeStatus(HousingMember $member, MemberStatus $status, HousingMember $actor): HousingMember
    {
        return DB::transaction(function () use ($member, $status, $actor) {
            $member->load('user');
            $previous = $member->status;
            $this->assertAdminCoverage($member, $member->role, $status, (bool) $member->user->is_active);

            $member->status = $status;

            if ($status === MemberStatus::Left && $member->left_at === null) {
                $member->left_at = now();
            }

            if ($status === MemberStatus::Active) {
                $member->left_at = null;
            }

            $member->save();
            $member = $member->refresh()->load('user');

            if ($previous !== $member->status) {
                $reactivated = $member->status === MemberStatus::Active;

                $this->logger->log(
                    $actor,
                    $reactivated ? ActivityAction::MemberReactivated : ActivityAction::MemberDeactivated,
                    'HousingMember',
                    $member->id,
                    oldValues: ['status' => $previous->value],
                    newValues: ['status' => $member->status->value, 'display_name' => $member->display_name],
                    description: __($reactivated ? 'messages.activity_member_reactivated' : 'messages.activity_member_deactivated', [
                        'name' => $member->display_name,
                    ]),
                );
            }

            return $member;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function memberFields(HousingMember $member): array
    {
        $member->loadMissing('user');

        return [
            'display_name' => $member->display_name,
            'role' => $member->role->value,
            'status' => $member->status->value,
            'name' => $member->user->name,
            'username' => $member->user->username,
            'is_active' => (bool) $member->user->is_active,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveUser(array $data): User
    {
        if (isset($data['user_id'])) {
            return User::query()->findOrFail($data['user_id']);
        }

        return User::query()->create([
            'name' => $data['name'],
            'username' => Str::lower($data['username']),
            'password' => $data['password'],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    private function assertAdminCoverage(HousingMember $member, HousingRole $role, MemberStatus $status, bool $userActive): void
    {
        $remainsActiveAdmin = $userActive
            && $role === HousingRole::Admin
            && $status === MemberStatus::Active;

        if ($remainsActiveAdmin) {
            return;
        }

        $anotherAdminExists = HousingMember::query()
            ->where('housing_id', $member->housing_id)
            ->whereKeyNot($member->id)
            ->where('role', HousingRole::Admin)
            ->where('status', MemberStatus::Active)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->exists();

        if (! $anotherAdminExists) {
            throw DomainException::businessRule(
                __('messages.last_admin'),
                'last_admin',
            );
        }
    }

    /**
     * @param  class-string  $enum
     */
    private function assertFilter(Request $request, string $field, string $enum): void
    {
        if (! $request->filled($field)) {
            return;
        }

        if ($enum::tryFrom($request->string($field)->toString()) === null) {
            throw ValidationException::withMessages([
                $field => __('validation.enum', ['attribute' => __('validation.attributes.'.$field)]),
            ]);
        }
    }
}
