<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Imports the data of the provided database/dump/db-dump.sql and sets
     * the demo organizer passwords required by task 1.3.
     */
    public function run(): void
    {
        $sql = file_get_contents(database_path('dump/db-dump.sql'));
        $sqlite = DB::getDriverName() === 'sqlite';

        // Every INSERT statement runs until a line ending with ";".
        preg_match_all('/^INSERT .*?;\s*$/ms', $sql, $matches);

        // The dump inserts children before parents (it uses FOREIGN_KEY_CHECKS=0).
        Schema::disableForeignKeyConstraints();

        DB::transaction(function () use ($matches, $sqlite) {
            foreach ($matches[0] as $statement) {
                if ($sqlite) {
                    $statement = str_replace(["\\'", 'INSERT IGNORE'], ["''", 'INSERT OR IGNORE'], $statement);
                }
                DB::unprepared($statement);
            }

            DB::table('organizers')->where('id', 1)->update([
                'email' => 'demo1@worldskills.org',
                'password_hash' => Hash::make('demopass1'),
            ]);
            DB::table('organizers')->where('id', 2)->update([
                'email' => 'demo2@worldskills.org',
                'password_hash' => Hash::make('demopass2'),
            ]);
        });

        Schema::enableForeignKeyConstraints();
    }
}
