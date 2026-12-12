<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\StudentStatusNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AnnouncementService
{
    public function __construct(
        private readonly StudentEmailService $studentEmailService
    ) {}

    /**
     * Announcements authored by a faculty member.
     */
    public function forFaculty(int $facultyId)
    {
        return Announcement::where('user_id', $facultyId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Publish a new announcement.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Announcement
    {
        $announcement = Announcement::create($data);

        $this->emailStudents($announcement);

        return $announcement;
    }

    /**
     * Publish a quick announcement from a short message.
     */
    public function quickPost(int $userId, string $author, string $message): Announcement
    {
        $announcement = Announcement::create([
            'user_id' => $userId,
            'title' => 'Faculty Announcement',
            'target_audience' => 'All Students & Advisees',
            'content' => $message,
            'author' => $author,
        ]);

        $this->emailStudents($announcement);

        return $announcement;
    }

    /**
     * Delete an announcement owned by the given faculty member.
     */
    public function delete(int $id, int $facultyId): void
    {
        Announcement::where('id', $id)
            ->where('user_id', $facultyId)
            ->delete();
    }

    /**
     * All announcements visible to students.
     */
    public function all()
    {
        return Announcement::orderBy('created_at', 'desc')->get();
    }

    private function emailStudents(Announcement $announcement): void
    {
        User::where('role', 'student')
            ->chunkById(100, function (Collection $students) use ($announcement): void {
                foreach ($students as $student) {
                    $student->notify(new StudentStatusNotification(
                        'New announcement: '.$announcement->title,
                        'announcement',
                        'announcement'
                    ));
                }
            });

        $recipients = $this->emailRecipients($announcement);

        if ($recipients === null) {
            return;
        }

        $recipients->chunkById(100, function (Collection $students) use ($announcement): void {
            foreach ($students as $student) {
                $body = implode("\n\n", [
                    $announcement->title,
                    'From: '.($announcement->author ?? 'Faculty Member'),
                    'Audience: '.$announcement->target_audience,
                    $announcement->content,
                ]);

                $this->studentEmailService->send(
                    $student,
                    'New Faculty Announcement',
                    $body,
                    'faculty_announcement'
                );
            }
        });
    }

    /**
     * Select only approved students matching the announcement's audience.
     *
     * @return Builder<User>|null
     */
    private function emailRecipients(Announcement $announcement): ?Builder
    {
        $recipients = User::query()
            ->where('role', 'student')
            ->where('status', 'approved');

        if ($announcement->target_audience === 'All Students & Advisees') {
            return $recipients;
        }

        if ($announcement->target_audience === 'Advisees Only') {
            return $recipients->whereIn('id', Appointment::query()
                ->select('student_id')
                ->where('faculty_id', $announcement->user_id)
                ->whereIn('status', ['pending', 'approved', 'confirmed', 'accepted']));
        }

        return null;
    }
}
