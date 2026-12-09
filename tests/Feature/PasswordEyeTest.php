<?php

namespace Tests\Feature;

use App\Livewire\MyProfile;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/** Every password field has the eye button to show / hide it (user 2026-12-01). */
class PasswordEyeTest extends TestCase
{
    use RefreshDatabase;

    /** Guard for new screens: each <input type="password" id="X"> has <x-pw-eye for="X" />; Flux inputs need "viewable". */
    public function test_every_password_field_in_the_views_has_an_eye_button(): void
    {
        $missing = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            if ($file->getFilename() === 'pw-eye.blade.php') {
                continue;
            }
            $html = $file->getContents();
            preg_match_all('/<input\b[^>]*\btype="password"[^>]*>/s', $html, $inputs);
            foreach ($inputs[0] as $tag) {
                $id = preg_match('/\bid="([^"]+)"/', $tag, $m) ? $m[1] : null;
                if (! $id || ! str_contains($html, '<x-pw-eye for="'.$id.'"')) {
                    $missing[] = $file->getRelativePathname().' '.($id ?? '(no id)');
                }
            }
            // a whole <flux:input … /> tag (its attributes may contain "->", so not [^>]*)
            preg_match_all('/<flux:input\b(?:(?!\/>).)*?type="password"(?:(?!\/>).)*\/>/s', $html, $flux);
            foreach ($flux[0] as $tag) {
                if (! str_contains($tag, 'viewable')) {
                    $missing[] = $file->getRelativePathname().' flux:input';
                }
            }
        }
        $this->assertSame([], $missing, 'Password fields without a show / hide button');
    }

    public function test_sign_in_pages_and_profile_show_the_eye(): void
    {
        foreach (['/login', '/client/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('<button type="button" class="icon-btn pw-eye" wire:ignore data-tip="Show password" aria-label="Show password" aria-pressed="false" aria-controls="l-pw"', false);
        }

        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(User::where('username', 'gary')->firstOrFail());
        $html = Livewire::test(MyProfile::class)->call('openPassword')->html();
        foreach (['p-cur', 'p-n1', 'p-n2'] as $id) {
            $this->assertStringContainsString('aria-controls="'.$id.'"', $html);
        }
    }
}
