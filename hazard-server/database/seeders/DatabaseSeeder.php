<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Support\CsvData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $departments = CsvData::read('departments.csv');
        $categories = CsvData::read('categories.csv');
        $settings = CsvData::read('settings.csv');
        foreach ($departments as $row) {
            Validator::make($row, ['id' => 'required|alpha_dash|max:40', 'name' => 'required|string|max:120'])->validate();
        }
        foreach ($categories as $row) {
            Validator::make($row, ['id' => 'required|alpha_dash|max:40', 'name' => 'required|string|max:120', 'department_id' => ['required', Rule::in(array_column($departments, 'id'))]])->validate();
        }
        foreach ($settings as $row) {
            Validator::make($row, ['key' => 'required|in:map,hotlines,dashboard_background', 'value' => 'required|json'])->validate();
        }
        // The badge migration initializes defaults once. Keep intentional deletions and threshold edits on reseed.
        DB::transaction(function () use ($departments, $categories, $settings) {
            // Fill missing reference data; preserve administrator edits and routing.
            foreach ($departments as $row) {
                Department::firstOrCreate(['id' => $row['id']], $row);
            }
            foreach ($categories as $row) {
                Category::firstOrCreate(['id' => $row['id']], $row);
            }
            foreach ($settings as $row) {
                if (! DB::table('municipal_settings')->where('key', $row['key'])->exists()) {
                    DB::table('municipal_settings')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
                }
            }
            $this->call(InitialAccountSeeder::class);
        });
    }
}
