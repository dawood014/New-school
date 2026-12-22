<?php

namespace App\Services\AI;

class SchoolKnowledgeBase
{
    public function modules(): array
    {
        return [
            'dashboard' => 'The dashboard shows student, teacher, class, attendance, fee, and result totals from live school records.',
            'students' => 'Open Students, click Register student, enter admission number, name, class, section, parent, and optional photograph, then click Save student. Use the student profile to promote, transfer, withdraw, or upload documents.',
            'teachers' => 'Open Teachers, click Register teacher, enter employee ID, name, email, qualification, and specialization, then save. A teacher login can be created from the same form.',
            'parents' => 'Open Parents, click Register parent, enter name, phone, relation, and optional email, then save. Link the parent when registering a student.',
            'classes' => 'Open Classes & Sections to create a class, then open the class to assign sections, a class teacher, capacity, and subjects.',
            'sections' => 'Open Classes & Sections, then Manage sections, to add or rename sections such as A and B.',
            'subjects' => 'Open Subjects to add a subject code, name, and type. Assign the subject to a class from the class page.',
            'sessions' => 'Open Academic Sessions to create a session and mark one session as current.',
            'attendance' => 'Open Student Attendance, choose date, class, and section, mark Present, Absent, Late, or Leave, then click Save attendance.',
            'staff-attendance' => 'Open Teacher Attendance, choose the date, mark each teacher, and save.',
            'exams' => 'Open Examinations, create an exam, add subject papers with total and passing marks, enter marks, generate results, then publish results.',
            'fees' => 'Open Fees to create fee types and structures, generate monthly invoices, open an invoice, and record a payment. The system never changes fee records automatically.',
            'timetable' => 'Open Timetable, filter by class and section, add a slot with subject, teacher, day, time, and room. Conflicting teacher, class, or room slots are rejected.',
            'homework' => 'Open Homework to assign work to a class and section. Students submit from the homework page. Teachers grade submissions there.',
            'notices' => 'Open Notices to publish announcements for everyone, teachers, students, parents, or staff.',
            'reports' => 'Open Reports to view student, attendance, fee, and examination reports. Student reports can be exported as CSV.',
            'users' => 'Open Users & Roles to create accounts, assign a role, and activate or deactivate users.',
            'online-exams' => 'Teachers create online examinations, add approved questions, and publish them. Students start the exam only during the scheduled window. Objective questions are marked automatically. Subjective marks stay unofficial until a teacher approves them.',
            'whatsapp' => 'Open WhatsApp Assistant to store Cloud API settings, review queued messages, and approve notifications before sending.',
            'errors' => 'If login fails, confirm the email, password, and that the account is active. If a page says you do not have permission, your role cannot open that module. Ask a Super Admin to review Users and Roles. If draft generation fails, add the assistant API key in the environment file and confirm Advanced Settings are enabled. If WhatsApp sending fails, check the Cloud API phone number ID, access token, and that the message was approved.',
            'ai-assistant' => 'Open the Help Assistant button at the bottom right of the screen and ask how to use a module. Answers come from the approved software guide. The assistant does not reveal private student or fee records.',
        ];
    }

    public function answer(string $question, ?string $module = null): string
    {
        $q = strtolower($question);
        $modules = $this->modules();

        $map = [
            'student' => 'students',
            'register a new student' => 'students',
            'teacher' => 'teachers',
            'parent' => 'parents',
            'class' => 'classes',
            'section' => 'sections',
            'subject' => 'subjects',
            'session' => 'sessions',
            'attendance' => 'attendance',
            'online exam' => 'online-exams',
            'exam' => 'exams',
            'result' => 'exams',
            'fee' => 'fees',
            'timetable' => 'timetable',
            'homework' => 'homework',
            'notice' => 'notices',
            'report' => 'reports',
            'user' => 'users',
            'permission' => 'users',
            'online exam' => 'online-exams',
            'whatsapp' => 'whatsapp',
            'error' => 'errors',
            'permission' => 'errors',
            'login' => 'errors',
            'assistant' => 'ai-assistant',
        ];

        uksort($map, fn ($left, $right) => strlen($right) <=> strlen($left));

        foreach ($map as $needle => $key) {
            if (str_contains($q, $needle)) {
                return $modules[$key];
            }
        }

        if ($module && isset($modules[$module])) {
            return 'You are currently in the '.$module.' module. '.$modules[$module];
        }

        return 'I can explain the existing School ERP modules: students, teachers, parents, classes, attendance, examinations, fees, timetable, homework, notices, reports, users, online examinations, and WhatsApp notifications. Ask about a specific task, such as registering a student or generating results.';
    }

    public function documentation(): string
    {
        return collect($this->modules())
            ->map(fn ($text, $key) => strtoupper($key).': '.$text)
            ->implode("\n");
    }
}
