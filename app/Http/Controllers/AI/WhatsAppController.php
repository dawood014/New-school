<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use App\Services\AI\SchoolAssistantService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppController extends Controller
{
    public function index(): View
    {
        $settings = WhatsappSetting::current();

        return view('ai.whatsapp', [
            'settings' => $settings,
            'configured' => $settings->isConfigured(),
            'messages' => WhatsappMessage::query()->latest()->paginate(20),
            'classes' => SchoolClass::query()->orderBy('numeric_order')->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone_number_id' => ['nullable', 'string', 'max:100'],
            'business_account_id' => ['nullable', 'string', 'max:100'],
            'access_token' => ['nullable', 'string'],
            'webhook_verify_token' => ['nullable', 'string', 'max:150'],
            'template_attendance' => ['nullable', 'string', 'max:100'],
            'template_fee' => ['nullable', 'string', 'max:100'],
            'template_result' => ['nullable', 'string', 'max:100'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $settings = WhatsappSetting::current();
        $settings->fill([
            'phone_number_id' => $data['phone_number_id'] ?? $settings->phone_number_id,
            'business_account_id' => $data['business_account_id'] ?? $settings->business_account_id,
            'webhook_verify_token' => $data['webhook_verify_token'] ?? $settings->webhook_verify_token,
            'templates' => [
                'attendance' => $data['template_attendance'] ?? 'attendance_absent',
                'fee' => $data['template_fee'] ?? 'fee_reminder',
                'result' => $data['template_result'] ?? 'result_published',
            ],
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        if (! empty($data['access_token'])) {
            $settings->access_token = $data['access_token'];
        }

        $settings->save();

        return back()->with('success', 'WhatsApp settings saved. The access token is stored encrypted and is not shown again.');
    }

    public function approve(WhatsappMessage $message): RedirectResponse
    {
        $message->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        SendWhatsAppMessageJob::dispatch($message->id);
        $fresh = $message->fresh();
        if (config('queue.default') !== 'sync') {
            SendWhatsAppMessageJob::dispatchSync($message->id);
            $fresh = $message->fresh();
        }

        if ($fresh->status === 'sent') {
            return back()->with('success', 'Message approved and sent through WhatsApp Cloud API.');
        }

        return back()->with('error', $fresh->error ?: 'Message was approved but WhatsApp sending failed. Check Cloud API credentials and retry.');
    }

    public function retry(WhatsappMessage $message): RedirectResponse
    {
        $message->update(['status' => 'approved', 'error' => null]);
        SendWhatsAppMessageJob::dispatchSync($message->id);
        $fresh = $message->fresh();

        if ($fresh->status === 'sent') {
            return back()->with('success', 'Message sent through WhatsApp Cloud API.');
        }

        return back()->with('error', $fresh->error ?: 'WhatsApp sending failed. Check Cloud API credentials and retry.');
    }

    public function queueAttendanceSummary(Request $request, WhatsAppService $whatsapp): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', 'exists:school_classes,id'],
            'date' => ['required', 'date'],
        ]);

        $rows = Attendance::query()
            ->with('student.parentGuardian')
            ->where('school_class_id', $data['class_id'])
            ->whereDate('attendance_date', $data['date'])
            ->get();

        $queued = 0;
        foreach ($rows->groupBy(fn ($row) => $row->student?->parent_guardian_id) as $parentId => $records) {
            $parent = $records->first()?->student?->parentGuardian;
            if (! $parent?->phone) {
                continue;
            }

            $lines = $records->map(fn ($row) => $row->student?->fullName().': '.$row->status)->implode(', ');
            $whatsapp->queue([
                'to_phone' => $parent->phone,
                'recipient_name' => $parent->fullName(),
                'category' => 'attendance',
                'template' => WhatsappSetting::current()->templates['attendance'] ?? 'attendance_absent',
                'body' => 'Attendance summary for '.$data['date'].': '.$lines.'. Detailed records are available in the parent portal.',
            ]);
            $queued++;
        }

        return back()->with('success', $queued.' attendance summary message(s) queued for approval.');
    }

    public function queueResultSummaries(Request $request, WhatsAppService $whatsapp): RedirectResponse
    {
        $results = ExamResult::query()
            ->with(['student.parentGuardian', 'examination'])
            ->where('status', 'published')
            ->latest('published_at')
            ->limit(50)
            ->get();

        $queued = 0;
        foreach ($results as $result) {
            $parent = $result->student?->parentGuardian;
            if (! $parent?->phone) {
                continue;
            }

            $whatsapp->queue([
                'to_phone' => $parent->phone,
                'recipient_name' => $parent->fullName(),
                'category' => 'result',
                'template' => WhatsappSetting::current()->templates['result'] ?? 'result_published',
                'body' => 'Result published for '.$result->student?->fullName().' in '.$result->examination?->name.': '.$result->percentage.'% ('.$result->grade.'). Sign in to the parent portal for the full mark sheet.',
                'related_type' => ExamResult::class,
                'related_id' => $result->id,
            ]);
            $queued++;
        }

        return back()->with('success', $queued.' result summary message(s) queued for approval.');
    }

    public function ask(Request $request, SchoolAssistantService $assistant): RedirectResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:1000']]);
        $school = SchoolSetting::current();
        $notices = Notice::query()->visible()->latest()->limit(3)->pluck('title')->implode('; ');
        $answer = $assistant->reply(
            $request->user(),
            $data['question'].' School: '.$school->school_name.'. Phone: '.$school->phone.'. Recent notices: '.$notices,
            'whatsapp',
            'whatsapp'
        );

        return back()->with('success', $answer['answer']);
    }
}
