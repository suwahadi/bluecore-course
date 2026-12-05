<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

function googleIdMigration(): object
{
    return require database_path('migrations/2026_12_05_000001_add_google_id_to_users.php');
}

it('rolls back cleanly when Google accounts without a password exist', function () {
    $googleOnly = User::factory()->create(['google_id' => 'google-1', 'password' => null]);
    $withPassword = User::factory()->create(['password' => Hash::make('rahasia123')]);
    $original = $withPassword->password;

    googleIdMigration()->down();

    expect(Schema::hasColumn('users', 'google_id'))->toBeFalse()
        ->and(DB::table('users')->where('id', $googleOnly->id)->value('password'))->not->toBeNull()
        ->and(DB::table('users')->where('id', $withPassword->id)->value('password'))->toBe($original);

    googleIdMigration()->up();

    expect(Schema::hasColumn('users', 'google_id'))->toBeTrue();
});
