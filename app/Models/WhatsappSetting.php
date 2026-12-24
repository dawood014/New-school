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
        $settings = static::query()->first() ?? static::query()->create([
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

        $dirty = false;
        foreach ([
            'phone_number_id' => 'whatsapp.phone_number_id',
            'business_account_id' => 'whatsapp.business_account_id',
            'webhook_verify_token' => 'whatsapp.webhook_verify_token',
        ] as $field => $configKey) {
            if (! filled($settings->{$field}) && filled(config($configKey))) {
                $settings->{$field} = config($configKey);
                $dirty = true;
            }
        }
        if (! filled($settings->access_token) && filled(config('whatsapp.access_token'))) {
            $settings->access_token = config('whatsapp.access_token');
            $dirty = true;
        }
        if ($dirty) {
            $settings->save();
        }

        return $settings;
    }

    public function isConfigured(): bool
    {
        $phoneId = $this->phone_number_id ?: config('whatsapp.phone_number_id');
        $token = $this->access_token ?: config('whatsapp.access_token');

        return filled($phoneId) && filled($token);
    }
}
