<?php

namespace Tests;

use App\Models\User;
use App\Modules\Core\Data\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected const OWNER = 1;

    protected const ADMIN = 2;

    protected const GUDANG = 3;

    protected const SALES = 4;

    protected bool $seed = true;

    protected function beforeRefreshingDatabase(): void
    {
        static $password;
        $password ??= bin2hex(random_bytes(24));
        config(['retailops.demo_account_password' => $password]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Store::flush();
    }

    protected function loginAs(int $id): User
    {
        $user = User::findOrFail($id);
        $this->actingAs($user);

        return $user;
    }
}
