<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DoctorTier;
use Hashids\Hashids;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DoctorTierTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        Http::fake();
        Mail::fake();
        Notification::fake();
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    private function user(string $role, array $values = []): User
    {
        $id = DB::table('users')->insertGetId($values + [
            'first_name' => 'Test', 'last_name' => $role, 'role' => $role, 'password' => 'x',
            'email' => uniqid() . '@example.test', 'tier' => 1,
        ]);

        return User::find($id);
    }

    private function casePlan(User $doctor, array $values = []): int
    {
        $patient = DB::table('patients')->insertGetId([
            'user_id' => $doctor->id, 'first_name' => 'Pat', 'last_name' => 'Ient', 'dob' => '2000-01-01',
            'pricing_package' => 'AL-SECRET-SELECT',
        ]);

        return DB::table('p_treatment_plans')->insertGetId($values + [
            'patient_id' => $patient, 'phase' => 1, 'treatment_type' => 2, 'aligner_steps' => 20,
            'treat_upper_arch' => 1, 'treat_lower_arch' => 1, 'status' => 'Shipped',
            'is_completed' => 1, 'completed_at' => now()->subMonth(),
        ]);
    }

    private function form(array $values): array
    {
        return $values + [
            'first_name' => 'New', 'last_name' => 'Doctor', 'role' => 'doctor', 'email' => uniqid() . '@example.test',
            'billing_address' => 'a', 'shipping_address' => 'a', 'postal_code' => '1', 'city' => 'Wien',
            'country' => 'Austria', 'password' => 'secret1', 'confirm_password' => 'secret1', 'staff' => 1,
        ];
    }

    public function test_tier_limits_match_the_price_list()
    {
        $limits = [0 => 1, 10 => 1, 11 => 2, 20 => 2, 21 => 3, 50 => 3, 51 => 4, 100 => 4, 101 => 5, 150 => 5, 151 => 6];
        foreach ($limits as $cases => $tier) {
            $this->assertSame($tier, DoctorTier::forCases($cases), "{$cases} cases");
        }
    }

    public function test_admin_can_choose_automatic_or_a_tier()
    {
        $admin = $this->user('superadmin');
        $form = $this->form(['tier' => 'auto']);
        $this->actingAs($admin)->post('/user/save', $form)->assertRedirect('/users/view');
        $doctor = User::where('email', $form['email'])->first();
        $this->assertSame([1, 1], [(int) $doctor->auto_tier, (int) $doctor->tier]);

        $this->post('/user/update/' . $doctor->id, ['tier' => 3] + $form)->assertRedirect('/users/view');
        $this->assertSame([0, 3], [(int) $doctor->fresh()->auto_tier, (int) $doctor->fresh()->tier]);
        $this->get('/user/edit/' . $doctor->id)->assertOk()->assertSee('Automatic (by cases per year): Standard');

        $this->post('/user/update/' . $doctor->id, ['tier' => 99] + $form)->assertSessionHasErrors('tier');
        $this->assertSame(3, (int) $doctor->fresh()->tier);
    }

    public function test_only_new_cases_of_the_last_year_count()
    {
        $doctor = $this->user('doctor', ['auto_tier' => 1]);
        $this->casePlan($doctor);
        $this->casePlan($doctor, ['completed_at' => now()->subMonths(13)]);
        $this->casePlan($doctor, ['phase' => 2]);
        $this->casePlan($doctor, ['treatment_type' => 1]);
        $this->casePlan($doctor, ['status' => 'Cancelled']);
        $this->casePlan($doctor, ['completed_at' => null, 'is_completed' => 0]);
        $this->assertSame(1, DoctorTier::casesLastYear($doctor->id));
    }

    /**
     * @dataProvider approvals
     */
    public function test_approval_uses_the_right_tier($auto, $tier, $earlierCases, $price, $orderTier)
    {
        $doctor = $this->user('doctor', ['auto_tier' => $auto, 'tier' => $tier]);
        for ($i = 0; $i < $earlierCases; $i++) {
            $this->casePlan($doctor);
        }
        $plan = $this->casePlan($doctor, [
            'status' => "Waiting Doctor's Review", 'is_completed' => 0, 'completed_at' => null,
            'case_holder' => 'doctor', 'is_treatment_submitted' => 1,
        ]);
        $order = DB::table('orders')->insertGetId([
            'user_id' => $doctor->id, 'treatment_plan_id' => $plan, 'status' => 'processing', 'datetime' => now(),
            'patient_id' => DB::table('p_treatment_plans')->where('id', $plan)->value('patient_id'),
        ]);

        $this->actingAs($doctor)->post('/patient/case-overview/case/approve', ['treatment_plan_id' => $plan, 'comment' => 'ok'])->assertOk();

        $saved = DB::table('orders')->find($order);
        $this->assertSame([$price, $orderTier, 'completed'], [(int) $saved->deposit, $saved->tier_id, $saved->status]);

        // The invoice keeps its tier even if the doctor's tier changes later
        DB::table('users')->where('id', $doctor->id)->update(['tier' => 5]);
        $name = DB::table('tiers')->where('id', $orderTier)->value('tier_name');
        $this->actingAs($this->user('superadmin'))->get('/orders/print/' . (new Hashids())->encode($order))->assertOk()->assertSee('Tier ' . $name);
    }

    public function approvals()
    {
        return [
            'automatic, 10th case is Standard' => [1, 1, 9, 1640, 1],
            'automatic, 11th case is Silver' => [1, 1, 10, 1394, 2],
            'by hand ignores the number of cases' => [0, 6, 0, 820, 6],
        ];
    }
}
