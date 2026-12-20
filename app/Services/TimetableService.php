<?php

namespace App\Services;

use App\Models\TimetableSlot;

class TimetableService
{
    public function conflictMessage(array $data, ?int $ignoreId = null): ?string
    {
        $classConflict = TimetableSlot::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('academic_session_id', $data['academic_session_id'])
            ->where('school_class_id', $data['school_class_id'])
            ->where('section_id', $data['section_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($classConflict) {
            return 'This class and section already have a lesson in the selected time slot.';
        }

        if (! empty($data['teacher_id'])) {
            $teacherConflict = TimetableSlot::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('academic_session_id', $data['academic_session_id'])
                ->where('teacher_id', $data['teacher_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->exists();

            if ($teacherConflict) {
                return 'The selected teacher is already assigned to another class in this time slot.';
            }
        }

        if (! empty($data['room'])) {
            $roomConflict = TimetableSlot::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('academic_session_id', $data['academic_session_id'])
                ->where('room', $data['room'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->exists();

            if ($roomConflict) {
                return 'The selected classroom is already occupied in this time slot.';
            }
        }

        return null;
    }
}
