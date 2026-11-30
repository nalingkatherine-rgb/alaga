<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Base data (stations, settings, accounts) and fictitious demo stock. For a clean install run only BaseSeeder. */
    public function run(): void
    {
        $this->call([BaseSeeder::class, DemoDataSeeder::class]);
    }
}
