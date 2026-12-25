<?php

namespace App\Models\Concerns;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder) {
            if (! auth()->hasUser()) {
                return;
            }

            $user = auth()->user();
            if (! $user || $user->hasRole('super_admin') || ! $user->school_id) {
                return;
            }

            $builder->where($builder->getModel()->getTable().'.school_id', $user->school_id);
        });

        static::creating(function (Model $model) {
            if ($model->school_id) {
                return;
            }

            $model->school_id = static::resolveSchoolId($model);
        });
    }

    protected static function resolveSchoolId(Model $model): ?int
    {
        if (auth()->hasUser() && auth()->user()?->school_id) {
            return (int) auth()->user()->school_id;
        }

        $lookups = [
            'student_id' => 'students',
            'teacher_id' => 'teachers',
            'parent_guardian_id' => 'parent_guardians',
            'fee_invoice_id' => 'fee_invoices',
            'library_book_id' => 'library_books',
            'inventory_item_id' => 'inventory_items',
            'hr_employee_id' => 'hr_employees',
            'online_exam_id' => 'online_exams',
            'admission_application_id' => 'admission_applications',
            'transport_route_id' => 'transport_routes',
            'transport_vehicle_id' => 'transport_vehicles',
            'school_class_id' => 'school_classes',
            'communication_thread_id' => 'communication_threads',
            'journal_id' => 'journals',
            'purchase_order_id' => 'purchase_orders',
            'biometric_device_id' => 'biometric_devices',
            'school_event_id' => 'school_events',
            'question_bank_id' => 'question_banks',
            'online_exam_question_id' => 'online_exam_questions',
            'online_exam_attempt_id' => 'online_exam_attempts',
        ];

        foreach ($lookups as $foreignKey => $table) {
            if (! empty($model->{$foreignKey})) {
                $schoolId = DB::table($table)->where('id', $model->{$foreignKey})->value('school_id');
                if ($schoolId) {
                    return (int) $schoolId;
                }
            }
        }

        return School::query()->where('slug', 'default-school')->value('id')
            ?: School::query()->value('id');
    }
}
