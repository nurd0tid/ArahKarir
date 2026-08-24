<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit/Member');

pest()->extend(TestCase::class)
    ->in('Unit/Exam');

pest()->extend(TestCase::class)
    ->in('Unit/Gamification');

pest()->extend(TestCase::class)
    ->in('Unit/Ranking');

pest()->extend(TestCase::class)
    ->in('Unit/Performance');

pest()->extend(TestCase::class)
    ->in('Unit/Demo');

pest()->extend(TestCase::class)
    ->in('Unit/Notifications');
