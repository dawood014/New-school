<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function dashboard(): View
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);

        return view('platform.dashboard', [
            'schools' => School::query()->with('currentSubscription.plan')->latest()->get(),
            'plans' => SubscriptionPlan::query()->latest()->get(),
            'tickets' => SupportTicket::query()->with('school')->latest()->limit(10)->get(),
            'stats' => [
                'schools' => School::query()->count(),
                'active' => School::query()->where('status', 'active')->count(),
                'expired' => Subscription::query()->whereDate('ends_on', '<', now())->count(),
                'students' => Student::query()->withoutGlobalScopes()->count(),
                'teachers' => Teacher::query()->withoutGlobalScopes()->count(),
            ],
        ]);
    }

    public function storeSchool(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:180'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $school = School::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::query()->findOrFail($data['subscription_plan_id']);
        $subscription = Subscription::query()->create([
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays($plan->trial_days ?: $plan->duration_days)->toDateString(),
            'status' => $plan->trial_days ? 'trial' : 'active',
        ]);

        SubscriptionPayment::query()->create([
            'subscription_id' => $subscription->id,
            'invoice_no' => 'SUB-'.strtoupper(Str::random(8)),
            'amount' => $plan->price,
            'status' => $plan->price > 0 ? 'pending' : 'paid',
            'paid_at' => $plan->price > 0 ? null : now(),
        ]);

        $roleId = \App\Models\Role::query()->where('slug', 'school_admin')->value('id');
        User::query()->create([
            'role_id' => $roleId,
            'school_id' => $school->id,
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => $data['admin_password'],
            'status' => 'active',
        ]);

        app(\App\Services\SchoolProvisioner::class)->provision($school);

        return back()->with('success', 'School registered.');
    }

    public function storePlan(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
        SubscriptionPlan::query()->create($request->validate([
            'name' => ['required', 'string', 'max:80'],
            'billing_cycle' => ['required', 'in:monthly,yearly,custom'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'trial_days' => ['required', 'integer', 'min:0'],
            'max_students' => ['required', 'integer', 'min:1'],
            'max_teachers' => ['required', 'integer', 'min:1'],
            'max_branches' => ['required', 'integer', 'min:1'],
            'storage_limit_mb' => ['required', 'integer', 'min:1'],
        ]) + ['is_active' => true, 'modules' => ['core']]);

        return back()->with('success', 'Plan saved.');
    }

    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
        $plan = $subscription->plan;
        $subscription->update([
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays($plan->duration_days)->toDateString(),
            'status' => 'active',
        ]);

        return back()->with('success', 'Subscription renewed.');
    }
}
