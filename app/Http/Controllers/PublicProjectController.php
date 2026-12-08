<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicProjectController extends Controller
{
    public function __invoke(Project $project): View
    {
        $project->load([
            'bills' => fn ($query) => $query->orderByDesc('bill_date')->orderByDesc('id'),
            'bills.items' => fn ($query) => $query->orderBy('id'),
            'restorationPayments' => fn ($query) => $query->orderByDesc('paid_on')->orderByDesc('id'),
        ]);

        return view('projects.public', [
            'project' => $project,
            'attachmentUrl' => fn (string $path): string => Storage::disk('public')->url($path),
            'isImagePath' => fn (string $path): bool => Str::endsWith(Str::lower($path), [
                '.jpg', '.jpeg', '.png', '.gif', '.webp', '.heic', '.heif',
            ]),
        ]);
    }
}
