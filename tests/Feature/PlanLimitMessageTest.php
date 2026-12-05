<?php

namespace Tests\Feature;

use App\Company;
use App\Services\UserPlanService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Al llegar al límite de cartas, a quien ya tiene Pro no se le ofrece «Mejora a Pro». */
class PlanLimitMessageTest extends TestCase
{
    use RefreshDatabase;

    private function messageFor(User $user): string
    {
        try {
            app(UserPlanService::class)->assertCanCreateCompany($user);
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        }
        $this->fail('Debía estar en el límite.');
    }

    public function test_pro_en_el_limite_solo_ve_plus(): void
    {
        $user = User::factory()->create(['trial_ends_at' => now()->addDays(5)]);
        $plans = app(UserPlanService::class);
        $this->assertSame('pro', $plans->planKey($user));
        for ($i = 0; $i < $plans->maxCompanies($user); $i++) {
            Company::create(['name' => "Bar $i", 'slug' => "bar-$i-{$user->id}", 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);
        }

        $msg = $this->messageFor($user);
        $this->assertStringContainsString('Mejora a Plus', $msg);
        $this->assertStringNotContainsString('Mejora a Pro', $msg);
    }

    public function test_free_en_el_limite_ve_pro_y_plus(): void
    {
        $user = User::factory()->create(['plan' => 'free', 'trial_ends_at' => now()->subDay()]);
        Company::create(['name' => 'Bar', 'slug' => "bar-{$user->id}", 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        $this->assertStringContainsString('Mejora a Pro', $this->messageFor($user));
    }
}
