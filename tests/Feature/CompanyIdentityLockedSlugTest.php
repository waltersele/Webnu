<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Con la carta publicada (URL bloqueada) se puede seguir editando la identidad. */
class CompanyIdentityLockedSlugTest extends TestCase
{
    use RefreshDatabase;

    private function publishedCompany(): array
    {
        $user = User::create([
            'name' => 'Dueño',
            'email' => 'owner@test.com',
            'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
            'trial_ends_at' => now()->addDays(10),
        ]);

        $company = Company::create([
            'name' => 'GO KALEAN PAMPLONA',
            'slug' => 'go-kalean-pamplona',
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'user_id' => $user->id,
        ]);
        $company->lockPublicSlug();

        return [$user, $company->fresh()];
    }

    public function test_saving_identity_with_the_same_locked_slug_works(): void
    {
        [$user, $company] = $this->publishedCompany();

        $this->actingAs($user)
            ->withSession(['company_id' => $company->id])
            ->put(route('admin.companies.update', $company), [
                'studio_step' => 'identity',
                'name' => 'GO KALEAN PAMPLONA',
                'chef_name' => 'Dani',
                'slug' => 'go-kalean-pamplona',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Dani', $company->fresh()->chef_name);
        $this->assertSame('go-kalean-pamplona', $company->fresh()->slug);
    }

    public function test_changing_a_locked_slug_is_still_rejected(): void
    {
        [$user, $company] = $this->publishedCompany();

        $this->actingAs($user)
            ->withSession(['company_id' => $company->id])
            ->put(route('admin.companies.update', $company), [
                'studio_step' => 'identity',
                'name' => 'GO KALEAN PAMPLONA',
                'slug' => 'otra-url',
            ])
            ->assertSessionHasErrors('slug');

        $this->assertSame('go-kalean-pamplona', $company->fresh()->slug);
    }
}
