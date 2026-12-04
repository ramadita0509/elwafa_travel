<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeparateCustomerAccountsAndBookingsMigrationTest extends TestCase
{
    public function test_existing_customer_records_move_and_restore_cleanly_on_rollback(): void
    {
        Config::set('database.connections.customer_migration_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('customer_migration_test');

        $defaultConnection = DB::getDefaultConnection();
        DB::setDefaultConnection('customer_migration_test');

        try {
            $this->createLegacySchema();
            $this->seedLegacyRecords();

            $migration = require database_path('migrations/2026_12_04_232905_separate_customer_accounts_and_bookings.php');
            $migration->up();

            $this->assertDatabaseHas('customers', [
                'id' => 1,
                'email' => 'customer@example.com',
                'phone' => '081234567890',
                'two_factor_secret' => 'encrypted-secret',
            ]);
            $this->assertDatabaseMissing('users', ['email' => 'customer@example.com']);
            $this->assertDatabaseHas('users', ['id' => 2, 'email' => 'admin@example.com', 'role' => 'admin']);
            $this->assertDatabaseHas('bookings', ['id' => 1, 'customer_id' => 1]);
            $this->assertFalse(Schema::hasColumn('bookings', 'user_id'));
            $this->assertDatabaseHas('personal_access_tokens', ['tokenable_type' => 'customer', 'tokenable_id' => 1]);
            $this->assertDatabaseHas('personal_access_tokens', ['tokenable_type' => 'user', 'tokenable_id' => 2]);
            $this->assertDatabaseHas('notifications', ['notifiable_type' => 'customer', 'notifiable_id' => 1]);
            $this->assertDatabaseHas('notifications', ['notifiable_type' => 'user', 'notifiable_id' => 2]);
            $this->assertDatabaseHas('customer_password_reset_tokens', ['email' => 'customer@example.com']);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => 'admin@example.com']);
            $this->assertDatabaseHas('customer_passkeys', ['id' => 1, 'user_id' => 1, 'credential_id' => 'customer-key']);
            $this->assertDatabaseHas('passkeys', ['id' => 2, 'user_id' => 2, 'credential_id' => 'admin-key']);

            $migration->down();

            $this->assertDatabaseHas('users', ['id' => 1, 'email' => 'customer@example.com', 'role' => 'customer']);
            $this->assertFalse(Schema::hasTable('customers'));
            $this->assertDatabaseHas('bookings', ['id' => 1, 'user_id' => 1]);
            $this->assertFalse(Schema::hasColumn('bookings', 'customer_id'));
            $this->assertDatabaseHas('personal_access_tokens', ['tokenable_type' => 'user', 'tokenable_id' => 1]);
            $this->assertDatabaseHas('notifications', ['notifiable_type' => 'user', 'notifiable_id' => 1]);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => 'customer@example.com']);
            $this->assertDatabaseHas('passkeys', ['id' => 1, 'user_id' => 1, 'credential_id' => 'customer-key']);
            $this->assertFalse(Schema::hasTable('customer_passkeys'));
        } finally {
            DB::setDefaultConnection($defaultConnection);
            DB::purge('customer_migration_test');
        }
    }

    private function createLegacySchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->unsignedBigInteger('current_team_id')->nullable();
            $table->string('profile_photo_path', 2048)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->string('role')->default('customer');
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('credential_id')->unique();
            $table->json('credential');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->string('tokenable_type');
            $table->unsignedBigInteger('tokenable_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
        });
    }

    private function seedLegacyRecords(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Customer',
                'email' => 'customer@example.com',
                'password' => 'hashed-password',
                'phone' => '081234567890',
                'two_factor_secret' => 'encrypted-secret',
                'role' => 'customer',
            ],
            [
                'id' => 2,
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => 'hashed-password',
                'phone' => null,
                'two_factor_secret' => null,
                'role' => 'admin',
            ],
        ]);
        DB::table('password_reset_tokens')->insert([
            ['email' => 'customer@example.com', 'token' => 'customer-reset'],
            ['email' => 'admin@example.com', 'token' => 'admin-reset'],
        ]);
        DB::table('passkeys')->insert([
            [
                'id' => 1,
                'user_id' => 1,
                'name' => 'Customer phone',
                'credential_id' => 'customer-key',
                'credential' => '{}',
            ],
            [
                'id' => 2,
                'user_id' => 2,
                'name' => 'Admin phone',
                'credential_id' => 'admin-key',
                'credential' => '{}',
            ],
        ]);
        DB::table('bookings')->insert([
            ['id' => 1, 'code' => 'EWF-ABC123', 'user_id' => 1],
        ]);
        DB::table('personal_access_tokens')->insert([
            ['tokenable_type' => 'user', 'tokenable_id' => 1],
            ['tokenable_type' => 'user', 'tokenable_id' => 2],
        ]);
        DB::table('notifications')->insert([
            ['notifiable_type' => 'user', 'notifiable_id' => 1],
            ['notifiable_type' => 'user', 'notifiable_id' => 2],
        ]);
    }
}
