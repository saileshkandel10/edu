<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Batch 3 public forms: course enquiry modal, contact form and
 * notify-me (upcoming live class). Submissions save to the enquiries
 * table and appear in the Batch 2 admin inbox. Spam protection:
 * honeypot field + route rate limiting (throttle middleware).
 */
class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real visitors never fill the hidden "website" field.
        // Pretend success so bots learn nothing, but save nothing.
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you! Your enquiry has been received. We will contact you soon.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'program_label' => ['nullable', 'string', 'max:50'],
            'semester_label' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:3000'],
            'subject' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'in:general,course,notify,contact'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'live_class_id' => ['nullable', 'integer', 'exists:live_classes,id'],
            'source' => ['nullable', 'string', 'max:100'],
        ]);

        $type = $validated['type'] ?? 'general';
        $subject = $validated['subject'] ?? match ($type) {
            'course' => 'Course enquiry',
            'notify' => 'Notify me about upcoming class',
            'contact' => 'Contact enquiry',
            default => 'General enquiry',
        };

        Enquiry::create([
            'course_id' => $validated['course_id'] ?? null,
            'live_class_id' => $validated['live_class_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'program_label' => $validated['program_label'] ?? null,
            'semester_label' => $validated['semester_label'] ?? null,
            'subject' => $subject,
            'type' => $type,
            'message' => filled($validated['message'] ?? null)
                ? $validated['message']
                : 'Enquiry submitted from the website: '.$subject,
            'source' => $validated['source'] ?? 'website',
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you! Your enquiry has been received. We will contact you soon.');
    }
}
