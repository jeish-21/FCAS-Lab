<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyAnnouncementRequest;
use App\Http\Requests\FacultyQuickPostRequest;
use App\Services\AnnouncementService;
use Illuminate\Support\Facades\Auth;

class AnnouncementController extends Controller
{
    public function __construct(
        protected AnnouncementService $announcementService
    ) {}

    /**
     * ==========================================
     * FACULTY ANNOUNCEMENT METHODS
     * ==========================================
     */

    // 1. Ipakita ang Announcements page sa Faculty
    public function facultyIndex()
    {
        $announcements = $this->announcementService->forFaculty(Auth::id());

        return view('faculty.announcements', compact('announcements'));
    }

    // 2. I-store o I-save ang bag-ong Announcement gikan sa Faculty
    public function facultyStore(FacultyAnnouncementRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->announcementService->store([
            'user_id'         => $user->id,
            'title'           => $request->input('title'),
            'target_audience' => $request->input('target_audience'),
            'content'         => $request->input('content'),
            'author'          => $user->name ?? 'Faculty Member',
        ]);

        return back()->with('success', 'Announcement published successfully!');
    }

    // 3. Quick Post Announcement gikan sa Faculty
    public function facultyQuickPost(FacultyQuickPostRequest $request)
    {
        $this->announcementService->quickPost(
            Auth::id(),
            Auth::user()->name ?? 'Faculty Member',
            $request->input('message')
        );

        return back()->with('success', 'Announcement posted successfully! Students can now see this in their Announcements module.');
    }

    // 4. Pagtangtang o Delete sa Announcement
    public function facultyDelete($id)
    {
        $this->announcementService->delete((int) $id, Auth::id());

        return back()->with('success', 'Announcement deleted successfully!');
    }


    /**
     * ==========================================
     * STUDENT ANNOUNCEMENT METHODS
     * ==========================================
     */

    // 5. Ipakita ang tanang Announcements sa Student side
    public function studentIndex()
    {
        $announcements = $this->announcementService->all();

        return view('student.announcements', compact('announcements'));
    }
}