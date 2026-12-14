<?php

namespace Database\Seeders;

use App\Enums\ActiveStatus;
use App\Enums\FeeStructureType;
use App\Enums\SchoolGenderType;
use App\Enums\SchoolOwnershipType;
use App\Enums\SchoolVisibility;
use App\Models\Branch;
use App\Models\Curriculum;
use App\Models\Feature;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// [SK-TEST-002 | 2026-12-14] Sirf LOCAL testing ke liye demo schools. Asli data nahi: naam "Demo School NN", email example.com,
// phone/website khaali. Dobara chalane par duplicate nahi banta (slug se check), kuch delete nahi karta.
// Chalane ka tareeqa: php artisan db:seed --class=DemoSchoolsSeeder (DatabaseSeeder mein jaan-boojh kar nahi daala).
class DemoSchoolsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command->error('DemoSchoolsSeeder sirf APP_ENV=local par chalta hai. Roka gaya.');

            return;
        }

        $cities = ['Hyderabad', 'Karachi', 'Lahore', 'Islamabad'];
        $genders = [SchoolGenderType::CoEd, SchoolGenderType::Boys, SchoolGenderType::Girls];

        // Features/curriculums wahi lete hain jo DB mein pehle se hain (FeatureCurriculumSeeder ya asli data); naye nahi banate.
        $featureIds = Feature::orderBy('id')->limit(3)->pluck('id')->all();
        $curriculumIds = Curriculum::orderBy('id')->limit(2)->pluck('id')->all();

        DB::transaction(function () use ($cities, $genders, $featureIds, $curriculumIds) {
            for ($i = 1; $i <= 8; $i++) {
                $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $slug = "demo-school-{$number}";

                if (School::where('slug', $slug)->exists()) {
                    continue;
                }

                $city = $cities[($i - 1) % count($cities)];
                $gender = $genders[($i - 1) % count($genders)];

                $school = School::create([
                    'slug' => $slug,
                    'name' => "Demo School {$number}",
                    'email' => "demo-school-{$number}@example.com",
                    'address' => "Demo Road {$number}",
                    'city' => $city,
                    'description' => 'Demo school for local testing only. Not a real school.',
                    'school_gender_type' => $gender,
                    'school_ownership_type' => SchoolOwnershipType::Private,
                    'fee_structure_type' => FeeStructureType::Fixed,
                    'regular_fees' => 1000 * $i,
                    'status' => ActiveStatus::Active,
                    'visibility' => SchoolVisibility::Public,
                ]);

                Branch::create([
                    'school_id' => $school->id,
                    'name' => "Demo School {$number} - Main Branch",
                    'address' => "Demo Road {$number}",
                    'city' => $city,
                    'school_type' => $gender,
                    'is_main_branch' => true,
                    'status' => ActiveStatus::Active,
                ]);

                $school->profile()->create(['visitor_count' => 0]);

                foreach ($featureIds as $priority => $featureId) {
                    $school->features()->attach($featureId, ['priority' => $priority]);
                }
                $school->curriculums()->attach($curriculumIds);
            }
        });

        $this->command->info('Demo schools tayyar (pehle se maujood wale chhode gaye).');
    }
}
