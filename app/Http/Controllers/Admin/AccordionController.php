<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Accordion;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AccordionController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        $accordions = Accordion::orderBy('order')->get();
        return view('admin.accordions.index', compact('accordions'));
    }

    public function create()
    {
        $this->authorizeSuperAdmin();

        return view('admin.accordions.create');
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'video_url' => 'nullable|url|max:500',
            'video_type' => 'required|in:youtube,vimeo,facebook,none',
            'order' => 'required|integer|min:0',
        ]);

        Accordion::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'video_url' => $this->sanitizeVideoUrl($validated['video_type'], $validated['video_url'] ?? null),
            'video_type' => $validated['video_type'],
            'order' => $validated['order'],
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.accordions.index')
            ->with('success', 'Accordion created successfully.');
    }

    public function edit(Accordion $accordion)
    {
        $this->authorizeSuperAdmin();

        return view('admin.accordions.edit', compact('accordion'));
    }

    public function update(Request $request, Accordion $accordion)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'video_url' => 'nullable|url|max:500',
            'video_type' => 'required|in:youtube,vimeo,facebook,none',
            'order' => 'required|integer|min:0',
        ]);

        $accordion->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'video_url' => $this->sanitizeVideoUrl($validated['video_type'], $validated['video_url'] ?? null),
            'video_type' => $validated['video_type'],
            'order' => $validated['order'],
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.accordions.index')
            ->with('success', 'Accordion updated successfully.');
    }

    public function destroy(Accordion $accordion)
    {
        $this->authorizeSuperAdmin();

        $accordion->delete();

        return redirect()->route('admin.accordions.index')
            ->with('success', 'Accordion deleted successfully.');
    }

    private function authorizeSuperAdmin(): void
    {
        $user = request()->user();

        if (!$user || !($user->is_super_admin ?? false)) {
            abort(403);
        }
    }

    private function sanitizeVideoUrl(string $type, ?string $url): ?string
    {
        $url = trim((string) $url);

        if ($type === 'none' || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $query = [];
        parse_str($parts['query'] ?? '', $query);

        if ($scheme !== 'https') {
            throw ValidationException::withMessages([
                'video_url' => 'Video URL must use HTTPS.',
            ]);
        }

        $isAllowedHost = function (array $allowed) use ($host): bool {
            foreach ($allowed as $domain) {
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    return true;
                }
            }
            return false;
        };

        if ($type === 'youtube') {
            if ($isAllowedHost(['youtu.be'])) {
                $id = trim($path, '/');
                if (preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                    return 'https://www.youtube.com/watch?v=' . $id;
                }
            }

            if ($isAllowedHost(['youtube.com', 'youtube-nocookie.com'])) {
                if ($path === '/watch' && preg_match('/^[A-Za-z0-9_-]{11}$/', (string) ($query['v'] ?? ''))) {
                    return 'https://www.youtube.com/watch?v=' . $query['v'];
                }

                if (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{11})$#', $path, $matches)) {
                    return 'https://www.youtube.com/watch?v=' . $matches[1];
                }
            }

            throw ValidationException::withMessages([
                'video_url' => 'Invalid YouTube URL.',
            ]);
        }

        if ($type === 'vimeo') {
            if ($isAllowedHost(['vimeo.com', 'player.vimeo.com']) && preg_match('#/(\d+)#', $path, $matches)) {
                return 'https://vimeo.com/' . $matches[1];
            }

            throw ValidationException::withMessages([
                'video_url' => 'Invalid Vimeo URL.',
            ]);
        }

        if ($type === 'facebook') {
            $allowedHosts = ['facebook.com', 'fb.watch'];
            $allowedPaths = [
                '#^/watch/?$#',
                '#^/[^/]+/videos/[^/]+/?$#',
                '#^/reel/[^/]+/?$#',
                '#^/share/v/[^/]+/?$#',
            ];

            $pathAllowed = false;
            foreach ($allowedPaths as $pattern) {
                if (preg_match($pattern, $path)) {
                    $pathAllowed = true;
                    break;
                }
            }

            if ($isAllowedHost($allowedHosts) && $pathAllowed) {
                $normalized = 'https://' . $host . $path;
                if ($host !== 'fb.watch' && isset($query['v']) && preg_match('/^[A-Za-z0-9]+$/', (string) $query['v'])) {
                    $normalized .= '?v=' . $query['v'];
                }
                return $normalized;
            }

            throw ValidationException::withMessages([
                'video_url' => 'Invalid Facebook video URL.',
            ]);
        }

        return null;
    }
}
