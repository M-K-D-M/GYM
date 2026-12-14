<?php

namespace Tests\Feature;

use App\Models\Gym;
use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SubscriptionAndTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_registration_sends_them_to_plan_selection(): void
    {
        $response = $this->post(route('register'), [
            'owner_name' => 'Test Owner',
            'gym_name' => 'Forja Test Gym',
            'email' => 'owner@example.test',
            'password' => 'TestPassword-2026!',
            'password_confirmation' => 'TestPassword-2026!',
        ]);

        $response->assertRedirect(route('subscription.choose'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('gyms', [
            'name' => 'Forja Test Gym',
            'subscription_plan' => 'basic',
            'subscription_status' => 'pending_selection',
        ]);
        $this->assertDatabaseHas('users', ['email' => 'owner@example.test', 'role' => 'owner']);
        $this->get(route('subscription.choose'))
            ->assertOk()
            ->assertSee('Básico')->assertSee('Fitness')->assertSee('Empresarial')
            ->assertSee('$499')->assertSee('$1,499')->assertSee('$4,999')
            ->assertSee('$5,089.80')->assertSee('$15,289.80')->assertSee('$50,989.80')
            ->assertSee('15%')->assertSee('5,000 miembros')->assertSee('25,000 miembros')->assertSee('100,000 miembros');
        $this->get(route('dashboard'))->assertRedirect(route('subscription.choose'));
    }

    public function test_annual_plan_applies_exactly_fifteen_percent_discount_and_opens_dashboard(): void
    {
        $owner = $this->ownerFor('fitness-test', 'pending_selection');
        $this->actingAs($owner)
            ->post(route('subscription.select'), ['plan' => 'fitness', 'billing_period' => 'annual'])
            ->assertRedirect(route('business.profile.edit'));

        $owner->gym->refresh();
        $this->assertSame('fitness', $owner->gym->subscription_plan);
        $this->assertSame('annual', $owner->gym->billing_period);
        $this->assertEquals(15289.80, (float) $owner->gym->subscription_amount);
        $this->assertSame('pending', $owner->gym->subscription_status);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_monthly_and_annual_prices_are_saved_for_every_plan(): void
    {
        $owner = $this->ownerFor('all-plans-test', 'pending_selection');
        $prices = [
            'basic' => [499, 5089.80],
            'fitness' => [1499, 15289.80],
            'enterprise' => [4999, 50989.80],
        ];

        $this->actingAs($owner);
        foreach ($prices as $key => [$monthly, $annual]) {
            foreach (['monthly' => $monthly, 'annual' => $annual] as $period => $expected) {
                $this->post(route('subscription.select'), ['plan' => $key, 'billing_period' => $period])
                    ->assertRedirect(route('business.profile.edit'));
                $owner->gym->refresh();
                $this->assertSame($key, $owner->gym->subscription_plan);
                $this->assertSame($period, $owner->gym->billing_period);
                $this->assertEquals($expected, (float) $owner->gym->subscription_amount);
            }
        }
    }

    public function test_a_gym_cannot_view_or_assign_another_gyms_members_and_plans(): void
    {
        $owner = $this->ownerFor('first-gym');
        $otherOwner = $this->ownerFor('second-gym');
        $foreignPlan = $otherOwner->gym->plans()->create(['name' => 'Foreign Plan', 'price' => 100, 'duration_days' => 30]);
        $foreignMember = $otherOwner->gym->members()->create(['name' => 'Private Member', 'plan_id' => $foreignPlan->id]);

        $this->actingAs($owner)->get(route('members.edit', $foreignMember))->assertNotFound();
        $this->actingAs($owner)->post(route('members.store'), [
            'name' => 'Attempted Cross Tenant',
            'plan_id' => $foreignPlan->id,
        ])->assertSessionHasErrors('plan_id');

        $this->assertDatabaseMissing('members', ['name' => 'Attempted Cross Tenant']);
    }

    public function test_expired_membership_cannot_be_checked_in(): void
    {
        $owner = $this->ownerFor('check-in-gym');
        $member = $owner->gym->members()->create([
            'name' => 'Expired Member',
            'expires_at' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($owner)->post(route('check-ins.store'), ['member_id' => $member->id])
            ->assertSessionHasErrors('member_id');

        $this->assertDatabaseMissing('check_ins', ['member_id' => $member->id]);
    }

    public function test_member_limit_is_enforced_by_selected_plan(): void
    {
        config(['subscription_plans.basic.member_limit' => 0]);
        $owner = $this->ownerFor('limited-gym');

        $this->actingAs($owner)->post(route('members.store'), ['name' => 'Over Limit'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('members', ['name' => 'Over Limit']);
    }

    public function test_owner_can_manage_membership_plans_members_routines_and_check_ins(): void
    {
        $owner = $this->ownerFor('full-flow-gym');
        $this->actingAs($owner);

        $this->get(route('plans.index'))->assertOk();
        $this->post(route('plans.store'), [
            'name' => 'Mensual',
            'price' => 650,
            'duration_days' => 30,
            'description' => 'Acceso mensual',
        ])->assertRedirect(route('plans.index'));
        $plan = $owner->gym->plans()->firstOrFail();

        $this->get(route('members.create'))->assertOk();
        $this->post(route('members.store'), [
            'name' => 'María Test',
            'email' => 'maria@example.test',
            'plan_id' => $plan->id,
        ])->assertRedirect(route('members.index'));
        $member = $owner->gym->members()->firstOrFail();
        $this->assertSame(now()->addDays(30)->toDateString(), $member->expires_at->toDateString());

        $this->put(route('members.update', $member), [
            'name' => 'María Actualizada',
            'email' => 'maria@example.test',
            'plan_id' => $plan->id,
            'expires_at' => now()->addMonth()->toDateString(),
        ])->assertRedirect(route('members.index'));
        $this->assertDatabaseHas('members', ['id' => $member->id, 'name' => 'María Actualizada']);

        $this->get(route('routines.create'))->assertOk();
        $this->post(route('routines.store'), [
            'name' => 'Rutina fuerza',
            'description' => 'Sentadilla 3x10',
            'member_id' => $member->id,
            'coach' => 'Coach Test',
        ])->assertRedirect(route('routines.index'));
        $routine = $owner->gym->routines()->firstOrFail();
        $this->assertSame($member->id, $routine->member_id);

        $this->post(route('check-ins.store'), ['member_id' => $member->id])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('check_ins', ['gym_id' => $owner->gym_id, 'member_id' => $member->id]);
        $this->get(route('dashboard'))->assertOk()->assertSee('1');
        $this->get(route('subscription'))->assertOk()->assertSee('Básico');

        $this->delete(route('routines.destroy', $routine))->assertRedirect(route('routines.index'));
        $this->delete(route('plans.destroy', $plan))->assertRedirect(route('plans.index'));
        $this->delete(route('members.destroy', $member))->assertRedirect(route('members.index'));
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    private function ownerFor(string $slug, string $status = 'pending'): User
    {
        $gym = Gym::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'subscription_plan' => 'basic',
            'billing_period' => 'monthly',
            'subscription_amount' => 499,
            'subscription_status' => $status,
        ]);

        return User::create([
            'gym_id' => $gym->id,
            'name' => 'Test Owner',
            'email' => $slug.'@example.test',
            'password' => Hash::make('TestPassword-2026!'),
            'role' => 'owner',
        ]);
    }
}
