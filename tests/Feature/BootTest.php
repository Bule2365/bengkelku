<?php

test('hash service dapat diakses', function () {
    $hasher = app('hash');
    $this->assertNotNull($hasher);
    $this->assertTrue($hasher->check('password', password_hash('password', PASSWORD_DEFAULT)));
});
