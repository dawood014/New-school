<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'phone_number_id', 'business_account_id', 'access_token', 'webhook_verify_token', 'templates', 'is_enabled',
    ];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'templates' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'phone_number_id' => config('whatsapp.phone_number_id'),
            'business_account_id' => config('whatsapp.business_account_id'),
            'access_token' => config('whatsapp.access_token'),
            'webhook_verify_token' => config('whatsapp.webhook_verify_token'),
            'templates' => [
                'attendance' => 'attendance_absent',
                'fee' => 'fee_reminder',
                'result' => 'result_published',
            ],
            'is_enabled' => false,
        ]);
    }

    public function isConfigured(): bool
    {
        $phoneId = $this->phone_number_id ?: config('whatsapp.phone_number_id');
        $token = $this->access_token ?: config('whatsapp.access_token');

        return filled($phoneId) && filled($token);
    }
}
