<?php

use Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

beforeEach(function () {
    $this->refreshDatabase();
});
