<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FeeInvoice;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MobileApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isActive()) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        $plain = Str::random(60);
        DB::table('api_tokens')->insert([
            'user_id' => $user->id,
            'name' => $data['device_name'] ?? 'mobile',
            'token_hash' => hash('sha256', $plain),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'token' => $plain,
            'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role?->slug],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->userFromToken($request);

        return response()->json(['id' => $user->id, 'name' => $user->name, 'role' => $user->role?->slug]);
    }

    public function attendance(Request $request): JsonResponse
    {
        $user = $this->userFromToken($request);
        $studentIds = $this->studentIds($user);
        $records = Attendance::query()->whereIn('student_id', $studentIds)->latest('attendance_date')->limit(50)->get();

        return response()->json($records);
    }

    public function fees(Request $request): JsonResponse
    {
        $user = $this->userFromToken($request);
        $studentIds = $this->studentIds($user);
        $invoices = FeeInvoice::query()->whereIn('student_id', $studentIds)->latest()->limit(50)->get();

        return response()->json($invoices);
    }

    private function userFromToken(Request $request): User
    {
        $header = (string) $request->bearerToken();
        abort_unless($header !== '', 401);
        $row = DB::table('api_tokens')->where('token_hash', hash('sha256', $header))->first();
        abort_unless($row, 401);
        DB::table('api_tokens')->where('id', $row->id)->update(['last_used_at' => now()]);

        return User::query()->with('role')->findOrFail($row->user_id);
    }

    private function studentIds(User $user): array
    {
        if ($user->student) {
            return [$user->student->id];
        }
        if ($user->parentGuardian) {
            return $user->parentGuardian->students()->pluck('id')->all();
        }
        if ($user->teacher) {
            return \App\Models\Student::query()->where('status', 'active')->pluck('id')->all();
        }

        abort(403);
    }
}
