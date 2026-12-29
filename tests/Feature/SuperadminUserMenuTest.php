<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** "Add User" is only offered to, and only reachable by, users with Users.IsSuperadmin = 1. */
class SuperadminUserMenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag);
    }

    public function test_menu_shows_add_user_only_for_superadmin(): void
    {
        $this->actingAs(new User(['username' => 'normal', 'IsSuperadmin' => 0]));
        $this->assertStringNotContainsString(route('users.create'), view('layouts._nav')->render());

        $this->actingAs(new User(['username' => 'boss', 'IsSuperadmin' => 1]));
        $nav = view('layouts._nav')->render();
        $this->assertStringContainsString(route('users.create'), $nav);
        $this->assertStringContainsString('Add User', $nav);
    }

    public function test_non_superadmin_gets_user_mgmt_menu_and_list(): void
    {
        $this->actingAs(new User(['username' => 'normal', 'IsSuperadmin' => 0]));
        $nav = view('layouts._nav')->render();
        $this->assertStringContainsString('User Mgmt', $nav);
        $this->assertStringContainsString(route('users.index'), $nav);

        $this->actingAs(new User(['username' => 'boss', 'IsSuperadmin' => 1]));
        $this->assertStringNotContainsString('User Mgmt', view('layouts._nav')->render());

        $html = view('users.index', ['users' => collect([new User(['username' => 'vraman_ram', 'active' => 'Y'])])])->render();
        $this->assertStringContainsString('vraman_ram', $html);
        $this->assertStringNotContainsString('Super Admin', $html);
    }

    public function test_every_user_gets_change_password_menu(): void
    {
        foreach ([0, 1] as $super) {
            $this->actingAs(new User(['username' => 'u'.$super, 'IsSuperadmin' => $super]));
            $nav = view('layouts._nav')->render();
            $this->assertStringContainsString('Change Password', $nav);
            $this->assertStringContainsString(route('password.change'), $nav);
        }

        $this->actingAs(new User(['username' => 'normal', 'IsSuperadmin' => 0]));
        $this->get(route('password.change'))->assertOk()->assertSee('Cancel');
    }

    public function test_configuration_is_superadmin_only(): void
    {
        $this->actingAs(new User(['username' => 'normal', 'IsSuperadmin' => 0]));
        $this->assertStringNotContainsString(route('configuration.edit'), view('layouts._nav')->render());
        $this->get(route('configuration.edit'))->assertForbidden();
        $this->put(route('configuration.update'), ['SendMail' => '0'])->assertForbidden();

        $this->actingAs(new User(['username' => 'boss', 'IsSuperadmin' => 1]));
        $this->assertStringContainsString(route('configuration.edit'), view('layouts._nav')->render());

        $config = new \App\Models\MailConfiguration(['SendMail' => false, 'SenderEmail' => 'hr@example.org', 'SenderName' => 'HR']);
        $html = view('configuration.edit', compact('config'))->render();
        $this->assertMatchesRegularExpression('/id="sendMailNo" value="0"\s+checked/', $html);
        $this->assertStringContainsString('value="hr@example.org"', $html);
        $this->assertStringContainsString(route('configuration.update'), $html);
    }

    public function test_non_superadmin_is_refused(): void
    {
        $this->actingAs(new User(['username' => 'normal', 'IsSuperadmin' => 0]));

        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), ['username' => 'x'])->assertForbidden();
    }

    public function test_add_user_page_renders(): void
    {
        $this->actingAs(new User(['username' => 'boss', 'IsSuperadmin' => 1]));
        $existing = new User(['username' => 'vraman_ram', 'active' => 'Y', 'IsSuperadmin' => 1]);

        $html = view('users.create', ['users' => collect([$existing])])->render();

        $this->assertStringContainsString('name="password_confirmation"', $html);
        $this->assertStringContainsString('name="IsSuperadmin"', $html);
        $this->assertStringContainsString('vraman_ram', $html);
        $this->assertStringContainsString(route('users.store'), $html);
    }
}
