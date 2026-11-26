<?php

test('public registration routes are disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/redaksi/register')->assertNotFound();
    $this->post('/redaksi/register', [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
    ])->assertNotFound();
});
