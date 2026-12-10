<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * For each role group, the groups its organizations may give their own
 * child organizations. Seeded from the parent/child groups already in use,
 * plus Fédération, Région and AHM → Tournoi, and Région → Franchise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_group_children', function (Blueprint $table) {
            $table->foreignId('role_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_role_group_id')->constrained('role_groups')->cascadeOnDelete();

            $table->primary(['role_group_id', 'child_role_group_id']);
        });

        $pairs = DB::table('organizations as children')
            ->join('organizations as parents', 'parents.id', '=', 'children.parent_id')
            ->whereNotNull('parents.role_group_id')
            ->whereNotNull('children.role_group_id')
            ->distinct()
            ->get(['parents.role_group_id as role_group_id', 'children.role_group_id as child_role_group_id'])
            ->map(fn ($pair) => (array) $pair);

        $extra = [['Fédération', 'Tournoi'], ['Région', 'Tournoi'], ['AHM', 'Tournoi'], ['Région', 'Franchise']];
        foreach ($extra as [$parentName, $childName]) {
            $parent = DB::table('role_groups')->where('name', $parentName)->value('id');
            $child = DB::table('role_groups')->where('name', $childName)->value('id');
            if ($parent && $child) {
                $pairs->push(['role_group_id' => $parent, 'child_role_group_id' => $child]);
            }
        }

        DB::table('role_group_children')->insertOrIgnore($pairs->unique(fn ($pair) => $pair['role_group_id'].'-'.$pair['child_role_group_id'])->values()->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('role_group_children');
    }
};
