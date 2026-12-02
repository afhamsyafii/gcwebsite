<?php

use App\Services\InsightTaxonomyPreflight;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException('Review Insight taxonomy constraints for this database driver before migrating.');
        }

        if (app(InsightTaxonomyPreflight::class)->issues()) {
            throw new RuntimeException('Insight taxonomy migration blocked. Run php artisan insights:taxonomy-preflight and review the reported IDs before retrying.');
        }

        if ($driver === 'sqlite') {
            DB::transaction(fn () => $this->installSqliteGuards());

            return;
        }

        $this->uniqueNames();
        $this->restrict('insights', 'category_id', 'insight_categories');
        $this->restrict('insight_pivot_tags', 'tag_id', 'insight_tags');
    }

    private function uniqueNames(): void
    {
        foreach (['insight_categories', 'insight_tags'] as $table) {
            $name = $table.'_name_unique';
            if (! Schema::hasIndex($table, $name, 'unique')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique('name', $name));
            }
        }
    }

    private function restrict(string $child, string $column, string $parent): void
    {
        $newName = $child.'_'.$column.'_restrict_fk';
        $keys = collect(Schema::getForeignKeys($child))->filter(fn (array $key) => $key['columns'] === [$column]
            && $key['foreign_table'] === $parent && $key['foreign_columns'] === ['id']);
        if (! $keys->contains('name', $newName)) {
            Schema::table($child, fn (Blueprint $table) => $table->foreign($column, $newName)->references('id')->on($parent)->restrictOnDelete());
        }
        foreach ($keys as $key) {
            if (strtolower($key['on_delete']) === 'cascade') {
                Schema::table($child, fn (Blueprint $table) => $table->dropForeign($key['name']));
            }
        }
    }

    private function installSqliteGuards(): void
    {
        if (! (int) DB::scalar('PRAGMA foreign_keys')) {
            throw new RuntimeException('Enable SQLite foreign key enforcement before migrating Insight taxonomy.');
        }
        $this->uniqueNames();
        foreach ([
            ['insight_categories', 'insights', 'category_id'],
            ['insight_tags', 'insight_pivot_tags', 'tag_id'],
        ] as [$parent, $child, $column]) {
            DB::unprepared("CREATE TRIGGER IF NOT EXISTS {$parent}_restrict_delete BEFORE DELETE ON $parent
                WHEN EXISTS (SELECT 1 FROM $child WHERE $column = OLD.id)
                BEGIN SELECT RAISE(ABORT, 'insight_taxonomy_in_use'); END");

            // SQLite REPLACE can bypass DELETE triggers when recursive_triggers is off.
            // Guard the conflicting parent on INSERT and UPDATE without rebuilding tables.
            foreach (['insert' => '', 'update' => 'AND existing.id <> OLD.id'] as $event => $exclude) {
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS {$parent}_restrict_replace_$event BEFORE $event ON $parent
                    WHEN EXISTS (SELECT 1 FROM $parent AS existing
                        JOIN $child AS referenced ON referenced.$column = existing.id
                        WHERE (existing.id = NEW.id OR existing.name = NEW.name) $exclude)
                    BEGIN SELECT RAISE(ABORT, 'insight_taxonomy_in_use'); END");
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Keep Insight taxonomy protections in place. Roll back application code if needed and use a reviewed roll-forward schema migration.');
    }
};
