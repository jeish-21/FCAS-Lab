<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\StudentStatusNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SupportTicketService
{
    public function __construct(
        private readonly StudentEmailService $studentEmailService
    ) {
    }

    /**
     * Tickets submitted by a faculty member.
     */
    public function forFaculty(int $facultyId): Collection
    {
        return SupportTicket::where('user_id', $facultyId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Submit a support ticket on behalf of a user.
     *
     * @param  array<string, mixed>  $data
     */
    private function submit(array $data): SupportTicket
    {
        return SupportTicket::create($data + ['status' => 'open']);
    }

    /**
     * Create a support ticket using faculty form data.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitForFaculty(User $faculty, array $data): SupportTicket
    {
        return $this->submit([
            'user_id'   => $faculty->id,
            'user_name' => $faculty->name,
            'email'     => $faculty->email,
            'subject'   => $data['subject'],
            'category'  => array_key_exists('category', $data) ? $data['category'] : 'Technical Support',
            'message'   => $data['message'],
        ]);
    }

    /**
     * Create a support ticket using student form data.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitForStudent(User $student, array $data): SupportTicket
    {
        $ticket = $this->submit([
            'user_id'   => $student->id,
            'user_name' => $student->name,
            'email'     => $student->email,
            'subject'   => $data['subject'],
            'category'  => 'Student Support',
            'message'   => $data['description'],
        ]);

        $message = "Your support ticket #{$ticket->id} has been submitted.";
        $student->notify(new StudentStatusNotification($message, 'open', 'support_ticket'));
        DB::afterCommit(function () use ($student, $ticket, $message) {
            $this->studentEmailService->send(
                $student,
                "Support ticket #{$ticket->id} received",
                "Hello {$student->name},\n\n{$message}\nSubject: {$ticket->subject}",
                'support_ticket_created'
            );
        });

        return $ticket;
    }

    /**
     * All tickets for the admin view with optional search and status filter.
     */
    public function all(?string $search, ?string $status): LengthAwarePaginator
    {
        $query = SupportTicket::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'LIKE', "%{$search}%")
                    ->orWhere('user_name', 'LIKE', "%{$search}%")
                    ->orWhere('message', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->paginate(20);
    }

    /**
     * Update a ticket's status.
     */
    public function updateStatus(int $id, string $status): void
    {
        $ticket = SupportTicket::findOrFail($id);

        if ($ticket->status === $status) {
            return;
        }

        $ticket->update(['status' => $status]);

        $student = User::whereKey($ticket->user_id)
            ->where('role', 'student')
            ->first();

        if (!$student) {
            return;
        }

        $statusLabel = strtoupper(str_replace('_', ' ', $status));
        $message = "Your support ticket #{$ticket->id} status is now {$statusLabel}.";
        $student->notify(new StudentStatusNotification($message, $status, 'support_ticket'));
        DB::afterCommit(function () use ($student, $ticket, $message) {
            $this->studentEmailService->send(
                $student,
                "Support ticket #{$ticket->id} status updated",
                "Hello {$student->name},\n\n{$message}\nSubject: {$ticket->subject}",
                'support_ticket_status_changed'
            );
        });
    }
}