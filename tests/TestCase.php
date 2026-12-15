<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private const EMAILS = [
        'admin' => 'admin@sars.test',
        'syamimi' => 'd20231106401@siswa.upsi.edu.my',
        'izzati' => 'd20231106358@siswa.upsi.edu.my',
        'atiqah' => 'd20231106382@siswa.upsi.edu.my',
        'zarith' => 'd20231106410@siswa.upsi.edu.my',
        'shafiena' => 'd20231106426@siswa.upsi.edu.my',
    ];

    protected function user(string $name): User
    {
        return User::where('email', self::EMAILS[$name])->firstOrFail();
    }
}