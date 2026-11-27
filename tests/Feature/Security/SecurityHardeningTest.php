<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;

test('respons publik dan admin memakai security header dan CSP', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $csp = $response->headers->get('Content-Security-Policy');

    expect($csp)->toBeString()
        ->and($csp)->toContain("default-src 'self'")
        ->and($csp)->toContain("object-src 'none'")
        ->and($csp)->toContain("frame-ancestors 'self'")
        ->and($csp)->toContain('https://www.youtube.com');
});

test('permintaan https mendapat HSTS', function () {
    $this->get('https://localhost/')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('admin tanpa 2FA diarahkan ke halaman keamanan', function () {
    $admin = User::factory()->admin()->create([
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));

    $this->actingAs($admin)
        ->get(route('admin.articles.index'))
        ->assertRedirect(route('security.edit'));

    // Halaman keamanan sendiri tetap bisa dituju (RequirePassword akan meminta konfirmasi).
    $this->actingAs($admin)
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));
});

test('redaktur tanpa 2FA diarahkan, penulis tanpa 2FA tetap boleh masuk', function () {
    $redaktur = User::factory()->redaktur()->create([
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ]);
    $penulis = User::factory()->penulis()->create();

    $this->actingAs($redaktur)
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));

    $this->actingAs($penulis)
        ->get(route('dashboard'))
        ->assertOk();

    expect($penulis->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

test('admin dengan 2FA aktif dapat memakai area redaksi', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->hasEnabledTwoFactorAuthentication())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();
});

test('user nonaktif langsung dilogout dan ditolak', function () {
    $inactive = User::factory()->penulis()->inactive()->create();

    $this->actingAs($inactive)
        ->get(route('dashboard'))
        ->assertForbidden();

    $this->assertGuest();
});

test('konten artikel yang disimpan selalu tersanitasi di server', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::query()->create([
        'name' => 'Uji',
        'slug' => 'uji-keamanan',
        'order' => 1,
        'show_in_menu' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), [
            'title' => 'Uji Sanitasi',
            'body' => '<p>Aman</p><script>alert(1)</script><iframe src="https://evil.example/x"></iframe>'
                .'<iframe src="https://www.youtube.com/embed/abc"></iframe>'
                .'<a href="https://contoh.test">tautan</a>',
            'category_id' => $category->id,
            'tags' => [],
            'status' => 'draft',
            'published_at' => null,
            'is_headline' => false,
        ])
        ->assertRedirect();

    $post = Post::query()->firstOrFail();

    expect($post->body)
        ->not->toContain('<script')
        ->not->toContain('evil.example')
        ->toContain('youtube.com')
        ->toContain('rel="noopener nofollow"');
});
