<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->foreignId('current_team_id')->nullable();
            $table->string('profile_photo_path', 2048)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('customer_passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('customers')->cascadeOnDelete();
            $table->string('name');
            $table->string('credential_id')->unique();
            $table->json('credential');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        $customerIds = DB::table('users')->where('role', 'customer')->pluck('id');

        DB::table('customers')->insertUsing(
            [
                'id',
                'name',
                'email',
                'email_verified_at',
                'password',
                'remember_token',
                'current_team_id',
                'profile_photo_path',
                'phone',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'created_at',
                'updated_at',
            ],
            DB::table('users')
                ->select([
                    'id',
                    'name',
                    'email',
                    'email_verified_at',
                    'password',
                    'remember_token',
                    'current_team_id',
                    'profile_photo_path',
                    'phone',
                    'two_factor_secret',
                    'two_factor_recovery_codes',
                    'two_factor_confirmed_at',
                    'created_at',
                    'updated_at',
                ])
                ->where('role', 'customer'),
        );

        DB::table('customer_password_reset_tokens')->insertUsing(
            ['email', 'token', 'created_at'],
            DB::table('password_reset_tokens')
                ->select(['email', 'token', 'created_at'])
                ->whereIn('email', DB::table('customers')->select('email')),
        );
        DB::table('password_reset_tokens')
            ->whereIn('email', DB::table('customers')->select('email'))
            ->delete();

        DB::table('customer_passkeys')->insertUsing(
            ['id', 'user_id', 'name', 'credential_id', 'credential', 'last_used_at', 'created_at', 'updated_at'],
            DB::table('passkeys')
                ->select(['id', 'user_id', 'name', 'credential_id', 'credential', 'last_used_at', 'created_at', 'updated_at'])
                ->whereIn('user_id', $customerIds),
        );
        DB::table('passkeys')->whereIn('user_id', $customerIds)->delete();

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('code')->constrained('customers')->nullOnDelete();
        });

        DB::table('bookings')
            ->whereIn('user_id', $customerIds)
            ->update(['customer_id' => DB::raw('user_id')]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        DB::table('personal_access_tokens')
            ->where('tokenable_type', 'user')
            ->whereIn('tokenable_id', $customerIds)
            ->update(['tokenable_type' => 'customer']);
        DB::table('notifications')
            ->where('notifiable_type', 'user')
            ->whereIn('notifiable_id', $customerIds)
            ->update(['notifiable_type' => 'customer']);

        DB::table('users')->whereIn('id', $customerIds)->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->change();
        });
    }

    public function down(): void
    {
        $customers = DB::table('customers')->orderBy('id')->get();
        $nextAvailableId = ((int) DB::table('users')->max('id')) + 1;
        $customerIdMap = [];

        foreach ($customers as $customer) {
            $id = DB::table('users')->where('id', $customer->id)->exists()
                ? $nextAvailableId++
                : $customer->id;
            $customerIdMap[$customer->id] = $id;

            $user = (array) $customer;
            $user['id'] = $id;
            $user['role'] = 'customer';

            DB::table('users')->insert($user);
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('code')->constrained('users')->nullOnDelete();
        });

        foreach ($customerIdMap as $customerId => $userId) {
            DB::table('bookings')
                ->where('customer_id', $customerId)
                ->update(['user_id' => $userId]);

            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'customer')
                ->where('tokenable_id', $customerId)
                ->update(['tokenable_type' => 'user', 'tokenable_id' => $userId]);

            DB::table('notifications')
                ->where('notifiable_type', 'customer')
                ->where('notifiable_id', $customerId)
                ->update(['notifiable_type' => 'user', 'notifiable_id' => $userId]);
        }

        foreach (DB::table('customer_passkeys')->get() as $passkey) {
            $record = (array) $passkey;
            $record['user_id'] = $customerIdMap[$passkey->user_id];
            DB::table('passkeys')->insert($record);
        }

        DB::table('password_reset_tokens')->insertUsing(
            ['email', 'token', 'created_at'],
            DB::table('customer_password_reset_tokens')->select(['email', 'token', 'created_at']),
        );

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->change();
        });

        Schema::dropIfExists('customer_passkeys');
        Schema::dropIfExists('customer_password_reset_tokens');
        Schema::dropIfExists('customers');
    }
};
