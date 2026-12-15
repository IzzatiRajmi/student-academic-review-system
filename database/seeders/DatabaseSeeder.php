<?php

namespace Database\Seeders;

use App\Models\ReviewCategory;
use App\Models\ReviewRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReviewCategorySeeder::class);
        $cat = ReviewCategory::pluck('id', 'name');
        $grade = $cat['Course Grade Re-check'];
        $incomplete = $cat['Incomplete or Missing Result'];
        $adminDecision = $cat['Academic Administrative Decision'];
        $g = ReviewRequest::reasonsFor('Course Grade Re-check');
        $i = ReviewRequest::reasonsFor('Incomplete or Missing Result');
        $a = ReviewRequest::reasonsFor('Academic Administrative Decision');

        $admin = User::create(['name' => 'Admin Fakulti', 'email' => 'admin@sars.test', 'password' => 'Admin@123', 'role' => 'admin']);

        $students = collect([
            ['syamimi', 'Syamimi Binti Othman', 'd20231106401'],
            ['izzati', 'Nur Izzati Binti Md Rajmi', 'd20231106358'],
            ['shafiena', 'Shafiena Binti Usri', 'd20231106426'],
            ['atiqah', 'Nurul Atiqah Binti Md Isa', 'd20231106382'],
        ])->mapWithKeys(fn ($s) => [$s[0] => User::create([
            'name' => $s[1], 'email' => "{$s[2]}@siswa.upsi.edu.my", 'password' => 'Student@123', 'role' => 'student',
        ])]);

        $rows = [
            ['syamimi', $grade, 'KPF3012', $g[0], 'Pending', '2026-10-26 09:15', null, null],
            ['syamimi', $grade, 'DES3073', $g[1], 'Approved', '2026-10-23 10:02', '2026-10-25 14:30', 'Presentation component was missing from the total. Grade updated from B to B+.'],
            ['syamimi', $incomplete, 'MTE3013', $i[0], 'Approved', '2026-10-23 11:40', '2026-10-24 09:00', 'Grade was not uploaded by the course lecturer. Grade A- is now shown in the result slip.'],
            ['izzati', $grade, 'KPF3022', $g[2], 'Pending', '2026-10-27 08:30', null, null],
            ['izzati', $adminDecision, 'HBT1013', $a[0], 'Approved', '2026-10-15 16:20', '2026-10-18 10:10', 'Course registration was checked and approved. Record corrected.'],
            ['izzati', $grade, 'DES3063', $g[0], 'Rejected', '2026-10-12 13:05', '2026-10-14 15:45', 'Answer script and all assessment components were checked and totalled correctly. Grade maintained.'],
            ['shafiena', $incomplete, 'HBP2033', $i[1], 'Pending', '2026-10-28 09:50', null, null],
            ['shafiena', $incomplete, 'DES3043', $i[1], 'Approved', '2026-10-10 10:00', '2026-10-13 11:20', 'Course registration was confirmed. The course and its grade are now in the result slip.'],
            ['shafiena', $grade, 'KPF2012', $g[1], 'Approved', '2026-10-08 14:35', '2026-10-11 09:30', 'Second assessor form was not included. Grade updated.'],
            ['atiqah', $grade, 'DES2013', $g[2], 'Approved', '2026-10-05 15:10', '2026-10-07 10:40', 'One unmarked answer was found and marked. Grade updated from C+ to B-.'],
        ];

        foreach ($rows as [$student, $categoryId, $code, $reason, $status, $created, $processed, $remarks]) {
            $req = new ReviewRequest(['review_category_id' => $categoryId, 'subject_code' => $code, 'justification' => $reason]);
            $req->user_id = $students[$student]->id;
            $req->status = $status;
            $req->admin_remarks = $remarks;
            $req->processed_by = $processed ? $admin->id : null;
            $req->processed_at = $processed ? Carbon::parse($processed) : null;
            $req->created_at = Carbon::parse($created);
            $req->updated_at = Carbon::parse($processed ?? $created);
            $req->save();
        }
    }
}