<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Force Spatie Permission to use the 'api' guard in all tests
        // (matches production setup where JWT uses 'api' guard)
        config(['auth.defaults.guard' => 'api']);
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
