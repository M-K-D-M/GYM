<?php

namespace Tests\Feature;

use App\Models\Gym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoleTabsAndClientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_render_separate_owner_and_member_tabs(): void
    {
        $this->get(route('login'))
            ->assertOk()->assertSee('data-auth-tab="owner"', false)->assertSee('data-auth-tab="client"', false)
            ->assertSee('login-owner')->assertSee('login-client')->assertSee('href="/css/app.css?v=5"', false);

        $this->get(route('register'))
            ->assertOk()->assertSee('data-auth-tab="owner"', false)->assertSee('data-auth-tab="client"', false)
            ->assertSee('register-owner')->assertSee('register-client')
            ->assertSee('Código de acceso')->assertSee('Crear cuenta y elegir plan');
    }

    public function test_owner_registration_goes_straight_to_subscription_selection(): void
    {
        $this->post(route('register'), [
            'owner_name' => 'Owner Demo',
            'gym_name' => 'Gym Demo',
            'email' => 'owner-demo@example.test',
            'password' => 'TestPassword-2026!',
            'password_confirmation' => 'TestPassword-2026!',
        ])->assertRedirect(route('subscription.choose'));

        $this->assertAuthenticated();
        $this->get(route('subscription.choose'))->assertOk();
        $this->post(route('subscription.select'), ['plan' => 'fitness', 'billing_period' => 'monthly'])
            ->assertRedirect(route('business.profile.edit'));
        $this->get(route('business.profile.edit'))->assertOk();
    }

    public function test_login_tab_accepts_only_its_own_role(): void
    {
        [$owner, $client] = $this->ownerAndClient('tab-login');

        $this->post(route('login'), ['account_type' => 'owner', 'email' => $client->email, 'password' => 'PortalPassword-2026!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['account_type' => 'client', 'gym_slug' => $owner->gym->slug, 'email' => $owner->email, 'password' => 'OwnerPassword-2026!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['account_type' => 'owner', 'email' => $owner->email, 'password' => 'OwnerPassword-2026!'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->post(route('logout'));
        $this->post(route('login'), ['account_type' => 'client', 'gym_slug' => $client->gym->slug, 'email' => $client->email, 'password' => 'PortalPassword-2026!'])
            ->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client);
    }

    public function test_client_login_requires_the_selected_business_to_match_the_account_tenant(): void
    {
        [, $client] = $this->ownerAndClient('selected-business');
        $otherGym = $this->gym('another-business');

        $this->post(route('login'), [
            'account_type' => 'client',
            'gym_slug' => $otherGym->slug,
            'email' => $client->email,
            'password' => 'PortalPassword-2026!',
        ])->assertSessionHasErrors('gym_slug');

        $this->assertGuest();
    }

    public function test_public_business_directory_and_member_forms_list_client_businesses(): void
    {
        [, $client] = $this->ownerAndClient('directory-business');

        $this->get(route('business-directory.index'))->assertOk()->assertSee('Directory-business');
        $this->get(route('login', ['tipo' => 'cliente']))->assertOk()->assertSee($client->gym->slug);
    }

    public function test_member_access_code_is_one_time_and_binds_account_to_its_gym(): void
    {
        $gym = $this->gym('member-join');
        $member = $gym->members()->create([
            'name' => 'Member Demo',
            'phone' => '5550100',
            'portal_code_hash' => Hash::make('FORJA-DEMO-ACCESS'),
        ]);

        $this->post(route('client.register'), [
            'gym_slug' => $gym->slug,
            'access_code' => 'FORJA-DEMO-ACCESS',
            'email' => 'member-demo@example.test',
            'password' => 'PortalPassword-2026!',
            'password_confirmation' => 'PortalPassword-2026!',
        ])->assertRedirect(route('client.dashboard'));

        $client = User::where('email', 'member-demo@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($client);
        $this->assertSame('client', $client->role);
        $this->assertSame($gym->id, $client->gym_id);
        $this->assertSame($member->id, $client->member_id);
        $this->assertDatabaseHas('members', ['id' => $member->id, 'portal_code_hash' => null]);

        $this->get(route('client.dashboard'))->assertOk()->assertSee('Member Demo')->assertSee('Cerrar sesión');
        $this->get(route('members.index'))->assertForbidden();
        $this->post(route('logout'));
        $this->post(route('client.register'), [
            'gym_slug' => $gym->slug,
            'access_code' => 'FORJA-DEMO-ACCESS',
            'email' => 'second-member@example.test',
            'password' => 'PortalPassword-2026!',
            'password_confirmation' => 'PortalPassword-2026!',
        ])->assertSessionHasErrors('access_code');
    }

    public function test_member_can_book_cancel_and_receive_in_app_notifications(): void
    {
        Http::fake();
        [$owner, $client] = $this->ownerAndClient('booking-flow');
        $gym = $owner->gym;
        $gym->update([
            'services' => [['name' => 'Evaluación física', 'duration_minutes' => 45, 'price' => 250]],
            'opening_hours' => collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
                ->mapWithKeys(fn ($day) => [$day => ['closed' => false, 'opens_at' => '00:00', 'closes_at' => '23:59']])->all(),
        ]);
        $trainer = $gym->employees()->create(['type' => 'trainer', 'name' => 'Coach Demo', 'specialty' => 'Ganancia de fuerza']);
        $date = today()->addDay();

        $this->actingAs($client)->post(route('client.booking.store'), [
            'service_id' => 0,
            'appointment_date' => $date->toDateString(),
            'start_time' => '10:00',
            'employee_id' => $trainer->id,
        ])->assertRedirect(route('client.dashboard'));

        $appointment = $gym->appointments()->with('services')->firstOrFail();
        $this->assertSame('scheduled', $appointment->status);
        $this->assertSame($trainer->id, $appointment->employee_id);
        $this->assertSame('10:45', $appointment->ends_at->format('H:i'));
        $this->assertEquals(250, (float) $appointment->total_cost);
        $this->assertDatabaseHas('member_notifications', ['member_id' => $client->member_id, 'type' => 'appointment_confirmed']);

        $this->delete(route('client.booking.cancel', $appointment))->assertRedirect(route('client.dashboard'));
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('member_notifications', ['member_id' => $client->member_id, 'type' => 'appointment_cancelled']);
    }

    public function test_member_booking_sends_a_new_appointment_push_to_the_registered_owner_device(): void
    {
        [$owner, $client] = $this->ownerAndClient('owner-appointment-push');
        $gym = $owner->gym;
        $gym->update([
            'services' => [['name' => 'Evaluación física', 'duration_minutes' => 45, 'price' => 250]],
            'opening_hours' => collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
                ->mapWithKeys(fn ($day) => [$day => ['closed' => false, 'opens_at' => '00:00', 'closes_at' => '23:59']])->all(),
        ]);

        $deviceToken = 'forja-fcm-test-owner-pwa-device-token';
        $owner->gymPushTokens()->create([
            'gym_id' => $owner->gym_id,
            'token' => $deviceToken,
            'token_hash' => hash('sha256', $deviceToken),
        ]);

        $credentialsPath = tempnam(sys_get_temp_dir(), 'forja-owner-push-test-');
        file_put_contents($credentialsPath, json_encode([
            'project_id' => 'forja-owner-push-test',
            'client_email' => 'owner-push-test@example.test',
            'private_key' => 'test-only-placeholder',
        ], JSON_THROW_ON_ERROR));

        try {
            config(['firebase.credentials' => $credentialsPath, 'firebase.project_id' => 'forja-owner-push-test']);
            Cache::put('firebase-fcm-access-token-'.sha1('owner-push-test@example.test'), 'fake-owner-access-token', now()->addMinutes(30));
            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-owner-access-token'], 200),
                'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/forja-owner-push-test/messages/1'], 200),
            ]);

            $this->actingAs($client)->post(route('client.booking.store'), [
                'service_id' => 0,
                'appointment_date' => today()->addDay()->toDateString(),
                'start_time' => '10:00',
            ])->assertRedirect(route('client.dashboard'));

            $this->assertDatabaseHas('gym_notifications', [
                'gym_id' => $gym->id,
                'type' => 'pending_payment',
                'title' => 'Nueva cita agendada',
            ]);
            Http::assertSent(fn (\Illuminate\Http\Client\Request $request) =>
                str_contains($request->url(), '/messages:send')
                && $request['message']['token'] === $deviceToken
                && $request['message']['notification']['title'] === 'Nueva cita agendada'
                && str_contains($request['message']['notification']['body'], $client->name)
            );
        } finally {
            @unlink($credentialsPath);
            Cache::forget('firebase-fcm-access-token-'.sha1('owner-push-test@example.test'));
        }
    }

    public function test_owner_promotion_and_scheduled_appointment_reminder_create_member_notices(): void
    {
        Http::fake();
        [$owner, $client] = $this->ownerAndClient('client-notices');

        $this->actingAs($owner)->post(route('notifications.promote'), [
            'title' => 'Clase de prueba',
            'body' => 'Este sábado habrá una sesión abierta.',
        ])->assertRedirect(route('notifications.index'));
        $this->assertDatabaseHas('member_notifications', ['member_id' => $client->member_id, 'type' => 'promotion']);

        $appointment = $owner->gym->appointments()->create([
            'member_id' => $client->member_id,
            'starts_at' => now()->addHours(23)->addMinutes(30),
            'ends_at' => now()->addHours(24)->addMinutes(15),
            'total_cost' => 250,
            'status' => 'scheduled',
            'payment_status' => 'pending',
        ]);
        $appointment->services()->create(['name' => 'Evaluación física', 'duration_minutes' => 45, 'price' => 250]);

        Artisan::call('forja:send-appointment-reminders');
        $this->assertDatabaseHas('member_notifications', [
            'member_id' => $client->member_id,
            'appointment_id' => $appointment->id,
            'type' => 'appointment_reminder',
        ]);
    }

    public function test_member_promotion_sends_visible_firebase_webpush_to_the_members_device(): void
    {
        [$owner, $client] = $this->ownerAndClient('member-ios-push');
        $deviceToken = 'forja-fcm-test-member-device-token';
        $client->gymPushTokens()->create([
            'gym_id' => $client->gym_id,
            'token' => $deviceToken,
            'token_hash' => hash('sha256', $deviceToken),
        ]);

        $credentialsPath = tempnam(sys_get_temp_dir(), 'forja-fcm-test-');
        file_put_contents($credentialsPath, json_encode([
            'project_id' => 'forja-push-test',
            'client_email' => 'firebase-test@example.test',
            'private_key' => 'test-only-placeholder',
        ], JSON_THROW_ON_ERROR));

        try {
            config(['firebase.credentials' => $credentialsPath, 'firebase.project_id' => 'forja-push-test']);
            Cache::put('firebase-fcm-access-token-'.sha1('firebase-test@example.test'), 'fake-firebase-access-token', now()->addMinutes(30));
            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-firebase-access-token'], 200),
                'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/forja-push-test/messages/1'], 200),
            ]);

            $this->actingAs($owner)->post(route('notifications.promote'), [
                'title' => 'Aviso para iPhone',
                'body' => 'Promoción de prueba',
            ])->assertRedirect(route('notifications.index'));

            $this->assertDatabaseHas('member_notifications', [
                'member_id' => $client->member_id,
                'type' => 'promotion',
            ]);
            $this->assertNotNull($client->member->portalNotifications()->firstOrFail()->fresh()->push_sent_at);
            Http::assertSent(fn (\Illuminate\Http\Client\Request $request) =>
                str_contains($request->url(), '/messages:send')
                && $request['message']['token'] === $deviceToken
                && $request['message']['notification']['title'] === 'Aviso para iPhone'
                && $request['message']['webpush']['notification']['data']['url'] === url('/cliente')
            );
        } finally {
            @unlink($credentialsPath);
            Cache::forget('firebase-fcm-access-token-'.sha1('firebase-test@example.test'));
        }
    }

    public function test_owner_unread_notification_counter_refresh_endpoint_is_tenant_scoped(): void
    {
        [$owner, $client] = $this->ownerAndClient('notification-counter');
        $notice = $owner->gym->notifications()->create([
            'type' => 'pending_payment',
            'title' => 'Pago pendiente',
            'body' => 'Una cita espera pago.',
            'url' => '/citas',
            'dedupe_key' => 'counter-notice',
        ]);
        $otherGym = $this->gym('other-counter-gym');
        $otherGym->notifications()->create([
            'type' => 'pending_payment',
            'title' => 'Otro pago pendiente',
            'body' => 'No debe aparecer en este contador.',
            'url' => '/citas',
            'dedupe_key' => 'other-counter-notice',
        ]);

        $this->actingAs($owner)->getJson(route('notifications.unread-count'))
            ->assertOk()->assertJsonPath('count', 1);
        $this->actingAs($client)->getJson(route('notifications.unread-count'))->assertForbidden();

        $notice->update(['read_at' => now()]);
        $this->actingAs($owner)->getJson(route('notifications.unread-count'))
            ->assertOk()->assertJsonPath('count', 0);
    }

    private function ownerAndClient(string $slug): array
    {
        $gym = $this->gym($slug);
        $owner = User::create([
            'gym_id' => $gym->id,
            'name' => 'Owner Demo',
            'email' => $slug.'-owner@example.test',
            'password' => Hash::make('OwnerPassword-2026!'),
            'role' => 'owner',
        ]);
        $member = $gym->members()->create(['name' => 'Member Demo', 'phone' => '5550100']);
        $client = User::create([
            'gym_id' => $gym->id,
            'member_id' => $member->id,
            'name' => $member->name,
            'email' => $slug.'-client@example.test',
            'password' => Hash::make('PortalPassword-2026!'),
            'role' => 'client',
        ]);

        return [$owner, $client];
    }

    private function gym(string $slug): Gym
    {
        return Gym::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'subscription_plan' => 'basic',
            'billing_period' => 'monthly',
            'subscription_amount' => 499,
            'subscription_status' => 'pending',
        ]);
    }
}
