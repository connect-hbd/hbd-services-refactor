
<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\hrm\Notice;
use App\Http\Requests\HR\StoreNoticeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class NoticeController extends Controller
{
    /**
     * Display notice listing.
     */
    public function index(Request $request): View
    {
        $request->user()->can('notice.list') || abort(403);

        $perPage = min(
            max($request->integer('per_page', 10), 1),
            100
        );

        $notices = $this->noticeQuery()
            ->select([
                'id',
                'title',
                'publish_date',
                'expiry_date',
                'is_active',
                'is_pinned',
                'created_by',
                'created_at',
            ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return view(
            'backend.pages.HR.notices.index',
            compact('notices')
        );
    }

    /**
     * Show create form.
     */
    public function create(string $role, Request $request): View
    {
        $request->user()->can('notice.create') || abort(403);

        return view('backend.pages.HR.notices._form', [
            'notice' => new Notice(),
        ]);
    }

    /**
     * Store notice.
     */
    public function store(
        string $role,
        StoreNoticeRequest $request
    ): RedirectResponse {

        $data = $request->validated();

        $data['slug'] = Str::slug($data['title'])
            . '-' . Str::random(6);

        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')
                ->store('hr/notices', 'public');
        }

        Notice::create($data);

        return redirect()
            ->route('role.notices.index', ['role' => $role])
            ->with('success', 'Notice created successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(
        string $role,
        Request $request,
        Notice $notice
    ): View {

        $request->user()->can('notice.edit') || abort(403);

        return view(
            'backend.pages.HR.notices._form',
            compact('notice')
        );
    }

    /**
     * Update notice.
     */
    public function update(
        string $role,
        StoreNoticeRequest $request,
        Notice $notice
    ): RedirectResponse {

        $data = $request->validated();

        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title'])
                . '-' . Str::random(6);
        }

        if ($request->hasFile('attachment')) {

            if ($notice->attachment) {
                Storage::disk('public')->delete(
                    $notice->attachment
                );
            }

            $data['attachment'] = $request->file('attachment')
                ->store('hr/notices', 'public');
        }

        $notice->update($data);

        return redirect()
            ->route('role.notices.index', ['role' => $role])
            ->with('success', 'Notice updated successfully.');
    }

    /**
     * Delete notice.
     */
    public function destroy(
        string $role,
        Request $request,
        Notice $notice
    ): RedirectResponse {

        $request->user()->can('notice.delete') || abort(403);

        $notice->delete();

        return redirect()
            ->route('role.notices.index', ['role' => $role])
            ->with('success', 'Notice deleted successfully.');
    }

    /**
     * Toggle notice status.
     */
    public function toggle(
        string $role,
        Request $request,
        Notice $notice
    ): JsonResponse {

        abort_unless(
            $request->user()?->can('notice.edit'),
            403
        );

        $notice->is_active = ! $notice->is_active;
        $notice->save();

        return response()->json([
            'success' => true,
            'message' => 'Notice status updated successfully.',
            'is_active' => (bool) $notice->fresh()->is_active,
        ]);
    }

    /**
     * Build notice query.
     */
    private function noticeQuery()
    {
        $query = Notice::query();

        if (auth()->user()?->role === 'employee') {
            $query->active();
        }

        return $query;
    }
}
