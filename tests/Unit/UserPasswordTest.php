<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

/** The legacy plain-text password shortcut must never accept a stored hash typed in as the password. */
class UserPasswordTest extends TestCase
{
    public function test_stored_hash_is_not_accepted_as_a_plain_text_password(): void
    {
        $user = new User(['password_hash' => password_hash('secret', PASSWORD_BCRYPT)]);

        $this->assertFalse($user->hasPlainTextPassword($user->password_hash));
        $this->assertFalse($user->hasPlainTextPassword('secret'));
    }

    public function test_legacy_plain_text_password_still_matches(): void
    {
        $user = new User(['password_hash' => 'shilu']);

        $this->assertTrue($user->hasPlainTextPassword('shilu'));
        $this->assertFalse($user->hasPlainTextPassword('other'));
    }
}
