<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Enquiry::with(['course', 'liveClass'])->latest();

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        return view('admin.enquiries.index', [
            'enquiries' => $query->paginate(15)->withQueryString(),
            'search' => $request->query('q'),
            'statusFilter' => $request->query('status'),
            'typeFilter' => $request->query('type'),
            'newCount' => Enquiry::where('status', 'new')->count(),
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        if ($enquiry->status === 'new') {
            $enquiry->update(['status' => 'read', 'read_at' => now()]);
        }

        return view('admin.enquiries.show', ['enquiry' => $enquiry->load(['course', 'liveClass'])]);
    }

    public function updateStatus(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,read,replied,closed'],
        ]);

        $enquiry->status = $validated['status'];
        if ($validated['status'] === 'read' && ! $enquiry->read_at) {
            $enquiry->read_at = now();
        }
        if ($validated['status'] === 'replied') {
            $enquiry->replied_at = now();
            $enquiry->read_at ??= now();
        }
        $enquiry->save();

        return back()->with('success', 'Enquiry marked as '.$validated['status'].'.');
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')
            ->with('success', 'Enquiry deleted.');
    }
}
