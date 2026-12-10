<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An organization's group is now one of the admin's role groups, which also
 * carries its required and allowed roles: the old fixed Organisation/Ligue
 * group and each parent's own minimum/allowed roles go away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('role_group_id')->nullable()->after('level')->constrained()->restrictOnDelete();
        });

        $groupId = function (string $name): int {
            $id = DB::table('role_groups')->where('name', $name)->value('id');

            return $id ?? DB::table('role_groups')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        };

        $hasOrganizations = DB::table('organizations')->exists();
        if ($hasOrganizations) {
            DB::table('organizations')->where('group', 'ligue')->update(['role_group_id' => $groupId('Ligue')]);
            foreach (['provincial' => 'Fédération', 'regional' => 'Région', 'local' => 'AHM'] as $level => $name) {
                if (DB::table('organizations')->where('group', 'organisation')->where('level', $level)->exists()) {
                    DB::table('organizations')->where('group', 'organisation')->where('level', $level)->update(['role_group_id' => $groupId($name)]);
                }
            }
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('group');
        });

        Schema::dropIfExists('minimum_roles');
        Schema::dropIfExists('allowed_roles');
    }

    public function down(): void
    {
        foreach (['minimum_roles', 'allowed_roles'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('group')->default('organisation');
                $table->timestamps();

                $table->unique(['organization_id', 'group', 'name']);
            });
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->string('group')->default('organisation')->after('level');
        });

        $ligueId = DB::table('role_groups')->where('name', 'Ligue')->value('id');
        if ($ligueId) {
            DB::table('organizations')->where('role_group_id', $ligueId)->update(['group' => 'ligue']);
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_group_id');
        });
    }
};
