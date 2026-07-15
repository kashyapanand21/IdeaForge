<?php

namespace App\Http\Controllers;

use App\Http\Requests\Idea\StoreIdeaAttachmentRequest;
use App\Models\Idea;
use App\Models\IdeaAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class IdeaAttachmentController extends Controller
{
    public function store(StoreIdeaAttachmentRequest $request, Idea $idea): RedirectResponse
    {
        $this->authorize('create', [IdeaAttachment::class, $idea]);

        $file = $request->file('file');
        $path = $file->store("idea-attachments/{$idea->id}", 'public');

        IdeaAttachment::create([
            'idea_id' => $idea->id,
            'user_id' => $request->user()->id,
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        return back()->with('status', 'File attached.');
    }

    public function destroy(IdeaAttachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        return back()->with('status', 'Attachment removed.');
    }
}
