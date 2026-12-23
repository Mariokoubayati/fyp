<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use RuntimeException;

class CourseSeeder extends Seeder
{
    /**
     * Load the course catalogue from database/data/courses.csv.
     *
     * The codes and names come from the Antonine University program pages (B.T. in Computer Science and
     * B.E. in Computer and Communications Engineering, ua.edu.lb). To add another program, add its rows
     * to the file and run this again: existing courses are updated, none are removed.
     */
    public function run(): void
    {
        $file = fopen(database_path('data/courses.csv'), 'r') ?: throw new RuntimeException('database/data/courses.csv is missing.');
        fgetcsv($file, escape: '');

        while (($row = fgetcsv($file, escape: '')) !== false) {
            [$code, $name] = $row;
            Course::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        fclose($file);
    }
}
