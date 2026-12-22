<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class EngineeringOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $plants = [
                ['SJA-I', 'SJA 1', 'PT Santos Jaya Abadi Sidoarjo Plant', 'Jl. Raya Gilang No. 159, Kec. Taman, Sidoarjo, Jawa Timur 61257'],
                ['SJA-II', 'SJA 2', 'PT Santos Jaya Abadi Karawang Plant', 'Jl. Surya Madya Kav. I-18 BC, Kawasan Industri Suryacipta, Karawang, Jawa Barat 41361'],
                ['SJA-III', 'SJA 3', 'PT Santos Jaya Abadi Sukodono Plant', 'Jl. Raya Panjunan Km. 3, Kec. Sukodono, Sidoarjo, Jawa Timur 61258'],
                ['SJA-IV', 'SJA 5', 'PT Santos Jaya Abadi Semarang Plant', 'Jl. Kawasan Industri Candi Tahap V, Blok G/H, Ngaliyan, Semarang, Jawa Tengah'],
            ];
            foreach ($plants as [$code,$prefix,$name,$address]) {
                DB::table('engineering_plants')->insertOrIgnore(['code' => $code, 'budget_prefix' => $prefix, 'name' => $name, 'address' => $address, 'created_at' => now(), 'updated_at' => now()]);
            }
            $plant = DB::table('engineering_plants')->where('code', 'SJA-I')->value('id');
            DB::table('engineering_divisions')->insertOrIgnore(['plant_id' => $plant, 'code' => 'OPS', 'name' => 'Operational', 'created_at' => now(), 'updated_at' => now()]);
            $division = DB::table('engineering_divisions')->where('plant_id', $plant)->where('code', 'OPS')->value('id');
            DB::table('engineering_departments')->insertOrIgnore(['division_id' => $division, 'code' => 'ENG', 'name' => 'Engineering', 'name_key' => 'engineering']);
            $department = DB::table('engineering_departments')->where('division_id', $division)->where('code', 'ENG')->value('id');
            DB::table('engineering_settings')->insertOrIgnore(['key' => 'default_department_id', 'value' => json_encode($department), 'created_at' => now(), 'updated_at' => now()]);
        });
    }
}
