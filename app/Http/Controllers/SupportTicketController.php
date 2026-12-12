<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminTicketStatusRequest;
use App\Http\Requests\FacultySupportTicketRequest;
use App\Http\Requests\StudentSupportTicketRequest;
use App\Services\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportTicketController extends Controller
{
    public function __construct(
        protected SupportTicketService $supportTicketService
    ) {}

    /**
     * ==========================================
     * FACULTY SUPPORT TICKET METHODS
     * ==========================================
     */

    // 1. Ipakita ang Support page sa Faculty
    public function facultyIndex()
    {
        $tickets = $this->supportTicketService->forFaculty(Auth::id());

        return view('faculty.support', compact('tickets'));
    }

    // 2. I-submit ang Support Ticket gikan sa Faculty
    public function facultySubmit(FacultySupportTicketRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->supportTicketService->submitForFaculty($user, $request->validated());

        return back()->with('success', 'Support ticket submitted successfully to Admin!');
    }


    /**
     * ==========================================
     * STUDENT SUPPORT TICKET METHODS
     * ==========================================
     */

    // 3. Ipakita ang Support page sa Student
    public function studentIndex()
    {
        return view('student.support');
    }

    // 4. I-submit ang Support Ticket gikan sa Student
    public function studentSubmit(StudentSupportTicketRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->supportTicketService->submitForStudent($user, $request->validated());

        return back()->with('success', 'Your support ticket has been submitted successfully to Admin!');
    }


    /**
     * ==========================================
     * ADMIN SUPPORT TICKET METHODS
     * ==========================================
     */

    // 5. Admin View All Support Tickets naay Search ug Status filter
    public function adminIndex(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $tickets = $this->supportTicketService->all($search, $status);

        return view('admin.support-tickets', compact('tickets', 'search', 'status'));
    }

    // 6. Admin Update Support Ticket Status (gikan sa 'open' ngadto sa 'closed', etc.)
    public function adminUpdateStatus(AdminTicketStatusRequest $request, $id)
    {
        $status = $request->input('status');
        $this->supportTicketService->updateStatus((int) $id, $status);

        return back()->with('success', "Support ticket status updated to " . strtoupper($status) . "!");
    }
}