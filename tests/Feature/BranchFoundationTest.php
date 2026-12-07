<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function branchFoundationUser(string $email = 'branch-user@example.test'): User
{
    return User::create([
        'name' => 'Branch User',
        'email' => $email,
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
}

function branchFoundationBranch(string $code = 'BEL-01'): Branch
{
    return Branch::create([
        'name' => 'Belagavi Main Showroom',
        'code' => $code,
        'branch_type' => 'showroom',
        'city' => 'Belagavi',
        'state' => 'Karnataka',
        'country_code' => 'IN',
        'is_active' => true,
    ]);
}

it('stores branches with unique business codes', function () {
    $branch = branchFoundationBranch();

    expect($branch->fresh())
        ->not->toBeNull()
        ->and($branch->code)->toBe('BEL-01')
        ->and($branch->is_active)->toBeTrue();
});

it('supports assigning a user to multiple branches and selecting a default branch', function () {
    $user = branchFoundationUser();
    $main = branchFoundationBranch('BEL-01');
    $second = branchFoundationBranch('HBL-01');

    $user->branches()->attach($main->id, ['is_primary' => true]);
    $user->branches()->attach($second->id, ['is_primary' => false]);
    $user->defaultBranch()->associate($main);
    $user->save();

    expect($user->fresh()->branches)->toHaveCount(2)
        ->and($user->fresh()->defaultBranch->is($main))->toBeTrue()
        ->and($main->fresh()->users->first()->is($user))->toBeTrue();
});

it('prevents duplicate assignment of the same user to a branch', function () {
    $user = branchFoundationUser();
    $branch = branchFoundationBranch();

    $user->branches()->attach($branch->id);

    expect(fn () => $user->branches()->attach($branch->id))
        ->toThrow(\Illuminate\Database\QueryException::class);
});
